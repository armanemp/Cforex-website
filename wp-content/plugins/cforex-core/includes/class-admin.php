<?php
/**
 * Persian-first CFOREX administration center.
 * The interface is scoped to this admin page; the WordPress dashboard is untouched.
 *
 * @package CFOREX_Core
 */
defined( 'ABSPATH' ) || exit;

class CFOREX_Admin {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		CFOREX_Product_Admin::init();
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_cforex_save_business', array( $this, 'save_business' ) );
		add_action( 'admin_post_cforex_save_hero', array( $this, 'save_hero' ) );
		add_action( 'admin_post_cforex_save_payments', array( $this, 'save_payments' ) );
		add_action( 'admin_post_cforex_create_bundle_product', array( $this, 'create_bundle_product' ) );
		add_action( 'admin_post_cforex_create_pages', array( $this, 'create_pages' ) );
		add_action( 'admin_post_cforex_rebuild_translations', array( $this, 'rebuild_translations' ) );
		add_action( 'admin_post_cforex_setup_recommended_languages', array( $this, 'setup_recommended_languages' ) );
		add_action( 'admin_init', array( $this, 'process_pending_language_pages' ), 1 );
	}

	public function register_menu() {
		add_menu_page(
			'مرکز مدیریت CFOREX',
			'CFOREX',
			'manage_options',
			'cforex-core',
			array( $this, 'render_page' ),
			'dashicons-chart-area',
			3
		);
	}

	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_cforex-core' !== $hook ) {
			return;
		}
		$admin_css_path = CFOREX_CORE_PATH . 'assets/css/admin.css';
		$admin_css_version = file_exists( $admin_css_path ) ? (string) filemtime( $admin_css_path ) : CFOREX_CORE_VERSION;
		wp_enqueue_style( 'cforex-core-admin', CFOREX_CORE_URL . 'assets/css/admin.css', array(), $admin_css_version );
		wp_enqueue_script( 'cforex-core-admin', CFOREX_CORE_URL . 'assets/js/admin.js', array(), CFOREX_CORE_VERSION, true );
		if ( isset( $_GET['tab'] ) && in_array( sanitize_key( wp_unslash( $_GET['tab'] ) ), array( 'hero', 'payments' ), true ) ) {
			wp_enqueue_media();
		}
	}

	private function redirect( $tab, $notice ) {
		$url = add_query_arg(
			array(
				'page'          => 'cforex-core',
				'tab'           => $tab,
				'cforex_notice' => sanitize_key( $notice ),
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	public function create_pages() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_create_pages' );
		$result = CFOREX_Site_Setup::create_pages();
		$this->redirect( 'content', ! empty( $result['reason'] ) ? 'pages-no-localized-default' : 'pages-created' );
	}

	/** Rebuild managed non-English pages from the English baseline. */
	public function rebuild_translations() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_rebuild_translations' );
		$result = CFOREX_Site_Setup::rebuild_translations_from_english();
		set_transient( 'cforex_translation_rebuild_stats', is_array( $result ) ? $result : array( 'reason' => 'unknown-error' ), 10 * MINUTE_IN_SECONDS );
		$this->redirect( 'content', ! empty( $result['reason'] ) ? 'translations-rebuild-failed' : 'translations-rebuilt' );
	}

	/** Add the optional starter language set to Polylang; Polylang remains the source of truth. */
	public function setup_recommended_languages() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_setup_recommended_languages' );

		if ( ! function_exists( 'pll_languages_list' ) || ! function_exists( 'rest_do_request' ) || ! class_exists( 'WP_REST_Request' ) ) {
			$this->redirect( 'languages', 'languages-polylang-missing' );
		}

		$server = rest_get_server();
		$routes = $server ? $server->get_routes() : array();
		if ( empty( $routes['/pll/v1/languages'] ) ) {
			$this->redirect( 'languages', 'languages-api-unavailable' );
		}

		$existing = pll_languages_list( array( 'fields' => 'slug' ) );
		$existing = is_array( $existing ) ? array_map( 'sanitize_key', $existing ) : array();
		$added    = 0;
		$failed   = 0;
		foreach ( self::recommended_languages() as $language ) {
			if ( in_array( $language['slug'], $existing, true ) ) {
				continue;
			}
			$request = new WP_REST_Request( 'POST', '/pll/v1/languages' );
			$request->set_body_params( $language );
			$response = rest_do_request( $request );
			if ( is_wp_error( $response ) || ! is_object( $response ) || ! method_exists( $response, 'get_status' ) || $response->get_status() < 200 || $response->get_status() >= 300 ) {
				$failed++;
				continue;
			}
			$existing[] = $language['slug'];
			$added++;
		}

		// Let the next admin request reload Polylang's language model before
		// creating pages and saving translation groups.
		update_option( 'cforex_core_pending_polylang_page_sync', 1, false );
		set_transient( 'cforex_languages_setup_stats', array( 'added' => $added, 'failed' => $failed ), 5 * MINUTE_IN_SECONDS );
		$this->redirect( 'languages', $failed ? 'languages-failed' : 'languages-created' );
	}

	/** Create CFOREX pages only after Polylang has reloaded its saved language list. */
	public function process_pending_language_pages() {
		if ( ! current_user_can( 'manage_options' ) || ! get_option( 'cforex_core_pending_polylang_page_sync' ) ) {
			return;
		}
		if ( ! function_exists( 'pll_languages_list' ) || ! class_exists( 'CFOREX_Site_Setup' ) ) {
			return;
		}

		$result = CFOREX_Site_Setup::create_pages();
		if ( ! is_array( $result ) || empty( $result['polylang'] ) ) {
			return;
		}

		delete_option( 'cforex_core_pending_polylang_page_sync' );
		$stats = get_transient( 'cforex_languages_setup_stats' );
		$stats = is_array( $stats ) ? $stats : array();
		$stats['pages_created'] = isset( $result['created'] ) ? absint( $result['created'] ) : 0;
		$stats['pages_existing'] = isset( $result['existing'] ) ? absint( $result['existing'] ) : 0;
		$stats['drafts'] = isset( $result['drafts'] ) ? absint( $result['drafts'] ) : 0;
		$stats['languages'] = isset( $result['languages'] ) && is_array( $result['languages'] ) ? $result['languages'] : array();
		set_transient( 'cforex_languages_setup_stats', $stats, 5 * MINUTE_IN_SECONDS );
	}

	public function save_business() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_save_business' );
		$settings = cforex_core_get_settings();
		$settings['business_name']       = isset( $_POST['business_name'] ) ? sanitize_text_field( wp_unslash( $_POST['business_name'] ) ) : '';
		$settings['legal_name']          = isset( $_POST['legal_name'] ) ? sanitize_text_field( wp_unslash( $_POST['legal_name'] ) ) : '';
		$settings['support_email']       = isset( $_POST['support_email'] ) ? sanitize_email( wp_unslash( $_POST['support_email'] ) ) : '';
		$youtube_url = isset( $_POST['youtube_url'] ) ? esc_url_raw( wp_unslash( $_POST['youtube_url'] ) ) : '';
		$youtube_host = strtolower( (string) wp_parse_url( $youtube_url, PHP_URL_HOST ) );
		$settings['youtube_url'] = in_array( $youtube_host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be' ), true ) ? $youtube_url : 'https://www.youtube.com/results?search_query=CFOREX+Atlas';
		$settings['registered_address']  = isset( $_POST['registered_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['registered_address'] ) ) : '';
		$settings['business_country']    = isset( $_POST['business_country'] ) ? sanitize_text_field( wp_unslash( $_POST['business_country'] ) ) : '';
		$settings['registration_number'] = isset( $_POST['registration_number'] ) ? sanitize_text_field( wp_unslash( $_POST['registration_number'] ) ) : '';
		$settings['vat_number']          = isset( $_POST['vat_number'] ) ? sanitize_text_field( wp_unslash( $_POST['vat_number'] ) ) : '';
		update_option( 'cforex_core_settings', $settings, false );
		$this->redirect( 'business', 'business-saved' );
	}

	/** Save the homepage hero visual mode and optional image from the WordPress Media Library. */
	public function save_hero() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_save_hero' );
		$settings = cforex_core_get_settings();
		$mode = isset( $_POST['hero_visual_mode'] ) ? sanitize_key( wp_unslash( $_POST['hero_visual_mode'] ) ) : 'image';
		$settings['hero_visual_mode'] = in_array( $mode, array( 'image', 'chart' ), true ) ? $mode : 'image';
		$image_id = isset( $_POST['hero_visual_image_id'] ) ? absint( wp_unslash( $_POST['hero_visual_image_id'] ) ) : 0;
		$settings['hero_visual_image_id'] = $image_id && wp_attachment_is_image( $image_id ) ? $image_id : 0;
		update_option( 'cforex_core_settings', $settings, false );
		$this->redirect( 'hero', 'hero-saved' );
	}

	/**
	 * Create an unpublished EDD product draft without a customer price or file.
	 *
	 * Product data is intentionally left incomplete until the release archive is final.
	 * The draft cannot enter checkout; payment activation is separately gated.
	 */
	public function create_bundle_product() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}

		check_admin_referer( 'cforex_create_bundle_product' );

		if ( ! function_exists( 'edd_get_currency' ) || ! post_type_exists( 'download' ) ) {
			$this->redirect( 'payments', 'edd-missing' );
		}

		$settings = cforex_core_get_settings();
		$existing_id = absint( $settings['download_id'] );

		if ( $existing_id && 'download' === get_post_type( $existing_id ) ) {
			$this->redirect( 'payments', 'bundle-exists' );
		}

		$download_id = wp_insert_post(
			array(
				'post_type'    => 'download',
				'post_status'  => 'draft',
				'post_title'   => 'CFOREX Atlas',
				'post_name'    => 'cforex-atlas-mt5-suite',
				'post_excerpt' => 'Four independent MetaTrader 5 tools in one permanent-access bundle.',
				'post_content' => 'Market Signals, Smart Zones and Candle Timer indicators, plus the Position Manager M1 EA for MetaTrader 5. One-time purchase with permanent access to the purchased release.',
			),
			true
		);

		if ( is_wp_error( $download_id ) || ! $download_id ) {
			$this->redirect( 'payments', 'bundle-create-failed' );
		}

		update_post_meta( $download_id, 'edd_price', CFOREX_Product_Admin::DEFAULT_PRICE );
		update_post_meta( $download_id, '_variable_pricing', '0' );
		delete_post_meta( $download_id, 'edd_variable_prices' );
		delete_post_meta( $download_id, '_edd_price_options_mode' );
		update_post_meta( $download_id, 'edd_download_files', array() );
		update_post_meta( $download_id, '_edd_hide_purchase_link', '1' );

		if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_default_language' ) ) {
			$language = pll_default_language( 'slug' );
			if ( $language ) {
				pll_set_post_language( absint( $download_id ), $language );
			}
		}

		$settings['download_id'] = absint( $download_id );
		$settings['payment_enabled'] = 0;
		update_option( 'cforex_core_settings', $settings, false );

		$this->redirect( 'payments', 'bundle-created' );
	}

	public function save_payments() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_save_payments' );
		$settings = cforex_core_get_settings();
		$settings['download_id'] = isset( $_POST['download_id'] ) ? absint( wp_unslash( $_POST['download_id'] ) ) : 0;
		$api_key = isset( $_POST['nowpayments_api_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['nowpayments_api_key'] ) ) ) : '';
		$ipn_secret = isset( $_POST['ipn_secret'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['ipn_secret'] ) ) ) : '';
		if ( '' !== $api_key ) {
			$settings['nowpayments_api_key'] = $api_key;
		}
		if ( '' !== $ipn_secret ) {
			$settings['ipn_secret'] = $ipn_secret;
		}
		$requested_enabled = isset( $_POST['payment_enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['payment_enabled'] ) );
		$settings['payment_enabled'] = 0;
		update_option( 'cforex_core_settings', $settings, false );
		$notice = 'payments-saved';
		if ( $requested_enabled && '' === cforex_core_gateway_readiness() ) {
			$settings['payment_enabled'] = 1;
			update_option( 'cforex_core_settings', $settings, false );
		} elseif ( $requested_enabled ) {
			$notice = 'payment-blocked';
		}
		$this->redirect( 'payments', $notice );
	}

	private function notice() {
		if ( empty( $_GET['cforex_notice'] ) ) {
			return;
		}
		$notice = sanitize_key( wp_unslash( $_GET['cforex_notice'] ) );
		$messages = array(
			'pages-created'             => 'ساختار ۱۱ صفحهٔ اصلی بررسی شد. صفحه‌های موجود و محتوای ویرایش‌شده حفظ شدند و فقط موارد لازم ایجاد شدند.',
			'translations-rebuilt'      => 'بازسازی کامل صفحات غیرانگلیسی انجام شد. صفحات انگلیسی حفظ شدند و نسخه‌های قبلی پیش از حذف در پشتیبان داخلی ذخیره شدند.',
			'translations-rebuild-failed'=> 'بازسازی انجام نشد یا پیش از حذف متوقف شد. جزئیات و علت را در پیام وضعیت بررسی کنید؛ در صورت خطا پس از حذف، پشتیبان داخلی حفظ شده است.',
			'bundle-created'            => 'پیش‌نویس محصول CFOREX Atlas ساخته شد؛ قیمت پیشنهادی ۱۳۹ دلار در آن ثبت شده و می‌توانی همه جزئیات را از همین بخش مدیریت کنی. محصول هنوز منتشر نشده و فایلی ندارد.',
			'product-saved'              => 'تنظیمات محصول CFOREX Atlas ذخیره شد. وضعیت پرداخت تغییر نکرده و محصول فقط در صورت انتخاب صریح تو منتشر می‌شود.',
			'product-invalid'            => 'نام محصول و قیمت مثبت معتبر لازم است. قیمت را با نقطه اعشار و حداکثر دو رقم اعشار وارد کن.',
			'product-invalid-file'       => 'فایل انتخابی معتبر نیست. فقط یک ZIP با نشانی HTTP یا HTTPS مجاز است.',
			'product-currency-required'  => 'واحد پول EDD باید USD باشد تا مبلغ ثبت‌شده واقعاً دلار محسوب شود.',
			'product-publish-needs-file' => 'برای انتشار محصول، ابتدا دقیقاً یک ZIP نهایی انتخاب کن. محصول در وضعیت فعلی منتشر نشد.',
			'product-save-failed'        => 'ذخیره اطلاعات محصول در وردپرس ناموفق بود. گزارش خطای وردپرس را بررسی کن.',
			'bundle-exists'             => 'محصول CFOREX Atlas از قبل ثبت شده است؛ از لینک ویرایش محصول استفاده کن.',
			'bundle-create-failed'      => 'ساخت محصول در EDD ناموفق بود. دسترسی‌ها و گزارش خطای وردپرس را بررسی کن.',
			'edd-missing'               => 'ابتدا Easy Digital Downloads را نصب و فعال کن.',
			'business-saved'            => 'اطلاعات کسب‌وکار ذخیره شد.',
			'hero-saved'                => 'تنظیمات نمای هرو ذخیره شد.',
			'payments-saved'            => 'تنظیمات فروش و پرداخت ذخیره شد. وضعیت درگاه را در همین صفحه بررسی کنید.',
			'payment-blocked'           => 'تنظیمات ذخیره شد، اما درگاه به دلیل تکمیل‌نبودن پیش‌نیازهای فنی فعال نشد.',
			'checkout-preview-error'     => 'شبیه‌سازی شروع نشد. محیط باید Local/Development/Staging یا EDD Test Mode باشد؛ EDD باید فعال و واحد پول USD باشد و ZIP نمونه نیز قابل ساخت باشد.',
			'checkout-preview-cleaned'   => 'تمام سفارش‌ها، محصول موقت و فایل ZIP آزمایشی همین حساب مدیر پاک‌سازی شدند. محصول اصلی و درگاه‌های واقعی تغییری نکردند.',
			'languages-created'         => 'زبان‌های پیشنهادی در Polylang ثبت شدند؛ صفحه فقط برای زبان‌هایی ساخته می‌شود که متن ترجمه‌شدهٔ واقعی در CFOREX دارند.',
			'languages-failed'          => 'بخشی از زبان‌ها اضافه نشدند. نسخه Polylang و دسترسی REST API را بررسی کن.',
			'languages-api-unavailable' => 'برای افزودن خودکار زبان‌ها، نسخه Polylang 3.7 یا بالاتر لازم است.',
			'languages-polylang-missing'=> 'ابتدا Polylang را نصب و فعال کن.',
			'pages-no-localized-default' => 'زبان پیش‌فرض Polylang هنوز متن ترجمه‌شدهٔ آماده در CFOREX ندارد. زبان پیش‌فرض را روی fa، en یا de بگذار یا ابتدا محتوای واقعی آن زبان را اضافه کن.',
		);
		if ( ! isset( $messages[ $notice ] ) ) {
			return;
		}

		$notice_type = in_array( $notice, array( 'payment-blocked', 'bundle-create-failed', 'edd-missing', 'product-invalid', 'product-invalid-file', 'product-currency-required', 'product-publish-needs-file', 'product-save-failed', 'languages-failed', 'languages-api-unavailable', 'languages-polylang-missing', 'pages-no-localized-default', 'translations-rebuild-failed', 'checkout-preview-error' ), true ) ? 'warning' : 'success';
		if ( 'translations-rebuilt' === $notice || 'translations-rebuild-failed' === $notice ) {
			$stats = get_transient( 'cforex_translation_rebuild_stats' );
			if ( is_array( $stats ) ) {
				if ( ! empty( $stats['deleted'] ) ) {
					$messages[ $notice ] .= ' تعداد صفحات حذف‌شده: ' . absint( $stats['deleted'] ) . '.';
				}
				if ( ! empty( $stats['created'] ) ) {
					$messages[ $notice ] .= ' تعداد صفحات تازه‌ساخته‌شده: ' . absint( $stats['created'] ) . '.';
				}
				if ( ! empty( $stats['backup'] ) ) {
					$messages[ $notice ] .= ' نام پشتیبان: ' . sanitize_text_field( $stats['backup'] ) . '.';
				}
				if ( ! empty( $stats['reason'] ) ) {
					$reason_labels = array(
						'polylang-api-unavailable' => 'توابع لازم Polylang در دسترس نیستند.',
						'english-language-not-configured' => 'زبان en در Polylang ثبت نشده است.',
						'missing-localized-copy' => 'برای همه زبان‌های فعال، ترجمه محتوای هر ۱۱ صفحه آماده نیست.',
						'english-source-page-missing' => 'یکی از صفحات مرجع انگلیسی پیدا نشد یا مدیریت‌شده نیست.',
						'english-source-language-mismatch' => 'زبان یکی از صفحات مرجع انگلیسی در Polylang اشتباه است.',
						'unclassified-managed-pages' => 'بعضی صفحات مدیریت‌شده زبان مشخصی در Polylang ندارند.',
						'duplicate-english-managed-page' => 'صفحه انگلیسی مدیریت‌شده اضافی وجود دارد و باید بررسی شود.',
						'unmanaged-polylang-translation' => 'در گروه ترجمه یک صفحه دستی خارج از CFOREX وجود دارد؛ برای محافظت از آن عملیات متوقف شد.',
						'unmanaged-page-slug-conflict' => 'یک صفحه دستی با نشانی ترجمه موردنیاز تداخل دارد.',
						'backup-save-failed' => 'ذخیره پشتیبان پیش از حذف ناموفق بود؛ هیچ صفحه‌ای حذف نشد.',
						'delete-failed' => 'حذف کامل ترجمه‌های قبلی انجام نشد؛ پشتیبان داخلی محفوظ است. شناسه‌های ناموفق را بررسی کن.',
						'rebuild-create-failed' => 'صفحات قدیمی حذف شدند اما ساخت صفحات جدید کامل نشد؛ پشتیبان داخلی محفوظ است.',
				);
					$messages[ $notice ] .= ' علت: ' . ( isset( $reason_labels[ $stats['reason'] ] ) ? $reason_labels[ $stats['reason'] ] : sanitize_text_field( $stats['reason'] ) );
				}
			}
		}
		if ( 'languages-created' === $notice ) {
			$stats = get_transient( 'cforex_languages_setup_stats' );
			if ( is_array( $stats ) ) {
				$messages[ $notice ] .= ' تعداد زبان‌های جدید: ' . absint( $stats['added'] ) . '.';
				if ( ! empty( $stats['failed'] ) ) {
					$messages[ $notice ] .= ' تعداد موارد ناموفق: ' . absint( $stats['failed'] ) . '.';
				}
				delete_transient( 'cforex_languages_setup_stats' );
			}
		}
		$icon = 'warning' === $notice_type ? 'dashicons-warning' : 'dashicons-yes-alt';
		echo '<div class="cforex-notice cforex-notice--' . esc_attr( $notice_type ) . '"><span class="dashicons ' . esc_attr( $icon ) . '"></span>' . esc_html( $messages[ $notice ] ) . '</div>';
	}

	private function status_card( $label, $value, $ready, $description ) {
		?>
		<div class="cforex-status-card">
			<div class="cforex-status-card__top"><span><?php echo esc_html( $label ); ?></span><i class="<?php echo $ready ? 'is-ready' : 'is-pending'; ?>"></i></div>
			<strong><?php echo esc_html( $value ); ?></strong>
			<small><?php echo esc_html( $description ); ?></small>
		</div>
		<?php
	}

	private function section_heading( $eyebrow, $title, $description = '' ) {
		?>
		<div class="cforex-panel-heading">
			<div><span class="cforex-panel-eyebrow"><?php echo esc_html( $eyebrow ); ?></span><h2><?php echo esc_html( $title ); ?></h2>
			<?php if ( $description ) : ?><p><?php echo esc_html( $description ); ?></p><?php endif; ?></div>
		</div>
		<?php
	}

	private function tabs( $active ) {
		$tabs = array(
			'overview' => 'نمای کلی',
			'content'  => 'صفحه‌های سایت',
			'hero'     => 'نمای هرو',
			'languages'=> 'زبان‌ها',
			'business' => 'اطلاعات کسب‌وکار',
			'payments' => 'فروش و پرداخت',
			'setup'    => 'راهنمای راه‌اندازی',
		);
		echo '<nav class="cforex-admin-tabs" aria-label="بخش‌های مدیریت CFOREX">';
		foreach ( $tabs as $slug => $label ) {
			$url = add_query_arg( array( 'page' => 'cforex-core', 'tab' => $slug ), admin_url( 'admin.php' ) );
			echo '<a class="' . ( $active === $slug ? 'is-active' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
	}

	private function install_plugin_url( $search ) {
		return add_query_arg(
			array(
				'tab'  => 'search',
				'type' => 'term',
				's'    => $search,
			),
			admin_url( 'plugin-install.php' )
		);
	}

	private function render_overview( $settings, $pages ) {
		$edd = function_exists( 'edd_get_currency' );
		$polylang = function_exists( 'pll_the_languages' );
		$theme = 'cforex' === get_stylesheet();
		$site_page_count = count( array_filter( $pages, static function( $page ) { return ! empty( $page['exists'] ); } ) );
		$business_ready = ! empty( $settings['legal_name'] ) && ! empty( $settings['registered_address'] ) && ! empty( $settings['business_country'] ) && ! empty( $settings['support_email'] );
		$gateway_reason = cforex_core_gateway_readiness();
		$gateway_active = ! empty( $settings['payment_enabled'] ) && '' === $gateway_reason;
		$gateway_label = $gateway_active ? 'پیش‌نیازهای فنی تکمیل شده' : ( '' === $gateway_reason ? 'غیرفعال تا فعال‌سازی دستی' : $gateway_reason );
		?>
		<section class="cforex-status-grid">
			<?php $this->status_card( 'قالب وب‌سایت', 'CFOREX Block Theme', $theme, $theme ? 'قالب اختصاصی فعال است' : 'قالب اختصاصی فعال نیست' ); ?>
			<?php $this->status_card( 'فروشگاه دیجیتال', 'Easy Digital Downloads', $edd, $edd ? 'افزونه فروشگاه فعال است' : 'برای فروش و تحویل دیجیتال نصب شود' ); ?>
			<?php $this->status_card( 'چندزبانه‌سازی سایت', 'Polylang', $polylang, $polylang ? 'مدیریت زبان‌ها فعال است' : 'برای زبان‌های سایت نصب شود' ); ?>
			<?php $this->status_card( 'صفحه‌های اصلی', $site_page_count . ' / 11', $site_page_count >= 8, 'صفحه‌های مدیریتی و محتوایی ثبت‌شده' ); ?>
			<?php $this->status_card( 'اطلاعات حقوقی', $business_ready ? 'اطلاعات ثبت شده' : 'تکمیل نشده', $business_ready, 'برای انتشار اسناد حقوقی لازم است' ); ?>
			<?php $this->status_card( 'پرداخت USDT', $gateway_active ? 'فعال' : 'غیرفعال', $gateway_active, $gateway_label ); ?>
		</section>

		<div class="cforex-admin-columns">
			<section class="cforex-admin-panel">
				<?php $this->section_heading( 'شروع کار', 'راه‌اندازی ساختار CFOREX', 'صفحه‌ها، زبان‌ها و اطلاعات فروشگاه را از همین مرکز مدیریت کن.' ); ?>
				<ol class="cforex-admin-steps">
					<li class="<?php echo $site_page_count >= 8 ? 'is-done' : ''; ?>"><span>۱</span><div><b>ایجاد صفحه‌های اصلی سایت</b><small>صفحه‌های خانه و محصول، درباره ما، راهنما، پرسش‌های متداول، تماس و اسناد حقوقی.</small></div></li>
					<li class="<?php echo $edd ? 'is-done' : ''; ?>"><span>۲</span><div><b>فعال‌سازی Easy Digital Downloads</b><small>مدیریت محصول دیجیتال، سفارش‌ها، رسیدها و لینک دانلود امن.</small></div></li>
					<li class="<?php echo $polylang ? 'is-done' : ''; ?>"><span>۳</span><div><b>راه‌اندازی زبان‌های بین‌المللی</b><small>فارسی، انگلیسی، آلمانی و زبان‌های پرکاربرد بازارهای جهانی؛ زبان پیشخوان مستقل می‌ماند.</small></div></li>
					<li class="<?php echo $business_ready ? 'is-done' : ''; ?>"><span>۴</span><div><b>ثبت هویت و اطلاعات تماس کسب‌وکار</b><small>برای تکمیل صفحات حقوقی و مسیر پشتیبانی مشتریان.</small></div></li>
				</ol>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-admin-action-form">
					<input type="hidden" name="action" value="cforex_create_pages">
					<?php wp_nonce_field( 'cforex_create_pages' ); ?>
					<button type="submit" class="button button-primary">ایجاد یا تکمیل صفحه‌های سایت</button>
					<span>محتوای صفحات موجود بازنویسی یا حذف نمی‌شود.</span>
				</form>
			</section>
			<aside class="cforex-admin-side">
				<section class="cforex-admin-panel">
					<?php $this->section_heading( 'ویرایش وب‌سایت', 'مدیریت ظاهر و محتوا' ); ?>
					<div class="cforex-quick-links">
						<a href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>"><span class="dashicons dashicons-art"></span><span><b>ویرایشگر کامل سایت</b><small>هدر، فوتر، قالب‌ها، رنگ و تایپوگرافی</small></span><i>←</i></a>
						<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>"><span class="dashicons dashicons-admin-page"></span><span><b>مدیریت تمام صفحه‌ها</b><small>ویرایش متن، تصویر و ترتیب بخش‌ها</small></span><i>←</i></a>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span><span><b>مشاهده وب‌سایت</b><small>بازکردن نسخه عمومی سایت</small></span><i>↗</i></a>
					</div>
				</section>
				<section class="cforex-admin-panel">
					<?php $this->section_heading( 'ایمنی فروش', 'وضعیت پرداخت' ); ?>
					<div class="cforex-warning"><b>پرداخت واقعی فعلاً فعال نیست.</b><br><?php echo esc_html( $gateway_reason ); ?><br>تا زمان استقرار روی HTTPS عمومی و آزمایش هر سه شبکه، پرداخت را غیرفعال نگه دار.</div>
				</section>
			</aside>
		</div>
		<?php
	}

	private function render_content( $pages ) {
		$labels = array(
			'home'            => 'صفحه اصلی',
			'product'         => 'بسته CFOREX / محصول',
			'about'           => 'درباره CFOREX',
			'installation'    => 'راهنمای نصب',
			'faq'             => 'سؤالات متداول',
			'contact'         => 'تماس و پشتیبانی',
			'privacy-policy'  => 'حریم خصوصی',
			'terms'           => 'شرایط و ضوابط',
			'refund-policy'   => 'بازپرداخت و انصراف',
			'risk-disclosure' => 'بیانیه ریسک',
			'imprint'         => 'اطلاعات حقوقی / Impressum',
		);
		?>
		<section class="cforex-admin-panel">
			<?php $this->section_heading( 'محتوای وب‌سایت', 'مدیریت صفحه‌ها', 'محتوای صفحات با بلوک‌های استاندارد وردپرس ساخته می‌شود و از Pages قابل ویرایش است.' ); ?>
			<div class="cforex-admin-action-form">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="cforex_create_pages">
					<?php wp_nonce_field( 'cforex_create_pages' ); ?>
					<button type="submit" class="button button-primary">بررسی و ایجاد صفحات ترجمه‌شده</button>
				</form>
				<span>برای ساخت اولیه یا تکمیل صفحه‌های مدیریت‌شده؛ این گزینه صفحه‌های موجود را حذف نمی‌کند.</span>
			</div>
			<div class="cforex-admin-action-form">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('تمام صفحات ترجمه‌شده‌ای که توسط CFOREX مدیریت می‌شوند حذف و از نو ساخته خواهند شد. صفحات انگلیسی حفظ می‌شوند. نسخه پشتیبان قبل از حذف ذخیره می‌شود. ادامه می‌دهید؟');">
					<input type="hidden" name="action" value="cforex_rebuild_translations">
					<?php wp_nonce_field( 'cforex_rebuild_translations' ); ?>
					<button type="submit" class="button button-secondary">حذف و بازسازی تمام صفحات ترجمه‌شده</button>
				</form>
				<span>فقط صفحات غیرانگلیسیِ مدیریت‌شده توسط CFOREX حذف می‌شوند. صفحات انگلیسی دست‌نخورده می‌مانند؛ پشتیبان کامل صفحات قبلی در دیتابیس نگهداری می‌شود و ترجمه‌های تازه با API رسمی Polylang به نسخه انگلیسی متصل می‌شوند.</span>
			</div>
			<div class="cforex-page-table-wrap">
				<table class="cforex-page-table">
					<thead><tr><th>صفحه</th><th>وضعیت</th><th>ویرایش</th><th>نمایش</th></tr></thead>
					<tbody>
					<?php foreach ( $labels as $key => $label ) : $page = isset( $pages[ $key ] ) ? $pages[ $key ] : array(); ?>
						<tr>
							<td><strong><?php echo esc_html( $label ); ?></strong></td>
							<td><?php if ( ! empty( $page['exists'] ) ) : ?><span class="cforex-state cforex-state--<?php echo esc_attr( $page['status'] ); ?>"><?php echo 'publish' === $page['status'] ? 'منتشر شده' : ( 'draft' === $page['status'] ? 'پیش‌نویس' : esc_html( $page['status'] ) ); ?></span><?php else : ?><span class="cforex-state cforex-state--missing">ایجاد نشده</span><?php endif; ?></td>
							<td><?php if ( ! empty( $page['url'] ) ) : ?><a href="<?php echo esc_url( $page['url'] ); ?>">ویرایش صفحه</a><?php else : ?>—<?php endif; ?></td>
							<td><?php if ( ! empty( $page['exists'] ) && 'publish' === $page['status'] ) : ?><a href="<?php echo esc_url( get_permalink( $page['id'] ) ); ?>" target="_blank" rel="noopener">مشاهده</a><?php else : ?>—<?php endif; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="cforex-notice cforex-notice--warning"><b>صفحه‌های حقوقی و تماس:</b> حریم خصوصی، شرایط استفاده، بازپرداخت و اطلاعات حقوقی تا تکمیل مشخصات واقعی کسب‌وکار در وضعیت پیش‌نویس می‌مانند. متن آن‌ها را در ویرایشگر بازبینی کن و پس از تکمیل منتشر کن.</div>
		</section>
		<?php
	}

	/** The complete, ordered 21-language storefront set supported by CFOREX. */
	private static function recommended_languages() {
		return array(
			array( 'name' => 'فارسی', 'slug' => 'fa', 'locale' => 'fa_IR', 'is_rtl' => true, 'flag_code' => 'ir', 'term_group' => 0, 'no_default_cat' => true ),
			array( 'name' => 'English', 'slug' => 'en', 'locale' => 'en_US', 'is_rtl' => false, 'flag_code' => 'us', 'term_group' => 1, 'no_default_cat' => true ),
			array( 'name' => 'Deutsch', 'slug' => 'de', 'locale' => 'de_DE', 'is_rtl' => false, 'flag_code' => 'de', 'term_group' => 2, 'no_default_cat' => true ),
			array( 'name' => 'Español', 'slug' => 'es', 'locale' => 'es_ES', 'is_rtl' => false, 'flag_code' => 'es', 'term_group' => 3, 'no_default_cat' => true ),
			array( 'name' => 'Français', 'slug' => 'fr', 'locale' => 'fr_FR', 'is_rtl' => false, 'flag_code' => 'fr', 'term_group' => 4, 'no_default_cat' => true ),
			array( 'name' => 'Português (Brasil)', 'slug' => 'pt', 'locale' => 'pt_BR', 'is_rtl' => false, 'flag_code' => 'br', 'term_group' => 5, 'no_default_cat' => true ),
			array( 'name' => 'العربية', 'slug' => 'ar', 'locale' => 'ar', 'is_rtl' => true, 'flag_code' => 'sa', 'term_group' => 6, 'no_default_cat' => true ),
			array( 'name' => 'Русский', 'slug' => 'ru', 'locale' => 'ru_RU', 'is_rtl' => false, 'flag_code' => 'ru', 'term_group' => 7, 'no_default_cat' => true ),
			array( 'name' => '简体中文', 'slug' => 'zh', 'locale' => 'zh_CN', 'is_rtl' => false, 'flag_code' => 'cn', 'term_group' => 8, 'no_default_cat' => true ),
			array( 'name' => '日本語', 'slug' => 'ja', 'locale' => 'ja', 'is_rtl' => false, 'flag_code' => 'jp', 'term_group' => 9, 'no_default_cat' => true ),
			array( 'name' => 'Türkçe', 'slug' => 'tr', 'locale' => 'tr_TR', 'is_rtl' => false, 'flag_code' => 'tr', 'term_group' => 10, 'no_default_cat' => true ),
			array( 'name' => 'Italiano', 'slug' => 'it', 'locale' => 'it_IT', 'is_rtl' => false, 'flag_code' => 'it', 'term_group' => 11, 'no_default_cat' => true ),
			array( 'name' => 'हिन्दी', 'slug' => 'hi', 'locale' => 'hi_IN', 'is_rtl' => false, 'flag_code' => 'in', 'term_group' => 12, 'no_default_cat' => true ),
			array( 'name' => 'Bahasa Indonesia', 'slug' => 'id', 'locale' => 'id_ID', 'is_rtl' => false, 'flag_code' => 'id', 'term_group' => 13, 'no_default_cat' => true ),
			array( 'name' => 'Nederlands', 'slug' => 'nl', 'locale' => 'nl_NL', 'is_rtl' => false, 'flag_code' => 'nl', 'term_group' => 14, 'no_default_cat' => true ),
			array( 'name' => 'Polski', 'slug' => 'pl', 'locale' => 'pl_PL', 'is_rtl' => false, 'flag_code' => 'pl', 'term_group' => 15, 'no_default_cat' => true ),
			array( 'name' => '한국어', 'slug' => 'ko', 'locale' => 'ko_KR', 'is_rtl' => false, 'flag_code' => 'kr', 'term_group' => 16, 'no_default_cat' => true ),
			array( 'name' => 'Tiếng Việt', 'slug' => 'vi', 'locale' => 'vi', 'is_rtl' => false, 'flag_code' => 'vn', 'term_group' => 17, 'no_default_cat' => true ),
			array( 'name' => 'ไทย', 'slug' => 'th', 'locale' => 'th', 'is_rtl' => false, 'flag_code' => 'th', 'term_group' => 18, 'no_default_cat' => true ),
			array( 'name' => 'Bahasa Melayu', 'slug' => 'ms', 'locale' => 'ms_MY', 'is_rtl' => false, 'flag_code' => 'my', 'term_group' => 19, 'no_default_cat' => true ),
			array( 'name' => 'Українська', 'slug' => 'uk', 'locale' => 'uk', 'is_rtl' => false, 'flag_code' => 'ua', 'term_group' => 20, 'no_default_cat' => true ),
		);
	}

	private function render_languages() {
		$active = function_exists( 'pll_languages_list' );
		$languages = $active ? pll_languages_list( array( 'fields' => 'slug' ) ) : array();
		$recommended_names = array();
		foreach ( self::recommended_languages() as $recommended_language ) {
			$recommended_names[ $recommended_language['slug'] ] = $recommended_language['name'];
		}
		?>
		<div class="cforex-admin-columns">
			<section class="cforex-admin-panel">
				<?php $this->section_heading( 'چندزبانه‌سازی بین‌المللی', 'زبان‌های وب‌سایت', 'زبان پیشخوان مدیر مستقل است؛ زبان عمومی سایت با انتخاب کاربر و موقعیت تقریبی کشور تنظیم می‌شود.' ); ?>
				<?php if ( $active ) : ?>
					<div class="cforex-language-pills"><?php foreach ( (array) $languages as $language ) : ?><span><?php echo esc_html( strtoupper( $language ) ); ?></span><?php endforeach; ?></div>
					<div class="cforex-notice cforex-notice--success">Polylang مرجع اصلی زبان‌های سایت است. فهرست بالا مستقیماً از Polylang خوانده می‌شود؛ ترتیب، نام، locale، جهت نوشتار و URL ترجمه‌ها نیز از همان افزونه گرفته می‌شود. دکمه زیر فقط مجموعه زبان‌های پیشنهادی CFOREX را در Polylang ثبت می‌کند و سپس صفحات ترجمه‌شده را با API رسمی Polylang به یکدیگر متصل می‌کند.</div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-admin-action-form">
						<input type="hidden" name="action" value="cforex_setup_recommended_languages">
						<?php wp_nonce_field( 'cforex_setup_recommended_languages' ); ?>
						<button type="submit" class="button button-primary">افزودن زبان‌های پیشنهادی به Polylang و ساخت صفحات ترجمه‌شده</button>
						<span>زبان‌ها پس از ثبت در Polylang از تنظیمات همان افزونه مدیریت می‌شوند. صفحه‌های موجود بازنویسی نمی‌شوند؛ صفحات تماس و اسناد حقوقی تا تکمیل اطلاعات واقعی پیش‌نویس می‌مانند.</span>
					</form>
				<?php else : ?>
					<div class="cforex-warning">Polylang هنوز نصب یا فعال نیست. ابتدا آن را نصب کن؛ سپس دکمه راه‌اندازی زبان‌ها را از همین بخش اجرا کن.</div>
					<a class="button button-primary" href="<?php echo esc_url( $this->install_plugin_url( 'polylang' ) ); ?>">نصب Polylang از مخزن وردپرس</a>
				<?php endif; ?>
				<h3>مجموعه زبان‌های پیشنهادی CFOREX</h3>
				<div class="cforex-language-list">
					<?php foreach ( $recommended_names as $slug => $name ) : ?>
						<div><b><?php echo esc_html( $name ); ?></b><span><?php echo esc_html( strtoupper( $slug ) ); ?><?php echo $active && in_array( $slug, (array) $languages, true ) ? ' · فعال' : ' · در انتظار افزودن'; ?></span></div>
					<?php endforeach; ?>
				</div>
			</section>
			<aside class="cforex-admin-panel">
				<?php $this->section_heading( 'تشخیص کشور و زبان', 'تنظیم تشخیص IP' ); ?>
				<p>در بازدید اول، کشور از سرآیند <code>CF-IPCountry</code> کلادفلر یا پایگاه محلی GeoIP Detection خوانده می‌شود. هیچ IP به سرویس ناشناس بیرونی ارسال نمی‌شود.</p>
				<div class="cforex-warning"><b>برای فعال‌شدن تشخیص بر پایه IP:</b><br>اگر از Cloudflare استفاده می‌کنی، در داشبورد آن بخش Rules / Transform Rules / Managed Transforms گزینه «Add visitor location headers» را فعال کن. سپس کش صفحه اصلی را طوری تنظیم کن که پاسخ تغییرمسیر بر اساس کشور بین بازدیدکنندگان مشترک نشود.</div>
				<p>در میزبانی بدون Cloudflare می‌توانی افزونه رایگان GeoIP Detection را با پایگاه محلی MaxMind GeoLite2 پیکربندی کنی؛ CFOREX به‌صورت خودکار API آن را تشخیص می‌دهد.</p>
				<div class="cforex-notice cforex-notice--success">انتخاب دستی زبان همیشه اولویت دارد و Polylang آن را در کوکی خودش نگه می‌دارد. کاربر با انتخاب زبان، دیگر بر اساس IP جابه‌جا نمی‌شود.</div>
				<div class="cforex-warning">روی XAMPP و localhost موقعیت IP عمومی بازدیدکننده مشخص نیست؛ تشخیص واقعی را پس از استقرار روی دامنه آزمایش کن.</div>
				<hr>
				<?php $this->section_heading( 'حریم مدیریت', 'زبان پیشخوان' ); ?>
				<p>فونت خوانای پیشخوان از قالب بارگذاری می‌شود. زبان پنل نیز برای هر حساب از مسیر «کاربران ← شناسنامه» قابل انتخاب است؛ انتخاب فارسی را می‌توانی مستقل از زبان سایت نگه داری.</p>
			</aside>
		</div>
		<?php
	}

	private function render_hero( $settings ) {
		$mode = isset( $settings['hero_visual_mode'] ) ? sanitize_key( $settings['hero_visual_mode'] ) : 'image';
		$mode = in_array( $mode, array( 'image', 'chart' ), true ) ? $mode : 'image';
		$image_id = isset( $settings['hero_visual_image_id'] ) ? absint( $settings['hero_visual_image_id'] ) : 0;
		$default_asset = get_theme_file_path( 'assets/images/hero-smart-patterns.webp.b64' );
		$default_encoded = is_readable( $default_asset ) ? trim( (string) file_get_contents( $default_asset ) ) : '';
		$default_image = $default_encoded && preg_match( '/^[A-Za-z0-9+\/=]+$/', $default_encoded ) ? 'data:image/webp;base64,' . $default_encoded : '';
		$image_preview = $image_id && wp_attachment_is_image( $image_id ) ? wp_get_attachment_image_url( $image_id, 'large' ) : '';
		$image_preview = $image_preview ? $image_preview : $default_image;
		?>
		<section class="cforex-admin-panel cforex-hero-settings">
			<?php $this->section_heading( 'طراحی صفحه اصلی', 'انتخاب نمای بخش Hero', 'نمایی را که در سمت راست عنوان اصلی سایت دیده می‌شود انتخاب کن. هر زمان بخواهی می‌توانی بین چارت متحرک و اسکرین‌شات محصول جابه‌جا شوی.' ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-settings-form">
				<input type="hidden" name="action" value="cforex_save_hero">
				<?php wp_nonce_field( 'cforex_save_hero' ); ?>
				<div class="cforex-hero-choice-grid">
					<label class="cforex-hero-choice">
						<input type="radio" name="hero_visual_mode" value="image" <?php checked( $mode, 'image' ); ?>>
						<span class="cforex-hero-choice__body"><strong>اسکرین‌شات محصول</strong><small>تصویر محیط ابزار با قاب مدرن، درخشش ظریف و افکت حرکتی هماهنگ با سایت.</small></span>
					</label>
					<label class="cforex-hero-choice">
						<input type="radio" name="hero_visual_mode" value="chart" <?php checked( $mode, 'chart' ); ?>>
						<span class="cforex-hero-choice__body"><strong>چارت متحرک نمایشی</strong><small>نمودار کندلی متحرک فعلی با نواحی و نشانه‌های تحلیلی؛ داده‌ها شبیه‌سازی‌شده‌اند.</small></span>
					</label>
				</div>
				<div class="cforex-hero-image-picker">
					<div class="cforex-hero-image-picker__preview">
						<?php if ( $image_preview ) : ?><img id="cforex-hero-image-preview" src="<?php echo esc_attr( $image_preview ); ?>" data-cforex-default-src="<?php echo esc_attr( $default_image ); ?>" alt="پیش‌نمایش تصویر بخش هرو"><?php else : ?><div class="cforex-hero-image-picker__empty">پس از افزودن تصویر پیش‌فرض یا انتخاب تصویر از کتابخانه رسانه، پیش‌نمایش اینجا نمایش داده می‌شود.</div><?php endif; ?>
					</div>
					<input type="hidden" id="cforex-hero-image-id" name="hero_visual_image_id" value="<?php echo esc_attr( $image_id ); ?>">
					<div class="cforex-hero-image-picker__actions">
						<button type="button" class="button button-primary" data-cforex-select-hero-image>انتخاب یا بارگذاری تصویر</button>
						<button type="button" class="button" data-cforex-reset-hero-image>بازگشت به تصویر پیش‌فرض</button>
					</div>
					<p class="description">تصویر را از کتابخانه رسانه وردپرس انتخاب کن یا همان‌جا تصویر جدید بارگذاری کن. تصویر فعلی فقط برای حالت «اسکرین‌شات محصول» استفاده می‌شود.</p>
				</div>
				<div class="cforex-form-footer"><button type="submit" class="button button-primary">ذخیره تنظیمات نمای هرو</button><span>تغییرات پس از ذخیره در صفحه اصلی اعمال می‌شود.</span></div>
			</form>
		</section>
		<?php
	}

	private function render_business( $settings ) {
		?>
		<section class="cforex-admin-panel">
			<?php $this->section_heading( 'هویت فروشگاه', 'اطلاعات کسب‌وکار و پشتیبانی', 'این اطلاعات در صفحات تماس و اسناد حقوقی استفاده می‌شوند. فقط اطلاعات واقعی و قابل استناد را ثبت کن.' ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-settings-form">
				<input type="hidden" name="action" value="cforex_save_business">
				<?php wp_nonce_field( 'cforex_save_business' ); ?>
				<div class="cforex-form-grid">
					<div class="cforex-field"><label for="cf-business-name">نام تجاری</label><input id="cf-business-name" name="business_name" type="text" value="<?php echo esc_attr( $settings['business_name'] ); ?>" placeholder="CFOREX"></div>
					<div class="cforex-field"><label for="cf-legal-name">نام حقوقی فروشنده / صاحب کسب‌وکار</label><input id="cf-legal-name" name="legal_name" type="text" value="<?php echo esc_attr( $settings['legal_name'] ); ?>" placeholder="نام واقعی شخص یا شرکت"></div>
					<div class="cforex-field"><label for="cf-support-email">ایمیل رسمی پشتیبانی</label><input id="cf-support-email" name="support_email" type="email" value="<?php echo esc_attr( $settings['support_email'] ); ?>" placeholder="support@example.com" autocomplete="email"></div>
					<div class="cforex-field"><label for="cf-youtube-url">نشانی کانال YouTube</label><input id="cf-youtube-url" name="youtube_url" type="url" value="<?php echo esc_attr( $settings['youtube_url'] ); ?>" placeholder="https://www.youtube.com/@YourChannel"><small>تا زمان ثبت کانال رسمی، آیکن به جست‌وجوی CFOREX در YouTube می‌رود.</small></div>
					<div class="cforex-field"><label for="cf-business-country">کشور محل ثبت / فعالیت</label><input id="cf-business-country" name="business_country" type="text" value="<?php echo esc_attr( $settings['business_country'] ); ?>" placeholder="کشور واقعی ثبت کسب‌وکار"></div>
					<div class="cforex-field cforex-field--full"><label for="cf-address">نشانی ثبت‌شده کسب‌وکار</label><textarea id="cf-address" name="registered_address" rows="3" placeholder="نشانی کامل پستی"><?php echo esc_textarea( $settings['registered_address'] ); ?></textarea></div>
					<div class="cforex-field"><label for="cf-reg-number">شماره ثبت (در صورت وجود / الزام)</label><input id="cf-reg-number" name="registration_number" type="text" value="<?php echo esc_attr( $settings['registration_number'] ); ?>"></div>
					<div class="cforex-field"><label for="cf-vat-number">شماره مالیاتی / VAT ID</label><input id="cf-vat-number" name="vat_number" type="text" value="<?php echo esc_attr( $settings['vat_number'] ); ?>"></div>
				</div>
				<div class="cforex-form-footer"><button type="submit" class="button button-primary">ذخیره اطلاعات کسب‌وکار</button><span>ایمیل پشتیبانی در صفحه تماس استفاده می‌شود.</span></div>
			</form>
		</section>
		<?php
	}

	private function render_payments( $settings ) {
		$edd = function_exists( 'edd_get_currency' );
		$ready_reason = cforex_core_gateway_readiness();
		$gateway_ready = '' === $ready_reason;
		$ipn_url = rest_url( CFOREX_NowPayments_Gateway::REST_NAMESPACE . '/nowpayments/ipn' );
		$bundle_id = isset( $settings['download_id'] ) ? absint( $settings['download_id'] ) : 0;
		$price_ready = $bundle_id && function_exists( 'cforex_core_bundle_price_is_ready' ) && cforex_core_bundle_price_is_ready( $bundle_id );
		$file_ready = $bundle_id && function_exists( 'cforex_core_bundle_file_is_ready' ) && cforex_core_bundle_file_is_ready( $bundle_id );
		$product_published = $bundle_id && 'publish' === get_post_status( $bundle_id ) && 'download' === get_post_type( $bundle_id );
		?>
		<?php if ( ! $edd ) : ?>
			<section class="cforex-admin-panel">
				<div class="cforex-warning">برای مدیریت محصول، قیمت ثابت، Checkout و تحویل فایل ابتدا Easy Digital Downloads را نصب و فعال کن.</div>
				<a class="button button-primary" href="<?php echo esc_url( $this->install_plugin_url( 'easy digital downloads' ) ); ?>">نصب Easy Digital Downloads</a>
			</section>
		<?php elseif ( ! $bundle_id || 'download' !== get_post_type( $bundle_id ) ) : ?>
			<section class="cforex-admin-panel">
				<?php $this->section_heading( 'آماده‌سازی محصول', 'ایجاد پیش‌نویس CFOREX Atlas', 'برای جلوگیری از انتشار ناخواسته، محصول ابتدا به‌صورت پیش‌نویس و بدون قیمت و فایل ساخته می‌شود.' ); ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-admin-action-form">
					<input type="hidden" name="action" value="cforex_create_bundle_product">
					<?php wp_nonce_field( 'cforex_create_bundle_product' ); ?>
					<button type="submit" class="button button-primary">ایجاد پیش‌نویس محصول در EDD</button>
					<span>این کار محصول را عمومی نمی‌کند و خریدی فعال نمی‌شود. قیمت و فایل فقط بعد از نهایی‌شدن بسته اضافه خواهند شد.</span>
				</form>
			</section>
		<?php endif; ?>
		<section class="cforex-admin-panel">
			<?php $this->section_heading( 'مدل نهایی فروش', 'یک پرداخت؛ دسترسی دائمی', 'CFOREX Atlas یک محصول واحد با قیمت ثابت و یک فایل نهایی است؛ اشتراک، تمدید، گزینه قیمت یا محدودیت زمانی ندارد.' ); ?>
			<div class="cforex-notice <?php echo $price_ready && $file_ready && $product_published ? 'cforex-notice--success' : 'cforex-notice--warning'; ?>">
				<b>وضعیت محصول:</b>
				<?php echo esc_html( sprintf( 'انتشار محصول: %1$s · قیمت ثابت مثبت: %2$s · یک فایل ZIP نهایی: %3$s', $product_published ? 'منتشرشده' : 'پیش‌نویس یا تنظیم‌نشده', $price_ready ? 'آماده' : 'ثبت نشده', $file_ready ? 'آماده' : 'متصل نشده' ) ); ?>
				<small>قیمت ثابت، عنوان، توضیحات، ZIP و وضعیت انتشار را از فرم یکپارچه CFOREX در همین صفحه ویرایش کن. مدل قیمت‌گذاری متغیر برای این محصول غیرفعال است.</small>
			</div>
		</section>
		<?php CFOREX_Product_Admin::render( $settings ); ?>
		<div class="cforex-admin-columns">
			<section class="cforex-admin-panel">
				<?php $this->section_heading( 'پیکربندی پرداخت', 'پرداخت USDT', 'درگاه فقط سه شبکه تتر را می‌پذیرد و تا زمان تکمیل همه پیش‌نیازها غیرفعال می‌ماند.' ); ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-settings-form">
					<input type="hidden" name="action" value="cforex_save_payments">
					<?php wp_nonce_field( 'cforex_save_payments' ); ?>
					<div class="cforex-field"><label for="cf-download-id">شناسه محصول واحد در EDD</label><input id="cf-download-id" name="download_id" type="number" min="1" step="1" value="<?php echo esc_attr( $settings['download_id'] ); ?>" placeholder="شناسه Download پس از آماده‌سازی"><small>همان محصولی که هر چهار ابزار CFOREX Atlas را در یک ZIP تحویل می‌دهد.</small></div>
					<div class="cforex-field"><label for="cf-api-key">NOWPayments API Key</label><input id="cf-api-key" name="nowpayments_api_key" type="password" autocomplete="new-password" value="" placeholder="<?php echo esc_attr( empty( $settings['nowpayments_api_key'] ) ? 'کلید API را وارد کنید' : 'کلید فعلی ذخیره شده است؛ برای جایگزینی مقدار جدید وارد کنید' ); ?>"><small>مقدار ذخیره‌شده هیچ‌گاه در فرم نمایش داده نمی‌شود. این کلید را در Git یا پیام عمومی قرار ندهید.</small></div>
					<div class="cforex-field"><label for="cf-ipn-secret">NOWPayments IPN Secret</label><input id="cf-ipn-secret" name="ipn_secret" type="password" autocomplete="new-password" value="" placeholder="<?php echo esc_attr( empty( $settings['ipn_secret'] ) ? 'کلید محرمانه IPN را وارد کنید' : 'کلید فعلی ذخیره شده است؛ برای جایگزینی مقدار جدید وارد کنید' ); ?>"><small>برای بررسی امضای HMAC اعلان‌های پرداخت استفاده می‌شود.</small></div>
					<div class="cforex-form-footer">
						<?php if ( $gateway_ready ) : ?>
							<label class="cforex-switch-row"><input type="checkbox" name="payment_enabled" value="1" <?php checked( ! empty( $settings['payment_enabled'] ) ); ?>><span class="cforex-switch"></span><span><b>فعال‌سازی درگاه‌های پرداخت</b><small>پیش از روشن‌کردن، پرداخت آزمایشی هر سه شبکه را انجام بده.</small></span></label>
						<?php else : ?>
							<div class="cforex-warning"><b>درگاه هنوز آماده فعال‌سازی نیست.</b><br><?php echo esc_html( $ready_reason ); ?></div>
							<input type="hidden" name="payment_enabled" value="0">
						<?php endif; ?>
						<button type="submit" class="button button-primary">ذخیره تنظیمات پرداخت</button>
					</div>
				</form>
			</section>
			<aside class="cforex-admin-side">
				<section class="cforex-admin-panel">
					<?php $this->section_heading( 'شبکه‌های مجاز', 'فقط این سه شبکه' ); ?>
					<ul class="cforex-network-checks"><li><span>TRON</span><b>USDT · TRC20</b></li><li><span>ETHEREUM</span><b>USDT · ERC20</b></li><li><span>BNB SMART CHAIN</span><b>USDT · BEP20</b></li></ul>
				</section>
				<section class="cforex-admin-panel">
					<?php $this->section_heading( 'اعلان پرداخت', 'نشانی IPN' ); ?>
					<p class="cforex-side-copy">این نشانی در تنظیمات NOWPayments ثبت می‌شود. سرور ارائه‌دهنده باید از اینترنت به این آدرس دسترسی داشته باشد.</p>
					<div class="cforex-copy-field"><code><?php echo esc_html( $ipn_url ); ?></code><button type="button" data-cforex-copy="<?php echo esc_attr( $ipn_url ); ?>">کپی</button></div>
					<div class="cforex-warning">آدرس localhost در XAMPP برای دریافت IPN واقعی قابل استفاده نیست. هیچ پرداخت واقعی را روی محیط محلی فعال نکن.</div>
				</section>
			</aside>
		</div>
		<?php if ( class_exists( 'CFOREX_Checkout_Preview' ) ) : CFOREX_Checkout_Preview::render_admin_panel(); endif; ?>
		<?php
	}

	private function render_setup() {
		$edd = function_exists( 'edd_get_currency' );
		$polylang = function_exists( 'pll_the_languages' );
		?>
		<div class="cforex-admin-columns">
			<section class="cforex-admin-panel">
				<?php $this->section_heading( 'وابستگی‌های ضروری', 'افزونه‌های فروشگاه', 'قالب به‌تنهایی اجرا می‌شود؛ برای فروش فایل و مدیریت زبان‌ها فقط دو افزونه بیرونی لازم هستند.' ); ?>
				<div class="cforex-plugin-row"><div><b>Easy Digital Downloads</b><small>محصول دیجیتال، سبد خرید، Checkout، سفارش‌ها، رسید و تحویل فایل.</small></div><?php if ( $edd ) : ?><span class="cforex-state cforex-state--publish">فعال</span><?php else : ?><a class="button button-primary" href="<?php echo esc_url( $this->install_plugin_url( 'easy digital downloads' ) ); ?>">نصب افزونه</a><?php endif; ?></div>
				<div class="cforex-plugin-row"><div><b>Polylang</b><small>زبان‌های مستقل برای وب‌سایت و صفحه‌های ترجمه‌شده؛ زبان پیشخوان حساب کاربری جدا می‌ماند.</small></div><?php if ( $polylang ) : ?><span class="cforex-state cforex-state--publish">فعال</span><?php else : ?><a class="button button-primary" href="<?php echo esc_url( $this->install_plugin_url( 'polylang' ) ); ?>">نصب افزونه</a><?php endif; ?></div>
				<div class="cforex-plugin-row"><div><b>CFOREX Core</b><small>افزونه اختصاصی پروژه، داخل همین مخزن و پوشه wp-content/plugins قرار دارد.</small></div><span class="cforex-state cforex-state--publish">در حال اجرا</span></div>
				<div class="cforex-notice cforex-notice--warning">هیچ صفحه‌ساز، افزونه پرداخت رمزارزی جداگانه یا افزونه فروشگاهی دوم نصب نکن. درگاه NOWPayments به‌صورت اختصاصی در CFOREX Core پیاده‌سازی شده است.</div>
			</section>
			<aside class="cforex-admin-panel">
				<?php $this->section_heading( 'ویرایش کامل', 'راهنمای مدیریت قالب' ); ?>
				<ol class="cforex-admin-steps">
					<li><span>۱</span><div><b>محتوای صفحه‌ها</b><small>برگه‌ها ← همه برگه‌ها؛ متن، تصویر، دکمه و بخش‌ها را با ویرایشگر بلوکی تغییر بده.</small></div></li>
					<li><span>۲</span><div><b>هدر، فوتر و قالب‌ها</b><small>نمایش ← ویرایشگر؛ قالب‌ها و بخش‌های الگو را باز و ویرایش کن.</small></div></li>
					<li><span>۳</span><div><b>الگوهای آماده CFOREX</b><small>در ویرایشگر بلوکی، Inserter ← Patterns ← CFOREX Sections.</small></div></li>
					<li><span>۴</span><div><b>رنگ و تایپوگرافی</b><small>در Site Editor ← Styles، پالت، فونت‌ها، فاصله‌ها و ظاهر کلی را تنظیم کن.</small></div></li>
				</ol>
			</aside>
		</div>
		<?php
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = cforex_core_get_settings();
		$pages = CFOREX_Site_Setup::get_page_status();
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		$allowed_tabs = array( 'overview', 'content', 'hero', 'languages', 'business', 'payments', 'setup' );
		if ( ! in_array( $tab, $allowed_tabs, true ) ) {
			$tab = 'overview';
		}
		?>
		<div class="wrap cforex-admin-wrap" dir="rtl" lang="fa">
			<header class="cforex-admin-hero">
				<div class="cforex-admin-brand"><span class="cforex-admin-mark">✳</span><div><p class="cforex-admin-kicker">CFOREX CONTROL CENTER</p><h1>مرکز مدیریت CFOREX</h1><p>مدیریت محتوای سایت، زبان‌ها، اطلاعات کسب‌وکار و فروش بسته متاتریدر ۵</p></div></div>
				<div class="cforex-admin-version"><span class="cforex-live-dot"></span> نسخه <?php echo esc_html( CFOREX_CORE_VERSION ); ?></div>
			</header>
			<?php $this->notice(); ?>
			<?php $this->tabs( $tab ); ?>
			<?php
			switch ( $tab ) {
				case 'content':
					$this->render_content( $pages );
					break;
				case 'hero':
					$this->render_hero( $settings );
					break;
				case 'languages':
					$this->render_languages();
					break;
				case 'business':
					$this->render_business( $settings );
					break;
				case 'payments':
					$this->render_payments( $settings );
					break;
				case 'setup':
					$this->render_setup();
					break;
				case 'overview':
				default:
					$this->render_overview( $settings, $pages );
					break;
			}
			?>
			<footer class="cforex-admin-footer"><span>CFOREX CONTROL CENTER</span><span>مدیریت مستقل وب‌سایت و زبان پیشخوان · فروش نرم‌افزارهای MetaTrader 5</span></footer>
		</div>
		<?php
	}
}

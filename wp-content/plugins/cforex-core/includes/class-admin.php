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
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_cforex_save_business', array( $this, 'save_business' ) );
		add_action( 'admin_post_cforex_save_payments', array( $this, 'save_payments' ) );
		add_action( 'admin_post_cforex_create_pages', array( $this, 'create_pages' ) );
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
		wp_enqueue_style( 'cforex-core-admin', CFOREX_CORE_URL . 'assets/css/admin.css', array(), CFOREX_CORE_VERSION );
		wp_enqueue_script( 'cforex-core-admin', CFOREX_CORE_URL . 'assets/js/admin.js', array(), CFOREX_CORE_VERSION, true );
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
		$this->redirect( 'content', 'pages-created' );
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
		$settings['registered_address']  = isset( $_POST['registered_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['registered_address'] ) ) : '';
		$settings['business_country']    = isset( $_POST['business_country'] ) ? sanitize_text_field( wp_unslash( $_POST['business_country'] ) ) : '';
		$settings['registration_number'] = isset( $_POST['registration_number'] ) ? sanitize_text_field( wp_unslash( $_POST['registration_number'] ) ) : '';
		$settings['vat_number']          = isset( $_POST['vat_number'] ) ? sanitize_text_field( wp_unslash( $_POST['vat_number'] ) ) : '';
		update_option( 'cforex_core_settings', $settings, false );
		$this->redirect( 'business', 'business-saved' );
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
			'pages-created'   => 'ساختار صفحه‌ها بررسی شد. صفحه‌های موجود حفظ شدند و فقط موارد جدید ایجاد شدند.',
			'business-saved'  => 'اطلاعات کسب‌وکار ذخیره شد.',
			'payments-saved'  => 'تنظیمات فروش و پرداخت ذخیره شد. وضعیت درگاه را در همین صفحه بررسی کنید.',
			'payment-blocked' => 'تنظیمات ذخیره شد، اما درگاه به دلیل تکمیل‌نبودن پیش‌نیازهای فنی فعال نشد.',
		);
		if ( isset( $messages[ $notice ] ) ) {
			echo '<div class="cforex-notice cforex-notice--success"><span class="dashicons dashicons-yes-alt"></span>' . esc_html( $messages[ $notice ] ) . '</div>';
		}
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
			<?php $this->status_card( 'صفحه‌های اصلی', $site_page_count . ' / 12', $site_page_count >= 8, 'صفحه‌های مدیریتی و محتوایی ثبت‌شده' ); ?>
			<?php $this->status_card( 'اطلاعات حقوقی', $business_ready ? 'اطلاعات ثبت شده' : 'تکمیل نشده', $business_ready, 'برای انتشار اسناد حقوقی لازم است' ); ?>
			<?php $this->status_card( 'پرداخت USDT', $gateway_active ? 'فعال' : 'غیرفعال', $gateway_active, $gateway_label ); ?>
		</section>

		<div class="cforex-admin-columns">
			<section class="cforex-admin-panel">
				<?php $this->section_heading( 'شروع کار', 'راه‌اندازی ساختار CFOREX', 'صفحه‌ها، زبان‌ها و اطلاعات فروشگاه را از همین مرکز مدیریت کن.' ); ?>
				<ol class="cforex-admin-steps">
					<li class="<?php echo $site_page_count >= 8 ? 'is-done' : ''; ?>"><span>۱</span><div><b>ایجاد صفحه‌های اصلی سایت</b><small>صفحه‌های خانه، محصول، فروشگاه، درباره ما، راهنما، پرسش‌های متداول و اسناد حقوقی.</small></div></li>
					<li class="<?php echo $edd ? 'is-done' : ''; ?>"><span>۲</span><div><b>فعال‌سازی Easy Digital Downloads</b><small>مدیریت محصول دیجیتال، سفارش‌ها، رسیدها و لینک دانلود امن.</small></div></li>
					<li class="<?php echo $polylang ? 'is-done' : ''; ?>"><span>۳</span><div><b>تنظیم زبان‌های فارسی، انگلیسی و آلمانی</b><small>زبان وب‌سایت از زبان پیشخوان حساب مدیریت مستقل است.</small></div></li>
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
			'shop'            => 'فروشگاه',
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
				<span>صفحات ترجمه‌شده فقط برای زبان‌های ثبت‌شده در Polylang ساخته می‌شوند.</span>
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

	private function render_languages() {
		$active = function_exists( 'pll_languages_list' );
		$languages = $active ? pll_languages_list( array( 'fields' => 'slug' ) ) : array();
		?>
		<div class="cforex-admin-columns">
			<section class="cforex-admin-panel">
				<?php $this->section_heading( 'چندزبانه‌سازی', 'زبان وب‌سایت', 'تنظیمات زبان سایت، زبان پیشخوان وردپرس را تغییر نمی‌دهد.' ); ?>
				<?php if ( $active ) : ?>
					<div class="cforex-language-pills"><?php foreach ( (array) $languages as $language ) : ?><span><?php echo esc_html( strtoupper( $language ) ); ?></span><?php endforeach; ?></div>
					<div class="cforex-notice cforex-notice--success">Polylang فعال است. پس از ثبت زبان‌های fa، en و de، دکمه ایجاد صفحه‌ها در بخش «صفحه‌های سایت» ترجمه‌های قابل ویرایش هر صفحه را می‌سازد.</div>
				<?php else : ?>
					<div class="cforex-warning">Polylang هنوز نصب یا فعال نشده است. تا آن زمان صفحات فارسی ساخته می‌شوند و بخش انتخاب زبان برای بازدیدکننده نمایش داده نمی‌شود.</div>
					<a class="button button-primary" href="<?php echo esc_url( $this->install_plugin_url( 'polylang' ) ); ?>">نصب Polylang از مخزن وردپرس</a>
				<?php endif; ?>
				<h3>تنظیمات پیشنهادی زبان‌ها</h3>
				<div class="cforex-language-list">
					<div><b>فارسی</b><span>fa_IR · fa · راست‌چین · زبان پیش‌فرض</span></div>
					<div><b>English</b><span>en_US · en · چپ‌چین</span></div>
					<div><b>Deutsch</b><span>de_DE · de · چپ‌چین</span></div>
				</div>
			</section>
			<aside class="cforex-admin-panel">
				<?php $this->section_heading( 'حریم مدیریت', 'زبان پیشخوان' ); ?>
				<p>زبان پنل مدیریت به تنظیمات حساب کاربری وردپرس وابسته است، نه زبان‌های عمومی سایت.</p>
				<p>برای فارسی ماندن پیشخوان به مسیر «کاربران ← شناسنامه» برو و گزینه Language را روی فارسی نگه دار. این تنظیم برای هر حساب کاربری جداگانه است.</p>
				<div class="cforex-warning">تشخیص خودکار زبان مرورگر را در شروع کار خاموش نگه دار تا کاربران مستقیماً از طریق انتخاب‌گر زبان، نسخه دلخواه را باز کنند.</div>
			</aside>
		</div>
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
		?>
		<div class="cforex-admin-columns">
			<section class="cforex-admin-panel">
				<?php $this->section_heading( 'پیکربندی فروش', 'محصول و پرداخت USDT', 'درگاه فقط سه شبکه تتر را می‌پذیرد و تا زمان تکمیل همه پیش‌نیازها غیرفعال می‌ماند.' ); ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-settings-form">
					<input type="hidden" name="action" value="cforex_save_payments">
					<?php wp_nonce_field( 'cforex_save_payments' ); ?>
					<div class="cforex-field"><label for="cf-download-id">شناسه محصول بسته در EDD</label><input id="cf-download-id" name="download_id" type="number" min="1" step="1" value="<?php echo esc_attr( $settings['download_id'] ); ?>" placeholder="شناسه Download منتشرشده"><small>یک محصول واحد که کل بسته اندیکاتورها و اکسپرت را نمایندگی کند.</small></div>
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
		$allowed_tabs = array( 'overview', 'content', 'languages', 'business', 'payments', 'setup' );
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

<?php
/**
 * Local-only EDD checkout, order and download preview for CFOREX administrators.
 *
 * The preview uses a hidden, disposable EDD Download and an internal test gateway.
 * It never contacts a payment provider and never uses the real CFOREX customer ZIP.
 *
 * @package CFOREX_Core
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\\EDD\\Gateways\\Gateway' ) ) {
	return;
}

class CFOREX_Preview_Gateway extends \EDD\Gateways\Gateway {
	protected $id = 'cforex_preview';

	public function get_admin_label(): string {
		return 'CFOREX — Local Checkout Preview';
	}

	public function get_checkout_label(): string {
		return __( 'Simulated payment — no real transaction', 'cforex-core' );
	}
}

class CFOREX_Checkout_Preview {
	const GATEWAY_ID       = 'cforex_preview';
	const PRODUCT_META     = '_cforex_internal_preview';
	const OWNER_META       = '_cforex_preview_owner_id';
	const ORDERS_META      = '_cforex_preview_order_ids';
	const FILE_META        = '_cforex_preview_file_path';
	const DIRECTORY_META   = '_cforex_preview_directory_path';
	const PRODUCT_MAP      = 'cforex_core_preview_products';
	const TRANSIENT_PREFIX = 'cforex_checkout_preview_user_';
	const CONTEXT_TTL      = 3600;

	private static $instance = null;
	private static $suppress_test_mail = false;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'edd_registered_gateways', array( $this, 'register_gateway' ), 999 );
		add_filter( 'edd_enabled_payment_gateways_before_sort', array( $this, 'limit_enabled_gateways' ), 999 );
		add_filter( 'edd_default_gateway', array( $this, 'force_default_gateway' ), 999 );
		add_filter( 'edd_chosen_gateway', array( $this, 'force_chosen_gateway' ), 999, 2 );
		add_filter( 'edd_is_gateway_active', array( $this, 'gateway_active' ), 999, 3 );
		add_filter( 'edd_is_gateway_setup_cforex_preview', array( $this, 'gateway_is_setup' ), 999 );
		add_filter( 'edd_is_test_mode', array( $this, 'force_test_mode' ), 999 );
		add_filter( 'pre_wp_mail', array( $this, 'suppress_test_mail' ), PHP_INT_MAX, 2 );
		add_filter( 'edd_use_after_payment_actions', array( $this, 'run_test_actions_synchronously' ), PHP_INT_MAX, 2 );

		add_action( 'edd_gateway_cforex_preview', array( $this, 'process_payment' ) );
		add_action( 'admin_post_cforex_start_checkout_preview', array( $this, 'start_preview' ) );
		add_action( 'admin_post_cforex_cleanup_checkout_preview', array( $this, 'cleanup_preview' ) );

		add_action( 'pre_get_posts', array( $this, 'hide_preview_from_wordpress_queries' ), 99 );
		add_filter( 'edd_downloads_query', array( $this, 'hide_preview_from_edd_queries' ), 99, 2 );
		add_action( 'template_redirect', array( $this, 'protect_preview_product_page' ), 1 );
	}

	/**
	 * Preview is permitted only on local/development/staging sites or when EDD's
	 * actual saved Test Mode setting is enabled. Read the raw setting here to
	 * avoid recursion through the edd_is_test_mode filter installed below.
	 */
	public static function is_safe_environment() {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$local_hosts = array( 'localhost', '127.0.0.1', '::1' );
		if ( in_array( $host, $local_hosts, true ) || preg_match( '/\\.(?:test|local|localhost|invalid)$/', $host ) ) {
			return true;
		}

		$environment = function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
		if ( in_array( $environment, array( 'local', 'development', 'staging' ), true ) ) {
			return true;
		}

		$edd_test_mode = function_exists( 'edd_get_option' ) && edd_get_option( 'test_mode', false );
		$forced_test_mode = defined( 'EDD_TEST_MODE' ) && true === EDD_TEST_MODE;
		return (bool) ( $edd_test_mode || $forced_test_mode );
	}

	private function transient_key( $user_id = 0 ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
		return self::TRANSIENT_PREFIX . $user_id;
	}

	private function product_map() {
		$map = get_option( self::PRODUCT_MAP, array() );
		return is_array( $map ) ? $map : array();
	}

	private function product_id_for_user( $user_id = 0 ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
		$map = $this->product_map();
		return isset( $map[ $user_id ] ) ? absint( $map[ $user_id ] ) : 0;
	}

	private function current_context() {
		if (
			! is_user_logged_in() ||
			! current_user_can( 'manage_options' ) ||
			! self::is_safe_environment()
		) {
			return array();
		}

		$context = get_transient( $this->transient_key() );
		if ( ! is_array( $context ) || empty( $context['product_id'] ) ) {
			return array();
		}

		$product_id = absint( $context['product_id'] );
		if (
			! $product_id ||
			'download' !== get_post_type( $product_id ) ||
			'1' !== (string) get_post_meta( $product_id, self::PRODUCT_META, true ) ||
			get_current_user_id() !== absint( get_post_meta( $product_id, self::OWNER_META, true ) ) ||
			$product_id !== $this->product_id_for_user()
		) {
			return array();
		}

		return $context;
	}

	private function has_preview_context() {
		return ! empty( $this->current_context() );
	}

	public function register_gateway( $gateways ) {
		if ( $this->has_preview_context() ) {
			$gateways[ self::GATEWAY_ID ] = CFOREX_Preview_Gateway::class;
		}
		return $gateways;
	}

	/** Expose only the preview method in this administrator's temporary session. */
	public function limit_enabled_gateways( $gateways ) {
		if ( ! $this->has_preview_context() ) {
			return $gateways;
		}

		$registered = function_exists( 'edd_get_payment_gateways' ) ? edd_get_payment_gateways() : array();
		return isset( $registered[ self::GATEWAY_ID ] )
			? array( self::GATEWAY_ID => $registered[ self::GATEWAY_ID ] )
			: array();
	}

	public function force_default_gateway( $gateway ) {
		return $this->has_preview_context() ? self::GATEWAY_ID : $gateway;
	}

	public function force_chosen_gateway( $gateway, $chosen = false ) {
		return $this->has_preview_context() ? self::GATEWAY_ID : $gateway;
	}

	public function gateway_active( $active, $gateway, $gateways = array() ) {
		if ( self::GATEWAY_ID !== $gateway ) {
			return $active;
		}
		return $this->has_preview_context() && isset( $gateways[ self::GATEWAY_ID ] );
	}

	public function gateway_is_setup( $is_setup ) {
		return $this->has_preview_context();
	}

	/** EDD itself records test/live mode from edd_is_test_mode() during order creation. */
	public function force_test_mode( $test_mode ) {
		return $this->has_preview_context() ? true : $test_mode;
	}

	public function suppress_test_mail( $pre, $attributes ) {
		return self::$suppress_test_mail ? true : $pre;
	}

	public function run_test_actions_synchronously( $use_cron, $order_id ) {
		if ( function_exists( 'edd_get_payment_meta' ) && '1' === (string) edd_get_payment_meta( absint( $order_id ), 'cforex_checkout_preview' ) ) {
			return false;
		}
		return $use_cron;
	}

	/** Create a harmless ZIP archive that cannot be mistaken for the real MT5 release. */
	private function create_sample_archive( $user_id ) {
		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) || ! is_writable( $uploads['basedir'] ) ) {
			return new WP_Error( 'cforex_preview_uploads_unavailable', 'پوشه بارگذاری وردپرس قابل نوشتن نیست.' );
		}

		$root = trailingslashit( wp_normalize_path( $uploads['basedir'] ) ) . 'cforex-preview';
		$directory = trailingslashit( $root ) . 'admin-' . absint( $user_id ) . '-' . strtolower( wp_generate_password( 12, false, false ) );
		if ( ! wp_mkdir_p( $directory ) ) {
			return new WP_Error( 'cforex_preview_directory_failed', 'ساخت پوشه موقت فایل نمونه ناموفق بود.' );
		}

		$guard = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n";
		file_put_contents( trailingslashit( $directory ) . '.htaccess', $guard );
		file_put_contents( trailingslashit( $directory ) . 'index.php', "<?php\n// CFOREX internal preview storage.\nexit;\n" );
		file_put_contents(
			trailingslashit( $directory ) . 'web.config',
			'<configuration><system.webServer><security><authorization><remove users="*" roles="" verbs="" /><add accessType="Deny" users="*" /></authorization></security></system.webServer></configuration>'
		);

		$readme_path = trailingslashit( $directory ) . 'README-PREVIEW-ONLY.txt';
		$zip_path = trailingslashit( $directory ) . 'CFOREX-Atlas-PREVIEW-ONLY.zip';
		$readme = "CFOREX ATLAS — CHECKOUT PREVIEW ARCHIVE\n\n"
			. "THIS IS A TEST FILE ONLY. IT IS NOT THE CFOREX MT5 PRODUCT.\n\n"
			. "No .mq5, .mqh, .ex5 indicators, Expert Advisors, licences or real product assets are included.\n"
			. "This harmless sample exists only to verify the local EDD checkout, order receipt, customer account and protected download flow.\n"
			. "Delete this preview from CFOREX > Payments when testing is complete.\n";

		if ( false === file_put_contents( $readme_path, $readme ) ) {
			$this->remove_preview_directory( $directory, $uploads['basedir'] );
			return new WP_Error( 'cforex_preview_readme_failed', 'ساخت فایل توضیحی نمونه ناموفق بود.' );
		}

		$created = false;
		if ( class_exists( 'ZipArchive' ) ) {
			$archive = new ZipArchive();
			$opened = $archive->open( $zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
			if ( true === $opened ) {
				$created = $archive->addFile( $readme_path, 'README-PREVIEW-ONLY.txt' );
				$archive->close();
			}
		} else {
			if ( ! class_exists( 'PclZip' ) && is_readable( ABSPATH . 'wp-admin/includes/class-pclzip.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
			}
			if ( class_exists( 'PclZip' ) && defined( 'PCLZIP_OPT_REMOVE_PATH' ) ) {
				$archive = new PclZip( $zip_path );
				$result = $archive->create( $readme_path, PCLZIP_OPT_REMOVE_PATH, $directory );
				$created = is_array( $result ) && ! empty( $result );
			}
		}

		wp_delete_file( $readme_path );
		if ( ! $created || ! is_file( $zip_path ) || ! filesize( $zip_path ) ) {
			$this->remove_preview_directory( $directory, $uploads['basedir'] );
			return new WP_Error( 'cforex_preview_zip_failed', 'ساخت ZIP نمونه ممکن نشد؛ افزونه ZIP در PHP یا ابزار PclZip در دسترس نیست.' );
		}

		return array(
			'zip_path' => wp_normalize_path( $zip_path ),
			'directory' => wp_normalize_path( $directory ),
		);
	}

	private function create_or_get_preview_product( $user_id ) {
		$user_id = absint( $user_id );
		$product_id = $this->product_id_for_user( $user_id );
		if (
			$product_id &&
			'download' === get_post_type( $product_id ) &&
			'1' === (string) get_post_meta( $product_id, self::PRODUCT_META, true ) &&
			$user_id === absint( get_post_meta( $product_id, self::OWNER_META, true ) )
		) {
			$file = (string) get_post_meta( $product_id, self::FILE_META, true );
			if ( $file && is_file( $file ) ) {
				return $product_id;
			}
			$archive = $this->create_sample_archive( $user_id );
			if ( is_wp_error( $archive ) ) {
				return $archive;
			}
			update_post_meta( $product_id, self::FILE_META, $archive['zip_path'] );
			update_post_meta( $product_id, self::DIRECTORY_META, $archive['directory'] );
			update_post_meta( $product_id, 'edd_download_files', array(
				'1' => array(
					'name' => 'CFOREX Atlas — Preview ZIP (not the real product)',
					'file' => $archive['zip_path'],
					'condition' => 'all',
				),
			) );
			return $product_id;
		}

		$archive = $this->create_sample_archive( $user_id );
		if ( is_wp_error( $archive ) ) {
			return $archive;
		}

		$settings = function_exists( 'cforex_core_get_settings' ) ? cforex_core_get_settings() : array();
		$source_id = isset( $settings['download_id'] ) ? absint( $settings['download_id'] ) : 0;
		$price = $source_id && function_exists( 'cforex_core_get_bundle_price' ) ? cforex_core_get_bundle_price( $source_id ) : 0;
		if ( $price <= 0 ) {
			$price = defined( 'CFOREX_Product_Admin::DEFAULT_PRICE' ) ? (float) CFOREX_Product_Admin::DEFAULT_PRICE : 139;
		}
		$price = (string) absint( round( $price ) );

		$product_id = wp_insert_post(
			array(
				'post_type' => 'download',
				'post_status' => 'draft',
				'post_title' => 'CFOREX Atlas',
				'post_name' => 'cforex-atlas-preview-admin-' . $user_id,
				'post_excerpt' => 'Internal checkout preview only. This is not the final CFOREX MT5 release.',
				'post_content' => 'Internal CFOREX checkout preview product. Not for public sale.',
			),
			true
		);
		if ( is_wp_error( $product_id ) || ! $product_id ) {
			$this->remove_preview_directory( $archive['directory'], wp_upload_dir()['basedir'] );
			return new WP_Error( 'cforex_preview_product_failed', 'ساخت محصول موقت EDD ناموفق بود.' );
		}

		update_post_meta( $product_id, self::PRODUCT_META, '1' );
		update_post_meta( $product_id, self::OWNER_META, $user_id );
		update_post_meta( $product_id, self::FILE_META, $archive['zip_path'] );
		update_post_meta( $product_id, self::DIRECTORY_META, $archive['directory'] );
		update_post_meta( $product_id, 'edd_price', $price );
		update_post_meta( $product_id, 'edd_sku', 'CFOREX-PREVIEW-ONLY-' . $user_id );
		update_post_meta( $product_id, '_variable_pricing', '0' );
		delete_post_meta( $product_id, 'edd_variable_prices' );
		update_post_meta( $product_id, '_edd_hide_purchase_link', '1' );
		update_post_meta( $product_id, 'edd_download_files', array(
			'1' => array(
				'name' => 'CFOREX Atlas — Preview ZIP (not the real product)',
				'file' => $archive['zip_path'],
				'condition' => 'all',
			),
		) );

		$published = wp_update_post( array( 'ID' => $product_id, 'post_status' => 'publish' ), true );
		if ( is_wp_error( $published ) || ! $published ) {
			wp_delete_post( $product_id, true );
			$this->remove_preview_directory( $archive['directory'], wp_upload_dir()['basedir'] );
			return new WP_Error( 'cforex_preview_publish_failed', 'انتشار داخلی محصول موقت برای EDD ناموفق بود.' );
		}

		$map = $this->product_map();
		$map[ $user_id ] = absint( $product_id );
		update_option( self::PRODUCT_MAP, $map, false );
		return absint( $product_id );
	}

	public function start_preview() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to start a checkout preview.', 'cforex-core' ), 403 );
		}
		check_admin_referer( 'cforex_start_checkout_preview' );

		if ( ! self::is_safe_environment() ) {
			$this->redirect_to_admin( 'checkout-preview-error' );
		}
		if (
			! function_exists( 'edd_insert_payment' ) ||
			! function_exists( 'edd_update_payment_status' ) ||
			! function_exists( 'edd_get_currency' ) ||
			'USD' !== strtoupper( (string) edd_get_currency() )
		) {
			$this->redirect_to_admin( 'checkout-preview-error' );
		}

		$user_id = get_current_user_id();
		$product_id = $this->create_or_get_preview_product( $user_id );
		if ( is_wp_error( $product_id ) || ! $product_id ) {
			$this->redirect_to_admin( 'checkout-preview-error' );
		}

		set_transient(
			$this->transient_key( $user_id ),
			array(
				'product_id' => absint( $product_id ),
				'started_at' => time(),
			),
			self::CONTEXT_TTL
		);

		if ( function_exists( 'edd_empty_cart' ) ) {
			edd_empty_cart();
		}
		$checkout_url = function_exists( 'cforex_core_get_checkout_url' ) ? cforex_core_get_checkout_url() : edd_get_checkout_uri();
		$checkout_url = add_query_arg(
			array(
				'edd_action' => 'add_to_cart',
				'download_id' => absint( $product_id ),
				'payment-mode' => self::GATEWAY_ID,
			),
			$checkout_url
		);
		wp_safe_redirect( $checkout_url );
		exit;
	}

	/** Process a real EDD order in test mode, with no external payment-provider request. */
	public function process_payment( $purchase_data ) {
		$context = $this->current_context();
		$product_id = ! empty( $context['product_id'] ) ? absint( $context['product_id'] ) : 0;
		$gateway = isset( $purchase_data['gateway'] ) ? sanitize_key( $purchase_data['gateway'] ) : '';

		if (
			! $product_id ||
			self::GATEWAY_ID !== $gateway ||
			! is_array( $purchase_data ) ||
			empty( $purchase_data['gateway_nonce'] ) ||
			! wp_verify_nonce( $purchase_data['gateway_nonce'], 'edd-gateway' ) ||
			'USD' !== strtoupper( (string) edd_get_currency() )
		) {
			$this->checkout_error();
		}

		$downloads = isset( $purchase_data['downloads'] ) && is_array( $purchase_data['downloads'] ) ? $purchase_data['downloads'] : array();
		if ( 1 !== count( $downloads ) ) {
			$this->checkout_error();
		}
		$item = reset( $downloads );
		$item_id = is_array( $item ) && isset( $item['id'] ) ? absint( $item['id'] ) : 0;
		$quantity = isset( $item['options']['quantity'] ) ? absint( $item['options']['quantity'] ) : 1;
		$email = isset( $purchase_data['user_email'] ) ? sanitize_email( $purchase_data['user_email'] ) : '';
		$price = function_exists( 'cforex_core_get_bundle_price' ) ? cforex_core_get_bundle_price( $product_id ) : 0;
		$cart_total = isset( $purchase_data['price'] ) ? (float) $purchase_data['price'] : 0;

		if ( $item_id !== $product_id || 1 !== $quantity || $price <= 0 || $cart_total <= 0 || ! is_email( $email ) ) {
			$this->checkout_error();
		}

		$user = wp_get_current_user();
		$purchase_data['status'] = 'pending';
		$purchase_data['mode'] = 'test';
		$purchase_data['gateway'] = self::GATEWAY_ID;
		$purchase_data['currency'] = 'USD';
		$purchase_data['user_email'] = $email;
		$purchase_data['user_info'] = isset( $purchase_data['user_info'] ) && is_array( $purchase_data['user_info'] ) ? $purchase_data['user_info'] : array();
		$purchase_data['user_info']['id'] = get_current_user_id();
		$purchase_data['user_info']['email'] = $email;
		$purchase_data['user_info']['first_name'] = ! empty( $purchase_data['user_info']['first_name'] ) ? sanitize_text_field( $purchase_data['user_info']['first_name'] ) : sanitize_text_field( get_user_meta( $user->ID, 'first_name', true ) );
		$purchase_data['user_info']['last_name'] = ! empty( $purchase_data['user_info']['last_name'] ) ? sanitize_text_field( $purchase_data['user_info']['last_name'] ) : sanitize_text_field( get_user_meta( $user->ID, 'last_name', true ) );
		if ( empty( $purchase_data['purchase_key'] ) ) {
			$purchase_data['purchase_key'] = edd_generate_order_payment_key( $email );
		}
		if ( function_exists( 'edd_get_purchase_session' ) && function_exists( 'edd_set_purchase_session' ) ) {
			$purchase_session = edd_get_purchase_session();
			$purchase_session = is_array( $purchase_session ) ? $purchase_session : array();
			$purchase_session['purchase_key'] = $purchase_data['purchase_key'];
			edd_set_purchase_session( $purchase_session );
		}

		$order_id = edd_insert_payment( $purchase_data );
		if ( ! $order_id ) {
			$this->checkout_error();
		}

		edd_update_payment_meta( $order_id, 'cforex_checkout_preview', '1' );
		edd_update_payment_meta( $order_id, 'cforex_preview_product_id', $product_id );
		edd_update_payment_meta( $order_id, 'cforex_preview_owner_id', get_current_user_id() );
		edd_update_payment_meta( $order_id, 'transaction_id', 'CFOREX-PREVIEW-' . absint( $order_id ) );

		$order_ids = get_post_meta( $product_id, self::ORDERS_META, true );
		$order_ids = is_array( $order_ids ) ? array_map( 'absint', $order_ids ) : array();
		$order_ids[] = absint( $order_id );
		update_post_meta( $product_id, self::ORDERS_META, array_values( array_unique( $order_ids ) ) );

		self::$suppress_test_mail = true;
		try {
			$updated = edd_update_payment_status( $order_id, 'complete' );
		} finally {
			self::$suppress_test_mail = false;
		}

		$order = function_exists( 'edd_get_order' ) ? edd_get_order( $order_id ) : false;
		if ( ! $updated || ! $order || 'complete' !== $order->status ) {
			$this->checkout_error();
		}

		if ( function_exists( 'edd_send_to_success_page' ) ) {
			edd_send_to_success_page();
		}
		wp_safe_redirect( function_exists( 'cforex_core_get_success_url' ) ? cforex_core_get_success_url() : home_url( '/' ) );
		exit;
	}

	private function checkout_error() {
		if ( function_exists( 'edd_set_error' ) ) {
			edd_set_error( 'cforex_preview_error', 'پرداخت آزمایشی تکمیل نشد. صفحه را تازه‌سازی کن و دوباره از پنل CFOREX فرایند را آغاز کن.' );
		}
		$target = function_exists( 'cforex_core_get_checkout_url' ) ? cforex_core_get_checkout_url() : home_url( '/' );
		wp_safe_redirect( $target );
		exit;
	}

	private function redirect_to_admin( $notice ) {
		$url = add_query_arg(
			array(
				'page' => 'cforex-core',
				'tab' => 'payments',
				'cforex_notice' => sanitize_key( $notice ),
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	public function hide_preview_from_wordpress_queries( $query ) {
		if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
			return;
		}
		$post_type = $query->get( 'post_type' );
		$is_download_query = 'download' === $post_type || ( is_array( $post_type ) && in_array( 'download', $post_type, true ) );
		if ( ! $is_download_query ) {
			return;
		}
		$preview_ids = $this->all_preview_product_ids();
		if ( empty( $preview_ids ) ) {
			return;
		}
		$excluded = (array) $query->get( 'post__not_in' );
		$query->set( 'post__not_in', array_values( array_unique( array_merge( array_map( 'absint', $excluded ), $preview_ids ) ) ) );
	}

	public function hide_preview_from_edd_queries( $query, $attributes = array() ) {
		if ( ! is_array( $query ) ) {
			return $query;
		}
		$preview_ids = $this->all_preview_product_ids();
		if ( empty( $preview_ids ) ) {
			return $query;
		}
		$excluded = isset( $query['post__not_in'] ) ? (array) $query['post__not_in'] : array();
		$query['post__not_in'] = array_values( array_unique( array_merge( array_map( 'absint', $excluded ), $preview_ids ) ) );
		return $query;
	}

	private function all_preview_product_ids() {
		$map = $this->product_map();
		$ids = array();
		foreach ( $map as $product_id ) {
			$product_id = absint( $product_id );
			if ( $product_id && '1' === (string) get_post_meta( $product_id, self::PRODUCT_META, true ) ) {
				$ids[] = $product_id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	public function protect_preview_product_page() {
		if ( ! is_singular( 'download' ) ) {
			return;
		}
		$product_id = get_queried_object_id();
		if ( $product_id && '1' === (string) get_post_meta( $product_id, self::PRODUCT_META, true ) ) {
			global $wp_query;
			if ( $wp_query instanceof WP_Query ) {
				$wp_query->set_404();
			}
			status_header( 404 );
			nocache_headers();
			return;
		}
	}

	/** Remove only the current administrator's preview orders, sample ZIP and hidden product. */
	public function cleanup_preview() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to remove checkout preview data.', 'cforex-core' ), 403 );
		}
		check_admin_referer( 'cforex_cleanup_checkout_preview' );

		$user_id = get_current_user_id();
		$product_id = $this->product_id_for_user( $user_id );
		if ( $product_id && '1' === (string) get_post_meta( $product_id, self::PRODUCT_META, true ) ) {
			$order_ids = get_post_meta( $product_id, self::ORDERS_META, true );
			foreach ( is_array( $order_ids ) ? $order_ids : array() as $order_id ) {
				$order_id = absint( $order_id );
				$order = function_exists( 'edd_get_order' ) ? edd_get_order( $order_id ) : false;
				if ( ! $order || '1' !== (string) edd_get_payment_meta( $order_id, 'cforex_checkout_preview' ) ) {
					continue;
				}

				if ( 'complete' === $order->status && function_exists( 'edd_undo_purchase' ) ) {
					edd_undo_purchase( 0, $order_id );
				}
				$customer_id = function_exists( 'edd_get_payment_customer_id' ) ? absint( edd_get_payment_customer_id( $order_id ) ) : 0;
				$customer = $customer_id && function_exists( 'edd_get_customer' ) ? edd_get_customer( $customer_id ) : false;
				if ( $customer && method_exists( $customer, 'remove_payment' ) ) {
					$customer->remove_payment( $order_id, false );
				}
				if ( function_exists( 'edd_get_file_download_logs' ) && function_exists( 'edd_delete_file_download_log' ) ) {
					$logs = edd_get_file_download_logs( array( 'order_id' => $order_id ) );
					foreach ( is_array( $logs ) ? $logs : array() as $log ) {
						if ( ! empty( $log->id ) ) {
							edd_delete_file_download_log( absint( $log->id ) );
						}
					}
				}
				if ( function_exists( 'edd_destroy_order' ) ) {
					edd_destroy_order( $order_id );
				}
			}

			$uploads = wp_upload_dir();
			$directory = (string) get_post_meta( $product_id, self::DIRECTORY_META, true );
			if ( $directory && ! empty( $uploads['basedir'] ) ) {
				$this->remove_preview_directory( $directory, $uploads['basedir'] );
			}
			wp_delete_post( $product_id, true );
		}

		$map = $this->product_map();
		unset( $map[ $user_id ] );
		if ( empty( $map ) ) {
			delete_option( self::PRODUCT_MAP );
		} else {
			update_option( self::PRODUCT_MAP, $map, false );
		}
		delete_transient( $this->transient_key( $user_id ) );
		$this->redirect_to_admin( 'checkout-preview-cleaned' );
	}

	private function remove_preview_directory( $directory, $uploads_basedir ) {
		$preview_root = trailingslashit( wp_normalize_path( $uploads_basedir ) ) . 'cforex-preview/';
		$directory = untrailingslashit( wp_normalize_path( $directory ) );
		if ( 0 !== strpos( trailingslashit( $directory ), $preview_root ) || ! is_dir( $directory ) ) {
			return false;
		}
		$entries = scandir( $directory );
		if ( ! is_array( $entries ) ) {
			return false;
		}
		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}
			$path = trailingslashit( $directory ) . $entry;
			if ( is_dir( $path ) && ! is_link( $path ) ) {
				$this->remove_preview_directory( $path, $uploads_basedir );
			} elseif ( is_file( $path ) || is_link( $path ) ) {
				wp_delete_file( $path );
			}
		}
		return @rmdir( $directory );
	}

	private function last_order_id( $product_id ) {
		$order_ids = get_post_meta( absint( $product_id ), self::ORDERS_META, true );
		if ( ! is_array( $order_ids ) || empty( $order_ids ) ) {
			return 0;
		}
		return absint( end( $order_ids ) );
	}

	public static function render_admin_panel() {
		if ( ! function_exists( 'edd_get_currency' ) ) {
			return;
		}
		$instance = self::instance();
		$user_id = get_current_user_id();
		$product_id = $instance->product_id_for_user( $user_id );
		$context = $instance->current_context();
		$last_order_id = $product_id ? $instance->last_order_id( $product_id ) : 0;
		$last_order = $last_order_id && function_exists( 'edd_get_order' ) ? edd_get_order( $last_order_id ) : false;
		$account_url = function_exists( 'cforex_core_get_purchase_history_url' ) ? cforex_core_get_purchase_history_url() : home_url( '/' );
		?>
		<section class="cforex-admin-panel cforex-checkout-preview">
			<div class="cforex-panel-heading">
				<div><p class="cforex-admin-kicker">PRIVATE TEST ENVIRONMENT</p><h2>شبیه‌سازی خرید و داشبورد مشتری</h2><p>سفارش واقعی در پایگاه‌داده EDD با وضعیت Test ساخته می‌شود؛ اما پرداخت، فاکتور، ایمیل و فایل نهایی واقعی نیستند.</p></div>
				<span class="cforex-panel-icon dashicons dashicons-visibility"></span>
			</div>
			<?php if ( ! self::is_safe_environment() ) : ?>
				<div class="cforex-warning">برای جلوگیری از هرگونه اشتباه، پیش‌نمایش پرداخت فقط روی Local، Development، Staging یا زمانی که Test Mode خود EDD فعال است در دسترس قرار می‌گیرد.</div>
			<?php else : ?>
				<div class="cforex-preview-flow">
					<div><b>۱</b><span>صفحه Checkout</span></div>
					<div><b>۲</b><span>تأیید پرداخت آزمایشی</span></div>
					<div><b>۳</b><span>رسید و تاریخچه سفارش</span></div>
					<div><b>۴</b><span>دانلود ZIP نمونه</span></div>
				</div>
				<p class="cforex-preview-note">برای دیدن حساب مشتری، با همین حساب مدیر وارد بمان. درگاه آزمایشی فقط برای همین مدیر فعال می‌شود و سایر درگاه‌ها در نشست پیش‌نمایش پنهان خواهند بود.</p>
				<div class="cforex-admin-action-form">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="cforex_start_checkout_preview">
						<?php wp_nonce_field( 'cforex_start_checkout_preview' ); ?>
						<button type="submit" class="button button-primary">شروع شبیه‌سازی کامل خرید</button>
					</form>
					<a class="button button-secondary" href="<?php echo esc_url( $account_url ); ?>" target="_blank" rel="noopener">مشاهده داشبورد مشتری</a>
					<?php if ( $last_order && function_exists( 'edd_get_receipt_page_uri' ) ) : ?>
						<a class="button button-secondary" href="<?php echo esc_url( edd_get_receipt_page_uri( $last_order_id ) ); ?>" target="_blank" rel="noopener">مشاهده رسید آخرین سفارش</a>
					<?php endif; ?>
				</div>
				<?php if ( $last_order ) : ?>
					<div class="cforex-notice cforex-notice--success">
						<b>آخرین سفارش آزمایشی: #<?php echo esc_html( $last_order_id ); ?></b>
						<span>وضعیت: <?php echo esc_html( function_exists( 'edd_get_payment_status_label' ) ? edd_get_payment_status_label( $last_order->status ) : $last_order->status ); ?> · مبلغ: <?php echo esc_html( function_exists( 'edd_currency_filter' ) && function_exists( 'edd_format_amount' ) ? edd_currency_filter( edd_format_amount( $last_order->total ) ) : '$' . number_format_i18n( (float) $last_order->total, 0 ) ); ?></span>
					</div>
				<?php endif; ?>
				<?php if ( $product_id ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-admin-action-form" onsubmit="return confirm('تمام سفارش‌های آزمایشی این مدیر، محصول موقت و ZIP نمونه حذف می‌شوند. محصول اصلی CFOREX Atlas تغییری نمی‌کند. ادامه می‌دهید؟');">
						<input type="hidden" name="action" value="cforex_cleanup_checkout_preview">
						<?php wp_nonce_field( 'cforex_cleanup_checkout_preview' ); ?>
						<button type="submit" class="button button-secondary">پاک‌سازی سفارش‌ها و فایل‌های آزمایشی</button>
						<span>این عملیات فقط داده‌های علامت‌گذاری‌شده به‌عنوان CFOREX Preview همین حساب مدیر را حذف می‌کند.</span>
					</form>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<?php
	}
}

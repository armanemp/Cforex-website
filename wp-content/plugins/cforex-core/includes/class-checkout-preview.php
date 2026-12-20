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

class CFOREX_Checkout_Preview {
	const GATEWAY_TRON     = 'cforex_local_usdt_trc20';
	const GATEWAY_ETHEREUM = 'cforex_local_usdt_erc20';
	const GATEWAY_BSC     = 'cforex_local_usdt_bep20';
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
		foreach ( $this->network_definitions() as $gateway_id => $network ) {
			add_filter(
				'edd_is_gateway_setup_' . $gateway_id,
				function ( $ready ) use ( $gateway_id ) {
					$enabled = $this->enabled_network_gateways();
					return $this->has_preview_context() && isset( $enabled[ $gateway_id ] );
				},
				999
			);
			add_action( 'edd_gateway_' . $gateway_id, array( $this, 'process_payment' ) );
		}
		add_filter( 'edd_is_test_mode', array( $this, 'force_test_mode' ), 999 );
		add_filter( 'pre_wp_mail', array( $this, 'suppress_test_mail' ), PHP_INT_MAX, 2 );
		add_filter( 'edd_use_after_payment_actions', array( $this, 'run_test_actions_synchronously' ), PHP_INT_MAX, 2 );

		add_action( 'admin_post_cforex_save_local_simulator', array( $this, 'save_local_simulator_settings' ) );
		add_action( 'admin_post_cforex_start_checkout_preview', array( $this, 'start_preview' ) );
		add_action( 'admin_post_cforex_confirm_local_payment', array( $this, 'confirm_local_payment' ) );
		add_action( 'admin_post_cforex_cleanup_checkout_preview', array( $this, 'cleanup_preview' ) );

		add_action( 'pre_get_posts', array( $this, 'hide_preview_from_wordpress_queries' ), 99 );
		add_filter( 'edd_downloads_query', array( $this, 'hide_preview_from_edd_queries' ), 99, 2 );
		add_action( 'template_redirect', array( $this, 'protect_preview_product_page' ), 1 );
		add_action( 'template_redirect', array( $this, 'protect_local_invoice_page' ), 2 );
		add_filter( 'the_content', array( $this, 'render_local_invoice_page' ), 99 );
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

	/** Network identifiers are deliberately identical to the live payment rails. */
	private function network_definitions() {
		return array(
			self::GATEWAY_TRON => array(
				'class' => 'CFOREX_Local_USDT_TRON_Preview_Gateway',
				'chain' => 'TRON',
				'network' => 'TRC20',
				'currency' => 'usdttrc20',
				'label' => 'Tether (USDT) — TRON / TRC20',
				'setting' => 'trc20',
			),
			self::GATEWAY_ETHEREUM => array(
				'class' => 'CFOREX_Local_USDT_ETHEREUM_Preview_Gateway',
				'chain' => 'Ethereum',
				'network' => 'ERC20',
				'currency' => 'usdterc20',
				'label' => 'Tether (USDT) — Ethereum / ERC20',
				'setting' => 'erc20',
			),
			self::GATEWAY_BSC => array(
				'class' => 'CFOREX_Local_USDT_BSC_Preview_Gateway',
				'chain' => 'BNB Smart Chain',
				'network' => 'BEP20',
				'currency' => 'usdtbsc',
				'label' => 'Tether (USDT) — BNB Smart Chain / BEP20',
				'setting' => 'bep20',
			),
		);
	}

	private function simulator_settings() {
		$settings = function_exists( 'cforex_core_get_settings' ) ? cforex_core_get_settings() : array();
		$defaults = array( 'trc20' => 1, 'erc20' => 1, 'bep20' => 1 );
		$selected = isset( $settings['local_simulator_networks'] ) && is_array( $settings['local_simulator_networks'] )
			? $settings['local_simulator_networks']
			: $defaults;
		$networks = array();
		foreach ( $defaults as $key => $unused ) {
			$networks[ $key ] = ! array_key_exists( $key, $selected ) || ! empty( $selected[ $key ] ) ? 1 : 0;
		}
		return array(
			'enabled' => ! empty( $settings['local_simulator_enabled'] ),
			'networks' => $networks,
		);
	}

	private function enabled_network_gateways() {
		$config = $this->simulator_settings();
		if ( empty( $config['enabled'] ) ) {
			return array();
		}
		$enabled = array();
		foreach ( $this->network_definitions() as $gateway_id => $network ) {
			if ( ! empty( $config['networks'][ $network['setting'] ] ) ) {
				$enabled[ $gateway_id ] = $network;
			}
		}
		return $enabled;
	}

	private function default_gateway_id() {
		$enabled = $this->enabled_network_gateways();
		if ( ! empty( $enabled ) ) {
			$ids = array_keys( $enabled );
			return reset( $ids );
		}
		return self::GATEWAY_TRON;
	}

	public function register_gateway( $gateways ) {
		if ( ! $this->has_preview_context() ) {
			return $gateways;
		}
		foreach ( $this->enabled_network_gateways() as $gateway_id => $network ) {
			if ( class_exists( $network['class'] ) ) {
				$gateways[ $gateway_id ] = $network['class'];
			}
		}
		return $gateways;
	}

	/** During the private preview session, expose only the enabled local USDT test rails. */
	public function limit_enabled_gateways( $gateways ) {
		if ( ! $this->has_preview_context() ) {
			return $gateways;
		}
		$registered = function_exists( 'edd_get_payment_gateways' ) ? edd_get_payment_gateways() : array();
		$enabled = $this->enabled_network_gateways();
		$available = array();
		foreach ( $enabled as $gateway_id => $network ) {
			if ( isset( $registered[ $gateway_id ] ) ) {
				$available[ $gateway_id ] = $registered[ $gateway_id ];
			}
		}
		return $available;
	}

	public function force_default_gateway( $gateway ) {
		return $this->has_preview_context() ? $this->default_gateway_id() : $gateway;
	}

	/** Preserve the customer's selected network; fall back only when it is unavailable. */
	public function force_chosen_gateway( $gateway, $chosen = false ) {
		if ( ! $this->has_preview_context() ) {
			return $gateway;
		}
		$enabled = $this->enabled_network_gateways();
		return isset( $enabled[ $gateway ] ) ? $gateway : $this->default_gateway_id();
	}

	public function gateway_active( $active, $gateway, $gateways = array() ) {
		$definitions = $this->network_definitions();
		if ( ! isset( $definitions[ $gateway ] ) ) {
			return $active;
		}
		$enabled = $this->enabled_network_gateways();
		return $this->has_preview_context() && isset( $enabled[ $gateway ] ) && isset( $gateways[ $gateway ] );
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
		if ( empty( $this->simulator_settings()['enabled'] ) || empty( $this->enabled_network_gateways() ) ) {
			$this->redirect_to_admin( 'local-simulator-disabled' );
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
				'payment-mode' => $this->default_gateway_id(),
			),
			$checkout_url
		);
		wp_safe_redirect( $checkout_url );
		exit;
	}

	/** Create a pending EDD test order and a local-only invoice for the selected USDT rail. */
	public function process_payment( $purchase_data ) {
		$context = $this->current_context();
		$product_id = ! empty( $context['product_id'] ) ? absint( $context['product_id'] ) : 0;
		$gateway = isset( $purchase_data['gateway'] ) ? sanitize_key( $purchase_data['gateway'] ) : '';
		$enabled = $this->enabled_network_gateways();
		$networks = $this->network_definitions();

		if (
			! $product_id ||
			! isset( $enabled[ $gateway ], $networks[ $gateway ] ) ||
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

		if ( $item_id !== $product_id || 1 !== $quantity || $price <= 0 || abs( $cart_total - $price ) > 0.00001 || ! is_email( $email ) ) {
			$this->checkout_error();
		}

		$user = wp_get_current_user();
		$purchase_data['status'] = 'pending';
		$purchase_data['mode'] = 'test';
		$purchase_data['gateway'] = $gateway;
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

		$network = $networks[ $gateway ];
		$invoice_id = 'CFOREX-LOCAL-' . absint( $order_id ) . '-' . strtoupper( wp_generate_password( 6, false, false ) );
		edd_update_payment_meta( $order_id, 'cforex_checkout_preview', '1' );
		edd_update_payment_meta( $order_id, 'cforex_preview_product_id', $product_id );
		edd_update_payment_meta( $order_id, 'cforex_preview_owner_id', get_current_user_id() );
		edd_update_payment_meta( $order_id, 'cforex_preview_network', $network['network'] );
		edd_update_payment_meta( $order_id, 'cforex_preview_currency', $network['currency'] );
		edd_update_payment_meta( $order_id, 'cforex_preview_invoice_id', $invoice_id );
		edd_update_payment_meta( $order_id, 'cforex_preview_payment_state', 'pending' );

		$order_ids = get_post_meta( $product_id, self::ORDERS_META, true );
		$order_ids = is_array( $order_ids ) ? array_map( 'absint', $order_ids ) : array();
		$order_ids[] = absint( $order_id );
		update_post_meta( $product_id, self::ORDERS_META, array_values( array_unique( $order_ids ) ) );
		if ( function_exists( 'edd_empty_cart' ) ) {
			edd_empty_cart();
		}

		wp_safe_redirect( $this->invoice_url( $order_id ) );
		exit;
	}

	private function invoice_url( $order_id ) {
		$checkout_url = function_exists( 'cforex_core_get_checkout_url' ) ? cforex_core_get_checkout_url() : home_url( '/' );
		return add_query_arg( 'cforex_local_invoice', absint( $order_id ), $checkout_url );
	}

	private function is_owned_preview_order( $order_id ) {
		$context = $this->current_context();
		$order_id = absint( $order_id );
		if ( empty( $context['product_id'] ) || ! $order_id || ! function_exists( 'edd_get_order' ) ) {
			return false;
		}
		$order = edd_get_order( $order_id );
		return $order
			&& '1' === (string) edd_get_payment_meta( $order_id, 'cforex_checkout_preview' )
			&& absint( edd_get_payment_meta( $order_id, 'cforex_preview_owner_id' ) ) === get_current_user_id()
			&& absint( edd_get_payment_meta( $order_id, 'cforex_preview_product_id' ) ) === absint( $context['product_id'] )
			&& absint( get_post_meta( absint( $context['product_id'] ), self::OWNER_META, true ) ) === get_current_user_id();
	}

	public function protect_local_invoice_page() {
		if ( ! isset( $_GET['cforex_local_invoice'] ) ) {
			return;
		}
		$invoice_value = wp_unslash( $_GET['cforex_local_invoice'] );
		$order_id = is_scalar( $invoice_value ) ? absint( $invoice_value ) : 0;
		if ( ! $this->is_owned_preview_order( $order_id ) ) {
			status_header( 404 );
			nocache_headers();
			wp_die( esc_html__( 'This local payment invoice is not available.', 'cforex-core' ), '', array( 'response' => 404 ) );
		}
	}

	/** Replace the Checkout page body with a protected, theme-styled local invoice. */
	public function render_local_invoice_page( $content ) {
		if (
			is_admin() ||
			! is_main_query() ||
			! in_the_loop() ||
			! isset( $_GET['cforex_local_invoice'] )
		) {
			return $content;
		}
		$invoice_value = wp_unslash( $_GET['cforex_local_invoice'] );
		$order_id = is_scalar( $invoice_value ) ? absint( $invoice_value ) : 0;
		if ( ! $this->is_owned_preview_order( $order_id ) ) {
			return $content;
		}
		$order = edd_get_order( $order_id );
		$gateway = isset( $order->gateway ) ? sanitize_key( $order->gateway ) : '';
		$networks = $this->network_definitions();
		$network = isset( $networks[ $gateway ] ) ? $networks[ $gateway ] : array(
			'chain' => 'Unknown',
			'network' => 'Unknown',
			'label' => 'USDT local test',
		);
		$invoice_id = (string) edd_get_payment_meta( $order_id, 'cforex_preview_invoice_id' );
		$state = 'complete' === $order->status ? 'complete' : 'pending';
		$amount = function_exists( 'edd_currency_filter' ) && function_exists( 'edd_format_amount' )
			? edd_currency_filter( edd_format_amount( $order->total ) )
			: '$' . number_format_i18n( (float) $order->total, 2 );
		$account_url = function_exists( 'cforex_core_get_purchase_history_url' ) ? cforex_core_get_purchase_history_url() : home_url( '/' );
		$receipt_url = function_exists( 'edd_get_receipt_page_uri' ) ? edd_get_receipt_page_uri( $order_id ) : home_url( '/' );
		$refresh_url = $this->invoice_url( $order_id );

		ob_start();
		?>
		<section class="cf-local-invoice" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
			<div class="cf-local-invoice__eyebrow">CFOREX LOCAL PAYMENT GATEWAY · TEST ENVIRONMENT</div>
			<div class="cf-local-invoice__header">
				<div><h1><?php echo 'complete' === $state ? esc_html__( 'Test payment confirmed', 'cforex-core' ) : esc_html__( 'Complete your test payment', 'cforex-core' ); ?></h1>
				<p><?php echo esc_html__( 'This private invoice is generated by the local CFOREX simulator. It does not accept or transfer cryptocurrency.', 'cforex-core' ); ?></p></div>
				<span class="cf-local-invoice__status <?php echo 'complete' === $state ? 'is-paid' : 'is-pending'; ?>"><?php echo 'complete' === $state ? esc_html__( 'TEST PAID', 'cforex-core' ) : esc_html__( 'AWAITING TEST CONFIRMATION', 'cforex-core' ); ?></span>
			</div>
			<div class="cf-local-invoice__summary">
				<div><span><?php echo esc_html__( 'Invoice reference', 'cforex-core' ); ?></span><strong><?php echo esc_html( $invoice_id ); ?></strong></div>
				<div><span><?php echo esc_html__( 'EDD order', 'cforex-core' ); ?></span><strong>#<?php echo esc_html( $order_id ); ?></strong></div>
				<div><span><?php echo esc_html__( 'Order amount', 'cforex-core' ); ?></span><strong><?php echo esc_html( $amount ); ?></strong></div>
				<div><span><?php echo esc_html__( 'Payment asset', 'cforex-core' ); ?></span><strong>USDT</strong></div>
				<div><span><?php echo esc_html__( 'Selected network', 'cforex-core' ); ?></span><strong><?php echo esc_html( $network['chain'] . ' · ' . $network['network'] ); ?></strong></div>
				<div><span><?php echo esc_html__( 'Payment status', 'cforex-core' ); ?></span><strong><?php echo 'complete' === $state ? esc_html__( 'Confirmed in simulator', 'cforex-core' ) : esc_html__( 'Pending', 'cforex-core' ); ?></strong></div>
			</div>
			<?php if ( 'pending' === $state ) : ?>
				<div class="cf-local-invoice__notice"><strong><?php echo esc_html__( 'Local simulation — do not send funds', 'cforex-core' ); ?></strong><p><?php echo esc_html__( 'No blockchain address, QR code or payment quote is generated in local mode. Do not send USDT to any address for this test. The administrator must confirm this test invoice from CFOREX → Payments.', 'cforex-core' ); ?></p></div>
				<div class="cf-local-invoice__actions"><a class="cf-local-invoice__button" href="<?php echo esc_url( $refresh_url ); ?>"><?php echo esc_html__( 'Refresh payment status', 'cforex-core' ); ?></a><a class="cf-local-invoice__link" href="<?php echo esc_url( $account_url ); ?>"><?php echo esc_html__( 'Customer account', 'cforex-core' ); ?></a></div>
			<?php else : ?>
				<div class="cf-local-invoice__notice is-success"><strong><?php echo esc_html__( 'The EDD test order is complete', 'cforex-core' ); ?></strong><p><?php echo esc_html__( 'The simulator has confirmed the test payment and EDD has processed the order. The sample download is now available in the customer account.', 'cforex-core' ); ?></p></div>
				<div class="cf-local-invoice__actions"><a class="cf-local-invoice__button" href="<?php echo esc_url( $receipt_url ); ?>"><?php echo esc_html__( 'View order receipt', 'cforex-core' ); ?></a><a class="cf-local-invoice__link" href="<?php echo esc_url( $account_url ); ?>"><?php echo esc_html__( 'Open customer dashboard and downloads', 'cforex-core' ); ?></a></div>
			<?php endif; ?>
			<p class="cf-local-invoice__footnote"><?php echo esc_html__( 'This is a test-only invoice. It is not proof of an on-chain transfer or a real USDT payment.', 'cforex-core' ); ?></p>
		</section>
		<?php
		return ob_get_clean();
	}

	/** The administrator acts as the local provider callback; only this action can complete the test order. */
	public function confirm_local_payment() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to confirm a local test payment.', 'cforex-core' ), 403 );
		}
		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
		check_admin_referer( 'cforex_confirm_local_payment_' . $order_id );
		if (
			! $this->is_owned_preview_order( $order_id ) ||
			! function_exists( 'edd_update_payment_status' )
		) {
			$this->redirect_to_admin( 'local-payment-confirm-failed' );
		}
		$order = edd_get_order( $order_id );
		$definitions = $this->network_definitions();
		$gateway = $order && isset( $order->gateway ) ? sanitize_key( $order->gateway ) : '';
		$expected_network = isset( $definitions[ $gateway ] ) ? $definitions[ $gateway ] : array();
		if (
			! $order ||
			'pending' !== $order->status ||
			empty( $expected_network ) ||
			(string) edd_get_payment_meta( $order_id, 'cforex_preview_network' ) !== $expected_network['network'] ||
			(string) edd_get_payment_meta( $order_id, 'cforex_preview_currency' ) !== $expected_network['currency'] ||
			'pending' !== (string) edd_get_payment_meta( $order_id, 'cforex_preview_payment_state' )
		) {
			$this->redirect_to_admin( 'local-payment-confirm-failed' );
		}

		self::$suppress_test_mail = true;
		try {
			$updated = edd_update_payment_status( $order_id, 'complete' );
		} finally {
			self::$suppress_test_mail = false;
		}
		$order = function_exists( 'edd_get_order' ) ? edd_get_order( $order_id ) : false;
		if ( ! $updated || ! $order || 'complete' !== $order->status ) {
			$this->redirect_to_admin( 'local-payment-confirm-failed' );
		}
		edd_update_payment_meta( $order_id, 'cforex_preview_payment_state', 'confirmed' );
		edd_update_payment_meta( $order_id, 'cforex_preview_confirmed_by', get_current_user_id() );
		edd_update_payment_meta( $order_id, 'cforex_preview_confirmed_at', time() );
		$this->redirect_to_admin( 'local-payment-confirmed' );
	}

	/** Save local gateway settings separately from the live NOWPayments credentials. */
	public function save_local_simulator_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ), 403 );
		}
		check_admin_referer( 'cforex_save_local_simulator' );
		$settings = cforex_core_get_settings();
		$posted = isset( $_POST['local_simulator_networks'] ) && is_array( $_POST['local_simulator_networks'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['local_simulator_networks'] ) )
			: array();
		$networks = array(
			'trc20' => in_array( 'trc20', $posted, true ) ? 1 : 0,
			'erc20' => in_array( 'erc20', $posted, true ) ? 1 : 0,
			'bep20' => in_array( 'bep20', $posted, true ) ? 1 : 0,
		);
		$requested_enabled = isset( $_POST['local_simulator_enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['local_simulator_enabled'] ) );
		$safe_enabled = self::is_safe_environment() && $requested_enabled && in_array( 1, $networks, true );
		$settings['local_simulator_enabled'] = $safe_enabled ? 1 : 0;
		$settings['local_simulator_networks'] = $networks;
		update_option( 'cforex_core_settings', $settings, false );
		$this->redirect_to_admin( $safe_enabled ? 'local-simulator-saved' : 'local-simulator-saved-disabled' );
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

	/**
	 * Show a local test entry on the public product page only to an administrator.
	 * The form starts the existing private preview session; EDD checkout then
	 * exposes the three selected local USDT networks. Public visitors never see it.
	 */
	public static function get_product_page_preview_html( $download_id ) {
		if (
			! is_user_logged_in() ||
			! current_user_can( 'manage_options' ) ||
			! self::is_safe_environment() ||
			! function_exists( 'edd_get_currency' ) ||
			'USD' !== strtoupper( (string) edd_get_currency() ) ||
			! function_exists( 'cforex_core_bundle_price_is_ready' ) ||
			! cforex_core_bundle_price_is_ready( $download_id )
		) {
			return '';
		}

		$instance = self::instance();
		$config = $instance->simulator_settings();
		$networks = $instance->enabled_network_gateways();
		if ( empty( $config['enabled'] ) || empty( $networks ) ) {
			return '';
		}

		$tiles = '';
		foreach ( $networks as $network ) {
			$tiles .= '<div class="cf-local-test-purchase__network"><b>USDT</b><span>' .
				esc_html( $network['chain'] . ' · ' . $network['network'] ) .
				'</span></div>';
		}

		$form_action = esc_url( admin_url( 'admin-post.php' ) );
		$nonce = wp_nonce_field( 'cforex_start_checkout_preview', '_wpnonce', true, false );
		return '<section class="cf-local-test-purchase" aria-label="' . esc_attr( cforex_core_commerce_text( 'local_test_title' ) ) . '">' .
			'<div class="cf-local-test-purchase__heading"><span class="cf-local-test-purchase__badge">' . esc_html( cforex_core_commerce_text( 'local_test_badge' ) ) . '</span>' .
			'<strong>' . esc_html( cforex_core_commerce_text( 'local_test_title' ) ) . '</strong>' .
			'<p>' . esc_html( cforex_core_commerce_text( 'local_test_description' ) ) . '</p></div>' .
			'<div class="cf-local-test-purchase__networks">' . $tiles . '</div>' .
			'<form method="post" action="' . $form_action . '">' .
			'<input type="hidden" name="action" value="cforex_start_checkout_preview">' . $nonce .
			'<button type="submit" class="cf-local-test-purchase__button">' . esc_html( cforex_core_commerce_text( 'local_test_button' ) ) . '</button></form>' .
			'<p class="cf-local-test-purchase__note">' . esc_html( cforex_core_commerce_text( 'local_test_note' ) ) . '</p>' .
			'</section>';
	}

	public static function render_admin_panel() {
		if ( ! function_exists( 'edd_get_currency' ) ) {
			return;
		}
		$instance = self::instance();
		$user_id = get_current_user_id();
		$product_id = $instance->product_id_for_user( $user_id );
		$config = $instance->simulator_settings();
		$active_networks = $instance->enabled_network_gateways();
		$account_url = function_exists( 'cforex_core_get_purchase_history_url' ) ? cforex_core_get_purchase_history_url() : home_url( '/' );
		$order_ids = $product_id ? get_post_meta( $product_id, self::ORDERS_META, true ) : array();
		$order_ids = is_array( $order_ids ) ? array_reverse( array_values( array_unique( array_map( 'absint', $order_ids ) ) ) ) : array();
		$definitions = $instance->network_definitions();
		?>
		<section class="cforex-admin-panel cforex-checkout-preview">
			<div class="cforex-panel-heading">
				<div><p class="cforex-admin-kicker">PRIVATE LOCAL GATEWAY · TEST ONLY</p><h2>درگاه محلی آزمایشی USDT</h2><p>این درگاه سه شبکه تتر را مانند روش‌های مستقل پرداخت در Checkout نمایش می‌دهد؛ اما هیچ کیف‌پول، API خارجی یا تراکنش بلاک‌چینی ندارد.</p></div>
				<span class="cforex-panel-icon dashicons dashicons-shield-alt"></span>
			</div>
			<div class="cforex-local-gateway-networks">
				<div><b>USDT</b><span>TRON · TRC20</span></div>
				<div><b>USDT</b><span>Ethereum · ERC20</span></div>
				<div><b>USDT</b><span>BNB Smart Chain · BEP20</span></div>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-settings-form cforex-local-gateway-settings">
				<input type="hidden" name="action" value="cforex_save_local_simulator">
				<?php wp_nonce_field( 'cforex_save_local_simulator' ); ?>
				<div class="cforex-local-gateway-settings__heading"><strong>تنظیمات درگاه محلی</strong><span>این تنظیمات مستقل از API Key و IPN Secret درگاه واقعی هستند.</span></div>
				<div class="cforex-network-toggle-grid">
					<label><input type="checkbox" name="local_simulator_networks[]" value="trc20" <?php checked( ! empty( $config['networks']['trc20'] ) ); ?>><span><b>USDT / TRC20</b><small>TRON</small></span></label>
					<label><input type="checkbox" name="local_simulator_networks[]" value="erc20" <?php checked( ! empty( $config['networks']['erc20'] ) ); ?>><span><b>USDT / ERC20</b><small>Ethereum</small></span></label>
					<label><input type="checkbox" name="local_simulator_networks[]" value="bep20" <?php checked( ! empty( $config['networks']['bep20'] ) ); ?>><span><b>USDT / BEP20</b><small>BNB Smart Chain</small></span></label>
				</div>
				<label class="cforex-switch-row"><input type="checkbox" name="local_simulator_enabled" value="1" <?php checked( ! empty( $config['enabled'] ) ); ?> <?php disabled( ! self::is_safe_environment() ); ?>><span class="cforex-switch"></span><span><b>فعال‌سازی درگاه محلی برای تست</b><small>فقط در Local / Development / Staging یا محیط دارای EDD Test Mode فعال می‌شود.</small></span></label>
				<div class="cforex-form-footer"><button type="submit" class="button button-primary">ذخیره تنظیمات درگاه محلی</button><span>شبکه‌های انتخاب‌شده به‌صورت گزینه‌های مستقل در Checkout دیده می‌شوند؛ هیچ تنظیم زنده‌ای تغییر نمی‌کند.</span></div>
			</form>
			<?php if ( ! self::is_safe_environment() ) : ?>
				<div class="cforex-warning">محیط فعلی برای اجرای شبیه‌ساز امن شناخته نشده است. برای جلوگیری از اشتباه، درگاه محلی در این محیط قابل فعال‌سازی نیست.</div>
			<?php elseif ( empty( $config['enabled'] ) || empty( $active_networks ) ) : ?>
				<div class="cforex-warning">برای شروع تست، درگاه محلی را فعال و حداقل یک شبکه را انتخاب کن. هر سه شبکه به‌صورت پیش‌فرض فعال هستند.</div>
			<?php else : ?>
				<div class="cforex-preview-flow">
					<div><b>۱</b><span>Checkout و انتخاب شبکه</span></div>
					<div><b>۲</b><span>فاکتور با وضعیت Pending</span></div>
					<div><b>۳</b><span>تأیید پرداخت از پنل مدیر</span></div>
					<div><b>۴</b><span>رسید، حساب و دانلود ZIP</span></div>
				</div>
				<p class="cforex-preview-note">این فرایند از محصول و فایل نمونهٔ خصوصی استفاده می‌کند. پس از پرداخت آزمایشی، EDD همان وضعیت تکمیل، دسترسی دانلود و تاریخچه سفارش را ثبت می‌کند. با همان حساب مدیر وارد بمان.</p>
				<div class="cforex-admin-action-form">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="cforex_start_checkout_preview">
						<?php wp_nonce_field( 'cforex_start_checkout_preview' ); ?>
						<button type="submit" class="button button-primary">شروع تست کامل پرداخت USDT</button>
					</form>
					<a class="button button-secondary" href="<?php echo esc_url( $account_url ); ?>" target="_blank" rel="noopener">مشاهده داشبورد مشتری</a>
				</div>
			<?php endif; ?>
			<?php
			$displayed = 0;
			foreach ( $order_ids as $order_id ) :
				if ( ! $instance->is_owned_preview_order( $order_id ) ) {
					continue;
				}
				$order = edd_get_order( $order_id );
				$gateway = isset( $order->gateway ) ? sanitize_key( $order->gateway ) : '';
				$network = isset( $definitions[ $gateway ] ) ? $definitions[ $gateway ] : array( 'label' => 'USDT local test', 'network' => 'N/A' );
				$amount = function_exists( 'edd_currency_filter' ) && function_exists( 'edd_format_amount' )
					? edd_currency_filter( edd_format_amount( $order->total ) )
					: '$' . number_format_i18n( (float) $order->total, 2 );
				$invoice_url = $instance->invoice_url( $order_id );
				$displayed++;
				if ( $displayed > 10 ) { break; }
				?>
				<div class="cforex-local-invoice-row">
					<div class="cforex-local-invoice-row__main"><b>سفارش #<?php echo esc_html( $order_id ); ?> · <?php echo esc_html( $network['label'] ); ?></b><span><?php echo esc_html( $amount ); ?> · <?php echo esc_html( function_exists( 'edd_get_payment_status_label' ) ? edd_get_payment_status_label( $order->status ) : $order->status ); ?></span><a href="<?php echo esc_url( $invoice_url ); ?>" target="_blank" rel="noopener">مشاهده فاکتور محلی</a></div>
					<?php if ( 'pending' === $order->status ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="cforex_confirm_local_payment">
							<input type="hidden" name="order_id" value="<?php echo esc_attr( $order_id ); ?>">
							<?php wp_nonce_field( 'cforex_confirm_local_payment_' . $order_id ); ?>
							<button type="submit" class="button button-primary">تأیید پرداخت آزمایشی</button>
						</form>
					<?php else : ?>
						<span class="cforex-local-invoice-row__complete">تأیید شده در شبیه‌ساز</span>
					<?php endif; ?>
				</div>
				<?php
			endforeach;
			?>
			<?php if ( $product_id ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-admin-action-form" onsubmit="return confirm('تمام سفارش‌های آزمایشی این مدیر، محصول موقت و ZIP نمونه حذف می‌شوند. محصول اصلی CFOREX Atlas تغییری نمی‌کند. ادامه می‌دهید؟');">
					<input type="hidden" name="action" value="cforex_cleanup_checkout_preview">
					<?php wp_nonce_field( 'cforex_cleanup_checkout_preview' ); ?>
					<button type="submit" class="button button-secondary">پاک‌سازی سفارش‌ها و فایل‌های آزمایشی</button>
					<span>این عملیات فقط داده‌های علامت‌گذاری‌شده به‌عنوان CFOREX Preview همین حساب مدیر را حذف می‌کند.</span>
				</form>
			<?php endif; ?>
		</section>
		<?php
	}
}

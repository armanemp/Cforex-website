<?php
/**
 * Merchant settings UI and fixed supported-asset metadata.
 */
defined( 'ABSPATH' ) || exit;
final class DUSDT_Settings {
	const OPTION = 'dusdt_settings';
	const NETWORKS = array( 'tron', 'ethereum', 'bsc' );
	const RPC_HEALTH_TTL = 86400;
	private static $defaults = array(
		'tron' => array( 'enabled' => 0, 'rpc_url' => 'https://api.trongrid.io', 'rpc_urls' => array( 'https://api.trongrid.io' ), 'api_key' => '', 'confirmations' => 1, 'addresses' => array() ),
		'ethereum' => array( 'enabled' => 0, 'rpc_url' => '', 'rpc_urls' => array(), 'api_key' => '', 'confirmations' => 12, 'addresses' => array() ),
		'bsc' => array( 'enabled' => 0, 'rpc_url' => '', 'rpc_urls' => array(), 'api_key' => '', 'confirmations' => 15, 'addresses' => array() ),
	);

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_dusdt_save_settings', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_dusdt_test_network', array( __CLASS__, 'test_network' ) );
		add_action( 'admin_notices', array( __CLASS__, 'dependency_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	public static function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_direct-usdt-gateway' !== $hook ) return;
		$path = DUSDT_PATH . 'assets/css/admin.css';
		$version = file_exists( $path ) ? (string) filemtime( $path ) : DUSDT_VERSION;
		wp_enqueue_style( 'dusdt-admin', DUSDT_URL . 'assets/css/admin.css', array(), $version );
	}

	public static function edd_compatible() {
		return class_exists( '\\EDD\\Gateways\\Gateway' ) && defined( 'EDD_VERSION' ) && version_compare( EDD_VERSION, '3.3.9', '>=' );
	}

	public static function dependency_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['page'] ) || 'direct-usdt-gateway' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) return;
		if ( ! self::edd_compatible() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Direct USDT Gateway requires Easy Digital Downloads 3.3.9 or later. Checkout methods remain unavailable until a compatible EDD version is active.', 'direct-usdt-gateway' ) . '</p></div>';
			return;
		}
		if ( ! self::is_public_https_site() ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'HTTPS is required before Direct USDT checkout can be enabled.', 'direct-usdt-gateway' ) . '</p></div>';
		}
		if ( ! DUSDT_Installer::tables_ready() ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The Direct USDT database tables are missing. Check database permissions and reload this page after correcting the issue.', 'direct-usdt-gateway' ) . '</p></div>';
		}
		if ( function_exists( 'edd_get_option' ) ) {
			$checkout_page = absint( edd_get_option( 'purchase_page', 0 ) );
			$confirmation_page = absint( edd_get_option( 'confirmation_page', edd_get_option( 'success_page', 0 ) ) );
			if ( ! $checkout_page || 'publish' !== get_post_status( $checkout_page ) || ! $confirmation_page || 'publish' !== get_post_status( $confirmation_page ) ) {
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'Publish the EDD Checkout and Confirmation pages in Easy Digital Downloads settings before enabling this gateway.', 'direct-usdt-gateway' ) . '</p></div>';
			}
		}
	}

	public static function all() {
		$settings = self::$defaults;
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) return $settings;
		foreach ( self::NETWORKS as $network ) {
			if ( ! isset( $saved[ $network ] ) || ! is_array( $saved[ $network ] ) ) continue;
			$settings[ $network ] = array_merge( $settings[ $network ], $saved[ $network ] );
			if ( ! array_key_exists( 'rpc_urls', $saved[ $network ] ) && ! empty( $saved[ $network ]['rpc_url'] ) ) {
				$settings[ $network ]['rpc_urls'] = array( $saved[ $network ]['rpc_url'] );
			}
		}
		return $settings;
	}
	public static function network( $network ) {
		$all = self::all();
		return isset( $all[ $network ] ) ? $all[ $network ] : array();
	}
	public static function rpc_urls( $config ) {
		$raw = isset( $config['rpc_urls'] ) && is_array( $config['rpc_urls'] ) ? $config['rpc_urls'] : array();
		if ( empty( $raw ) && ! empty( $config['rpc_url'] ) ) $raw = array( $config['rpc_url'] );
		$urls = array();
		foreach ( $raw as $value ) {
			$url = esc_url_raw( trim( (string) $value ), array( 'https' ) );
			$parts = wp_parse_url( $url );
			if ( ! $url || ! is_array( $parts ) || empty( $parts['host'] ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) ) continue;
			$urls[] = $url;
		}
		return array_slice( array_values( array_unique( $urls ) ), 0, 3 );
	}

	public static function token_contract( $network ) {
		$contracts = array(
			'tron' => 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t',
			'ethereum' => '0xdAC17F958D2ee523a2206206994597C13D831ec7',
			'bsc' => '0x55d398326f99059fF775485246999027B3197955',
		);
		return $contracts[ $network ] ?? '';
	}
	public static function decimals( $network ) { return 'bsc' === $network ? 18 : 6; }
	public static function asset_symbol( $network ) { return 'bsc' === $network ? 'BSC-USD' : 'USDT'; }
	public static function chain_id( $network ) { return 'ethereum' === $network ? 1 : ( 'bsc' === $network ? 56 : 0 ); }
	public static function network_label( $network ) {
		$labels = array(
			'tron' => __( 'TRON — USDT / TRC20', 'direct-usdt-gateway' ),
			'ethereum' => __( 'Ethereum — USDT / ERC20', 'direct-usdt-gateway' ),
			'bsc' => __( 'BNB Smart Chain — Binance-Peg BSC-USD / BEP20', 'direct-usdt-gateway' ),
		);
		return $labels[ $network ] ?? $network;
	}
	public static function valid_wallet_address( $network, $address ) {
		if ( 'tron' === $network ) return (bool) preg_match( '/^T[1-9A-HJ-NP-Za-km-z]{33}$/', $address );
		return in_array( $network, array( 'ethereum', 'bsc' ), true ) && (bool) preg_match( '/^0x[a-fA-F0-9]{40}$/', $address );
	}
	public static function is_public_https_site() {
		$parts = wp_parse_url( home_url() );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) ) return false;
		$host = strtolower( rtrim( (string) $parts['host'], '.' ) );
		if ( in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true ) || preg_match( '/\.(local|test|example|invalid|localhost)$/', $host ) ) return false;
		if ( filter_var( $host, FILTER_VALIDATE_IP ) && ! filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) return false;
		return false !== strpos( $host, '.' );
	}

	public static function global_checks() {
		$edd_installed = function_exists( 'edd_get_currency' );
		$cart_id = $edd_installed && function_exists( 'edd_get_option' ) ? absint( edd_get_option( 'cart_page', 0 ) ) : 0;
		$checkout_id = $edd_installed && function_exists( 'edd_get_option' ) ? absint( edd_get_option( 'purchase_page', 0 ) ) : 0;
		$receipt_id = $edd_installed && function_exists( 'edd_get_option' ) ? absint( edd_get_option( 'success_page', 0 ) ) : 0;
		$confirmation_id = $edd_installed && function_exists( 'edd_get_option' ) ? absint( edd_get_option( 'confirmation_page', 0 ) ) : 0;
		$cart_ok = $cart_id && 'publish' === get_post_status( $cart_id );
		$checkout_ok = $checkout_id && 'publish' === get_post_status( $checkout_id );
		$receipt_ok = $receipt_id && 'publish' === get_post_status( $receipt_id );
		$confirmation_ok = $confirmation_id && 'publish' === get_post_status( $confirmation_id );
		$currency_ok = $edd_installed && 'USD' === strtoupper( (string) edd_get_currency() );
		$live_mode = ! function_exists( 'edd_is_test_mode' ) || ! edd_is_test_mode();
		$cron_ok = ! ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON );

		return array(
			'edd' => array( 'label' => __( 'Easy Digital Downloads', 'direct-usdt-gateway' ), 'ok' => $edd_installed, 'detail' => $edd_installed ? ( defined( 'EDD_VERSION' ) ? 'EDD ' . EDD_VERSION : __( 'Installed and active', 'direct-usdt-gateway' ) ) : __( 'Install and activate EDD first.', 'direct-usdt-gateway' ), 'url' => admin_url( 'plugin-install.php?s=easy+digital+downloads&tab=search&type=term' ) ),
			'compatibility' => array( 'label' => __( 'EDD gateway API', 'direct-usdt-gateway' ), 'ok' => self::edd_compatible(), 'detail' => self::edd_compatible() ? __( 'Compatible gateway API detected.', 'direct-usdt-gateway' ) : __( 'EDD 3.3.9 or later with the gateway class API is required.', 'direct-usdt-gateway' ), 'url' => admin_url( 'plugins.php' ) ),
			'https' => array( 'label' => __( 'Public HTTPS domain', 'direct-usdt-gateway' ), 'ok' => self::is_public_https_site(), 'detail' => self::is_public_https_site() ? home_url() : __( 'Use a public domain with a valid HTTPS certificate; localhost and test domains are blocked.', 'direct-usdt-gateway' ), 'url' => admin_url( 'options-general.php' ) ),
			'database' => array( 'label' => __( 'Gateway database tables', 'direct-usdt-gateway' ), 'ok' => DUSDT_Installer::tables_ready(), 'detail' => DUSDT_Installer::tables_ready() ? __( 'Address pool and transaction protection tables are available.', 'direct-usdt-gateway' ) : __( 'Required database tables are missing; reactivate the plugin after checking database permissions.', 'direct-usdt-gateway' ), 'url' => admin_url( 'plugins.php' ) ),
			'currency' => array( 'label' => __( 'Store currency', 'direct-usdt-gateway' ), 'ok' => $currency_ok, 'detail' => $currency_ok ? __( 'USD', 'direct-usdt-gateway' ) : __( 'Set the EDD store currency to USD.', 'direct-usdt-gateway' ), 'url' => admin_url( 'edit.php?post_type=download&page=edd-settings&tab=general' ) ),
			'live' => array( 'label' => __( 'Live payment mode', 'direct-usdt-gateway' ), 'ok' => $live_mode, 'detail' => $live_mode ? __( 'EDD test mode is off.', 'direct-usdt-gateway' ) : __( 'Turn off EDD test mode before enabling real transfers.', 'direct-usdt-gateway' ), 'url' => admin_url( 'edit.php?post_type=download&page=edd-settings&tab=general' ) ),
			'cart' => array( 'label' => __( 'Cart page', 'direct-usdt-gateway' ), 'ok' => (bool) $cart_ok, 'detail' => $cart_ok ? get_the_title( $cart_id ) : __( 'Assign and publish the EDD Cart page.', 'direct-usdt-gateway' ), 'url' => $cart_id ? get_edit_post_link( $cart_id, 'raw' ) : admin_url( 'edit.php?post_type=page' ) ),
			'checkout' => array( 'label' => __( 'Checkout page', 'direct-usdt-gateway' ), 'ok' => (bool) $checkout_ok, 'detail' => $checkout_ok ? get_the_title( $checkout_id ) : __( 'Assign and publish the EDD Checkout page.', 'direct-usdt-gateway' ), 'url' => $checkout_id ? get_edit_post_link( $checkout_id, 'raw' ) : admin_url( 'edit.php?post_type=page' ) ),
			'confirmation' => array( 'label' => __( 'Confirmation page', 'direct-usdt-gateway' ), 'ok' => (bool) $confirmation_ok, 'detail' => $confirmation_ok ? get_the_title( $confirmation_id ) : __( 'Assign and publish the EDD Confirmation page.', 'direct-usdt-gateway' ), 'url' => $confirmation_id ? get_edit_post_link( $confirmation_id, 'raw' ) : admin_url( 'edit.php?post_type=page' ) ),
			'receipt' => array( 'label' => __( 'Order receipt page', 'direct-usdt-gateway' ), 'ok' => (bool) $receipt_ok, 'detail' => $receipt_ok ? get_the_title( $receipt_id ) : __( 'Assign and publish the EDD Order Receipt page.', 'direct-usdt-gateway' ), 'url' => $receipt_id ? get_edit_post_link( $receipt_id, 'raw' ) : admin_url( 'edit.php?post_type=page' ) ),
			'cron' => array( 'label' => __( 'Scheduled verification retries', 'direct-usdt-gateway' ), 'ok' => $cron_ok, 'warning' => ! $cron_ok, 'detail' => $cron_ok ? __( 'WP-Cron is enabled. Keep scheduled events running on this host.', 'direct-usdt-gateway' ) : __( 'DISABLE_WP_CRON is set. Configure a working cPanel/system cron once per minute.', 'direct-usdt-gateway' ), 'url' => admin_url( 'options-general.php' ) ),
		);
	}

	/** Return the latest saved live RPC check for a mainnet network. */
	public static function rpc_health( $network ) {
		if ( ! in_array( $network, self::NETWORKS, true ) ) {
			return array();
		}
		$health = get_transient( 'dusdt_rpc_health_' . $network );
		return is_array( $health ) ? $health : array();
	}

	/** A successful RPC check remains valid for one day; a settings save clears it. */
	public static function rpc_health_is_ready( $network ) {
		$health = self::rpc_health( $network );
		return ! empty( $health['ok'] )
			&& ! empty( $health['checked_at'] )
			&& ( time() - absint( $health['checked_at'] ) ) <= self::RPC_HEALTH_TTL;
	}

	/** Persist a provider test without storing credentials or full secret-bearing URLs. */
	private static function store_rpc_health( $network, $result ) {
		$network = sanitize_key( $network );
		if ( ! in_array( $network, self::NETWORKS, true ) ) {
			return;
		}
		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			$health = array(
				'ok'           => false,
				'network'      => $network,
				'checked_at'   => time(),
				'message'      => sanitize_text_field( $result->get_error_message() ),
				'failed_hosts' => is_array( $data ) && isset( $data['failed_hosts'] ) ? array_map( 'sanitize_text_field', (array) $data['failed_hosts'] ) : array(),
			);
		} else {
			$health = array(
				'ok'                => ! empty( $result['ok'] ),
				'network'           => $network,
				'checked_at'        => absint( $result['checked_at'] ?? time() ),
				'healthy_endpoints' => isset( $result['healthy_endpoints'] ) && is_array( $result['healthy_endpoints'] ) ? $result['healthy_endpoints'] : array(),
				'failed_hosts'      => isset( $result['failed_hosts'] ) && is_array( $result['failed_hosts'] ) ? array_map( 'sanitize_text_field', $result['failed_hosts'] ) : array(),
			);
		}
		set_transient( 'dusdt_rpc_health_' . $network, $health, self::RPC_HEALTH_TTL );
	}

	public static function network_status( $network ) {
		$config = self::network( $network );
		$rpc_urls = self::rpc_urls( $config );
		$tables_ready = DUSDT_Installer::tables_ready();
		$available = $tables_ready ? DUSDT_Address_Pool::available_count( $network ) : 0;
		$assigned = $tables_ready ? DUSDT_Address_Pool::assigned_count( $network ) : 0;
		$gateway_id = array( 'tron' => 'dusdt_tron', 'ethereum' => 'dusdt_ethereum', 'bsc' => 'dusdt_bsc' )[ $network ] ?? '';
		$method_active = $gateway_id && function_exists( 'edd_is_gateway_active' ) ? (bool) edd_is_gateway_active( $gateway_id ) : false;
		$rpc_health = self::rpc_health( $network );
		$healthy_count = ! empty( $rpc_health['healthy_endpoints'] ) && is_array( $rpc_health['healthy_endpoints'] ) ? count( $rpc_health['healthy_endpoints'] ) : 0;
		return array(
			'enabled' => ! empty( $config['enabled'] ),
			'rpc_count' => count( $rpc_urls ),
			'rpc_ok' => self::rpc_health_is_ready( $network ),
			'rpc_checked_at' => absint( $rpc_health['checked_at'] ?? 0 ),
			'rpc_healthy_count' => $healthy_count,
			'rpc_message' => isset( $rpc_health['message'] ) ? sanitize_text_field( $rpc_health['message'] ) : '',
			'available' => $available,
			'assigned' => $assigned,
			'method_active' => $method_active,
			'ready' => self::is_network_ready( $network ),
			'asset' => self::asset_symbol( $network ),
			'contract' => self::token_contract( $network ),
		);
	}

	public static function is_network_ready( $network ) {
		if ( ! in_array( $network, self::NETWORKS, true ) || ! self::edd_compatible() ) return false;
		if ( ! self::is_public_https_site() || ! DUSDT_Installer::tables_ready() ) return false;
		if ( ! function_exists( 'edd_get_currency' ) || 'USD' !== strtoupper( (string) edd_get_currency() ) ) return false;
		if ( function_exists( 'edd_is_test_mode' ) && edd_is_test_mode() ) return false;
		if ( ! function_exists( 'edd_get_option' ) ) return false;
		$page_options = array( 'cart_page', 'purchase_page', 'success_page', 'confirmation_page' );
		foreach ( $page_options as $option ) {
			$page_id = absint( edd_get_option( $option, 0 ) );
			if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) return false;
		}
		$config = self::network( $network );
		if ( empty( $config['enabled'] ) || empty( self::rpc_urls( $config ) ) || ! self::rpc_health_is_ready( $network ) ) return false;
		return DUSDT_Address_Pool::available_count( $network ) > 0;
	}
	public static function all_networks_ready() {
		foreach ( self::NETWORKS as $network ) {
			if ( ! self::is_network_ready( $network ) ) return false;
		}
		return true;
	}

	public static function menu() {
		add_options_page( __( 'Direct USDT Gateway', 'direct-usdt-gateway' ), __( 'Direct USDT Gateway', 'direct-usdt-gateway' ), 'manage_options', 'direct-usdt-gateway', array( __CLASS__, 'render' ) );
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'You are not allowed to manage payment settings.', 'direct-usdt-gateway' ) );
		check_admin_referer( 'dusdt_save_settings' );
		$input = isset( $_POST['networks'] ) && is_array( $_POST['networks'] ) ? wp_unslash( $_POST['networks'] ) : array();
		$settings = self::all();

		foreach ( array( 'tron', 'ethereum', 'bsc' ) as $network ) {
			$raw = isset( $input[ $network ] ) && is_array( $input[ $network ] ) ? $input[ $network ] : array();
			$rpc_text = isset( $raw['rpc_urls'] ) ? sanitize_textarea_field( $raw['rpc_urls'] ) : ( isset( $raw['rpc_url'] ) ? sanitize_textarea_field( $raw['rpc_url'] ) : '' );
			$rpc_urls = self::rpc_urls( array( 'rpc_urls' => preg_split( '/\r\n|\r|\n/', $rpc_text ) ) );
			$rpc = $rpc_urls[0] ?? '';
			$text = isset( $raw['addresses'] ) ? sanitize_textarea_field( $raw['addresses'] ) : '';
			$addresses = array_values( array_unique( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $text ) ) ) ) );
			$addresses = array_values( array_filter( $addresses, function( $address ) use ( $network ) {
				return self::valid_wallet_address( $network, $address );
			} ) );
			$settings[ $network ] = array(
				'enabled' => ! empty( $raw['enabled'] ) ? 1 : 0,
				'rpc_url' => $rpc,
				'rpc_urls' => $rpc_urls,
				'api_key' => 'tron' === $network && ! empty( $raw['api_key'] )
					? sanitize_text_field( $raw['api_key'] )
					: ( 'tron' === $network ? (string) ( $settings['tron']['api_key'] ?? '' ) : '' ),
				'confirmations' => 'tron' === $network ? 1 : max( 1, min( 10000, absint( $raw['confirmations'] ?? 12 ) ) ),
				'addresses' => $addresses,
			);
			DUSDT_Address_Pool::sync( $network, $addresses );
		}
		update_option( self::OPTION, $settings, false );
		foreach ( self::NETWORKS as $network ) {
			delete_transient( 'dusdt_rpc_health_' . $network );
		}

		$test_network = isset( $_POST['test_network'] ) ? sanitize_key( wp_unslash( $_POST['test_network'] ) ) : '';
		$redirect_args = array(
			'page' => 'direct-usdt-gateway',
			'settings-updated' => '1',
		);
		if ( in_array( $test_network, self::NETWORKS, true ) ) {
			$result = DUSDT_Chain_Verifier::test_rpc_connection( $test_network, self::network( $test_network ) );
			self::store_rpc_health( $test_network, $result );
			$redirect_args['rpc-tested'] = $test_network;
			$redirect_args['rpc-result'] = is_wp_error( $result ) ? 'failed' : 'success';
		}
		wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'options-general.php' ) ) );
		exit;
	}

	/** Run a connection check using the saved network configuration. */
	public static function test_network() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to test payment network settings.', 'direct-usdt-gateway' ) );
		}
		check_admin_referer( 'dusdt_test_network' );
		$network = isset( $_POST['network'] ) ? sanitize_key( wp_unslash( $_POST['network'] ) ) : '';
		if ( ! in_array( $network, self::NETWORKS, true ) ) {
			wp_safe_redirect( add_query_arg( 'page', 'direct-usdt-gateway', admin_url( 'options-general.php' ) ) );
			exit;
		}
		$result = DUSDT_Chain_Verifier::test_rpc_connection( $network, self::network( $network ) );
		self::store_rpc_health( $network, $result );
		$redirect = array(
			'page' => 'direct-usdt-gateway',
			'rpc-tested' => $network,
			'rpc-result' => is_wp_error( $result ) ? 'failed' : 'success',
		);
		wp_safe_redirect( add_query_arg( $redirect, admin_url( 'options-general.php' ) ) );
		exit;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) return;
		$settings = self::all();
		$checks = self::global_checks();
		$networks = array();
		foreach ( self::NETWORKS as $network ) $networks[ $network ] = self::network_status( $network );
		$all_ready = self::all_networks_ready();
		$edd_payments_url = admin_url( 'edit.php?post_type=download&page=edd-settings&tab=payments' );
		?>
		<div class="wrap dusdt-admin" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>" lang="<?php echo esc_attr( determine_locale() ); ?>">
			<header class="dusdt-hero"><div class="dusdt-hero__brand"><span class="dusdt-hero__mark" aria-hidden="true">₮</span><div><p class="dusdt-eyebrow"><?php esc_html_e( 'SELF-HOSTED PAYMENT GATEWAY', 'direct-usdt-gateway' ); ?></p><h1><?php esc_html_e( 'Direct USDT Gateway', 'direct-usdt-gateway' ); ?></h1><p><?php esc_html_e( 'Direct wallet settlement with server-side on-chain verification. No wallet custody, private keys or seed phrases.', 'direct-usdt-gateway' ); ?></p></div></div><span class="dusdt-version">v<?php echo esc_html( DUSDT_VERSION ); ?></span></header>
			<?php if ( isset( $_GET['settings-updated'] ) ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Gateway settings were saved.', 'direct-usdt-gateway' ); ?></p></div><?php endif; ?>
			<?php if ( isset( $_GET['rpc-tested'], $_GET['rpc-result'] ) ) : ?><div class="notice <?php echo 'success' === sanitize_key( wp_unslash( $_GET['rpc-result'] ) ) ? 'notice-success' : 'notice-error'; ?> is-dismissible"><p><?php
				$tested_network = sanitize_key( wp_unslash( $_GET['rpc-tested'] ) );
				if ( in_array( $tested_network, self::NETWORKS, true ) ) {
					echo esc_html( self::network_label( $tested_network ) . ' — ' . ( 'success' === sanitize_key( wp_unslash( $_GET['rpc-result'] ) ) ? __( 'Live mainnet connection verified.', 'direct-usdt-gateway' ) : __( 'Mainnet connection check failed. Review the RPC/API endpoint and credentials.', 'direct-usdt-gateway' ) ) );
				}
			?></p></div><?php endif; ?>
			<section class="dusdt-summary-grid" aria-label="<?php esc_attr_e( 'Gateway status', 'direct-usdt-gateway' ); ?>">
				<article class="dusdt-summary-card"><span><?php esc_html_e( 'Network configuration', 'direct-usdt-gateway' ); ?></span><strong><?php echo esc_html( count( array_filter( $networks, static function( $item ) { return $item['ready']; } ) ) . ' / 3' ); ?></strong><small><?php esc_html_e( 'Networks ready for EDD checkout', 'direct-usdt-gateway' ); ?></small></article>
				<article class="dusdt-summary-card"><span><?php esc_html_e( 'Unused receiving addresses', 'direct-usdt-gateway' ); ?></span><strong><?php echo esc_html( (string) array_sum( array_column( $networks, 'available' ) ) ); ?></strong><small><?php esc_html_e( 'Addresses available across all networks', 'direct-usdt-gateway' ); ?></small></article>
				<article class="dusdt-summary-card"><span><?php esc_html_e( 'EDD payment methods', 'direct-usdt-gateway' ); ?></span><strong><?php echo esc_html( count( array_filter( $networks, static function( $item ) { return $item['method_active']; } ) ) . ' / 3' ); ?></strong><small><?php esc_html_e( 'Methods enabled in Downloads → Settings → Payments', 'direct-usdt-gateway' ); ?></small></article>
			</section>
			<section class="dusdt-panel">
				<div class="dusdt-section-heading"><div><p class="dusdt-eyebrow"><?php esc_html_e( 'BEFORE ACCEPTING PAYMENTS', 'direct-usdt-gateway' ); ?></p><h2><?php esc_html_e( 'Store readiness checklist', 'direct-usdt-gateway' ); ?></h2></div><span class="dusdt-readiness <?php echo $all_ready ? 'is-ready' : 'is-pending'; ?>"><?php echo $all_ready ? esc_html__( 'All networks configured', 'direct-usdt-gateway' ) : esc_html__( 'Setup incomplete', 'direct-usdt-gateway' ); ?></span></div>
				<div class="dusdt-check-grid"><?php foreach ( $checks as $check ) : ?><div class="dusdt-check-item <?php echo ! empty( $check['ok'] ) ? 'is-done' : ( ! empty( $check['warning'] ) ? 'is-warning' : 'is-blocked' ); ?>"><span class="dusdt-check-icon" aria-hidden="true"><?php echo ! empty( $check['ok'] ) ? '✓' : ( ! empty( $check['warning'] ) ? '!' : '×' ); ?></span><div><strong><?php echo esc_html( $check['label'] ); ?></strong><small><?php echo esc_html( $check['detail'] ); ?></small></div><?php if ( ! empty( $check['url'] ) ) : ?><a href="<?php echo esc_url( $check['url'] ); ?>"><?php esc_html_e( 'Open', 'direct-usdt-gateway' ); ?></a><?php endif; ?></div><?php endforeach; ?></div>
				<p class="dusdt-help"><?php esc_html_e( 'The WP-Cron check is informational: if DISABLE_WP_CRON is enabled, a working cPanel/system cron must call wp-cron.php every minute.', 'direct-usdt-gateway' ); ?></p>
			</section>
			<section class="dusdt-panel">
				<div class="dusdt-section-heading"><div><p class="dusdt-eyebrow"><?php esc_html_e( 'NETWORKS & ASSETS', 'direct-usdt-gateway' ); ?></p><h2><?php esc_html_e( 'Receiving network status', 'direct-usdt-gateway' ); ?></h2><p><?php if ( 0 === strpos( determine_locale(), 'fa' ) ) : ?>این بخش آمادگی هر شبکه برای پذیرش پرداخت را نشان می‌دهد. تعداد RPC فقط نشانی‌های ثبت‌شده است و سلامت آنلاین سرویس‌دهنده را آزمایش نمی‌کند.<?php else : ?>This section shows each network's payment readiness. RPC counts list configured endpoints; they do not test live provider uptime.<?php endif; ?></p></div><a class="button button-secondary" href="<?php echo esc_url( $edd_payments_url ); ?>"><?php esc_html_e( 'EDD payment methods', 'direct-usdt-gateway' ); ?></a></div>
				<div class="dusdt-network-grid"><?php foreach ( self::NETWORKS as $network ) : $status = $networks[ $network ]; ?><article class="dusdt-network-card <?php echo $status['ready'] ? 'is-ready' : 'is-pending'; ?>"><div class="dusdt-network-card__top"><div><span class="dusdt-network-code"><?php echo esc_html( strtoupper( $network ) ); ?></span><h3><?php echo esc_html( self::network_label( $network ) ); ?></h3></div><span class="dusdt-state"><?php echo $status['ready'] ? esc_html__( 'Ready', 'direct-usdt-gateway' ) : esc_html__( 'Not ready', 'direct-usdt-gateway' ); ?></span></div><div class="dusdt-network-metrics"><span><?php esc_html_e( 'RPC endpoints', 'direct-usdt-gateway' ); ?><b><?php echo esc_html( (string) $status['rpc_count'] ); ?> / 3</b></span><span><?php esc_html_e( 'Live RPC test', 'direct-usdt-gateway' ); ?><b><?php echo $status['rpc_ok'] ? esc_html( (string) $status['rpc_healthy_count'] . ' ' . __( 'connected', 'direct-usdt-gateway' ) ) : esc_html__( 'Not verified', 'direct-usdt-gateway' ); ?></b></span><span><?php esc_html_e( 'Unused addresses', 'direct-usdt-gateway' ); ?><b><?php echo esc_html( (string) $status['available'] ); ?></b></span><span><?php esc_html_e( 'Assigned addresses', 'direct-usdt-gateway' ); ?><b><?php echo esc_html( (string) $status['assigned'] ); ?></b></span><span><?php esc_html_e( 'EDD method', 'direct-usdt-gateway' ); ?><b><?php echo $status['method_active'] ? esc_html__( 'Enabled', 'direct-usdt-gateway' ) : esc_html__( 'Disabled', 'direct-usdt-gateway' ); ?></b></span></div>
					<?php if ( $status['rpc_checked_at'] ) : ?><small class="dusdt-rpc-checked"><?php esc_html_e( 'Last provider check:', 'direct-usdt-gateway' ); ?> <?php echo esc_html( wp_date( 'Y-m-d H:i:s', $status['rpc_checked_at'] ) ); ?></small><?php endif; ?><p class="dusdt-contract"><code dir="ltr"><?php echo esc_html( $status['contract'] ); ?></code></p></article><?php endforeach; ?></div>
			</section>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dusdt-panel dusdt-settings-form">
				<div class="dusdt-section-heading"><div><p class="dusdt-eyebrow"><?php esc_html_e( 'MERCHANT CONFIGURATION', 'direct-usdt-gateway' ); ?></p><h2><?php esc_html_e( 'Network endpoints and receiving addresses', 'direct-usdt-gateway' ); ?></h2><p><?php esc_html_e( 'Use public HTTPS RPC/API endpoints and public receiving addresses only. Never enter private keys or seed phrases.', 'direct-usdt-gateway' ); ?></p></div></div>
				<input type="hidden" name="action" value="dusdt_save_settings"><?php wp_nonce_field( 'dusdt_save_settings' ); ?>
				<div class="dusdt-network-settings"><?php foreach ( self::NETWORKS as $network ) : $config = $settings[ $network ]; $status = $networks[ $network ]; ?>
					<section class="dusdt-network-settings__item">
						<div class="dusdt-network-settings__heading"><div><span class="dusdt-network-code"><?php echo esc_html( strtoupper( $network ) ); ?></span><h3><?php echo esc_html( self::network_label( $network ) ); ?></h3><small><?php echo esc_html( $status['asset'] ); ?> · <?php echo esc_html( (string) self::decimals( $network ) ); ?> <?php esc_html_e( 'decimals', 'direct-usdt-gateway' ); ?></small></div><label class="dusdt-switch"><input type="checkbox" name="networks[<?php echo esc_attr( $network ); ?>][enabled]" value="1" <?php checked( ! empty( $config['enabled'] ) ); ?>><span></span><b><?php esc_html_e( 'Enable network', 'direct-usdt-gateway' ); ?></b></label></div>
						<div class="dusdt-form-grid">
							<div class="dusdt-field dusdt-field--full"><label for="dusdt-rpc-<?php echo esc_attr( $network ); ?>"><?php esc_html_e( 'HTTPS RPC / API endpoints (one per line)', 'direct-usdt-gateway' ); ?></label><textarea class="large-text code" rows="3" id="dusdt-rpc-<?php echo esc_attr( $network ); ?>" name="networks[<?php echo esc_attr( $network ); ?>][rpc_urls]" dir="ltr"><?php echo esc_textarea( implode( "\n", self::rpc_urls( $config ) ) ); ?></textarea><small><?php esc_html_e( 'Up to three independent HTTPS providers. Ethereum and BNB require JSON-RPC endpoints. TRON uses a TRON HTTP API base URL.', 'direct-usdt-gateway' ); ?></small></div>
							<?php if ( 'tron' === $network ) : ?><div class="dusdt-field"><label for="dusdt-tron-key"><?php esc_html_e( 'TRON provider API key (optional)', 'direct-usdt-gateway' ); ?></label><input class="regular-text" type="password" autocomplete="new-password" id="dusdt-tron-key" name="networks[tron][api_key]" value="" placeholder="<?php echo ! empty( $config['api_key'] ) ? esc_attr__( 'Saved — leave blank to keep current key', 'direct-usdt-gateway' ) : esc_attr__( 'Enter provider API key', 'direct-usdt-gateway' ); ?>"><small><?php esc_html_e( 'The existing key is kept when this field is left blank. Never enter a wallet private key or seed phrase.', 'direct-usdt-gateway' ); ?></small></div>
							<?php else : ?><div class="dusdt-field"><label for="dusdt-conf-<?php echo esc_attr( $network ); ?>"><?php esc_html_e( 'Required confirmations', 'direct-usdt-gateway' ); ?></label><input type="number" min="1" max="10000" id="dusdt-conf-<?php echo esc_attr( $network ); ?>" name="networks[<?php echo esc_attr( $network ); ?>][confirmations]" value="<?php echo esc_attr( $config['confirmations'] ); ?>"><small><?php esc_html_e( 'Higher values provide more settlement assurance but increase waiting time.', 'direct-usdt-gateway' ); ?></small></div><?php endif; ?>
							<div class="dusdt-field dusdt-field--full"><label for="dusdt-addresses-<?php echo esc_attr( $network ); ?>"><?php esc_html_e( 'Unused public receiving addresses (one per line)', 'direct-usdt-gateway' ); ?></label><textarea class="large-text code" rows="5" id="dusdt-addresses-<?php echo esc_attr( $network ); ?>" name="networks[<?php echo esc_attr( $network ); ?>][addresses]" dir="ltr"><?php echo esc_textarea( implode( "\n", (array) $config['addresses'] ) ); ?></textarea><small><?php printf( esc_html__( 'Available: %1$d · Assigned permanently: %2$d. Assigned addresses are never recycled, even after expiry.', 'direct-usdt-gateway' ), $status['available'], $status['assigned'] ); ?></small></div>
						</div>
						<p class="dusdt-contract-note"><?php esc_html_e( 'Fixed token contract:', 'direct-usdt-gateway' ); ?> <code dir="ltr"><?php echo esc_html( $status['contract'] ); ?></code></p>
						<button type="submit" class="button button-secondary dusdt-test-rpc" name="test_network" value="<?php echo esc_attr( $network ); ?>"><?php esc_html_e( 'Save and test mainnet connection', 'direct-usdt-gateway' ); ?></button>
					</section>
				<?php endforeach; ?></div>
				<div class="dusdt-form-footer"><button type="submit" class="button button-primary"><?php esc_html_e( 'Save gateway settings', 'direct-usdt-gateway' ); ?></button><span><?php esc_html_e( 'Saving settings does not enable these payment methods in Easy Digital Downloads automatically.', 'direct-usdt-gateway' ); ?></span></div>
			</form>
			<section class="dusdt-panel dusdt-warning-panel"><h2><?php esc_html_e( 'Important operating notes', 'direct-usdt-gateway' ); ?></h2><ul><li><?php esc_html_e( 'Each order permanently consumes one address. Keep a reserve of unused addresses on every enabled chain.', 'direct-usdt-gateway' ); ?></li><li><?php esc_html_e( 'Invoices expire after 30 minutes. Late transfers are held for manual review and are not automatically credited.', 'direct-usdt-gateway' ); ?></li><li><?php esc_html_e( 'Customers submit their transaction hash. The gateway does not continuously scan all address balances or discover transfers without a submitted hash.', 'direct-usdt-gateway' ); ?></li><li><?php esc_html_e( 'A submitted hash is rechecked once per minute for up to two hours while confirmation or provider errors remain retryable.', 'direct-usdt-gateway' ); ?></li><li><?php esc_html_e( 'BEP20 currently uses Binance-Peg BSC-USD, not a native Tether-issued token.', 'direct-usdt-gateway' ); ?></li></ul><p><a href="<?php echo esc_url( admin_url( 'options-general.php?page=direct-usdt-gateway' ) ); ?>"><?php esc_html_e( 'Reload gateway status', 'direct-usdt-gateway' ); ?></a> · <a href="<?php echo esc_url( $edd_payments_url ); ?>"><?php esc_html_e( 'Open EDD payment methods', 'direct-usdt-gateway' ); ?></a></p></section>
		</div>
		<?php
	}
}

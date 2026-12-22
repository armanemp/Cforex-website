<?php
/**
 * Merchant settings UI and fixed supported-asset metadata.
 */
defined( 'ABSPATH' ) || exit;
final class DUSDT_Settings {
	const OPTION = 'dusdt_settings';
	const NETWORKS = array( 'tron', 'ethereum', 'bsc' );
	private static $defaults = array(
		'tron' => array( 'enabled' => 0, 'rpc_url' => 'https://api.trongrid.io', 'rpc_urls' => array( 'https://api.trongrid.io' ), 'api_key' => '', 'confirmations' => 1, 'addresses' => array() ),
		'ethereum' => array( 'enabled' => 0, 'rpc_url' => '', 'rpc_urls' => array(), 'api_key' => '', 'confirmations' => 12, 'addresses' => array() ),
		'bsc' => array( 'enabled' => 0, 'rpc_url' => '', 'rpc_urls' => array(), 'api_key' => '', 'confirmations' => 15, 'addresses' => array() ),
	);

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_dusdt_save_settings', array( __CLASS__, 'save' ) );
		add_action( 'admin_notices', array( __CLASS__, 'dependency_notice' ) );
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
		if ( ! function_exists( 'is_ssl' ) || ! is_ssl() ) {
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
			'tron' => 'TRON — USDT / TRC20',
			'ethereum' => 'Ethereum — USDT / ERC20',
			'bsc' => 'BNB Smart Chain — Binance-Peg BSC-USD / BEP20',
		);
		return $labels[ $network ] ?? $network;
	}
	public static function valid_wallet_address( $network, $address ) {
		if ( 'tron' === $network ) return (bool) preg_match( '/^T[1-9A-HJ-NP-Za-km-z]{33}$/', $address );
		return in_array( $network, array( 'ethereum', 'bsc' ), true ) && (bool) preg_match( '/^0x[a-fA-F0-9]{40}$/', $address );
	}
	public static function is_network_ready( $network ) {
		if ( ! function_exists( 'is_ssl' ) || ! is_ssl() ) return false;
		if ( ! DUSDT_Installer::tables_ready() ) return false;
		if ( function_exists( 'edd_is_test_mode' ) && edd_is_test_mode() ) return false;
		if ( function_exists( 'edd_get_option' ) ) {
			$checkout_page = absint( edd_get_option( 'purchase_page', 0 ) );
			$confirmation_page = absint( edd_get_option( 'confirmation_page', edd_get_option( 'success_page', 0 ) ) );
			if ( ! $checkout_page || 'publish' !== get_post_status( $checkout_page ) || ! $confirmation_page || 'publish' !== get_post_status( $confirmation_page ) ) return false;
		}
		$config = self::network( $network );
		if ( empty( $config['enabled'] ) || empty( self::rpc_urls( $config ) ) ) return false;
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
				'api_key' => 'tron' === $network && isset( $raw['api_key'] ) ? sanitize_text_field( $raw['api_key'] ) : '',
				'confirmations' => 'tron' === $network ? 1 : max( 1, min( 10000, absint( $raw['confirmations'] ?? 12 ) ) ),
				'addresses' => $addresses,
			);
			DUSDT_Address_Pool::sync( $network, $addresses );
		}
		update_option( self::OPTION, $settings, false );
		wp_safe_redirect( add_query_arg( array( 'page' => 'direct-usdt-gateway', 'settings-updated' => '1' ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) return;
		$settings = self::all();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Direct USDT Gateway', 'direct-usdt-gateway' ); ?></h1>
			<p><?php esc_html_e( 'Self-hosted verification. The plugin never asks for or stores wallet private keys or seed phrases.', 'direct-usdt-gateway' ); ?></p>
			<?php if ( isset( $_GET['settings-updated'] ) ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'direct-usdt-gateway' ); ?></p></div><?php endif; ?>
			<div class="notice notice-warning"><p><strong><?php esc_html_e( 'Important:', 'direct-usdt-gateway' ); ?></strong> <?php esc_html_e( 'Each order permanently consumes one receiving address. Assigned addresses are never recycled, including after invoice expiry.', 'direct-usdt-gateway' ); ?></p></div>
			<div class="notice notice-info"><p><?php esc_html_e( 'Submitted transaction hashes are rechecked every minute for up to two hours while waiting for mining or confirmations. WP-Cron must run for this feature. On low-traffic stores, configure the hosting scheduler to request wp-cron.php once per minute.', 'direct-usdt-gateway' ); ?></p></div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="dusdt_save_settings"><?php wp_nonce_field( 'dusdt_save_settings' ); ?>
				<?php foreach ( array( 'tron', 'ethereum', 'bsc' ) as $network ) : $config = $settings[ $network ]; ?>
					<hr><h2><?php echo esc_html( self::network_label( $network ) ); ?></h2>
					<table class="form-table" role="presentation"><tbody>
						<tr><th scope="row"><?php esc_html_e( 'Enable network', 'direct-usdt-gateway' ); ?></th><td><label><input type="checkbox" name="networks[<?php echo esc_attr( $network ); ?>][enabled]" value="1" <?php checked( ! empty( $config['enabled'] ) ); ?>> <?php esc_html_e( 'Allow checkout on this network', 'direct-usdt-gateway' ); ?></label></td></tr>
						<tr><th scope="row"><label for="dusdt-rpc-<?php echo esc_attr( $network ); ?>"><?php esc_html_e( 'HTTPS RPC endpoints (one per line)', 'direct-usdt-gateway' ); ?></label></th><td><textarea class="large-text code" rows="3" id="dusdt-rpc-<?php echo esc_attr( $network ); ?>" name="networks[<?php echo esc_attr( $network ); ?>][rpc_urls]" dir="ltr"><?php echo esc_textarea( implode( "\n", self::rpc_urls( $config ) ) ); ?></textarea><p class="description"><?php esc_html_e( 'Add up to three HTTPS endpoints. The gateway falls back to another endpoint if a provider is unavailable or connected to the wrong chain. Ethereum and BNB require JSON-RPC; TRON requires a TRON HTTP API base URL.', 'direct-usdt-gateway' ); ?></p></td></tr>
						<?php if ( 'tron' === $network ) : ?><tr><th scope="row"><label for="dusdt-tron-key"><?php esc_html_e( 'TRON provider API key (optional)', 'direct-usdt-gateway' ); ?></label></th><td><input class="regular-text" type="password" autocomplete="new-password" id="dusdt-tron-key" name="networks[tron][api_key]" value="<?php echo esc_attr( $config['api_key'] ); ?>"></td></tr><?php else : ?><tr><th scope="row"><label for="dusdt-conf-<?php echo esc_attr( $network ); ?>"><?php esc_html_e( 'Required confirmations', 'direct-usdt-gateway' ); ?></label></th><td><input type="number" min="1" max="10000" id="dusdt-conf-<?php echo esc_attr( $network ); ?>" name="networks[<?php echo esc_attr( $network ); ?>][confirmations]" value="<?php echo esc_attr( $config['confirmations'] ); ?>"></td></tr><?php endif; ?>
						<tr><th scope="row"><label for="dusdt-addresses-<?php echo esc_attr( $network ); ?>"><?php esc_html_e( 'Unused receiving addresses (one per line)', 'direct-usdt-gateway' ); ?></label></th><td><textarea class="large-text code" rows="5" id="dusdt-addresses-<?php echo esc_attr( $network ); ?>" name="networks[<?php echo esc_attr( $network ); ?>][addresses]" dir="ltr"><?php echo esc_textarea( implode( "\n", (array) $config['addresses'] ) ); ?></textarea><p class="description"><?php esc_html_e( 'Add public addresses only. Create them in a wallet you control and keep private keys offline.', 'direct-usdt-gateway' ); ?> <?php printf( esc_html__( 'Available: %1$d · Assigned: %2$d', 'direct-usdt-gateway' ), DUSDT_Address_Pool::available_count( $network ), DUSDT_Address_Pool::assigned_count( $network ) ); ?></p></td></tr>
					</tbody></table>
				<?php endforeach; ?>
				<p><strong><?php esc_html_e( 'Token contracts are fixed and cannot be changed in this screen.', 'direct-usdt-gateway' ); ?></strong></p>
				<p><?php esc_html_e( 'BEP20 uses Binance-Peg BSC-USD (18 decimals), not a native Tether-issued token.', 'direct-usdt-gateway' ); ?></p>
				<?php submit_button( __( 'Save settings', 'direct-usdt-gateway' ) ); ?>
			</form>
		</div>
		<?php
	}
}

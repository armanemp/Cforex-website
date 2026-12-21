<?php
/**
 * Merchant settings UI and fixed supported-asset metadata.
 */
defined( 'ABSPATH' ) || exit;
final class DUSDT_Settings {
	const OPTION = 'dusdt_settings';
	private static $defaults = array(
		'tron' => array( 'enabled' => 0, 'rpc_url' => 'https://api.trongrid.io', 'api_key' => '', 'confirmations' => 1, 'addresses' => array() ),
		'ethereum' => array( 'enabled' => 0, 'rpc_url' => '', 'api_key' => '', 'confirmations' => 12, 'addresses' => array() ),
		'bsc' => array( 'enabled' => 0, 'rpc_url' => '', 'api_key' => '', 'confirmations' => 15, 'addresses' => array() ),
	);

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_dusdt_save_settings', array( __CLASS__, 'save' ) );
	}

	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return array_replace_recursive( self::$defaults, is_array( $saved ) ? $saved : array() );
	}
	public static function network( $network ) {
		$all = self::all();
		return isset( $all[ $network ] ) ? $all[ $network ] : array();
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
		if ( function_exists( 'edd_is_test_mode' ) && edd_is_test_mode() ) return false;
		$config = self::network( $network );
		if ( empty( $config['enabled'] ) || empty( $config['rpc_url'] ) ) return false;
		$parts = wp_parse_url( $config['rpc_url'] );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) ) return false;
		return DUSDT_Address_Pool::available_count( $network ) > 0;
	}

	public static function all_networks_ready() {
		foreach ( array( 'tron', 'ethereum', 'bsc' ) as $network ) {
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
			$rpc = isset( $raw['rpc_url'] ) ? esc_url_raw( trim( $raw['rpc_url'] ), array( 'https' ) ) : '';
			$text = isset( $raw['addresses'] ) ? sanitize_textarea_field( $raw['addresses'] ) : '';
			$addresses = array_values( array_unique( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $text ) ) ) ) );
			$addresses = array_values( array_filter( $addresses, function( $address ) use ( $network ) {
				return self::valid_wallet_address( $network, $address );
			} ) );
			$settings[ $network ] = array(
				'enabled' => ! empty( $raw['enabled'] ) ? 1 : 0,
				'rpc_url' => $rpc,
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
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="dusdt_save_settings"><?php wp_nonce_field( 'dusdt_save_settings' ); ?>
				<?php foreach ( array( 'tron', 'ethereum', 'bsc' ) as $network ) : $config = $settings[ $network ]; ?>
					<hr><h2><?php echo esc_html( self::network_label( $network ) ); ?></h2>
					<table class="form-table" role="presentation"><tbody>
						<tr><th scope="row"><?php esc_html_e( 'Enable network', 'direct-usdt-gateway' ); ?></th><td><label><input type="checkbox" name="networks[<?php echo esc_attr( $network ); ?>][enabled]" value="1" <?php checked( ! empty( $config['enabled'] ) ); ?>> <?php esc_html_e( 'Allow checkout on this network', 'direct-usdt-gateway' ); ?></label></td></tr>
						<tr><th scope="row"><label for="dusdt-rpc-<?php echo esc_attr( $network ); ?>"><?php esc_html_e( 'HTTPS RPC endpoint', 'direct-usdt-gateway' ); ?></label></th><td><input class="regular-text" type="url" id="dusdt-rpc-<?php echo esc_attr( $network ); ?>" name="networks[<?php echo esc_attr( $network ); ?>][rpc_url]" value="<?php echo esc_attr( $config['rpc_url'] ); ?>" dir="ltr"><p class="description"><?php esc_html_e( 'Ethereum and BNB require JSON-RPC; TRON requires a TRON HTTP API endpoint.', 'direct-usdt-gateway' ); ?></p></td></tr>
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

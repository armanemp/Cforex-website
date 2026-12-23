<?php
/** Static release checks for the standalone Direct USDT Gateway package. */
$root = dirname( __DIR__ );
$plugin = $root . '/wp-content/plugins/direct-usdt-gateway';
$read = static function ( $relative ) use ( $root ) {
	$path = $root . '/' . $relative;
	if ( ! is_file( $path ) ) { fwrite( STDERR, 'Missing package file: ' . $relative . PHP_EOL ); exit( 1 ); }
	return (string) file_get_contents( $path );
};
$assert = static function ( $condition, $message ) {
	if ( ! $condition ) { fwrite( STDERR, 'Standalone package check: ' . $message . PHP_EOL ); exit( 1 ); }
};
$entry = $read( 'wp-content/plugins/direct-usdt-gateway/direct-usdt-gateway.php' );
$readme = $read( 'wp-content/plugins/direct-usdt-gateway/readme.txt' );
$settings = $read( 'wp-content/plugins/direct-usdt-gateway/includes/class-settings.php' );
$installer = $read( 'wp-content/plugins/direct-usdt-gateway/includes/class-installer.php' );
$gateway = $read( 'wp-content/plugins/direct-usdt-gateway/includes/class-edd-gateway.php' );
$admin_css = $read( 'wp-content/plugins/direct-usdt-gateway/assets/css/admin.css' );
$invoice_css = $read( 'wp-content/plugins/direct-usdt-gateway/assets/css/invoice.css' );
$invoice_js = $read( 'wp-content/plugins/direct-usdt-gateway/assets/js/invoice.js' );
$qr_js = $read( 'wp-content/plugins/direct-usdt-gateway/assets/js/qrcode.min.js' );
$qr_license = $read( 'wp-content/plugins/direct-usdt-gateway/assets/js/qr-code-LICENSE.txt' );
$fa_po = $read( 'wp-content/plugins/direct-usdt-gateway/languages/direct-usdt-gateway-fa_IR.po' );
$fa_mo = $read( 'wp-content/plugins/direct-usdt-gateway/languages/direct-usdt-gateway-fa_IR.mo' );
$assert( false !== strpos( $entry, 'Plugin Name: Direct USDT Gateway for Easy Digital Downloads' ), 'plugin name must identify this as an EDD extension' );
$assert( false !== strpos( $entry, 'Version: 0.4.6' ) && false !== strpos( $entry, "DUSDT_VERSION', '0.4.6'" ), 'plugin header and runtime version must match' );
$assert( false !== strpos( $entry, 'Requires at least: 6.5' ) && false !== strpos( $entry, 'Requires PHP: 8.0' ), 'minimum WordPress and PHP versions must be explicit' );
$assert( false !== strpos( $entry, 'Requires Plugins: easy-digital-downloads' ), 'EDD must be the only required plugin dependency' );
$assert( false !== strpos( $entry, "DUSDT_DB_VERSION', '0.4.1'" ) && false !== strpos( $installer, "update_option( 'dusdt_db_version', DUSDT_DB_VERSION, false )" ), 'plugin release changes must not trigger an unnecessary database schema migration' );
$assert( false !== strpos( $entry, "add_action( 'init', array( __CLASS__, 'load_textdomain' ), 0 );" ) && false !== strpos( $entry, "load_textdomain( 'direct-usdt-gateway'" ), 'the bundled translation file must be explicitly loaded for the current locale on init' );
$assert( false !== strpos( $readme, 'Stable tag: 0.4.6' ), 'readme stable tag must match the plugin version' );
preg_match( '/^Tags:\s*(.+)$/m', $readme, $tags );
$tag_list = isset( $tags[1] ) ? array_filter( array_map( 'trim', explode( ',', $tags[1] ) ) ) : array();
$assert( 5 >= count( $tag_list ), 'readme must use no more than five directory tags' );
$assert( false !== strpos( $readme, '== Installation ==' ) && false !== strpos( $readme, '== Frequently Asked Questions ==' ) && false !== strpos( $readme, '== Privacy ==' ) && false !== strpos( $readme, '== Changelog ==' ), 'readme must contain installation, FAQ, privacy and changelog sections' );
$assert( false === stripos( $gateway, 'cforex' ) && false === stripos( $settings, 'cforex' ) && false === stripos( $admin_css, 'cforex' ) && false === stripos( $invoice_css, 'cforex' ), 'gateway code, settings and assets must not call or depend on a site-specific theme' );
$assert( false !== strpos( $gateway, "apply_filters( 'dusdt_invoice_text'" ) && false !== strpos( $gateway, "apply_filters( 'dusdt_network_label'" ) && false !== strpos( $gateway, 'dusdt-invoice__summary-item--address' ) && false !== strpos( $gateway, 'dusdt-invoice__waiting' ), 'live payment invoices must expose stable localization hooks and semantic network, amount, address and verification sections' );
$assert( false !== strpos( $invoice_css, '.dusdt-invoice__summary' ) && false !== strpos( $invoice_css, '.dusdt-invoice__summary-item--address' ) && false !== strpos( $invoice_css, '.dusdt-invoice__success' ), 'the standalone invoice stylesheet must cover the updated semantic markup without the CFOREX theme' );
$assert(
	false !== strpos( $gateway, 'data-dusdt-qr' ) &&
	false !== strpos( $gateway, 'data-dusdt-copy' ) &&
	false !== strpos( $qr_js, 'var QRCode' ) &&
	false !== strpos( $invoice_js, 'new window.QRCode' ) &&
	false !== strpos( $invoice_js, 'navigator.clipboard' ) &&
	false !== strpos( $qr_license, 'The MIT License' ) &&
	false === strpos( $invoice_js, 'api.qrserver.com' ),
	'the stand-alone invoice must generate QR codes locally, copy addresses locally and include the QR library MIT license'
);
$assert(
	false !== strpos( $gateway, 'function disable_invoice_cache()' ) &&
	false !== strpos( $gateway, 'Cache-Control: no-store, private, max-age=0, must-revalidate' ) &&
	false !== strpos( $gateway, 'public static function valid_transaction_hash' ) &&
	false !== strpos( $gateway, 'DUSDT_Chain_Verifier::verify' ),
	'payment invoice state must stay private and customer transaction hashes must be verified server-side'
);
$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $plugin, FilesystemIterator::SKIP_DOTS ) );
$all_content = '';
foreach ( $iterator as $file ) {
	if ( $file->isFile() && in_array( strtolower( $file->getExtension() ), array( 'php', 'css', 'js', 'md', 'txt', 'json' ), true ) ) { $all_content .= (string) file_get_contents( $file->getPathname() ); }
}
$assert( false === stripos( $all_content, 'cforex' ), 'the standalone plugin directory must contain no project-specific theme or site references' );
$assert(
	false !== strpos( $settings, 'rpc_health_is_ready( $network )' ) &&
	false !== strpos( $settings, 'test_rpc_connection' ) &&
	false !== strpos( $settings, 'old_rpc_urls !== $new_rpc_urls || $old_api_key !== $new_api_key' ) &&
	false !== strpos( $settings, 'DUSDT_Chain_Verifier::test_rpc_connection' ) &&
	false !== strpos( $readme, 'Save and test mainnet connection' ),
	'each network must pass a live provider health check before it is offered at checkout'
);
$assert(
	false !== strpos( $fa_po, 'msgid "Live RPC test"' ) &&
	false !== strpos( $fa_po, 'msgid "Save and test mainnet connection"' ) &&
	false !== strpos( $fa_po, 'msgid "TRON provider API key"' ) &&
	false !== strpos( $fa_po, 'TronGrid mainnet requires a provider API key' ) &&
	strlen( $fa_mo ) > 10000,
	'the release package must include the compiled Persian catalog for the live provider controls'
);
$assert( false !== strpos( $all_content, 'dusdt_tron' ) && false !== strpos( $all_content, 'dusdt_ethereum' ) && false !== strpos( $all_content, 'dusdt_bsc' ), 'all three network gateways must be present in the release package' );
echo "Direct USDT Gateway standalone package checks passed.\n";

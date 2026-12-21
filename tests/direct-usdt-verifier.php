<?php
/**
 * Pure-function and configuration tests for the standalone USDT verifier.
 * Run: php tests/direct-usdt-verifier.php
 */
define( 'ABSPATH', __DIR__ );
function absint( $value ) { return abs( (int) $value ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\\-]/', '', strtolower( $value ) ); }
function wp_parse_url( $url ) { return parse_url( $url ); }
function esc_url_raw( $url, $protocols = array() ) {
	$parts = parse_url( $url );
	if ( ! is_array( $parts ) || ( ! empty( $protocols ) && ! in_array( strtolower( $parts['scheme'] ?? '' ), $protocols, true ) ) ) return '';
	return $url;
}
require_once __DIR__ . '/../wp-content/plugins/direct-usdt-gateway/includes/class-settings.php';
require_once __DIR__ . '/../wp-content/plugins/direct-usdt-gateway/includes/class-chain-verifier.php';

$failed = 0;
$assert = static function( $condition, $name ) use ( &$failed ) {
	if ( $condition ) echo "PASS: {$name}\n";
	else { $failed++; echo "FAIL: {$name}\n"; }
};

$cases = array(
	array( '139.00', 6, '139000000' ),
	array( '1.25', 18, '1250000000000000000' ),
	array( '0.000001', 6, '1' ),
	array( '1.12345600', 6, '1123456' ),
	array( '1.1234561', 6, false ),
	array( '-1', 6, false ),
	array( '1e3', 6, false ),
	array( '0', 6, '0' ),
);
foreach ( $cases as $case ) {
	$assert( DUSDT_Chain_Verifier::decimal_to_units( $case[0], $case[1] ) === $case[2], 'exact decimal conversion ' . $case[0] );
}

$assert( '1000' === DUSDT_Chain_Verifier::decimal_add( '999', '1' ), 'exact decimal integer addition with carry' );
$assert( '115792089237316195423570985008687907853269984665640564039457584007913129639935' === DUSDT_Chain_Verifier::decimal_add( '115792089237316195423570985008687907853269984665640564039457584007913129639934', '1' ), 'uint256-scale decimal integer addition' );

$hex_cases = array(
	'000000000000000000000000000000000000000000000000000000000000000a' => '10',
	'00000000000000000000000000000000000000000000000000000000000003e8' => '1000',
	'ffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff' => '115792089237316195423570985008687907853269984665640564039457584007913129639935',
);
foreach ( $hex_cases as $hex => $expected ) {
	$assert( DUSDT_Chain_Verifier::hex_to_decimal( $hex ) === $expected, 'uint256 hex conversion ' . substr( $expected, 0, 8 ) );
}

$assert( 6 === DUSDT_Settings::decimals( 'tron' ), 'TRON token precision is six decimals' );
$assert( 6 === DUSDT_Settings::decimals( 'ethereum' ), 'Ethereum token precision is six decimals' );
$assert( 18 === DUSDT_Settings::decimals( 'bsc' ), 'BSC token precision is eighteen decimals' );
$assert( 1 === DUSDT_Settings::chain_id( 'ethereum' ), 'Ethereum chain ID is one' );
$assert( 56 === DUSDT_Settings::chain_id( 'bsc' ), 'BSC chain ID is 56' );
$rpc_urls = DUSDT_Settings::rpc_urls( array( 'rpc_urls' => array( 'https://rpc-a.example', 'http://insecure.example', 'https://rpc-b.example', 'https://rpc-a.example' ) ) );
$assert( array( 'https://rpc-a.example', 'https://rpc-b.example' ) === $rpc_urls, 'RPC endpoint list keeps unique HTTPS endpoints and rejects insecure URLs' );
$legacy_rpc = DUSDT_Settings::rpc_urls( array( 'rpc_url' => 'https://legacy-rpc.example' ) );
$assert( array( 'https://legacy-rpc.example' ) === $legacy_rpc, 'legacy single RPC setting migrates to a one-endpoint list' );
$empty_rpc = DUSDT_Settings::rpc_urls( array( 'rpc_urls' => array(), 'rpc_url' => '' ) );
$assert( array() === $empty_rpc, 'an explicitly cleared RPC list remains empty' );
$assert( 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t' === DUSDT_Settings::token_contract( 'tron' ), 'canonical TRON USDT contract' );
$assert( '0xdAC17F958D2ee523a2206206994597C13D831ec7' === DUSDT_Settings::token_contract( 'ethereum' ), 'canonical Ethereum USDT contract' );
$assert( '0x55d398326f99059fF775485246999027B3197955' === DUSDT_Settings::token_contract( 'bsc' ), 'Binance-Peg BSC-USD contract' );
$assert( DUSDT_Settings::valid_wallet_address( 'tron', 'TJRabPrwbZy45sbavfcjinPJC18kjpRTv8' ), 'valid TRON receiving address' );
$assert( DUSDT_Settings::valid_wallet_address( 'ethereum', '0x1111111111111111111111111111111111111111' ), 'valid Ethereum receiving address' );
$assert( DUSDT_Settings::valid_wallet_address( 'bsc', '0x2222222222222222222222222222222222222222' ), 'valid BSC receiving address' );
$assert( ! DUSDT_Settings::valid_wallet_address( 'ethereum', 'TJRabPrwbZy45sbavfcjinPJC18kjpRTv8' ), 'reject TRON address on Ethereum' );
$assert( ! DUSDT_Settings::valid_wallet_address( 'bsc', '0x1234' ), 'reject malformed EVM address' );

exit( $failed ? 1 : 0 );

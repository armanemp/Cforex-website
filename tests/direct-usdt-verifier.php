<?php
/**
 * Pure-function and configuration tests for the standalone USDT verifier.
 * Run: php tests/direct-usdt-verifier.php
 */
define( 'ABSPATH', __DIR__ );
function absint( $value ) { return abs( (int) $value ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\\-]/', '', strtolower( $value ) ); }
function __( $text, $domain = null ) { return $text; }
function get_option( $name, $default = false ) { return $GLOBALS['dusdt_test_options'][ $name ] ?? $default; }
function get_transient( $name ) { return $GLOBALS['dusdt_test_transients'][ $name ] ?? false; }
function set_transient( $name, $value, $expiration = 0 ) { $GLOBALS['dusdt_test_transients'][ $name ] = $value; return true; }
function delete_transient( $name ) { unset( $GLOBALS['dusdt_test_transients'][ $name ] ); return true; }
$GLOBALS['dusdt_test_transients'] = array();
$GLOBALS['dusdt_test_options'] = array();
class DUSDT_Test_DB {
	public $prefix = 'wp_';
	public $missing = false;
	public function esc_like( $value ) { return $value; }
	public function prepare( $query, $value ) { return $value; }
	public function get_var( $query ) { return $this->missing ? '' : $query; }
}
$GLOBALS['wpdb'] = new DUSDT_Test_DB();
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function esc_url_raw( $url, $protocols = array() ) {
	$parts = parse_url( $url );
	if ( ! is_array( $parts ) || ( ! empty( $protocols ) && ! in_array( strtolower( $parts['scheme'] ?? '' ), $protocols, true ) ) ) return '';
	return $url;
}
class WP_Error {
	private $code;
	private $message;
	public function __construct( $code = '', $message = '' ) { $this->code = $code; $this->message = $message; }
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_json_encode( $value ) { return json_encode( $value ); }
function untrailingslashit( $value ) { return rtrim( $value, '/' ); }
function wp_safe_remote_post( $url, $args = array() ) {
	$request = json_decode( $args['body'] ?? '{}', true );
	$method = $request['method'] ?? '';
	$host = parse_url( $url, PHP_URL_HOST );
	if ( 'tron-wrong.example' === $host ) return array( 'response' => array( 'code' => 503 ), 'body' => '' );
	if ( 'tron-good.example' === $host && false !== strpos( $url, '/walletsolidity/getnowblock' ) ) {
		return array( 'response' => array( 'code' => 200 ), 'body' => json_encode( array( 'block_header' => array( 'raw_data' => array( 'number' => 123456 ) ) ) ) );
	}
	if ( 'tron-good.example' === $host ) return array( 'response' => array( 'code' => 200 ), 'body' => json_encode( $GLOBALS['dusdt_test_tron_info'] ) );
	if ( 'wrong.example' === $host ) $result = '0x5';
	elseif ( 'eth_chainId' === $method ) $result = 'bsc-good.example' === $host ? '0x38' : '0x1';
	elseif ( 'eth_call' === $method ) $result = 'bsc-good.example' === $host ? '0x12' : '0x06';
	elseif ( 'eth_getCode' === $method ) $result = '0x60006000';
	elseif ( 'eth_getCode' === $method ) $result = '0x60006000';
	elseif ( 'eth_getTransactionReceipt' === $method ) $result = $GLOBALS['dusdt_test_receipt'];
	elseif ( 'eth_blockNumber' === $method ) $result = '0x80';
	else $result = null;
	return array( 'response' => array( 'code' => 200 ), 'body' => json_encode( array( 'result' => $result ) ) );
}
function wp_remote_retrieve_response_code( $response ) { return $response['response']['code'] ?? 0; }
function wp_remote_retrieve_body( $response ) { return $response['body'] ?? ''; }
require_once __DIR__ . '/../wp-content/plugins/direct-usdt-gateway/includes/class-installer.php';
require_once __DIR__ . '/../wp-content/plugins/direct-usdt-gateway/includes/class-settings.php';
require_once __DIR__ . '/../wp-content/plugins/direct-usdt-gateway/includes/class-chain-verifier.php';
require_once __DIR__ . '/../wp-content/plugins/direct-usdt-gateway/includes/class-edd-gateway.php';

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
$assert( DUSDT_EDD_Gateway::valid_transaction_hash( 'tron', str_repeat( 'a', 64 ) ), 'TRON accepts a 64-character hexadecimal transaction ID' );
$assert( ! DUSDT_EDD_Gateway::valid_transaction_hash( 'tron', '0x' . str_repeat( 'a', 64 ) ), 'TRON rejects an EVM-prefixed transaction hash' );
$assert( DUSDT_EDD_Gateway::valid_transaction_hash( 'ethereum', '0x' . str_repeat( 'a', 64 ) ), 'Ethereum accepts a 0x-prefixed 32-byte transaction hash' );
$assert( DUSDT_EDD_Gateway::valid_transaction_hash( 'bsc', '0x' . str_repeat( 'b', 64 ) ), 'BNB Smart Chain accepts a 0x-prefixed 32-byte transaction hash' );
$assert( ! DUSDT_EDD_Gateway::valid_transaction_hash( 'ethereum', str_repeat( 'a', 64 ) ), 'Ethereum rejects a transaction hash without its 0x prefix' );
$assert( ! DUSDT_EDD_Gateway::valid_transaction_hash( 'polygon', '0x' . str_repeat( 'a', 64 ) ), 'the gateway rejects transaction hashes for unsupported networks' );
$assert( DUSDT_EDD_Gateway::is_retryable_verification_error( 'dusdt_not_mined' ), 'an unmined transaction is eligible for automatic rechecking' );
$assert( DUSDT_EDD_Gateway::is_retryable_verification_error( new WP_Error( 'dusdt_confirmations_pending', 'waiting' ) ), 'pending confirmations are eligible for automatic rechecking' );
$assert( DUSDT_EDD_Gateway::is_retryable_verification_error( 'dusdt_rpc_unavailable' ), 'temporary RPC outages are eligible for automatic rechecking' );
$assert( DUSDT_EDD_Gateway::is_retryable_verification_error( 'dusdt_not_solidified' ), 'not-yet-solidified TRON transactions are eligible for automatic rechecking' );
$assert( ! DUSDT_EDD_Gateway::is_retryable_verification_error( 'dusdt_txid_invalid' ), 'invalid transaction hashes are not retried automatically' );
$assert( ! DUSDT_EDD_Gateway::is_retryable_verification_error( 'dusdt_wrong_chain' ), 'wrong-chain responses require manual correction rather than automatic retry' );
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
$assert( true === DUSDT_Installer::tables_ready(), 'installer recognizes both required gateway tables when present' );
$GLOBALS['wpdb']->missing = true;
$assert( false === DUSDT_Installer::tables_ready(), 'gateway remains unavailable when a required database table is missing' );
$GLOBALS['wpdb']->missing = false;

$default_settings = DUSDT_Settings::all();
$assert( array( 'tron', 'ethereum', 'bsc' ) === array_keys( $default_settings ), 'settings expose all three supported networks without fatal configuration errors' );
$GLOBALS['dusdt_test_options'][ DUSDT_Settings::OPTION ] = array(
	'tron' => array( 'rpc_url' => 'https://legacy-tron.example' ),
	'ethereum' => array( 'rpc_url' => '', 'rpc_urls' => array() ),
);
$migrated_settings = DUSDT_Settings::all();
$assert( array( 'https://legacy-tron.example' ) === $migrated_settings['tron']['rpc_urls'], 'saved legacy TRON RPC endpoint migrates into the endpoint list' );
$assert( array() === $migrated_settings['ethereum']['rpc_urls'], 'explicitly empty EVM RPC list is not repopulated by defaults' );
$GLOBALS['dusdt_test_options'] = array();

$rpc_urls = DUSDT_Settings::rpc_urls( array( 'rpc_urls' => array( 'https://rpc-a.example', 'http://insecure.example', 'https://rpc-b.example', 'https://rpc-c.example', 'https://rpc-d.example', 'https://rpc-a.example' ) ) );
$assert( array( 'https://rpc-a.example', 'https://rpc-b.example', 'https://rpc-c.example' ) === $rpc_urls, 'RPC endpoint list keeps unique HTTPS endpoints and rejects insecure URLs' );
$legacy_rpc = DUSDT_Settings::rpc_urls( array( 'rpc_url' => 'https://legacy-rpc.example' ) );
$assert( array( 'https://legacy-rpc.example' ) === $legacy_rpc, 'legacy single RPC setting migrates to a one-endpoint list' );
$empty_rpc = DUSDT_Settings::rpc_urls( array( 'rpc_urls' => array(), 'rpc_url' => '' ) );
$assert( array() === $empty_rpc, 'an explicitly cleared RPC list remains empty' );

$live_ethereum = DUSDT_Chain_Verifier::test_rpc_connection( 'ethereum', array( 'rpc_urls' => array( 'https://wrong.example', 'https://good.example' ) ) );
$assert( ! is_wp_error( $live_ethereum ) && ! empty( $live_ethereum['ok'] ) && 1 === count( $live_ethereum['healthy_endpoints'] ) && 1 === $live_ethereum['healthy_endpoints'][0]['chain_id'], 'Ethereum mainnet RPC health verifies chain ID, block height, USDT decimals and deployed contract code while skipping a wrong-chain provider' );
$wrong_bsc_health = DUSDT_Chain_Verifier::test_rpc_connection( 'bsc', array( 'rpc_urls' => array( 'https://good.example' ) ) );
$assert( is_wp_error( $wrong_bsc_health ), 'BSC mainnet health rejects an Ethereum provider even when the endpoint responds' );
$live_bsc = DUSDT_Chain_Verifier::test_rpc_connection( 'bsc', array( 'rpc_urls' => array( 'https://bsc-good.example' ) ) );
$assert( ! is_wp_error( $live_bsc ) && ! empty( $live_bsc['ok'] ) && 56 === $live_bsc['healthy_endpoints'][0]['chain_id'], 'BSC mainnet RPC health validates chain ID 56, BSC-USD precision, block height and contract code' );
$live_tron = DUSDT_Chain_Verifier::test_rpc_connection( 'tron', array( 'rpc_urls' => array( 'https://tron-good.example' ) ) );
$assert( ! is_wp_error( $live_tron ) && ! empty( $live_tron['ok'] ) && 123456 === $live_tron['healthy_endpoints'][0]['block_height'], 'TRON provider health requires a successful Solidity-node mainnet block response' );
$assert( ! DUSDT_Settings::rpc_health_is_ready( 'ethereum' ), 'a network without a saved provider check is not ready' );
$GLOBALS['dusdt_test_transients']['dusdt_rpc_health_ethereum'] = array( 'ok' => true, 'checked_at' => time() );
$assert( DUSDT_Settings::rpc_health_is_ready( 'ethereum' ), 'a recently verified mainnet provider remains ready' );
$GLOBALS['dusdt_test_transients']['dusdt_rpc_health_ethereum']['checked_at'] = time() - DUSDT_Settings::RPC_HEALTH_TTL - 1;
$assert( ! DUSDT_Settings::rpc_health_is_ready( 'ethereum' ), 'an expired provider health result cannot keep a network enabled' );


$live_ethereum = DUSDT_Chain_Verifier::test_rpc_connection( 'ethereum', array( 'rpc_urls' => array( 'https://wrong.example', 'https://good.example' ) ) );
$assert( ! is_wp_error( $live_ethereum ) && ! empty( $live_ethereum['ok'] ) && 1 === count( $live_ethereum['healthy_endpoints'] ) && 1 === $live_ethereum['healthy_endpoints'][0]['chain_id'], 'Ethereum mainnet RPC health verifies chain ID, block height, USDT decimals and deployed contract code while skipping a wrong-chain provider' );
$wrong_bsc_health = DUSDT_Chain_Verifier::test_rpc_connection( 'bsc', array( 'rpc_urls' => array( 'https://good.example' ) ) );
$assert( is_wp_error( $wrong_bsc_health ), 'BSC mainnet health rejects an Ethereum provider even when the endpoint responds' );
$live_bsc = DUSDT_Chain_Verifier::test_rpc_connection( 'bsc', array( 'rpc_urls' => array( 'https://bsc-good.example' ) ) );
$assert( ! is_wp_error( $live_bsc ) && ! empty( $live_bsc['ok'] ) && 56 === $live_bsc['healthy_endpoints'][0]['chain_id'], 'BSC mainnet RPC health validates chain ID 56, BSC-USD precision, block height and contract code' );
$live_tron = DUSDT_Chain_Verifier::test_rpc_connection( 'tron', array( 'rpc_urls' => array( 'https://tron-good.example' ) ) );
$assert( ! is_wp_error( $live_tron ) && ! empty( $live_tron['ok'] ) && 123456 === $live_tron['healthy_endpoints'][0]['block_height'], 'TRON provider health requires a successful Solidity-node mainnet block response' );

$assert( 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t' === DUSDT_Settings::token_contract( 'tron' ), 'canonical TRON USDT contract' );
$assert( '0xdAC17F958D2ee523a2206206994597C13D831ec7' === DUSDT_Settings::token_contract( 'ethereum' ), 'canonical Ethereum USDT contract' );
$assert( '0x55d398326f99059fF775485246999027B3197955' === DUSDT_Settings::token_contract( 'bsc' ), 'Binance-Peg BSC-USD contract' );
$assert( DUSDT_Settings::valid_wallet_address( 'tron', 'TJRabPrwbZy45sbavfcjinPJC18kjpRTv8' ), 'valid TRON receiving address' );
$assert( DUSDT_Settings::valid_wallet_address( 'ethereum', '0x1111111111111111111111111111111111111111' ), 'valid Ethereum receiving address' );
$assert( DUSDT_Settings::valid_wallet_address( 'bsc', '0x2222222222222222222222222222222222222222' ), 'valid BSC receiving address' );
$assert( ! DUSDT_Settings::valid_wallet_address( 'ethereum', 'TJRabPrwbZy45sbavfcjinPJC18kjpRTv8' ), 'reject TRON address on Ethereum' );
$assert( ! DUSDT_Settings::valid_wallet_address( 'bsc', '0x1234' ), 'reject malformed EVM address' );


$receiver = '0x1111111111111111111111111111111111111111';
$sender = '0x2222222222222222222222222222222222222222';
$topic_sender = '0x' . str_repeat( '0', 24 ) . substr( $sender, 2 );
$topic_receiver = '0x' . str_repeat( '0', 24 ) . substr( $receiver, 2 );
$transfer_topic = '0x' . DUSDT_Chain_Verifier::TRANSFER_TOPIC;
$transfer_data = '0x' . str_pad( dechex( 139000000 ), 64, '0', STR_PAD_LEFT );
$token = strtolower( DUSDT_Settings::token_contract( 'ethereum' ) );
$log = array( 'address' => $token, 'topics' => array( $transfer_topic, $topic_sender, $topic_receiver ), 'data' => $transfer_data );
$GLOBALS['dusdt_test_receipt'] = array(
	'status' => '0x1',
	'blockNumber' => '0x64',
	'logs' => array( $log ),
);
$evm_config = array(
	'rpc_urls' => array( 'https://wrong.example', 'https://good.example' ),
	'token_contract' => DUSDT_Settings::token_contract( 'ethereum' ),
	'receiver' => $receiver,
	'decimals' => 6,
	'confirmations' => 12,
);
$verified = DUSDT_Chain_Verifier::verify( 'ethereum', '0x' . str_repeat( 'a', 64 ), '139.00', $evm_config );
$assert( ! is_wp_error( $verified ) && ! empty( $verified['verified'] ) && '139000000' === $verified['amount_units'] && 29 === $verified['confirmations'], 'EVM verification falls back from a wrong-chain RPC and verifies exact token transfer plus confirmations' );

$GLOBALS['dusdt_test_receipt']['logs'] = array( $log, $log );
$overpaid = DUSDT_Chain_Verifier::verify( 'ethereum', '0x' . str_repeat( 'b', 64 ), '139.00', $evm_config );
$assert( is_wp_error( $overpaid ), 'aggregate transfer verification rejects excess payment in one transaction' );

$tron_receiver = '41' . str_repeat( '1', 40 );
$tron_sender = '41' . str_repeat( '2', 40 );
$tron_contract_hex = '41a614f803b6fd780986a42c78ec9c7f77e6ded13c';
$tron_topic_sender = str_repeat( '0', 24 ) . substr( $tron_sender, 2 );
$tron_topic_receiver = str_repeat( '0', 24 ) . substr( $tron_receiver, 2 );
$GLOBALS['dusdt_test_tron_info'] = array(
	'id' => str_repeat( 'c', 64 ),
	'blockNumber' => 100,
	'receipt' => array( 'result' => 'SUCCESS' ),
	'log' => array(
		array(
			'address' => $tron_contract_hex,
			'topics' => array( DUSDT_Chain_Verifier::TRANSFER_TOPIC, $tron_topic_sender, $tron_topic_receiver ),
			'data' => str_pad( dechex( 139000000 ), 64, '0', STR_PAD_LEFT ),
		),
	),
);
$tron_config = array(
	'rpc_urls' => array( 'https://tron-wrong.example', 'https://tron-good.example' ),
	'token_contract' => DUSDT_Settings::token_contract( 'tron' ),
	'receiver' => $tron_receiver,
	'decimals' => 6,
);
$tron_verified = DUSDT_Chain_Verifier::verify( 'tron', str_repeat( 'c', 64 ), '139.00', $tron_config );
$assert( ! is_wp_error( $tron_verified ) && ! empty( $tron_verified['verified'] ) && '139000000' === $tron_verified['amount_units'] && 'solidified' === $tron_verified['confirmations'], 'TRON verification falls back to a second API endpoint and checks a solidified TRC-20 transfer' );


exit( $failed ? 1 : 0 );

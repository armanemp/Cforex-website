<?php
define( 'ABSPATH', __DIR__ );
function absint( $v ) { return abs( (int) $v ); }
function sanitize_key( $v ) { return preg_replace( '/[^a-z0-9_\\-]/', '', strtolower( $v ) ); }
require_once __DIR__ . '/../wp-content/plugins/direct-usdt-gateway/includes/class-chain-verifier.php';
$cases = array(
	array( '139.00', 6, '139000000' ),
	array( '1.25', 18, '1250000000000000000' ),
	array( '0.000001', 6, '1' ),
	array( '1.12345600', 6, '1123456' ),
	array( '1.1234561', 6, false ),
	array( '-1', 6, false ),
	array( '1e3', 6, false ),
);
$failed = 0;
foreach ( $cases as $c ) {
	$a = DUSDT_Chain_Verifier::decimal_to_units( $c[0], $c[1] );
	if ( $a !== $c[2] ) { $failed++; echo 'FAIL ' . $c[0] . PHP_EOL; }
	else echo 'PASS ' . $c[0] . PHP_EOL;
}
$hex = array(
	'000000000000000000000000000000000000000000000000000000000000000a' => '10',
	'00000000000000000000000000000000000000000000000000000000000003e8' => '1000',
	'ffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff' => '115792089237316195423570985008687907853269984665640564039457584007913129639935',
);
foreach ( $hex as $h => $expected ) {
	$a = DUSDT_Chain_Verifier::hex_to_decimal( $h );
	if ( $a !== $expected ) { $failed++; echo 'FAIL hex' . PHP_EOL; }
	else echo 'PASS hex' . PHP_EOL;
}
exit( $failed ? 1 : 0 );

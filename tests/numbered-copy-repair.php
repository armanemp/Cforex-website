<?php
/**
 * Regression tests for corrupted numbered homepage cards.
 *
 * @package CFOREX_Core
 */
define( 'ABSPATH', __DIR__ . '/' );
require_once __DIR__ . '/../wp-content/plugins/cforex-core/includes/class-site-setup.php';

$cases = array(
    array(
        '**&#xA0;includes three indicators—Market Signals, Smart Zones and Candle Timer—plus the Position Manager M1 EA and setup documentation. The EA manages existing positions; it does not open trades autonomously.3**',
        '**&#xA0;03**',
    ),
    array(
        'The package includes three indicators — Market Signals, Smart Zones and Candle Timer — plus the Position Manager M1 EA and setup documentation. The EA manages existing positions; it does not open trades autonomously.1',
        '01',
    ),
    array(
        'includes&#x20;three&#x20;indicators&#x2014;Market&#x20;Signals,&#x20;Smart&#x20;Zones&#x20;and&#x20;Candle&#x20;Timer&#x2014;plus&#x20;the&#x20;Position&#x20;Manager&#x20;M1&#x20;EA&#x20;and&#x20;setup&#x20;documentation.&#x20;The&#x20;EA&#x20;manages&#x20;existing&#x20;positions;&#x20;it&#x20;does&#x20;not&#x20;open&#x20;trades&#x20;autonomously.2',
        '02',
    ),
);

foreach ( $cases as $index => $case ) {
    $actual = CFOREX_Site_Setup::repair_atlas_numbered_copy_content( $case[0] );
    if ( $actual !== $case[1] ) {
        fwrite( STDERR, 'Numbered-copy regression case ' . ( $index + 1 ) . " failed.\nExpected: " . $case[1] . "\nActual: " . $actual . "\n" );
        exit( 1 );
    }
}

echo "Homepage numbered-copy repair tests passed.\n";

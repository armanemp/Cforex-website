<?php
/**
 * Static regression checks for the CFOREX page, language and asset architecture.
 */
$root = dirname( __DIR__ );
$read = static function ( $relative ) use ( $root ) {
	$path = $root . '/' . $relative;
	if ( ! is_file( $path ) ) {
		fwrite( STDERR, 'Required file missing: ' . $relative . PHP_EOL );
		exit( 1 );
	}
	return file_get_contents( $path );
};
$assert = static function ( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, 'Architecture regression: ' . $message . PHP_EOL );
		exit( 1 );
	}
};

$core       = $read( 'wp-content/plugins/cforex-core/cforex-core.php' );
$setup      = $read( 'wp-content/plugins/cforex-core/includes/class-site-setup.php' );
$admin      = $read( 'wp-content/plugins/cforex-core/includes/class-admin.php' );
$theme      = $read( 'wp-content/themes/cforex/functions.php' );
$styles     = $read( 'wp-content/themes/cforex/assets/css/site.css' );
$theme_meta = $read( 'wp-content/themes/cforex/style.css' );

$assert( false !== strpos( $core, "define( 'CFOREX_CORE_VERSION', '2.7.5' );" ), 'plugin version metadata must be synchronized' );
$assert( 1 === substr_count( $core, "'migrate_atlas_suite_copy' ), 104" ), 'the Atlas suite migration must be registered exactly once' );
$assert( false === strpos( $core, 'cforex_core_get_bundle_url' ), 'unused bundle URL helper must be removed' );
$assert( false === strpos( $core, 'cforex_core_get_bundle_price_html' ), 'unused static-price helper must be removed' );
$assert( false === strpos( $core, 'cforex_product_catalog_shortcode' ), 'unused duplicate catalogue shortcode must be removed' );
$assert( false === strpos( $setup, "\t\t\t'shop' => array(" ), 'the duplicate shop page must not be part of the seeded definitions' );
$assert( false !== strpos( $setup, 'array_intersect( $configured, $content_languages )' ), 'only configured locales with authored copy may receive generated pages' );
$assert( false !== strpos( $setup, "\$page_order = array( 'product', 'about'" ), 'the single product page must replace the duplicate shop page' );
$status_start = strpos( $setup, 'public static function get_page_status()' );
$status_end = false === $status_start ? false : strpos( $setup, 'return $status;', $status_start );
$status_body = false === $status_end ? '' : substr( $setup, $status_start, $status_end - $status_start );
$assert( false !== $status_end && false === strpos( $status_body, "'shop'" ), 'page status must describe the 11-page source model' );
$assert( false === strpos( $admin, "'shop'            => 'فروشگاه'" ), 'the duplicate shop page must not appear in the admin inventory' );
$assert( false !== strpos( $admin, "\$site_page_count . ' / 11'" ), 'admin page count must use eleven managed pages' );
$assert( false !== strpos( $theme, 'cforex_theme_redirect_legacy_shop_page' ), 'legacy shop URLs must redirect to the current product page' );
$assert( false === strpos( $theme, 'redesign.css' ), 'theme must enqueue one consolidated storefront stylesheet' );
$assert( false === strpos( $theme, 'cforex-redesign' ), 'the obsolete second stylesheet handle must be removed' );
$assert( false !== strpos( $styles, 'CFOREX ATLAS — unified storefront design system' ), 'the former redesign layer must be preserved in the main stylesheet' );
$assert( false === strpos( $styles, '.cf-store-product' ), 'catalogue-only styles must not remain after removing the duplicate catalogue' );
$assert( false !== strpos( $styles, 'body.cforex-managed-home .cf-page-title' ), 'homepage-specific title treatment must survive stylesheet consolidation' );
$assert( false !== strpos( $theme_meta, 'Version: 2.7.0' ), 'theme version metadata must be updated' );
$assert( ! is_file( $root . '/wp-content/themes/cforex/assets/css/redesign.css' ), 'the redundant second stylesheet file must be removed' );


$assert( false !== strpos( $setup, 'normalize_copy_to_english_structure' ), 'translated sections must follow the English section count and order' );
$assert( false !== strpos( $setup, 'sync_managed_pages_to_english_baseline' ), 'legacy managed pages must be synchronized to the canonical layout' );
$assert( false !== strpos( $setup, '_cforex_core_english_layout_backup_content' ), 'the previous body must be recoverable before the one-time layout rebuild' );
$assert( false !== strpos( $setup, '_cforex_core_english_layout_backup_template' ), 'the previous template assignment must be recoverable before synchronization' );
$assert( false !== strpos( $setup, "'_wp_page_template'         => self::page_template_for_key" ), 'new pages must use the same canonical template mapping' );
$assert( false !== strpos( $styles, 'Canonical multilingual visual parity' ), 'language-specific legacy typography must be normalized by the final shared design layer' );
$assert( false !== strpos( $styles, 'html[dir="rtl"] body.cforex-site' ), 'RTL must follow the document direction provided by Polylang' );
$assert( false !== strpos( $styles, 'html[dir="ltr"] body.cforex-site' ), 'LTR must follow the document direction provided by Polylang' );

echo "CFOREX site architecture regression tests passed.\n";

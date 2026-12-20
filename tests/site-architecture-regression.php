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
$localized_copy = $read( 'wp-content/plugins/cforex-core/includes/data/multilingual-page-copy.php' );
$localized_product_copy = $read( 'wp-content/plugins/cforex-core/includes/data/multilingual-product-copy.php' );
$localized_method_copy = $read( 'wp-content/plugins/cforex-core/includes/data/multilingual-method-copy.php' );
$admin_styles = $read( 'wp-content/plugins/cforex-core/assets/css/admin.css' );
$editor_styles = $read( 'wp-content/themes/cforex/assets/css/editor.css' );
$site_script   = $read( 'wp-content/themes/cforex/assets/js/site.js' );
$theme_json    = json_decode( $read( 'wp-content/themes/cforex/theme.json' ), true );

$assert( false !== strpos( $core, "define( 'CFOREX_CORE_VERSION', '2.7.8' );" ), 'plugin version metadata must be synchronized' );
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
$assert( false !== strpos( $theme, 'cforex_theme_language_direction' ), 'the document direction must come from the current Polylang language setting' );
$assert( false !== strpos( $theme, "pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0 ) )" ), 'Polylang language metadata must be used to resolve LTR or RTL' );
$assert( false === strpos( $theme, 'redesign.css' ), 'theme must enqueue one consolidated storefront stylesheet' );
$assert( false === strpos( $theme, 'cforex-redesign' ), 'the obsolete second stylesheet handle must be removed' );
$assert( false !== strpos( $styles, 'CFOREX ATLAS — unified storefront design system' ), 'the former redesign layer must be preserved in the main stylesheet' );
$assert( false === strpos( $styles, '.cf-store-product' ), 'catalogue-only styles must not remain after removing the duplicate catalogue' );
$assert( false !== strpos( $styles, 'body.cforex-managed-home .cf-page-title' ), 'homepage-specific title treatment must survive stylesheet consolidation' );
$assert( false !== strpos( $theme_meta, 'Version: 2.7.2' ), 'theme version metadata must be updated' );
$assert( ! is_file( $root . '/wp-content/themes/cforex/assets/css/redesign.css' ), 'the redundant second stylesheet file must be removed' );


$assert( false !== strpos( $setup, 'normalize_copy_to_english_structure' ), 'translated sections must follow the English section count and order' );
$assert( false !== strpos( $setup, 'localized_page_copy( $labels[0], $localized_product_copies[ $language ] )' ), 'product pages must use their own localized copy rather than borrowing homepage sections' );
$assert( false !== strpos( $setup, 'localized_page_copy( $labels[1], $localized_page_copies[ $language ][\'about\'] )' ), 'about pages must use page-specific localized copy' );
$assert( false !== strpos( $setup, 'localized_page_copy( $labels[2], $localized_page_copies[ $language ][\'faq\'] )' ), 'FAQ pages must use page-specific localized questions and answers' );
$assert( false !== strpos( $setup, 'localized_page_copy( $labels[3], $localized_page_copies[ $language ][\'risk\'] )' ), 'risk pages must use page-specific localized copy' );
$assert( false === strpos( $setup, '$definitions[\'shop\'][ $language ]' ), 'the retired shop page must not be reintroduced through locale expansion' );
$assert( false === strpos( $setup, '$home_copy[\'sections\'][0], $home_copy[\'sections\'][1]' ), 'unrelated homepage sections must not be copied into other page types' );
$assert( false !== strpos( $setup, "require __DIR__ . '/data/multilingual-method-copy.php'" ), 'the homepage learning section must use its own locale copy instead of borrowing homepage sections' );
$assert( false !== strpos( $setup, '$localized_method_copies[ $language ]' ), 'method cards must be populated from the authored translation data' );
$assert( false !== strpos( $setup, '$backup( \'thumbnail\', $current_thumbnail_id );' ), 'translated page thumbnails must be backed up before matching English media' );
$assert( false !== strpos( $setup, 'sync_managed_pages_to_english_baseline' ), 'legacy managed pages must be synchronized to the canonical layout' );
$assert( false !== strpos( $setup, '_cforex_core_english_layout_v2_backup_' ), 'the v2 migration must preserve live page fields before rebuilding them' );
$assert( false !== strpos( $setup, '$backup( \'template\', $current_template );' ), 'the v2 migration must preserve existing template assignments before synchronization' );
$assert( false !== strpos( $setup, '\'_wp_page_template\'         => $page_template' ), 'new translations must inherit the template from the canonical English source page' );
$assert( false !== strpos( $styles, 'Canonical multilingual visual parity: the English storefront is the sole visual baseline.' ), 'all locales must retain the English visual baseline' );

$admin_typography_start = strpos( $theme, 'function cforex_theme_admin_typography()' );
$admin_typography_end = false === $admin_typography_start ? false : strpos( $theme, "add_action( 'admin_enqueue_scripts', 'cforex_theme_admin_typography', 20 );", $admin_typography_start );
$admin_typography = false !== $admin_typography_end ? substr( $theme, $admin_typography_start, $admin_typography_end - $admin_typography_start ) : '';
$assert( false !== strpos( $admin_typography, 'family=Estedad:wght@400;500;600;700;800;900&display=swap' ), 'the Persian dashboard must load Estedad as its only web font' );
$assert( false === strpos( $admin_typography, 'family=Inter:' ) && false === strpos( $admin_typography, 'Be+Vietnam+Pro' ) && false === strpos( $admin_typography, 'Noto+Sans' ), 'the Persian-only dashboard must not load unrelated language fonts' );
$assert( false !== strpos( $admin_typography, 'body.wp-admin :where(*:not(code)' ) && false !== strpos( $admin_typography, 'font-family: "Estedad"' ), 'Estedad must apply to the whole WordPress administration interface' );
$assert( false !== strpos( $admin_typography, ':not(code):not(pre):not(kbd):not(samp)' ) && false !== strpos( $admin_typography, 'font-family: ui-monospace' ), 'code samples must keep their monospaced technical typeface' );
$assert( false !== strpos( $admin_typography, 'body.wp-admin .CodeMirror' ) && false !== strpos( $admin_typography, 'body.wp-admin .ace_editor' ), 'embedded code editors must retain a monospaced interface' );
$assert( false !== strpos( $admin_typography, '.dashicons:before' ) && false !== strpos( $admin_typography, 'font-family: dashicons' ), 'WordPress icons must retain the Dashicons font' );
$assert( false !== strpos( $admin_styles, 'font-family:"Estedad"' ) && false !== strpos( $admin_styles, 'body.wp-admin .cforex-admin-wrap' ), 'the dedicated CFOREX admin screen must also use Estedad' );
$assert( false === strpos( $admin_styles, 'Vazirmatn' ), 'the CFOREX admin stylesheet must not retain the old Persian font stack' );
$assert( false !== strpos( $admin, 'filemtime( $admin_css_path )' ), 'the CFOREX admin stylesheet must receive a cache-busting version' );
$assert( false !== strpos( $styles, 'html[dir] body.cforex-site :where(*)' ), 'all locales must share the same component typography scale' );
$assert( false !== strpos( $styles, '--cf-font-current' ) && false !== strpos( $styles, 'var(--cf-font-current, var(--cf-font-latin)) !important' ), 'the shared CSS baseline must not override the active script font' );
$assert( false !== strpos( $styles, '--cf-font-cyrillic: "Noto Sans"' ), 'Russian and Ukrainian must use a Cyrillic-aware Noto Sans family' );
$assert( false !== strpos( $styles, 'Estedad' ), 'Persian storefront typography must use Estedad' );
$assert( false !== strpos( $theme, "'fa' => 'Estedad:wght@400;500;600;700;800;900'" ), 'the Persian front end must load Estedad for the active locale' );
$assert( false !== strpos( $theme, "'ru' => 'Noto+Sans:wght@400;500;600;700;800;900'" ), 'Cyrillic fonts must load only for Russian and Ukrainian' );
$assert( false !== strpos( $theme, "'vi' => 'Be+Vietnam+Pro:wght@400;500;600;700;800;900'" ), 'Vietnamese must load its dedicated font family' );
$assert( false !== strpos( $theme, 'family=Noto+Sans+JP:wght@400;500;600;700;800' ) && false !== strpos( $theme, 'family=Noto+Sans+SC:wght@400;500;600;700;800' ), 'the administration typography must also load Japanese and Simplified Chinese fonts' );
$assert( false !== strpos( $styles, '--cf-font-vietnamese:"Be Vietnam Pro",Inter,sans-serif' ) && false !== strpos( $styles, 'body.cforex-lang-vi' ), 'Vietnamese pages must select the Be Vietnam Pro font' );
$assert( false !== strpos( $styles, '"Noto Sans","Noto Sans SC"' ) && false !== strpos( $styles, '"Noto Sans","Noto Sans JP"' ) && false !== strpos( $styles, '"Noto Sans","Noto Sans KR"' ), 'CJK pages must use script-specific fonts with the Noto Sans fallback' );
$assert( false !== strpos( $editor_styles, 'Be+Vietnam+Pro' ) && false !== strpos( $editor_styles, 'lang(vi)' ), 'the block editor must use Be Vietnam Pro for Vietnamese' );
$assert( isset( $theme_json['settings']['typography']['fontFamilies'] ) && in_array( 'Be Vietnam Pro', array_column( $theme_json['settings']['typography']['fontFamilies'], 'name' ), true ), 'the Site Editor must expose the Vietnamese font preset' );
$assert( false !== strpos( $theme, '$theme_dependencies[] = \'cforex-regional-fonts\'' ), 'the selected regional font must load before the theme stylesheet' );
$assert( false !== strpos( $theme, "'fa' => 'arabext'" ) && false !== strpos( $theme, "'ar' => 'arab'" ) && false !== strpos( $theme, "'hi' => 'deva'" ) && false !== strpos( $theme, "'th' => 'thai'" ), 'Persian, Arabic, Hindi and Thai must expose their native numeral systems' );
$assert( false !== strpos( $theme, 'data-cforex-number-system=' ), 'the document must expose the active locale numeral system' );
$assert( false !== strpos( $site_script, '۰۱۲۳۴۵۶۷۸۹' ) && false !== strpos( $site_script, '٠١٢٣٤٥٦٧٨٩' ) && false !== strpos( $site_script, '०१२३४५६७८९' ) && false !== strpos( $site_script, '๐๑๒๓๔๕๖๗๘๙' ), 'Persian, Arabic, Hindi and Thai numeral glyphs must be available' );
$assert( false !== strpos( $site_script, '[data-cforex-chart-widget]' ) && false !== strpos( $site_script, 'code,pre,kbd,samp' ), 'numeric localization must not mutate chart feeds or code samples' );
$assert( false !== strpos( $editor_styles, 'Estedad' ) && false !== strpos( $editor_styles, 'Noto+Sans+Devanagari' ), 'the block editor must share the native script fonts' );
$assert( isset( $theme_json['settings']['typography']['fontFamilies'] ) && in_array( 'Estedad Persian', array_column( $theme_json['settings']['typography']['fontFamilies'], 'name' ), true ) && in_array( 'Noto Sans Cyrillic', array_column( $theme_json['settings']['typography']['fontFamilies'], 'name' ), true ), 'the Site Editor must expose the Persian and Cyrillic font presets' );
$assert( false !== strpos( $styles, 'html[dir="rtl"] body.cforex-site' ), 'RTL must follow the document direction provided by Polylang' );
$assert( false !== strpos( $styles, 'html[dir="ltr"] body.cforex-site' ), 'LTR must follow the document direction provided by Polylang' );


$assert( false !== strpos( $localized_copy, '"es":' ) && false !== strpos( $localized_copy, '"uk":' ), 'page-specific copy must cover the full 18-locale starter set' );
$assert( false !== strpos( $localized_copy, '"about":' ) && false !== strpos( $localized_copy, '"faq":' ) && false !== strpos( $localized_copy, '"risk":' ), 'page-specific about, FAQ and risk translations must be supplied separately' );
$assert( false !== strpos( $localized_product_copy, '"es":' ) && false !== strpos( $localized_product_copy, '"uk":' ), 'product copy must be translated for the full starter locale set' );
$assert( false !== strpos( $localized_method_copy, '"es":' ) && false !== strpos( $localized_method_copy, '"uk":' ), 'method-section copy must be translated for the full starter locale set' );
$assert( false !== strpos( $setup, 'foreach ( (array) $translation[3] as $card )' ), 'method translations must build four translated cards from the authored tuple data' );
$assert( false !== strpos( $setup, 'public static function rebuild_translations_from_english()' ), 'a dedicated destructive rebuild path must exist' );
$assert( false !== strpos( $setup, "'english-language-not-configured'" ), 'the rebuild must refuse to run without the English Polylang language' );
$assert( false !== strpos( $setup, "'missing-localized-copy'" ), 'the rebuild must preflight translations for every configured language and page' );
$assert( false !== strpos( $setup, "'_cforex_core_managed', 'value' => '1'" ), 'the rebuild may only select CFOREX-managed pages for removal' );
$rebuild_start = strpos( $setup, 'public static function rebuild_translations_from_english()' );
$backup_position = false === $rebuild_start ? false : strpos( $setup, 'if ( ! update_option( $backup_option, $backup, false ) )', $rebuild_start );
$delete_position = false === $rebuild_start ? false : strpos( $setup, 'wp_delete_post( $page_id, true )', $rebuild_start );
$assert( false !== $backup_position && false !== $delete_position && $backup_position < $delete_position, 'every removed translation must be backed up before permanent deletion' );
$assert( false !== strpos( $setup, '$english_page->post_status' ), 'new translations must inherit the status of their English source' );
$assert( false !== strpos( $setup, '$english_template ? $english_template : self::page_template_for_key' ), 'new translations must inherit the template of their English source' );
$assert( false !== strpos( $setup, '$existing_managed && \'en\' !== $language' ), 'the page seeder must never rewrite an English source draft' );
$assert( false !== strpos( $setup, 'if ( \'en\' === $language )' ), 'the English source must be excluded from legacy layout migration' );
$assert( false !== strpos( $setup, 'pll_save_post_translations( array( \'en\' => $english_id ) );' ), 'old Polylang groups must be detached while retaining the English source' );
$assert( false !== strpos( $admin, "admin_post_cforex_rebuild_translations" ), 'the dashboard must expose the translation rebuild action' );
$assert( false !== strpos( $admin, 'cforex_rebuild_translations' ), 'the rebuild action must be nonce-protected' );
$assert( false !== strpos( $setup, "'delete-failed'" ), 'the rebuild must stop when a permanent page deletion fails' );
$assert( false !== strpos( $setup, 'wp_generate_password( 5, false, false )' ), 'each database backup must receive a collision-resistant option name' );

echo "CFOREX site architecture regression tests passed.\n";

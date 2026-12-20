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
$commerce_copy_file = $read( 'wp-content/plugins/cforex-core/includes/data/multilingual-commerce-copy.php' );
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', $root . '/' ); }
$commerce_copy = require $root . '/wp-content/plugins/cforex-core/includes/data/multilingual-commerce-copy.php';
$read_json_heredoc = static function ( $source, $label ) {
	$marker = "<<<'" . $label . "'";
	$start = strpos( $source, $marker );
	if ( false === $start ) { return array(); }
	$line_end = strpos( $source, "\n", $start );
	$end = false === $line_end ? false : strpos( $source, "\n" . $label, $line_end );
	if ( false === $end ) { return array(); }
	$data = json_decode( substr( $source, $line_end + 1, $end - $line_end - 1 ), true );
	return is_array( $data ) ? $data : array();
};
$product_copy_data = $read_json_heredoc( $localized_product_copy, 'CFOREX_PRODUCT_TRANSLATIONS' );
$page_copy_data = $read_json_heredoc( $localized_copy, 'CFOREX_TRANSLATIONS' );
$method_copy_data = $read_json_heredoc( $localized_method_copy, 'CFOREX_METHOD_TRANSLATIONS' );
$read_json_assignment = static function ( $source, $variable ) {
	$prefix = '$' . $variable . ' = json_decode( ';
	$assignment = strpos( $source, $prefix );
	if ( false === $assignment ) { return array(); }
	$quote_start = strpos( $source, "'", $assignment + strlen( $prefix ) );
	if ( false === $quote_start ) { return array(); }
	$json_start = $quote_start + 1;
	$json_end = strpos( $source, "', true );", $json_start );
	if ( false === $json_end ) { return array(); }
	$json = str_replace( "\\'", "'", substr( $source, $json_start, $json_end - $json_start ) );
	$data = json_decode( $json, true );
	return is_array( $data ) ? $data : array();
};
$extra_home_data = $read_json_assignment( $setup, 'extra_home_translations' );
$installation_data = $read_json_assignment( $setup, 'installation' );
$draft_locale_pages_data = $read_json_assignment( $setup, 'draft_locale_pages' );
$admin_styles = $read( 'wp-content/plugins/cforex-core/assets/css/admin.css' );
$editor_styles = $read( 'wp-content/themes/cforex/assets/css/editor.css' );
$site_script   = $read( 'wp-content/themes/cforex/assets/js/site.js' );
$theme_json    = json_decode( $read( 'wp-content/themes/cforex/theme.json' ), true );

$assert( false !== strpos( $core, "define( 'CFOREX_CORE_VERSION', '2.8.1' );" ), 'plugin version metadata must be synchronized' );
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
$assert( false !== strpos( $theme_meta, 'Version: 2.7.3' ), 'theme version metadata must be updated' );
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
$supported_languages = array( 'fa', 'en', 'de', 'es', 'fr', 'pt', 'ar', 'ru', 'zh', 'ja', 'tr', 'it', 'hi', 'id', 'nl', 'pl', 'ko', 'vi', 'th', 'ms', 'uk' );
$recommended_start = strpos( $admin, 'private static function recommended_languages()' );
$recommended_end = false === $recommended_start ? false : strpos( $admin, 'private function render_languages()', $recommended_start );
$recommended_source = false === $recommended_end ? '' : substr( $admin, $recommended_start, $recommended_end - $recommended_start );
preg_match_all( "/'slug'\\s*=>\\s*'([^']+)'/", $recommended_source, $recommended_matches );
$assert( isset( $recommended_matches[1] ) && $supported_languages === $recommended_matches[1], 'all 21 recommended languages must remain present and in the canonical order' );
$non_base_languages = array_slice( $supported_languages, 3 );
$assert( 18 === count( $product_copy_data ) && array_values( array_diff( $non_base_languages, array_keys( $product_copy_data ) ) ) === array(), 'all 18 non-base product translations must remain present' );
$assert( 18 === count( $page_copy_data ) && array_values( array_diff( $non_base_languages, array_keys( $page_copy_data ) ) ) === array(), 'all 18 non-base page translations must remain present' );
$assert( 18 === count( $method_copy_data ) && array_values( array_diff( $non_base_languages, array_keys( $method_copy_data ) ) ) === array(), 'all 18 non-base method translations must remain present' );
$assert( 18 === count( $extra_home_data ) && array_keys( $extra_home_data ) === $non_base_languages, 'every non-base language must retain a localized homepage definition' );
$assert( 18 === count( $installation_data ) && array_keys( $installation_data ) === $non_base_languages, 'every non-base language must retain an installation guide translation' );
$assert( 18 === count( $draft_locale_pages_data ) && array_keys( $draft_locale_pages_data ) === $non_base_languages, 'every non-base language must retain all localized draft/legal page data' );
foreach ( $non_base_languages as $locale ) {
	$home_sections = isset( $extra_home_data[ $locale ]['sections'] ) && is_array( $extra_home_data[ $locale ]['sections'] )
		? $extra_home_data[ $locale ]['sections']
		: array();
	$assert( 4 === count( $home_sections ), 'homepage must contain four canonical translated sections for ' . $locale );
	$installation = isset( $installation_data[ $locale ] ) && is_array( $installation_data[ $locale ] )
		? $installation_data[ $locale ]
		: array();
	$assert( 12 === count( $installation ), 'installation guide must keep its complete canonical content tuple for ' . $locale );
	$draft_pages = $draft_locale_pages_data[ $locale ];
	foreach ( array( 'contact', 'privacy', 'terms', 'refund', 'imprint' ) as $draft_page_key ) {
		$assert( isset( $draft_pages[ $draft_page_key ] ) && is_array( $draft_pages[ $draft_page_key ] ), 'the translated ' . $draft_page_key . ' page must exist for ' . $locale );
	}
	$assert( 10 === count( $draft_pages['contact'] ) && 14 === count( $draft_pages['privacy'] ) && 14 === count( $draft_pages['terms'] ) && 12 === count( $draft_pages['refund'] ) && 12 === count( $draft_pages['imprint'] ), 'all five translated legal/support pages must retain their canonical field counts for ' . $locale );
}
$commerce_keys = array( 'product_summary', 'buy_button', 'access_note', 'price_label', 'price_pending', 'price_missing', 'file_missing', 'checkout_pending', 'footnote', 'support_missing', 'payment_error' );
$assert( is_array( $commerce_copy ) && $supported_languages === array_keys( $commerce_copy ), 'commerce UI translations must cover all 21 supported locales in the same order' );
foreach ( $supported_languages as $locale ) {
	$assert( isset( $commerce_copy[ $locale ] ) && $commerce_keys === array_keys( $commerce_copy[ $locale ] ), 'commerce UI translation keys must be complete for ' . $locale );
	foreach ( $commerce_keys as $commerce_key ) {
		$assert( is_string( $commerce_copy[ $locale ][ $commerce_key ] ) && '' !== trim( $commerce_copy[ $locale ][ $commerce_key ] ), 'commerce UI copy must not be empty for ' . $locale . ':' . $commerce_key );
	}
}
foreach ( $non_base_languages as $locale ) {
	$translation = $product_copy_data[ $locale ];
	$assert( is_array( $translation ) && 6 === count( $translation ), 'product copy must expose the same six fields for ' . $locale );
	$sections = isset( $translation[3] ) && is_array( $translation[3] ) ? $translation[3] : array();
	$assert( 6 === count( $sections ), 'product copy must contain exactly six ordered sections for ' . $locale );
	foreach ( $sections as $section_index => $section ) {
		$assert( is_array( $section ) && 2 === count( $section ) && ! empty( $section[0] ) && ! empty( $section[1] ), 'product section ' . $section_index . ' must have translated title and text in ' . $locale );
	}
	$assert( isset( $page_copy_data[ $locale ]['about'], $page_copy_data[ $locale ]['faq'], $page_copy_data[ $locale ]['risk'] ), 'page-specific copy must remain present for ' . $locale );
}
$product_definition_start = strpos( $setup, "'product' => array(" );
$product_definition_end = false === $product_definition_start ? false : strpos( $setup, "'about' => array(", $product_definition_start );
$product_definition_source = false === $product_definition_end ? '' : substr( $setup, $product_definition_start, $product_definition_end - $product_definition_start );
$assert( 18 === substr_count( $product_definition_source, "array( 'title' =>" ), 'Persian, English and German product definitions must each contain six sections' );
$assert( false !== strpos( $core, 'cforex_core_commerce_text' ) && false !== strpos( $core, 'multilingual-commerce-copy.php' ), 'product summary and purchase UI must use the dedicated all-locale translation map' );
$assert( false === strpos( $core, 'cforex_core_public_text' ) && false === strpos( $core, 'cforex_core_get_bundle_variable_prices' ) && false === strpos( $core, 'cforex_core_get_bundle_plan_cards_html' ), 'legacy three-language fallback and tier checkout helpers must be removed' );
$assert( false !== strpos( $core, 'edd_get_download' ) && false !== strpos( $core, 'has_variable_prices' ) && false !== strpos( $core, 'get_files' ), 'fixed price and single-file validation must use the EDD download API' );
$assert( false !== strpos( $core, '->get_price()' ) && false !== strpos( $core, 'edd_get_download_price' ), 'fixed-price checks must use the public EDD price getter' );
$assert( false !== strpos( $admin, "'post_status'  => 'draft'" ) && false !== strpos( $admin, "'edd_download_files', array()" ), 'the EDD helper must create a non-public product draft without an archive' );
$assert( false === strpos( $admin, 'US$29' ) && false === strpos( $admin, 'US$149' ) && false === strpos( $admin, 'three named, zero-priced placeholders' ), 'the admin must not invent prices or retain three-plan setup' );
$assert( false === strpos( $styles, 'cf-plan-' ) && false !== strpos( $styles, '.cf-product-purchase__card' ), 'storefront CSS must contain one purchase component and no legacy tier-card styles' );
$assert( false !== strpos( $setup, 'public static function migrate_atlas_lifetime_copy()' ) && false !== strpos( $setup, 'pll_languages_list( array( \'fields\' => \'slug\' ) )' ), 'product migration must preflight every active language before completion' );
$assert( false !== strpos( $setup, "post_status' => isset" ) && false !== strpos( $setup, '$post->post_status' ), 'migration must preserve a backup and enforce published product / draft legal-page states' );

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
 . $variable . " = json_decode( '";
	$start = strpos( $source, $marker );
	if ( false === $start ) {
		return array();
	}
	$start += strlen( $marker );
	$end = strpos( $source, "', true );", $start );
	if ( false === $end ) {
		return array();
	}
	$json = str_replace( "\\'", "'", substr( $source, $start, $end - $start ) );
	$data = json_decode( $json, true );
	return is_array( $data ) ? $data : array();
};
$extra_home_data = $read_json_assignment( $setup, 'extra_home_translations' );
$installation_data = $read_json_assignment( $setup, 'installation' );
$draft_locale_pages_data = $read_json_assignment( $setup, 'draft_locale_pages' );
$admin_styles = $read( 'wp-content/plugins/cforex-core/assets/css/admin.css' );
$editor_styles = $read( 'wp-content/themes/cforex/assets/css/editor.css' );
$site_script   = $read( 'wp-content/themes/cforex/assets/js/site.js' );
$theme_json    = json_decode( $read( 'wp-content/themes/cforex/theme.json' ), true );

$assert( false !== strpos( $core, "define( 'CFOREX_CORE_VERSION', '2.8.1' );" ), 'plugin version metadata must be synchronized' );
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
$assert( false !== strpos( $theme_meta, 'Version: 2.7.3' ), 'theme version metadata must be updated' );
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
$supported_languages = array( 'fa', 'en', 'de', 'es', 'fr', 'pt', 'ar', 'ru', 'zh', 'ja', 'tr', 'it', 'hi', 'id', 'nl', 'pl', 'ko', 'vi', 'th', 'ms', 'uk' );
$recommended_start = strpos( $admin, 'private static function recommended_languages()' );
$recommended_end = false === $recommended_start ? false : strpos( $admin, 'private function render_languages()', $recommended_start );
$recommended_source = false === $recommended_end ? '' : substr( $admin, $recommended_start, $recommended_end - $recommended_start );
preg_match_all( "/'slug'\\s*=>\\s*'([^']+)'/", $recommended_source, $recommended_matches );
$assert( isset( $recommended_matches[1] ) && $supported_languages === $recommended_matches[1], 'all 21 recommended languages must remain present and in the canonical order' );
$non_base_languages = array_slice( $supported_languages, 3 );
$assert( 18 === count( $product_copy_data ) && array_values( array_diff( $non_base_languages, array_keys( $product_copy_data ) ) ) === array(), 'all 18 non-base product translations must remain present' );
$assert( 18 === count( $page_copy_data ) && array_values( array_diff( $non_base_languages, array_keys( $page_copy_data ) ) ) === array(), 'all 18 non-base page translations must remain present' );
$assert( 18 === count( $method_copy_data ) && array_values( array_diff( $non_base_languages, array_keys( $method_copy_data ) ) ) === array(), 'all 18 non-base method translations must remain present' );
$commerce_keys = array( 'product_summary', 'buy_button', 'access_note', 'price_label', 'price_pending', 'price_missing', 'file_missing', 'checkout_pending', 'footnote', 'support_missing', 'payment_error' );
$assert( is_array( $commerce_copy ) && $supported_languages === array_keys( $commerce_copy ), 'commerce UI translations must cover all 21 supported locales in the same order' );
foreach ( $supported_languages as $locale ) {
	$assert( isset( $commerce_copy[ $locale ] ) && $commerce_keys === array_keys( $commerce_copy[ $locale ] ), 'commerce UI translation keys must be complete for ' . $locale );
	foreach ( $commerce_keys as $commerce_key ) {
		$assert( is_string( $commerce_copy[ $locale ][ $commerce_key ] ) && '' !== trim( $commerce_copy[ $locale ][ $commerce_key ] ), 'commerce UI copy must not be empty for ' . $locale . ':' . $commerce_key );
	}
}
foreach ( $non_base_languages as $locale ) {
	$translation = $product_copy_data[ $locale ];
	$assert( is_array( $translation ) && 6 === count( $translation ), 'product copy must expose the same six fields for ' . $locale );
	$sections = isset( $translation[3] ) && is_array( $translation[3] ) ? $translation[3] : array();
	$assert( 6 === count( $sections ), 'product copy must contain exactly six ordered sections for ' . $locale );
	foreach ( $sections as $section_index => $section ) {
		$assert( is_array( $section ) && 2 === count( $section ) && ! empty( $section[0] ) && ! empty( $section[1] ), 'product section ' . $section_index . ' must have translated title and text in ' . $locale );
	}
	$assert( isset( $page_copy_data[ $locale ]['about'], $page_copy_data[ $locale ]['faq'], $page_copy_data[ $locale ]['risk'] ), 'page-specific copy must remain present for ' . $locale );
}
$product_definition_start = strpos( $setup, "'product' => array(" );
$product_definition_end = false === $product_definition_start ? false : strpos( $setup, "'about' => array(", $product_definition_start );
$product_definition_source = false === $product_definition_end ? '' : substr( $setup, $product_definition_start, $product_definition_end - $product_definition_start );
$assert( 18 === substr_count( $product_definition_source, "array( 'title' =>" ), 'Persian, English and German product definitions must each contain six sections' );
$assert( false !== strpos( $core, 'cforex_core_commerce_text' ) && false !== strpos( $core, 'multilingual-commerce-copy.php' ), 'product summary and purchase UI must use the dedicated all-locale translation map' );
$assert( false === strpos( $core, 'cforex_core_public_text' ) && false === strpos( $core, 'cforex_core_get_bundle_variable_prices' ) && false === strpos( $core, 'cforex_core_get_bundle_plan_cards_html' ), 'legacy three-language fallback and tier checkout helpers must be removed' );
$assert( false !== strpos( $core, 'edd_get_download' ) && false !== strpos( $core, 'has_variable_prices' ) && false !== strpos( $core, 'get_files' ), 'fixed price and single-file validation must use the EDD download API' );
$assert( false !== strpos( $core, '->get_price()' ) && false !== strpos( $core, 'edd_get_download_price' ), 'fixed-price checks must use the public EDD price getter' );
$assert( false !== strpos( $admin, "'post_status'  => 'draft'" ) && false !== strpos( $admin, "'edd_download_files', array()" ), 'the EDD helper must create a non-public product draft without an archive' );
$assert( false === strpos( $admin, 'US$29' ) && false === strpos( $admin, 'US$149' ) && false === strpos( $admin, 'three named, zero-priced placeholders' ), 'the admin must not invent prices or retain three-plan setup' );
$assert( false === strpos( $styles, 'cf-plan-' ) && false !== strpos( $styles, '.cf-product-purchase__card' ), 'storefront CSS must contain one purchase component and no legacy tier-card styles' );
$assert( false !== strpos( $setup, 'public static function migrate_atlas_lifetime_copy()' ) && false !== strpos( $setup, 'pll_languages_list( array( \'fields\' => \'slug\' ) )' ), 'product migration must preflight every active language before completion' );
$assert( false !== strpos( $setup, "post_status' => isset" ) && false !== strpos( $setup, '$post->post_status' ), 'migration must preserve a backup and enforce published product / draft legal-page states' );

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

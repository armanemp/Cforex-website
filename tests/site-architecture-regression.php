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
$local_gateways = $read( 'wp-content/plugins/cforex-core/includes/class-edd-gateway-classes.php' );
$setup      = $read( 'wp-content/plugins/cforex-core/includes/class-site-setup.php' );
$admin      = $read( 'wp-content/plugins/cforex-core/includes/class-admin.php' );
$product_admin = $read( 'wp-content/plugins/cforex-core/includes/class-product-admin.php' );
$checkout_preview = $read( 'wp-content/plugins/cforex-core/includes/class-checkout-preview.php' );
$edd_checkout = $read( 'wp-content/plugins/cforex-core/includes/class-edd-checkout.php' );
$edd_gateway = $read( 'wp-content/plugins/direct-usdt-gateway/includes/class-edd-gateway.php' );
$address_pool = $read( 'wp-content/plugins/direct-usdt-gateway/includes/class-address-pool.php' );
$chain_verifier = $read( 'wp-content/plugins/direct-usdt-gateway/includes/class-chain-verifier.php' );
$dusdt_settings = $read( 'wp-content/plugins/direct-usdt-gateway/includes/class-settings.php' );
$gateway_plugin = $read( 'wp-content/plugins/direct-usdt-gateway/direct-usdt-gateway.php' );
$dusdt_installer = $read( 'wp-content/plugins/direct-usdt-gateway/includes/class-installer.php' );
$gateway_plugin_entry = $gateway_plugin;
$gateway_readme = $read( 'wp-content/plugins/direct-usdt-gateway/readme.txt' );
$theme      = $read( 'wp-content/themes/cforex/functions.php' );
$header     = $read( 'wp-content/themes/cforex/parts/header.html' );
$styles     = $read( 'wp-content/themes/cforex/assets/css/site.css' );
$site_js    = $read( 'wp-content/themes/cforex/assets/js/site.js' );
$site_chart_script = $read( 'wp-content/themes/cforex/assets/js/site-chart.js' );
$invoice_js = $read( 'wp-content/plugins/direct-usdt-gateway/assets/js/invoice.js' );
$qr_js = $read( 'wp-content/plugins/direct-usdt-gateway/assets/js/qrcode.min.js' );
$admin_js   = $read( 'wp-content/plugins/cforex-core/assets/js/admin.js' );
$admin_interactions_js = $read( 'wp-content/plugins/cforex-core/assets/js/admin-interactions.js' );
$commerce_styles = $read( 'wp-content/themes/cforex/assets/css/commerce.css' );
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
$admin_global_styles = $read( 'wp-content/plugins/cforex-core/assets/css/admin-global.css' );
$admin_fonts = $read( 'wp-content/themes/cforex/assets/css/admin-fonts.css' );
$admin_native_styles = $read( 'wp-content/plugins/cforex-core/assets/css/admin-native.css' );
$editor_styles = $read( 'wp-content/themes/cforex/assets/css/editor.css' );
$site_script   = $read( 'wp-content/themes/cforex/assets/js/site.js' );
$site_chart_script = $read( 'wp-content/themes/cforex/assets/js/site-chart.js' );
$theme_json    = json_decode( $read( 'wp-content/themes/cforex/theme.json' ), true );
$setup_docs = $read( 'docs/SETUP.md' );
$architecture_docs = $read( 'docs/ARCHITECTURE.md' );
$roadmap_docs = $read( 'docs/ROADMAP.fa.md' );

$assert( false !== strpos( $core, "define( 'CFOREX_CORE_VERSION', '2.8.72' );" ), 'plugin version metadata must be synchronized' );
$assert( is_file( $root . '/wp-content/plugins/direct-usdt-gateway/direct-usdt-gateway.php' ) && false !== strpos( $gateway_plugin_entry, 'Plugin Name: Direct USDT Gateway for Easy Digital Downloads' ) && false !== strpos( $gateway_plugin_entry, 'Requires Plugins: easy-digital-downloads' ), 'the standalone USDT plugin must be installed as a discoverable top-level WordPress plugin in wp-content/plugins' );
$assert(
	false !== strpos( $core, '.edd-cart-loading:not([hidden])' ) &&
	false !== strpos( $core, 'clip-path: inset(50%)' ) &&
	false !== strpos( $core, '.edd-cart-loading .edd-cart-loading__spinner' ),
	'EDD full-screen decorative cart loading visuals must be hidden without removing the accessibility status node'
);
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
$assert( false !== strpos( $theme_meta, 'Version: 2.8.9' ), 'theme version metadata must be updated' );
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

$admin_typography_start = strpos( $theme, 'function cforex_theme_admin_typography( $hook_suffix )' );
$admin_typography_end = false === $admin_typography_start ? false : strpos( $theme, "add_action( 'admin_enqueue_scripts', 'cforex_theme_admin_typography', 20 );", $admin_typography_start );
$admin_typography = false !== $admin_typography_end ? substr( $theme, $admin_typography_start, $admin_typography_end - $admin_typography_start ) : '';
$assert( false !== strpos( $admin_typography, "get_option( 'cforex_admin_appearance', 'cforex' )" ) && false !== strpos( $admin_typography, "'wordpress' === get_option" ) && false !== strpos( $admin_typography, "wp_style_is( 'cforex-core-admin-global', 'enqueued' )" ), 'native WordPress appearance must disable CFOREX admin typography and the theme must avoid a duplicate font request' );
$assert( false !== strpos( $admin_fonts, 'font-family:"Estedad"' ) && false !== strpos( $admin_fonts, 'Estedad-Variable.woff2' ) && false === strpos( $admin_fonts, 'fonts.googleapis.com' ), 'the local Estedad variable font must be available as the theme fallback without a remote web-font dependency' );
$assert(
	false !== strpos( $admin_global_styles, 'Estedad-Variable.woff2' ) &&
	false !== strpos( $admin_global_styles, 'font-display:swap' ) &&
	false !== strpos( $admin_global_styles, 'font-family:"Estedad",Arial,Tahoma,sans-serif!important' ),
	'CFOREX Core must load and apply the self-hosted Estedad variable font across themed WordPress administration screens'
);
$assert( false === strpos( $admin_typography, 'family=Inter:' ) && false === strpos( $admin_typography, 'Be+Vietnam+Pro' ) && false === strpos( $admin_typography, 'Noto+Sans' ), 'the Persian-only dashboard must not load unrelated language fonts' );
$assert( false !== strpos( $admin_global_styles, 'body.wp-admin :where(*):not(code)' ) && false !== strpos( $admin_global_styles, 'font-family:inherit!important' ), 'Estedad must apply consistently to the whole WordPress administration interface through the central dashboard stylesheet' );
$assert( false !== strpos( $admin_global_styles, ':not(code):not(code *)' ) && false !== strpos( $admin_global_styles, 'font-family:ui-monospace,SFMono-Regular,Consolas,monospace!important' ), 'code samples must keep their monospaced technical typeface' );
$assert( false !== strpos( $admin_global_styles, ':not(.CodeMirror):not(.CodeMirror *):not(.ace_editor):not(.ace_editor *)' ) && false !== strpos( $admin_global_styles, 'body.wp-admin .CodeMirror' ) && false !== strpos( $admin_global_styles, 'body.wp-admin .ace_editor' ), 'embedded code editors must retain a monospaced interface' );
$assert( false !== strpos( $admin_global_styles, 'body.wp-admin .dashicons' ) && false !== strpos( $admin_global_styles, 'font-family:dashicons!important' ), 'WordPress icons must retain the Dashicons font' );
$assert( false !== strpos( $admin_styles, 'font-family:"Estedad"' ) && false !== strpos( $admin_styles, 'body.wp-admin .cforex-admin-wrap' ), 'the dedicated CFOREX admin screen must also use Estedad' );
$assert(
	false !== strpos( $admin, 'public function preload_local_admin_font()' ) &&
	false !== strpos( $admin, "CFOREX_CORE_URL . 'assets/fonts/estedad/Estedad-Variable.woff2'" ) &&
	false !== strpos( $admin_global_styles, '@font-face{font-family:"Estedad"' ) &&
	false !== strpos( $admin, "wp_enqueue_style( 'cforex-core-admin-global'" ),
	'WordPress admin typography must preload the locally bundled Estedad variable font before its global styles'
);
$assert(
	false !== strpos( $admin_styles, '.cforex-admin-mark{display:block;flex:0 0 36px;width:36px;height:36px;aspect-ratio:1;object-fit:contain;' ) &&
	false !== strpos( $admin, '<img class="cforex-admin-mark"' ),
	'the management center must render its official mark as a fixed-size contained image rather than a text glyph'
);
$assert(
	false !== strpos( $admin_styles, '.cforex-admin-columns{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(320px,.85fr)' ) &&
	false !== strpos( $admin_styles, '.cforex-admin-wrap .cforex-admin-columns{grid-template-columns:minmax(0,1fr)}' ) &&
	false !== strpos( $admin_styles, '.cforex-admin-tabs{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))' ) &&
	false !== strpos( $admin_styles, 'flex-wrap: wrap;' ),
	'the management center must use a real desktop two-column layout and collapse its navigation and panels cleanly at smaller widths'
);
$assert( false === strpos( $admin_styles, 'Vazirmatn' ), 'the CFOREX admin stylesheet must not retain the old Persian font stack' );
$assert( false !== strpos( $admin, 'filemtime( $admin_css_path )' ), 'the CFOREX admin stylesheet must receive a cache-busting version' );
$assert(
	false !== strpos( $admin, "admin-global.css" ) &&
	false !== strpos( $admin, "get_option( 'cforex_admin_appearance', 'cforex' )" ) &&
	false !== strpos( $admin, "'cforex' === \$appearance" ) &&
	false !== strpos( $admin, "admin_post_cforex_save_admin_appearance" ) &&
	false !== strpos( $admin, "'appearance' => 'پوسته پیشخوان'" ) &&
	false !== strpos( $admin, "cforex_save_admin_appearance" ) &&
	false !== strpos( $admin, "'cforex_admin_appearance'" ) &&
	false !== strpos( $admin, "wp_enqueue_style( 'cforex-core-admin-global'" ) &&
	false !== strpos( $admin, "get_theme_file_uri( 'assets/images/cforex-mark.svg' )" ) &&
	false !== strpos( $admin, 'class="cforex-admin-mark"' ),
	'the global CFOREX admin theme and official SVG mark must load from the central admin controller'
);
$assert(
	false !== strpos( $admin_native_styles, 'body.wp-admin :where(*):not(code)' ) &&
	false !== strpos( $admin_native_styles, 'font-family:dashicons!important' ) &&
	false !== strpos( $admin_native_styles, '.CodeMirror' ) &&
	false !== strpos( $admin_native_styles, 'body.toplevel_page_cforex-core' ) &&
	false !== strpos( $admin, "wp_enqueue_style( 'cforex-core-admin-native'" ),
	'the native WordPress mode must restore core typography and icon fonts across all admin screens while retaining the CFOREX center layout'
);
$assert(
	false !== strpos( $admin_global_styles, 'body.wp-admin.plugins-php .wrap>.search-form.search-plugins' ) &&
	false !== strpos( $admin_global_styles, 'td.column-description.desc' ) &&
	false !== strpos( $admin_global_styles, 'tr.plugin-update-tr>td.plugin-update' ) &&
	false !== strpos( $admin_global_styles, '.plugin-version-author-uri' ) &&
	false !== strpos( $admin_global_styles, '#toplevel_page_cforex-core .wp-menu-image img' ),
	'the installed plugins list must style the native WordPress search form and list-table markup and keep the CFOREX menu icon compact'
);
$assert(
	false !== strpos( $admin_global_styles, 'body.wp-admin #wpadminbar' ) &&
	false !== strpos( $admin_global_styles, 'body.wp-admin #adminmenu' ) &&
	false !== strpos( $admin_global_styles, 'body.wp-admin .postbox' ) &&
	false !== strpos( $admin_global_styles, 'body.wp-admin .widefat' ) &&
	false !== strpos( $admin_global_styles, 'body.wp-admin .button-primary' ) &&
	false !== strpos( $admin_global_styles, 'body.wp-admin.plugins-php table.wp-list-table.plugins' ) &&
	false !== strpos( $admin_global_styles, 'tr.plugin-update-tr' ) &&
	false !== strpos( $admin_global_styles, 'body.wp-admin.plugin-install-php .plugin-card' ) &&
	false === strpos( $admin_global_styles, 'padding-inline-start:160px' ),
	'the entire WordPress admin chrome must share CFOREX surfaces without breaking native sidebar spacing'
);
$assert( false !== strpos( $styles, '--cf-font-current: var(--cf-font-latin);' ), 'the Latin font must be defined as the inherited storefront default' );
$assert( false !== strpos( $styles, 'html[lang^="fa"] body.cforex-site' ) && false !== strpos( $styles, 'html[lang^="ar"] body.cforex-site' ) && false !== strpos( $styles, 'html[lang^="hi"] body.cforex-site' ), 'script-specific locales must override the default font on the body' );
$assert( false === strpos( $styles, 'html[dir] body.cforex-site :where(*)' ), 'a universal important font rule must not override chart, icon or component typography' );
$assert( false !== strpos( $styles, 'html[dir] body.cforex-site {' ) && false !== strpos( $styles, 'font-family: var(--cf-font-current, var(--cf-font-latin)) !important;' ), 'the active script font must be applied at the storefront root' );
$assert( false !== strpos( $styles, 'html[dir] body.cforex-site :where(button, input, select, textarea)' ), 'form controls must inherit the active language font without overriding unrelated components' );
$assert( false === strpos( $styles, 'html[dir] body.cforex-site :where(h1, h2, h3, h4, h5, h6, p, li, a, button, label, summary)' ), 'a global zero-letter-spacing rule must not flatten the English typography design' );
$assert( false !== strpos( $styles, 'letter-spacing: -.065em;' ), 'the original display-title tracking must remain intact' );
$assert( false !== strpos( $styles, 'html[lang^="ar"] .cf-display-title' ) && false !== strpos( $styles, 'body.cforex-lang-ar .cf-eyebrow' ), 'Arabic headings and labels must use script-appropriate letter spacing' );
$assert( false !== strpos( $styles, '--cf-font-cyrillic: "Estedad", "Noto Sans"' ), 'Russian and Ukrainian must use Estedad for Latin/digits with a Cyrillic-aware Noto Sans fallback' );
$assert( false !== strpos( $styles, 'Estedad' ), 'Persian storefront typography must use Estedad' );
$assert( false !== strpos( $theme, 'function cforex_theme_preload_estedad()' ) && false !== strpos( $theme, "assets/fonts/estedad/Estedad-Variable.woff2" ) && false !== strpos( $styles, 'font-display: block;' ), 'the storefront must preload the self-hosted Estedad variable font before first paint' );
$assert( false !== strpos( $theme, "'ru' => 'Noto+Sans:wght@400;500;600;700;800;900'" ), 'Cyrillic fonts must load only for Russian and Ukrainian' );
$assert( false === strpos( $theme, "'cforex-font-inter'" ) && false === strpos( $theme, 'fonts.bunny.net' ) && false !== strpos( $styles, '--cf-font-vietnamese: "Estedad"' ), 'Estedad must be the shared Latin/digit font without a remote Inter request' );
$assert( false !== strpos( $theme, 'family=Noto+Sans+JP:wght@400;500;600;700;800' ) && false !== strpos( $theme, 'family=Noto+Sans+SC:wght@400;500;600;700;800' ), 'the administration typography must also load Japanese and Simplified Chinese fonts' );
$assert( false !== strpos( $styles, '--cf-font-vietnamese: "Estedad", "Be Vietnam Pro", sans-serif' ) && false !== strpos( $styles, 'body.cforex-lang-vi' ), 'Vietnamese pages must use Estedad for Latin/digits and retain Be Vietnam Pro as a script fallback' );
$assert( false !== strpos( $styles, '"Estedad", "Noto Sans", "Noto Sans SC"' ) && false !== strpos( $styles, '"Estedad", "Noto Sans", "Noto Sans JP"' ) && false !== strpos( $styles, '"Estedad", "Noto Sans", "Noto Sans KR"' ), 'CJK pages must use Estedad for Latin/digits and script-specific fallback fonts for ideographs' );
$assert( false !== strpos( $editor_styles, '"Estedad", "Be Vietnam Pro", sans-serif' ) && false === strpos( $editor_styles, '@import' ), 'the block editor must use local Estedad and must not use a remote @import font waterfall' );
$assert( isset( $theme_json['settings']['typography']['fontFamilies'] ) && in_array( 'Estedad and Be Vietnam Pro', array_column( $theme_json['settings']['typography']['fontFamilies'], 'name' ), true ), 'the Site Editor must expose the Vietnamese font preset' );
$assert( false !== strpos( $theme, '$theme_dependencies[] = \'cforex-regional-fonts\'' ) && false !== strpos( $theme, "'cforex-theme'," ) && false !== strpos( $theme, '$theme_dependencies,' ), 'only required regional fallback fonts must be enqueued as dependencies before the shared storefront stylesheet' );
$assert( false !== strpos( $theme, "'fa' => 'arabext'" ) && false !== strpos( $theme, "'ar' => 'arab'" ) && false !== strpos( $theme, "'hi' => 'deva'" ) && false !== strpos( $theme, "'th' => 'thai'" ), 'Persian, Arabic, Hindi and Thai must expose their native numeral systems' );
$assert( false !== strpos( $theme, 'data-cforex-number-system=' ), 'the document must expose the active locale numeral system' );
$assert(
	is_file( $root . '/wp-content/themes/cforex/assets/fonts/estedad/Estedad-Variable.woff2' ) &&
	filesize( $root . '/wp-content/themes/cforex/assets/fonts/estedad/Estedad-Variable.woff2' ) > 100000 &&
	is_file( $root . '/wp-content/plugins/cforex-core/assets/fonts/estedad/Estedad-Variable.woff2' ) &&
	false !== strpos( $styles, 'font-display: block;' ) &&
	false !== strpos( $styles, 'font-weight: 100 900;' ) &&
	false !== strpos( $theme, 'function cforex_theme_preload_estedad()' ),
	'storefront and administration must ship a local Estedad variable font with an early preload and no late font swap'
);
$assert(
	false === strpos( $theme, 'fonts.bunny.net' ) &&
	false === strpos( $theme, "'cforex-font-inter'" ) &&
	false === strpos( $editor_styles, '@import' ) &&
	false !== strpos( $editor_styles, '../fonts/estedad/Estedad-Variable.woff2' ),
	'Inter CDN and CSS @import font waterfalls must be removed from the storefront and block editor'
);
$assert(
	false === strpos( $site_js, 'function makeClosedBar(' ) &&
	false === strpos( $site_js, 'function findMajorSwings(' ) &&
	false !== strpos( $site_chart_script, 'function makeClosedBar(' ) &&
	false !== strpos( $site_chart_script, 'function findMajorSwings(' ) &&
	false !== strpos( $theme, "'chart' === \$settings['hero_visual_mode']" ),
	'the synthetic chart engine must load as a separate homepage-only bundle instead of delaying every storefront page'
);
$assert(
	is_file( $root . '/wp-content/plugins/direct-usdt-gateway/assets/js/qrcode.min.js' ) &&
	is_file( $root . '/wp-content/plugins/direct-usdt-gateway/assets/js/qr-code-LICENSE.txt' ) &&
	false !== strpos( $edd_gateway, "'dusdt-qr-code'" ) &&
	false !== strpos( $edd_gateway, "'dusdt-invoice'" ) &&
	false !== strpos( $edd_gateway, 'data-dusdt-qr' ) &&
	false !== strpos( $invoice_js, 'new window.QRCode' ) &&
	false !== strpos( $invoice_js, 'data-dusdt-copy' ),
	'each live payment invoice must generate a local QR code and support copying its own receiving address without a remote QR service'
);
$assert(
	false !== strpos( $edd_gateway, 'function disable_invoice_cache()' ) &&
	false !== strpos( $edd_gateway, 'Cache-Control: no-store, private, max-age=0, must-revalidate' ) &&
	false !== strpos( $edd_gateway, "in_array( \$invoice_status, array( 'manual_review', 'expired' ), true )" ),
	'private invoice pages must bypass caches and manual-review/expired invoices must not accept another transaction submission'
);
$assert( false !== strpos( $site_script, '۰۱۲۳۴۵۶۷۸۹' ) && false !== strpos( $site_script, '٠١٢٣٤٥٦٧٨٩' ) && false !== strpos( $site_script, '०१२३४५६७८९' ) && false !== strpos( $site_script, '๐๑๒๓๔๕๖๗๘๙' ), 'Persian, Arabic, Hindi and Thai numeral glyphs must be available' );
$assert( false !== strpos( $site_script, '[data-cforex-chart-widget]' ) && false !== strpos( $site_script, 'code,pre,kbd,samp' ), 'numeric localization must not mutate chart feeds or code samples' );
$assert( false !== strpos( $editor_styles, 'Estedad' ) && false !== strpos( $theme, 'function cforex_theme_editor_font_assets()' ) && false !== strpos( $theme, "'hi' => 'Noto+Sans+Devanagari" ), 'the block editor must use local Estedad and enqueue only the required native-script fallback for the active locale' );
$assert( isset( $theme_json['settings']['typography']['fontFamilies'] ) && in_array( 'Estedad Persian', array_column( $theme_json['settings']['typography']['fontFamilies'], 'name' ), true ) && in_array( 'Estedad and Noto Sans Cyrillic', array_column( $theme_json['settings']['typography']['fontFamilies'], 'name' ), true ), 'the Site Editor must expose the Persian and Cyrillic font presets' );
$assert( isset( $theme_json['styles']['typography']['fontFamily'] ) && 'var(--wp--preset--font-family--interface)' === $theme_json['styles']['typography']['fontFamily'] && in_array( 'interface', array_column( $theme_json['settings']['typography']['fontFamilies'], 'slug' ), true ), 'the global Site Editor typography must reference the registered Estedad interface preset' );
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
$commerce_keys = array( 'product_summary', 'purchase_eyebrow', 'buy_button', 'cart_nav_label', 'cart_add_button', 'cart_view_button', 'cart_checkout_button', 'cart_remove_item', 'cart_items_count', 'cart_empty', 'cart_already_added', 'cart_invalid_item', 'access_note', 'price_label', 'price_pending', 'price_missing', 'file_missing', 'checkout_pending', 'footnote', 'support_missing', 'payment_error', 'checkout_email_label', 'checkout_username_label', 'account_nav_login', 'account_nav_dashboard', 'receipt_continue_shopping', 'account_guest_intro', 'account_logged_in_intro', 'account_login_heading', 'account_register_heading', 'account_logout_label', 'account_profile_heading', 'account_profile_intro', 'checkout_account_note', 'checkout_login_prompt', 'checkout_username_invalid', 'checkout_username_taken', 'payment_failed_title', 'payment_failed_text', 'payment_failed_button', 'confirmation_title', 'confirmation_intro', 'receipt_title', 'receipt_intro', 'account_display_name', 'account_email', 'account_country', 'account_country_required', 'account_save_changes', 'account_password_heading', 'account_new_password', 'account_confirm_password', 'account_update_password', 'edd_thank_you', 'edd_purchase_complete', 'edd_order_processing', 'edd_order_details', 'edd_order_id', 'edd_payment_method', 'edd_date', 'edd_total', 'edd_status', 'edd_complete', 'edd_pending', 'edd_subtotal', 'edd_discount', 'edd_fee', 'edd_tax', 'edd_credit', 'edd_products', 'edd_name', 'edd_price', 'edd_sku', 'edd_quantity', 'edd_invalid_receipt', 'edd_no_files', 'edd_complete_purchase', 'edd_view_details_downloads', 'edd_no_purchases', 'edd_account_verified', 'edd_id', 'edd_amount', 'edd_details', 'edd_payment_key', 'receipt_view_order_details', 'receipt_view', 'receipt_no_permission', 'receipt_confirm_email', 'receipt_login_order', 'receipt_login_downloads', 'receipt_retrieve_error', 'gateway_invoice_title', 'gateway_invoice_intro', 'gateway_invoice_network_label', 'gateway_invoice_amount_label', 'gateway_invoice_address_label', 'gateway_invoice_qr_label', 'gateway_invoice_copy_button', 'gateway_invoice_copy_success', 'gateway_invoice_manual_review', 'gateway_invoice_transfer_note', 'gateway_invoice_bsc_notice', 'gateway_invoice_tx_help', 'gateway_invoice_tx_label', 'gateway_invoice_verify_button', 'gateway_invoice_refresh_button', 'gateway_invoice_expired', 'gateway_invoice_waiting_title', 'gateway_invoice_waiting_text', 'gateway_invoice_confirmed_title', 'gateway_invoice_confirmed_text', 'gateway_network_tron', 'gateway_network_ethereum', 'gateway_network_bsc', 'gateway_checkout_tron', 'gateway_checkout_ethereum', 'gateway_checkout_bsc', 'test_invoice_address_label', 'test_invoice_warning', 'test_invoice_confirm_button', 'test_invoice_refresh_button' );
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
$assert( false !== strpos( $admin, 'CFOREX_Product_Admin::DEFAULT_PRICE' ) && false !== strpos( $product_admin, "const DEFAULT_PRICE = '139'" ), 'new and existing drafts must expose an editable suggested 139 USD standard price' );
$assert( false !== strpos( $core, "add_filter( 'edd_sanitize_amount_decimals', 'cforex_core_edd_zero_price_decimals', 99, 2 )" ) && false !== strpos( $core, "add_filter( 'edd_format_amount_decimals', 'cforex_core_edd_zero_price_decimals', 99, 3 )" ) && false !== strpos( $core, 'function cforex_core_edd_zero_price_decimals' ), 'EDD amount formatting and sanitization must enforce zero decimal places' );
$assert( false !== strpos( $product_admin, "preg_match( '/^\\d+$/" ) && false !== strpos( $product_admin, 'step="1"' ) && false !== strpos( $product_admin, 'number_format( $price, 0' ), 'the CFOREX product editor must accept and display whole-dollar prices only' );
$assert( false !== strpos( $product_admin, 'admin_post_cforex_save_product' ) && false !== strpos( $product_admin, "check_admin_referer( 'cforex_save_product' )" ), 'CFOREX product editing must use a nonce-protected admin action' );
$assert( false !== strpos( $product_admin, 'product_title' ) && false !== strpos( $product_admin, 'product_excerpt' ) && false !== strpos( $product_admin, 'product_content' ) && false !== strpos( $product_admin, 'product_price' ) && false !== strpos( $product_admin, 'product_file_upload' ) && false !== strpos( $product_admin, 'product_notes' ), 'the CFOREX product editor must expose core product fields, price, ZIP and delivery notes' );
$assert( false !== strpos( $product_admin, 'delete_post_meta' ) && false !== strpos( $product_admin, '_edd_product_type' ) && false !== strpos( $product_admin, '_variable_pricing' ) && false !== strpos( $product_admin, 'edd_variable_prices' ), 'the editor must keep a standard single product with variable pricing disabled' );
$assert( false !== strpos( $core, 'edd_get_currency' ) && false !== strpos( $core, 'USD' ), 'the CFOREX checkout must reject non-USD store currency' );
$assert(
	false !== strpos( $admin, 'CFOREX_Product_Admin::render' ) &&
	false !== strpos( $admin, 'if ( \'toplevel_page_cforex-core\' !== $hook )' ) &&
	false !== strpos( $admin, 'wp_enqueue_media();' ) &&
	false === strpos( $admin, 'in_array( $tab, array( \'hero\', \'brand\', \'payments\' ), true )' ) &&
	false !== strpos( $admin, 'add_action( \'wp_ajax_cforex_load_admin_tab\'' ) &&
	false !== strpos( $admin, 'wp_send_json_success(' ) &&
	false !== strpos( $admin, 'wp_create_nonce( \'cforex_load_admin_tab\' )' ),
	'the CFOREX dashboard must preload the Media API once so every protected tab can use in-place requests without a second page load'
);
$assert( false === strpos( $admin, 'US$29' ) && false === strpos( $admin, 'US$149' ) && false === strpos( $admin, 'three named, zero-priced placeholders' ), 'the admin must not invent prices or retain three-plan setup' );
$assert( false === strpos( $styles, 'cf-plan-' ) && false !== strpos( $styles, '.cf-product-purchase__card' ), 'storefront CSS must contain one purchase component and no legacy tier-card styles' );
$assert( false !== strpos( $setup, 'public static function migrate_atlas_lifetime_copy()' ) && false !== strpos( $setup, 'pll_languages_list( array( \'fields\' => \'slug\' ) )' ), 'product migration must preflight every active language before completion' );
$assert( false !== strpos( $setup, "post_status' => isset" ) && false !== strpos( $setup, '$post->post_status' ), 'migration must preserve a backup and enforce published product / draft legal-page states' );

$assert( false !== strpos( $localized_method_copy, '"es":' ) && false !== strpos( $localized_method_copy, '"uk":' ), 'method-section copy must be translated for the full starter locale set' );
$assert(
	false !== strpos( $setup, "'title' => 'دانش بازار، ابزار درست و تصمیم هوشمندانه'" ) &&
	false !== strpos( $setup, "'title' => 'Smarter decisions start with market knowledge'" ) &&
	false !== strpos( $setup, "'title' => 'Fundiertes Marktwissen führt zu besseren Entscheidungen'" ),
	'Persian, English and German method headings must retain their complete original wording'
);
$expected_method_titles = array(
	'es' => 'Las decisiones mejoran cuando entiendes el mercado',
	'fr' => 'De meilleures décisions commencent par la connaissance du marché',
	'pt' => 'Decisões melhores começam com conhecimento do mercado',
	'ar' => 'تبدأ القرارات الأفضل بفهم السوق',
	'ru' => 'Знание рынка помогает принимать более взвешенные решения',
	'zh' => '更好的决策始于对市场的理解',
	'ja' => '市場を理解することが、より良い判断につながる',
	'tr' => 'Daha iyi kararlar piyasa bilgisiyle başlar',
	'it' => 'Le decisioni migliori partono dalla conoscenza del mercato',
	'hi' => 'बेहतर निर्णय बाज़ार के ज्ञान से शुरू होते हैं',
	'id' => 'Keputusan yang lebih baik dimulai dari pemahaman pasar',
	'nl' => 'Betere beslissingen beginnen met marktkennis',
	'pl' => 'Lepsze decyzje zaczynają się od znajomości rynku',
	'ko' => '더 나은 결정은 시장 이해에서 시작됩니다',
	'vi' => 'Quyết định tốt hơn bắt đầu từ hiểu biết về thị trường',
	'th' => 'การตัดสินใจที่ดีเริ่มจากความเข้าใจตลาด',
	'ms' => 'Keputusan yang lebih baik bermula dengan pengetahuan pasaran',
	'uk' => 'Кращі рішення починаються зі знання ринку',
);
foreach ( $expected_method_titles as $locale => $expected_title ) {
	$assert(
		isset( $method_copy_data[ $locale ][1] ) && $expected_title === $method_copy_data[ $locale ][1],
		'the full original localized method heading must remain in ' . $locale
	);
}
foreach ( $non_base_languages as $locale ) {
	$translation = isset( $method_copy_data[ $locale ] ) ? $method_copy_data[ $locale ] : array();
	$assert(
		is_array( $translation ) && 5 === count( $translation ) &&
		! empty( $translation[0] ) && ! empty( $translation[1] ) && ! empty( $translation[2] ) && ! empty( $translation[4] ) &&
		false === strpos( $translation[1], "\n" ),
		'method heading and supporting copy must be localized for ' . $locale
	);
	$method_cards = isset( $translation[3] ) && is_array( $translation[3] ) ? $translation[3] : array();
	$assert( 4 === count( $method_cards ), 'the method section must keep four translated cards for ' . $locale );
	foreach ( $method_cards as $card_index => $card ) {
		$assert(
			is_array( $card ) && isset( $card[0], $card[1] ) && '' !== trim( $card[0] ) && '' !== trim( $card[1] ),
			'method card ' . $card_index . ' must have translated title and text in ' . $locale
		);
	}
}
$assert(
	false !== strpos( $setup, '$version = \'2.4.7\';' ) &&
	false !== strpos( $setup, 'strpos( $class, \'cf-method-section\' )' ) &&
	false !== strpos( $setup, '$method_replaced = true;' ),
	'the versioned migration must refresh existing localized method sections, not only insert missing sections'
);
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

$assert( false !== strpos( $setup_docs, 'one ordinary fixed price and one final customer ZIP' ) && false !== strpos( $setup_docs, 'Price Assignment = All' ), 'the operator guide must describe one fixed EDD price and one unrestricted archive' );
$assert( false !== strpos( $architecture_docs, 'one fixed-price EDD purchase panel' ) && false !== strpos( $architecture_docs, 'permanent access to the specific release' ), 'architecture documentation must describe the one-time information-and-purchase page' );
$assert( false !== strpos( $roadmap_docs, 'هیچ اشتراک، تمدید دوره‌ای، پلن زمان‌دار یا تایمر انقضا' ), 'the roadmap must retain the final permanent-access sales decision' );
$assert( false === strpos( $setup_docs, 'ایجاد محصول و سه پلن در EDD' ) && false === strpos( $setup_docs, 'one-month, one-year or lifetime' ) && false === strpos( $setup_docs, '30 and 365 days from first activation' ), 'the operator guide must not instruct the retired tiered model' );
$assert( false === strpos( $architecture_docs, 'three ordered options' ) && false === strpos( $architecture_docs, 'independent 30/365-day timer' ) && false === strpos( $architecture_docs, 'plan selector' ), 'the architecture guide must not describe tiered pricing or local expiry timers' );
$assert( false !== strpos( $admin, "'post_status'  => 'draft'" ) && false !== strpos( $admin, "'edd_download_files', array()" ), 'new EDD products must be unpublished drafts without prefilled archives' );
$assert( false === strpos( $core, "'nowpayments_api_key'  =>" ) && false === strpos( $core, "'ipn_secret'           =>" ) && false === strpos( $core, 'cforex_np_key_' ) && false !== strpos( $core, 'cforex_core_migrate_direct_usdt_gateway' ) && false !== strpos( $core, 'wp_clear_scheduled_hook' ) && false !== strpos( $core, 'DUSDT_Settings::all_networks_ready()' ), 'CFOREX Core must remove obsolete defaults, clear retired jobs and require the standalone gateway configuration' );
$assert( false !== strpos( $core, 'cforex_core_product_purchase_shortcode' ) && false !== strpos( $setup, '[cforex_product_purchase]' ), 'the product information page must render exactly one localized purchase component' );
$assert( false !== strpos( $core, 'class-checkout-preview.php' ) && false !== strpos( $core, 'CFOREX_Checkout_Preview::instance()' ) && false === strpos( $admin, 'CFOREX_Checkout_Preview::render_admin_panel()' ), 'the checkout route must remain available without a separate preview panel in admin' );
$assert( false !== strpos( $local_gateways, 'CFOREX_Local_USDT_TRON_Preview_Gateway' ) && false !== strpos( $local_gateways, 'CFOREX_Local_USDT_ETHEREUM_Preview_Gateway' ) && false !== strpos( $local_gateways, 'CFOREX_Local_USDT_BSC_Preview_Gateway' ), 'the local EDD gateway must expose separate TRC20, ERC20 and BEP20 choices' );
$assert( false !== strpos( $checkout_preview, 'cforex_local_usdt_trc20' ) && false !== strpos( $checkout_preview, 'cforex_local_usdt_erc20' ) && false !== strpos( $checkout_preview, 'cforex_local_usdt_bep20' ), 'the local simulator must identify all three USDT network gateway IDs' );
$assert( false !== strpos( $checkout_preview, 'wp_get_environment_type' ) && false !== strpos( $checkout_preview, "current_user_can( 'manage_options' )" ) && false !== strpos( $checkout_preview, "add_filter( 'edd_is_test_mode'" ), 'the preview must be limited to administrators in safe environments and force EDD test mode only in that session' );
$process_start = strpos( $checkout_preview, 'public function process_payment( $purchase_data )' );
$process_end = false === $process_start ? false : strpos( $checkout_preview, 'private function invoice_url(', $process_start );
$process_body = false === $process_end ? '' : substr( $checkout_preview, $process_start, $process_end - $process_start );
$assert( false !== strpos( $process_body, 'edd_insert_payment' ) && false !== strpos( $process_body, "['status'] = 'pending'" ) && false === strpos( $process_body, 'edd_update_payment_status' ), 'the selected local USDT rail must create a pending test order and must not instantly mark it paid' );
$assert( false !== strpos( $checkout_preview, 'edd_update_payment_status( $order_id, \'complete\' )' ) && false !== strpos( $checkout_preview, 'public function confirm_local_payment()' ) && false !== strpos( $checkout_preview, 'cforex_confirm_local_payment_' ), 'only a nonce-protected administrator action may confirm a local invoice and complete the EDD order' );
$assert( false !== strpos( $checkout_preview, "add_filter( 'pre_wp_mail'" ) && false !== strpos( $checkout_preview, 'run_test_actions_synchronously' ) && false !== strpos( $checkout_preview, 'edd_destroy_order' ), 'preview receipt emails must be suppressed and test orders must be cleanable' );
$assert( false !== strpos( $checkout_preview, 'ZipArchive' ) && false !== strpos( $checkout_preview, 'CFOREX-Atlas.zip' ) && false !== strpos( $checkout_preview, '_cforex_internal_preview' ) && false !== strpos( $checkout_preview, 'edd_download_files' ), 'the preview must deliver a disposable ZIP rather than the real CFOREX bundle' );
$assert( false === strpos( $checkout_preview, 'api_request(' ) && false === strpos( $checkout_preview, 'wp_remote_request(' ) && false === strpos( $checkout_preview, 'nowpayments.io' ), 'the local simulator must not call NOWPayments or any remote payment API' );
$assert( false !== strpos( $checkout_preview, "'enabled' => self::is_safe_environment()" ) && false !== strpos( $checkout_preview, "'networks' => array( 'trc20' => 1, 'erc20' => 1, 'bep20' => 1 )" ), 'the local checkout route must expose the three USDT networks automatically on safe local environments' );
$assert( false !== strpos( $checkout_preview, 'render_local_invoice_page' ) && false !== strpos( $checkout_preview, 'cforex_local_invoice' ) && false !== strpos( $checkout_preview, 'cforex_preview_payment_state' ), 'the local gateway must render an invoice and persist its payment state' );
$assert( false !== strpos( $core, 'CFOREX_Checkout_Preview::get_product_page_preview_html( $download_id )' ), 'the canonical product purchase panel must call the local test-entry helper' );
$assert( false !== strpos( $checkout_preview, 'public static function get_product_page_preview_html( $download_id )' ) && false !== strpos( $checkout_preview, "current_user_can( 'manage_options' )" ) && false !== strpos( $checkout_preview, 'cforex_start_checkout_preview' ), 'the product-page local test entry must be restricted to administrators and use the protected preview action' );
$assert( false !== strpos( $checkout_preview, 'get_product_page_preview_html' ) && false !== strpos( $checkout_preview, 'cf-product-purchase__button' ) && false === strpos( $checkout_preview, 'cf-local-test-purchase' ), 'the product page must use its normal purchase button without extra preview messaging' );
$assert( false === strpos( $styles, '.cf-local-test-purchase' ), 'the product page must not include a separate local-test purchase panel' );
$assert( false !== strpos( $setup, "'content' => '<!-- wp:edd/order-history /-->'" ) && false !== strpos( $setup, ' . "\\n" . ' ) && false !== strpos( $setup, '<!-- wp:edd/profile-editor /-->' ), 'EDD account blocks must use a real newline separator so WordPress parses both blocks independently' );
$assert( false !== strpos( $setup, "'confirmation_page' => array(" ) && false !== strpos( $setup, "'success_page' => array(" ) && false !== strpos( $setup, "'failure_page' => array(" ) && false !== strpos( $setup, '<!-- wp:shortcode -->[download_checkout]<!-- /wp:shortcode -->' ) && false !== strpos( $setup, 'wp:edd/confirmation' ) && false !== strpos( $setup, 'wp:edd/receipt' ) && false !== strpos( $setup, 'wp:edd/order-history /-->' ) && false !== strpos( $setup, 'wp:edd/profile-editor /-->' ) && false !== strpos( $setup, '[cforex_edd_payment_failed]' ), 'EDD checkout, confirmation, receipt, account history and failed-payment pages must use the CFOREX page structure' );
$assert( false !== strpos( $setup, 'sync_edd_store_page_translations' ) && false !== strpos( $setup, 'pll_save_post_translations' ) && false !== strpos( $setup, 'cforex_core_edd_page_translation_signature' ) && false !== strpos( $setup, "hash( 'sha256'" ), 'every EDD system page must receive structurally identical Polylang translations' );
$assert( false !== strpos( $core, 'function cforex_core_get_purchase_history_url' ), 'the customer dashboard URL must resolve through Polylang when a translation exists' );
$assert( false !== strpos( $setup, "'cart_page' => array(" ) && false !== strpos( $setup, '[download_cart]' ) && false !== strpos( $setup, "'cforex-edd-system-pages-v4'" ), 'a dedicated EDD cart page must be created and synchronized across Polylang locales' );
$assert( false !== strpos( $core, 'function cforex_core_get_cart_url' ) && false !== strpos( $core, 'function cforex_core_cart_link_shortcode' ) && false !== strpos( $header, '[cforex_cart_link]' ), 'the localized cart must be reachable from the product flow and global header' );

$assert( false !== strpos( $core, "Version: 2.8.72" ) && false !== strpos( $core, "require_once CFOREX_CORE_PATH . 'includes/class-edd-checkout.php'" ) && false !== strpos( $core, 'CFOREX_EDD_Checkout::instance()' ), 'the minimal EDD checkout integration must be loaded and versioned' );
$assert( false !== strpos( $edd_checkout, "'checkout_address_fields'       => array()" ) && false !== strpos( $edd_checkout, "'logged_in_only'                => true" ) && false !== strpos( $edd_checkout, "'show_register_form'            => 'none'" ), 'EDD checkout must require an account and remove billing country/address fields' );
$assert( false !== strpos( $edd_checkout, "'item_quantities'               => false" ) && false !== strpos( $edd_checkout, "'enable_cart_saving'            => false" ) && false !== strpos( $edd_checkout, "'redirect_to_checkout'         => false" ) && false !== strpos( $edd_checkout, "remove_action( 'edd_checkout_form_top', 'edd_discount_field', -1 )" ) && false !== strpos( $edd_checkout, "remove_action( 'edd_purchase_form_before_submit', 'edd_checkout_final_total', 999 )" ), 'the cart must remain a separate step without quantities, cart saving, discount entry or duplicate totals' );
$assert( false !== strpos( $edd_checkout, 'edd_user_info_fields' ) && false !== strpos( $edd_checkout, 'name="edd_email"' ) && false !== strpos( $edd_checkout, 'autocomplete="email"' ) && false === strpos( $edd_checkout, 'name="cforex_username"' ), 'authenticated checkout must pass the signed-in customer email as a hidden value without exposing email or username fields' );
$assert( false !== strpos( $edd_checkout, 'function filter_required_fields' ) && false !== strpos( $edd_checkout, "unset(\n\t\t\t\$required_fields['edd_first']" ) && false !== strpos( $edd_checkout, "'billing_country'" ) && false === strpos( $edd_checkout, "\$required_fields['billing_country'] =" ), 'EDD must validate the signed-in customer email but must not ask for a country or billing address at checkout' );
$assert( false !== strpos( $edd_checkout, 'public function render_guest_checkout_gate( $content )' ) && false !== strpos( $edd_checkout, 'public function validate_checkout_access( $valid_data, $posted )' ) && false !== strpos( $edd_checkout, "'cforex_account_action' => 'login'" ) && false !== strpos( $edd_checkout, "'cforex_account_action' => 'register'" ) && false === strpos( $edd_checkout, 'edd_auto_register_insert_user_args' ), 'guests must see explicit login/register links and EDD must not auto-register a checkout guest' );
$assert(
	false !== strpos( $edd_checkout, "add_action( 'edd_register_form_fields_before_submit'" ) &&
	false !== strpos( $edd_checkout, "add_action( 'edd_process_register_form'" ) &&
	false !== strpos( $edd_checkout, "add_filter( 'edd_insert_user_args'" ) &&
	false !== strpos( $edd_checkout, 'name="cforex_registration_country"' ) &&
	false !== strpos( $edd_checkout, 'required aria-required="true"' ) &&
	false !== strpos( $edd_checkout, 'edd_get_country_list' ) &&
	false !== strpos( $edd_checkout, "'cforex_country'" ) &&
	false !== strpos( $edd_checkout, "cforex_core_commerce_text( 'account_country_required' )" ),
	'registration must require a valid country, validate it server-side, persist it on the account and show localized errors'
);
$assert( false !== strpos( $edd_checkout, 'data-cf-account-default-tab=' ) && false !== strpos( $site_js, 'account.dataset.cfAccountDefaultTab' ) && false !== strpos( $site_js, 'requestedTab' ), 'checkout login and registration links must open the corresponding account tab and preserve the return route' );
$assert( false !== strpos( $edd_gateway, '! is_user_logged_in()' ) && false !== strpos( $edd_gateway, "purchase_data['user_info']['id'] = absint( \$current_user->ID )" ) && false !== strpos( $edd_gateway, "purchase_data['user_email'] = \$email" ), 'live payment orders must be owned by the authenticated WordPress customer, never a guest-supplied identity' );
$assert( false !== strpos( $edd_checkout, 'localize_edd_page_link' ) && false !== strpos( $edd_checkout, 'redirect_download_routes' ) && false !== strpos( $edd_checkout, 'cforex_edd_payment_failed' ), 'EDD system links, public download archives and the branded failure page must be handled' );
$assert( false !== strpos( $edd_checkout, "add_filter( 'edd_add_to_cart_item', array( \$this, 'enforce_single_bundle_cart_item' ), 20 )" ) && false !== strpos( $edd_checkout, 'get_bundle_download_ids' ) && false !== strpos( $edd_checkout, 'cart_already_added' ) && false !== strpos( $edd_checkout, 'CFOREX_Checkout_Preview::is_preview_product' ), 'server-side EDD add-to-cart filtering must block duplicate and unrelated items while allowing the private preview product' );
$assert( false !== strpos( $edd_checkout, 'function checkout_cart_columns( $columns )' ) && false !== strpos( $edd_checkout, 'return $columns;' ), 'EDD cart action columns must remain available so customers can remove items' );
$assert( false !== strpos( $edd_checkout, "add_filter( 'edd_cart_contents', array( \$this, 'normalize_cart_contents' ), 99 )" ) && false !== strpos( $edd_checkout, 'public function normalize_cart_contents' ) && false !== strpos( $edd_checkout, '$has_store_item' ), 'pre-existing EDD sessions must also be normalized to one allowed product line' );
$assert( false !== strpos( $edd_checkout, "add_filter( 'edd_enabled_payment_gateways_before_sort', array( \$this, 'restrict_cforex_payment_methods' ), 80 )" ) && false !== strpos( $edd_checkout, "add_filter( 'edd_enabled_payment_gateways', array( \$this, 'restrict_cforex_payment_methods' ), 999 )" ) && false !== strpos( $edd_checkout, 'is_cforex_bundle_in_cart' ) && false !== strpos( $edd_checkout, 'array_intersect_key( $gateways, array_fill_keys( $allowed, true ) )' ), 'CFOREX bundle checkout must expose only TRC20, ERC20 and BEP20 gateways' );
$assert( false !== strpos( $commerce_styles, '#edd_checkout_wrap' ) && false !== strpos( $commerce_styles, '#edd_payment_mode_select' ) && false !== strpos( $commerce_styles, '.cf-edd-result' ), 'legacy EDD checkout and the failure page must be styled by the dedicated commerce design system' );
$assert( false !== strpos( $styles, '.cf-cart-link__count' ) && false !== strpos( $commerce_styles, '#edd_checkout_cart_form' ) && false === strpos( $styles, '#edd_download_cart' ) && false === strpos( $styles, '.edd_download_cart' ), 'commerce-only checkout selectors must remain in the conditional commerce stylesheet and obsolete EDD widget-cart selectors must stay removed' );
$assert( false !== strpos( $edd_checkout, 'localize_edd_confirmation_markup' ) && false !== strpos( $edd_checkout, '$has_receipt_markup' ) && false !== strpos( $edd_checkout, 'html_entity_decode' ), 'EDD receipt labels must be translated in the final rendered block and shortcode markup even when page context detection fails' );
$assert( false !== strpos( $edd_checkout, "get_post_meta( \$current_page_id, '_cforex_edd_page', true )" ) && false !== strpos( $edd_checkout, '$normalized_strings = array();' ) && false !== strpos( $edd_checkout, 'strtolower( trim( preg_replace(' ) && false !== strpos( $edd_checkout, "'Total Price' => 'edd_total'" ) && false !== strpos( $edd_checkout, "'Discount(s)' => 'edd_discount'" ) && false !== strpos( $edd_checkout, 'render_edd_confirmation_block' ) && false !== strpos( $edd_checkout, 'translate_edd_confirmation_text' ) && false !== strpos( $edd_checkout, 'gettext_with_context' ) && false !== strpos( $edd_checkout, 'is_edd_confirmation_context' ) && false !== strpos( $edd_checkout, 'render_edd_confirmation_content' ) && false !== strpos( $edd_checkout, "'edd/confirmation'" ) && false !== strpos( $edd_checkout, "'edd/receipt'" ), 'EDD confirmation and receipt blocks must be wrapped and translated using the active Polylang locale' );
$confirmation_keys = array( 'confirmation_title', 'confirmation_intro', 'receipt_title', 'receipt_intro', 'edd_thank_you', 'edd_purchase_complete', 'edd_order_processing', 'edd_order_details', 'edd_order_id', 'edd_payment_method', 'edd_date', 'edd_total', 'edd_status', 'edd_complete', 'edd_pending' );
foreach ( $supported_languages as $locale ) { foreach ( $confirmation_keys as $key ) { $assert( isset( $commerce_copy[ $locale ][ $key ] ) && '' !== trim( $commerce_copy[ $locale ][ $key ] ), 'confirmation and receipt copy must be translated for ' . $locale . ':' . $key ); } }

$gateway_invoice_keys = array( 'gateway_invoice_title', 'gateway_invoice_intro', 'gateway_invoice_network_label', 'gateway_invoice_amount_label', 'gateway_invoice_address_label', 'gateway_invoice_qr_label', 'gateway_invoice_copy_button', 'gateway_invoice_copy_success', 'gateway_invoice_manual_review', 'gateway_invoice_transfer_note', 'gateway_invoice_bsc_notice', 'gateway_invoice_tx_help', 'gateway_invoice_tx_label', 'gateway_invoice_verify_button', 'gateway_invoice_refresh_button', 'gateway_invoice_expired', 'gateway_invoice_waiting_title', 'gateway_invoice_waiting_text', 'gateway_invoice_confirmed_title', 'gateway_invoice_confirmed_text', 'gateway_network_tron', 'gateway_network_ethereum', 'gateway_network_bsc', 'gateway_checkout_tron', 'gateway_checkout_ethereum', 'gateway_checkout_bsc', 'test_invoice_address_label', 'test_invoice_warning', 'test_invoice_confirm_button', 'test_invoice_refresh_button' );
foreach ( $supported_languages as $locale ) {
	foreach ( $gateway_invoice_keys as $key ) {
		$assert( isset( $commerce_copy[ $locale ][ $key ] ) && '' !== trim( $commerce_copy[ $locale ][ $key ] ), 'USDT checkout/invoice copy must be localized for ' . $locale . ':' . $key );
	}
}
$assert(
	false !== strpos( $edd_checkout, "add_filter( 'dusdt_invoice_text'" ) &&
	false !== strpos( $edd_checkout, "add_filter( 'dusdt_network_label'" ) &&
	false !== strpos( $edd_checkout, 'translate_direct_usdt_gateway_label' ) &&
	false !== strpos( $edd_gateway, "apply_filters( 'dusdt_invoice_text'" ) &&
	false !== strpos( $edd_gateway, "apply_filters( 'dusdt_network_label'" ) &&
	false !== strpos( $edd_gateway, 'dusdt-invoice__summary-item--address' ),
	'live Direct USDT gateway labels and receipt invoices must be localized through CFOREX commerce copy and expose network/amount/address details'
);
$assert(
	false !== strpos( $checkout_preview, "'test_address' => 'T111111111111111111111111111111111'" ) &&
	false !== strpos( $checkout_preview, "'test_address' => '0x1111111111111111111111111111111111111111'" ) &&
	false !== strpos( $checkout_preview, "'test_address' => '0x2222222222222222222222222222222222222222'" ) &&
	false !== strpos( $checkout_preview, 'cf-local-invoice__test-address' ) &&
	false !== strpos( $checkout_preview, "cforex_core_commerce_text( 'test_invoice_warning' )" ) &&
	false === strpos( $checkout_preview, 'DUSDT_Address_Pool::allocate' ),
	'private checkout previews must show one non-production sample address per network and never allocate them to real payments'
);
$assert(
	false !== strpos( $commerce_styles, '.cf-edd-confirmation__body .dusdt-invoice' ) &&
	false !== strpos( $commerce_styles, '.cf-edd-confirmation__body .dusdt-invoice__summary' ) &&
	false !== strpos( $commerce_styles, '.cf-local-invoice__test-warning' ),
	'live USDT invoices and local test addresses must use the CFOREX commerce design'
);
$assert( false !== strpos( $commerce_styles, 'grid-template-columns: minmax(0, 360px) minmax(0, 1fr)' ) && false !== strpos( $commerce_styles, 'max-width: 360px' ) && false !== strpos( $commerce_styles, 'Classic EDD order summary: one consistent CFOREX table surface' ) && false !== strpos( $commerce_styles, '#edd_checkout_cart tbody tr' ) && false !== strpos( $commerce_styles, 'table-layout: fixed' ) && false !== strpos( $commerce_styles, 'width:56%' ) && false !== strpos( $commerce_styles, 'width:22%' ) && false === strpos( $commerce_styles, 'min-width:520px' ) && false === strpos( $commerce_styles, 'min-width:500px' ) && false !== strpos( $commerce_styles, '.edd-blocks__checkout :where(table,.edd-table)' ) && false !== strpos( $commerce_styles, '.cf-edd-confirmation__body :where(table,.edd-table)' ) && false !== strpos( $commerce_styles, '.cf-edd-confirmation__intro' ), 'classic EDD product tables and localized confirmation panels must use the CFOREX commerce design system' );
$assert( false !== strpos( $commerce_styles, 'EDD widget-cart total rows: override' ) && false !== strpos( $commerce_styles, 'background-color:transparent!important' ) && false !== strpos( $commerce_styles, '.edd-cart > li.edd_total' ), 'EDD cart total rows must override plugin white backgrounds and explicitly style label and amount' );
$assert( false !== strpos( $commerce_styles, 'display:flex;' ) && false !== strpos( $commerce_styles, 'font-size:0;' ) && false !== strpos( $commerce_styles, 'templates/widget-cart.php' ) && false !== strpos( $commerce_styles, '.edd-cart-item' ) && false !== strpos( $commerce_styles, '.edd-cart-meta' ) && false !== strpos( $commerce_styles, '.edd_checkout' ) && false !== strpos( $commerce_styles, '.edd-remove-from-cart' ) && false === strpos( $commerce_styles, '#edd_download_cart' ) && false === strpos( $commerce_styles, '.edd_download_cart' ), 'the [download_cart] shortcode must style the actual EDD widget-cart list, not the checkout summary table' );
$assert(
	false !== strpos( $commerce_styles, '.wp-block-post-content .edd-cart > li.edd_checkout{' ) &&
	false !== strpos( $commerce_styles, 'display:flex!important;' ) &&
	false !== strpos( $commerce_styles, 'width:100%!important;' ) &&
	false !== strpos( $commerce_styles, 'min-height:56px;' ) &&
	false !== strpos( $commerce_styles, 'justify-content:center;' ),
	'the EDD cart checkout action must occupy a full-width aligned row with a consistent pill button size'
);
$assert(
	false !== strpos( $edd_checkout, "'Checkout' => 'cart_checkout_button'" ) &&
	false !== strpos( $edd_checkout, "'remove' => 'cart_remove_item'" ) &&
	false !== strpos( $edd_checkout, "'Complete Purchase' => 'edd_complete_purchase'" ) &&
	false !== strpos( $edd_checkout, "'View Details and Downloads' => 'edd_view_details_downloads'" ) &&
	false !== strpos( $edd_checkout, "'View Order Details' => 'receipt_view_order_details'" ) &&
	false !== strpos( $edd_checkout, "'Please confirm your email address to access your downloads.' => 'receipt_confirm_email'" ) &&
	false !== strpos( $edd_checkout, "'Please log in to view your order.' => 'receipt_login_order'" ) &&
	false !== strpos( $edd_checkout, "'Sorry, you do not have permission to view this receipt.' => 'receipt_no_permission'" ) &&
	false !== strpos( $edd_checkout, "cforex_core_commerce_text( 'receipt_continue_shopping' )" ),
	'EDD cart and receipt action labels must use the active Polylang commerce locale'
);




$assert( false !== strpos( $core, "add_shortcode( 'cforex_account_link', 'cforex_core_account_link_shortcode' )" ) && false !== strpos( $header, '[cforex_account_link]' ), 'the shared header must provide a localized customer account and sign-in link' );
$assert( false !== strpos( $edd_checkout, "add_filter( 'render_block', array( \$this, 'render_customer_account_block' ), 20, 2 )" ) && false !== strpos( $edd_checkout, "[edd_login redirect=" ) && false !== strpos( $edd_checkout, "function_exists( 'edd_register_form' )" ) && false !== strpos( $edd_checkout, 'edd_register_form( $redirect )' ) && false !== strpos( $edd_checkout, "'edd/profile-editor' === \$block_name" ), 'the customer account page must provide login and registration forms to guests and order history to signed-in customers' );
$assert(
	false !== strpos( $edd_checkout, 'role="tablist"' ) &&
	false !== strpos( $edd_checkout, 'data-cf-account-tab="login"' ) &&
	false !== strpos( $edd_checkout, 'data-cf-account-tab="register"' ) &&
	false !== strpos( $edd_checkout, 'role="tabpanel"' ) &&
	false !== strpos( $edd_checkout, 'data-cf-account-panel="register" hidden' ),
	'guest account login and registration must be rendered as one active form at a time with accessible tabs'
);
$assert(
	false !== strpos( $edd_checkout, 'prevent_account_page_cache' ) &&
	false !== strpos( $edd_checkout, 'DONOTCACHEPAGE' ) &&
	false !== strpos( $edd_checkout, 'Cache-Control: no-store, private' ),
	'customer account state must never be replayed from a public page cache'
);
$assert(
	false !== strpos( $site_js, "querySelectorAll('[data-cf-account-tabs]')" ) &&
	false !== strpos( $site_js, "setAttribute('aria-selected'" ) &&
	false !== strpos( $site_js, 'panel.hidden = panelName !== name' ) &&
	false !== strpos( $site_js, "event.key === 'ArrowRight'" ) &&
	false !== strpos( $commerce_styles, '.cf-customer-account__tabs' ) &&
	false !== strpos( $commerce_styles, '.cf-customer-account__tab[aria-selected="true"]' ),
	'account tabs must switch forms, expose their selected state, support keyboard navigation and use dedicated styling'
);
$assert(
	false !== strpos( $commerce_styles, 'margin: 0 auto 20px' ) &&
	false !== strpos( $commerce_styles, 'border-radius: 999px' ) &&
	false !== strpos( $commerce_styles, 'box-sizing: border-box;' ),
	'login and registration tabs must be centered and account forms must use a consistent mobile box model'
);
$assert(
	false !== strpos( $setup, 'migrate_product_name_scope' ) &&
	false !== strpos( $setup, "'CFOREX ATLAS ·' => 'CFOREX ·'" ) &&
	false !== strpos( $setup, "'CFOREX <b>ATLAS</b>' => 'CFOREX'" ) &&
	false !== strpos( $setup, 'CFOREX Store' ) &&
	false === strpos( $setup, '"Tienda CFOREX Atlas"' ) &&
	false === strpos( $setup, "'cta_title' => 'Meet CFOREX Atlas'" ) &&
	false === strpos( $edd_checkout, 'CFOREX ATLAS' ) &&
	false !== strpos( $core, 'cf-product-purchase__name">CFOREX Atlas</strong>' ),
	'the Atlas name must remain on the product itself while generic storefront, shop, account and payment labels use CFOREX branding'
);
$assert( false !== strpos( $edd_checkout, 'public function render_guest_checkout_gate( $content )' ) && false !== strpos( $edd_checkout, "'redirect_to' => \$checkout_url" ) && false !== strpos( $edd_checkout, "'cforex_account_action' => 'login'" ) && false !== strpos( $edd_checkout, "'cforex_account_action' => 'register'" ) && false !== strpos( $edd_checkout, 'wp_validate_redirect' ), 'guests must be offered login or registration with a same-site return to checkout' );
$assert( false !== strpos( $edd_checkout, "'logged_in_only'                => true" ) && false !== strpos( $edd_checkout, 'validate_checkout_access' ) && false === strpos( $edd_checkout, 'validate_checkout_username' ), 'checkout must require an account before payment and must not ask guests to submit redundant personal details' );
$assert( false !== strpos( $edd_gateway, 'edd_insert_payment' ) && false !== strpos( $edd_gateway, 'DUSDT_Address_Pool::allocate' ) && false !== strpos( $edd_gateway, "edd_update_payment_status( \$payment_id, 'complete' )" ), 'the standalone EDD gateway must create pending orders, allocate order-specific addresses and complete only verified payments' );
$assert( false !== strpos( $edd_gateway, 'edd_get_success_page_uri()' ) && false === strpos( $edd_gateway, 'edd_get_success_page_uri( $payment_id )' ), 'EDD 3 confirmation URLs must use the current confirmation-page helper without treating an order ID as a URL suffix' );
$assert( false !== strpos( $edd_gateway, '$url = self::receipt_url();' ) && false === strpos( $edd_gateway, 'receipt_url( $payment_id )' ), 'all invoice redirects must use the zero-argument confirmation URL helper without undefined variables' );

$assert(
	false !== strpos( $edd_gateway, 'private static function current_customer_owns_invoice' ) &&
	false !== strpos( $edd_gateway, 'edd_get_payment_user_id' ) &&
	false !== strpos( $edd_gateway, 'current_customer_owns_invoice( $payment, $invoice )' ) &&
	false !== strpos( $edd_gateway, "'customer_id' => absint( \$current_user->ID )" ),
	'live payment invoices and transaction submissions must be restricted to the WordPress account that owns the EDD order'
);
$assert(
	false !== strpos( $edd_checkout, "array( 'purchase_history_page', 'purchase_page', 'cart_page', 'success_page', 'confirmation_page' )" ) &&
	false !== strpos( $edd_checkout, 'Cache-Control: no-store, private, max-age=0, must-revalidate' ),
	'account, cart and checkout pages must not be replayed from public page cache'
);

$assert(
	false !== strpos( $core, 'function cforex_core_private_download_directory' ) &&
	false !== strpos( $core, "'.cforex-private-downloads'" ) &&
	false !== strpos( $core, 'function cforex_core_is_private_download_file' ) &&
	false !== strpos( $core, "add_filter( 'edd_local_file_location_is_allowed', 'cforex_core_allow_private_download_path', 20, 4 )" ) &&
	false !== strpos( $core, "add_filter( 'edd_local_file_location_is_allowed', 'cforex_core_allow_private_download_path', 20, 4 )" ) &&
	false !== strpos( $core, "add_filter( 'edd_file_allowed_validations', 'cforex_core_allow_private_download_validation', 20, 2 )" ) &&
	false !== strpos( $core, '$allowed_validations[] = 2;' ) &&
	false !== strpos( $core, "edd_get_file_download_method()" ),
	'production ZIP files must be outside the document root and accessible only through EDD Direct delivery'
);
$assert(
	false !== strpos( $product_admin, 'function store_private_zip_upload()' ) &&
	false !== strpos( $product_admin, 'move_uploaded_file(' ) &&
	false !== strpos( $product_admin, 'ZipArchive::CHECKCONS' ) &&
	false !== strpos( $product_admin, 'cforex_core_is_private_download_file( $target_path )' ) &&
	false === strpos( $product_admin, 'wp_get_attachment_url' ) &&
	false === strpos( $product_admin, 'name="product_file_url"' ),
	'the product editor must validate and move ZIP uploads into private storage instead of accepting public media URLs'
);
$assert(
	false !== strpos( $edd_checkout, "'download_method'               => 'direct'" ) &&
	false !== strpos( $edd_checkout, "'require_login_to_download'     => true" ),
	'EDD must use Direct delivery and require an authenticated customer for downloads'
);
$assert( false !== strpos( $edd_gateway, 'record_manual_review' ) && false !== strpos( $edd_gateway, 'edd_view_order_details_payment_meta_after' ), 'failed and late transfers must be visible to store managers for manual reconciliation' );
$assert(
	false !== strpos( $address_pool, '$wpdb->get_row' ) &&
	false !== strpos( $address_pool, 'absint( $existing[\'payment_id\'] ?? 0 ) === $payment_id' ) &&
	false !== strpos( $address_pool, '(string) ( $existing[\'amount_units\'] ?? \'\' ) === $amount_units' ),
	'transaction claims must be idempotent for the same order and exact amount while remaining exclusive across orders'
);
$assert(
	false !== strpos( $chain_verifier, "'timeout' => 8" ) &&
	false !== strpos( $gateway_plugin, "DUSDT_VERSION', '0.4.6'" ) &&
	false !== strpos( $gateway_readme, 'once per minute' ) &&
	false !== strpos( $gateway_readme, 'does not continuously scan all receiving addresses' ),
	'the gateway release must keep RPC calls bounded and document its scheduled-recheck and customer-hash limitations'
);
$assert(
	false !== strpos( $chain_verifier, 'public static function test_rpc_connection( $network, $config )' ) &&
	false !== strpos( $chain_verifier, "'eth_getCode'" ) &&
	false !== strpos( $chain_verifier, "'eth_chainId'" ) &&
	false !== strpos( $chain_verifier, "'/walletsolidity/getnowblock'" ) &&
	false !== strpos( $chain_verifier, "'api.trongrid.io' === strtolower( \$host ) && empty( \$config['api_key'] )" ) &&
	false !== strpos( $chain_verifier, 'TronGrid mainnet requires a provider API key' ) &&
	false !== strpos( $dusdt_settings, 'rpc_health_is_ready( $network )' ) &&
	false !== strpos( $dusdt_settings, 'old_rpc_urls !== $new_rpc_urls || $old_api_key !== $new_api_key' ) &&
	false === strpos( $dusdt_settings, 'function test_network()' ),
	'production gateway readiness must require a successful live mainnet provider check and preserve independent network health when unrelated settings are saved'
);
$assert(
	false !== strpos( $dusdt_settings, 'name="test_network" value="<?php echo esc_attr( $network ); ?>"' ) &&
	false !== strpos( $dusdt_settings, "'TRON provider API key'" ) &&
	false !== strpos( $dusdt_settings, 'Required for TronGrid mainnet.' ) &&
	false !== strpos( $dusdt_settings, 'name="networks[tron][api_key]" value=""' ) &&
	false !== strpos( $dusdt_settings, 'Saved — leave blank to keep current key' ),
	'merchant settings must provide a per-network live connection test without exposing the saved TRON provider key'
);

$assert( false !== strpos( $edd_gateway, 'DUSDT_Address_Pool::claim_transaction' ) && false !== strpos( $edd_gateway, 'DUSDT_Chain_Verifier::verify' ) && false !== strpos( $edd_gateway, 'expires_at' ), 'the invoice flow must verify chain transactions, prevent replay and enforce invoice expiry' );
$assert(
	false !== strpos( $edd_gateway, "add_action( 'dusdt_recheck_pending_payment'" ) &&
	false !== strpos( $edd_gateway, 'wp_schedule_single_event' ) &&
	false !== strpos( $edd_gateway, 'public static function recheck_pending_payment' ) &&
	false !== strpos( $edd_gateway, "add_action( 'admin_post_dusdt_admin_recheck_tx'" ) &&
	false !== strpos( $edd_gateway, 'public static function admin_recheck_transaction' ) &&
	false !== strpos( $edd_gateway, 'check_admin_referer( \'dusdt_admin_recheck_tx_\' . $payment_id )' ) &&
	false !== strpos( $edd_gateway, 'array_unique( $submitted_hashes )' ) &&
	false !== strpos( $edd_gateway, 'public static function valid_transaction_hash' ) &&
	false !== strpos( $edd_gateway, "'/^0x[a-f0-9]{64}$/'" ) &&
	false !== strpos( $edd_gateway, 'self::valid_transaction_hash( $network, $txid )' ) &&
	false !== strpos( $edd_gateway, 'complete_verified_transaction( $payment_id, $payment, $network, $txid, $result )' ) &&
	false !== strpos( $edd_gateway, 'awaiting_confirmations' ) &&
	false !== strpos( $edd_gateway, 'attempts >= 120' ) &&
	false !== strpos( $edd_gateway, '->delete_meta(' ) &&
	false === strpos( $edd_gateway, 'edd_delete_payment_meta(' ),
	'the gateway must automatically recheck transient confirmation states with bounded WP-Cron events and EDD 3 metadata APIs'
);
$assert(
	false !== strpos( $styles, 'grid-template-columns:minmax(0,1.08fr) minmax(270px,.72fr)' ) &&
	false !== strpos( $styles, 'min-height:56px' ) &&
	false !== strpos( $styles, 'padding-inline-start:clamp(22px,3vw,36px)' ) &&
	false !== strpos( $commerce_styles, 'body.cforex-product-page .cf-product-buy-panel {' ) &&
	false === strpos( $commerce_styles, 'body.cforex-product-page .cf-product-buy-panel .cf-product-purchase__card' ),
	'product price and purchase must use one aligned responsive card without conflicting nested-card overrides'
);
$assert(
	false !== strpos( $styles, 'min-width: 132px;' ) &&
	false !== strpos( $styles, 'min-height: 42px;' ) &&
	false !== strpos( $styles, 'border-radius: 999px;' ) &&
	false === strpos( $theme, '$home . \'#features\'' ),
	'the purchase navigation CTA must have balanced sizing and the redundant Features navigation item must be absent'
);
$assert(
	1 === preg_match( '/\\.cforex-primary-nav \\.cforex-nav-cta a \\{(?:(?!\\}).)*width: 100%;(?:(?!\\}).)*border-radius: 999px;/s', $styles ),
	'the mobile purchase CTA must retain the same pill shape as the desktop button'
);
foreach ( array( 'account_nav_login', 'account_nav_dashboard', 'account_guest_intro', 'account_logged_in_intro', 'account_login_heading', 'account_register_heading', 'account_logout_label', 'account_profile_heading', 'account_profile_intro', 'account_country', 'account_country_required', 'checkout_account_note', 'checkout_login_prompt', 'checkout_username_invalid', 'checkout_username_taken', 'cart_nav_label', 'cart_add_button', 'cart_view_button', 'cart_already_added', 'cart_invalid_item' ) as $commerce_key ) {
	foreach ( $commerce_copy as $locale => $copy ) {
		$assert( isset( $copy[ $commerce_key ] ) && is_string( $copy[ $commerce_key ] ) && '' !== $copy[ $commerce_key ], 'commerce key ' . $commerce_key . ' must exist in locale ' . $locale );
	}
}
$assert( false !== strpos( $styles, '.cf-customer-account__profile-intro' ) && false !== strpos( $styles, '.cf-customer-account__panels' ) && false !== strpos( $styles, '.cf-account-link' ) && false !== strpos( $styles, '.cf-edd-checkout__account-note' ), 'customer account, header sign-in and checkout guidance must use responsive CFOREX styling' );
$assert(
	false !== strpos( $header, 'cf-header-actions' ) &&
	false !== strpos( $theme, '<span class="cf-youtube-label">YouTube</span>' ) &&
	false !== strpos( $styles, '.cforex-primary-nav .cforex-nav-youtube .cf-youtube-label' ) &&
	false !== strpos( $styles, '.cf-header-actions .cf-account-link' ) &&
	false !== strpos( $styles, '.cf-header-actions .cf-cart-link' ),
	'the mobile menu must show a full YouTube button and group cart/account actions as matching controls'
);
$assert(
	false !== strpos( $styles, 'width: min(calc(100% - 2 * var(--cf-gutter)), var(--cf-wide))' ) &&
	false !== strpos( $styles, 'html[dir] body.cforex-site .cf-cta-panel h2' ) &&
	false !== strpos( $styles, '.cf-cta-panel > .wp-block-buttons' ),
	'the homepage closing CTA panel must keep balanced content, button and container dimensions'
);
$assert(
	false !== strpos( $styles, 'html[dir] body.cforex-site .cf-method-section > .cf-section-heading h2' ) &&
	false !== strpos( $styles, 'white-space: nowrap;' ),
	'the full market-knowledge heading must remain on one line at desktop sizes'
);
$assert(
	false !== strpos( $styles, 'font-size: clamp(1.35rem, 2.2vw, 1.75rem) !important;' ) &&
	false !== strpos( $styles, 'font-size: clamp(1.05rem, 3.8vw, 1.4rem) !important;' ) &&
	false !== strpos( $styles, 'text-align: center !important;' ),
	'the full market-knowledge heading must retain a readable font size and centered alignment at every breakpoint'
);
$assert(
	false !== strpos( $styles, 'grid-auto-rows: minmax(48px, auto)' ) &&
	false !== strpos( $styles, 'height: 48px;' ) &&
	false !== strpos( $styles, 'border-radius: 9px;' ) &&
	false !== strpos( $commerce_styles, 'height: 48px;' ) &&
	false !== strpos( $commerce_styles, 'min-height: 48px;' ) &&
	false === strpos( $commerce_styles, 'min-height: 36px;' ),
	'all mobile navigation, YouTube, language, account and cart controls must use the same 48px geometry without the old 36px override'
);
$assert(
	false !== strpos( $styles, 'overflow-x: clip;' ) &&
	false !== strpos( $styles, 'max-width: 100%;' ),
	'the storefront root must prevent horizontal page scrolling'
);
$assert( false !== strpos( $theme, "assets/css/commerce.css" ) && false !== strpos( $theme, "'cforex-commerce'" ) && false !== strpos( $theme, "array( 'cforex-theme' )" ), 'the dedicated commerce stylesheet must load after the main CFOREX design system' );
$assert( false !== strpos( $theme, "get_post_meta( \$queried_id, '_cforex_edd_page', true )" ) && false !== strpos( $theme, 'cforex-edd-cart-page' ) && false !== strpos( $theme, 'cforex-edd-checkout-page' ) && false !== strpos( $theme, 'cforex-edd-account-page' ) && false !== strpos( $theme, 'cforex-edd-receipt-page' ) && false !== strpos( $theme, 'cforex-edd-confirmation-page' ) && false !== strpos( $theme, 'cforex-edd-failed-page' ) && false !== strpos( $theme, 'cforex-product-page' ), 'every product and EDD system page must receive an explicit scoped body class' );
$assert( false !== strpos( $edd_checkout, "cforex_core_commerce_text( 'account_update_password' )" ) && false !== strpos( $edd_checkout, 'cf-account-card' ) && isset( $commerce_copy['fa']['account_password_heading'] ), 'profile and password labels must use localized commerce copy and render in styled account cards' );
$assert( false !== strpos( $core, 'pll_get_post_language' ) && false !== strpos( $commerce_styles, 'body.cforex-edd-receipt-page' ) && false !== strpos( $commerce_styles, 'body.cforex-edd-account-page :where(#edd_purchase_history' ), 'receipt/account translations and EDD tables must not depend on nested block wrappers' );
$assert( false !== strpos( $commerce_styles, 'body.cforex-edd-cart-page' ) && false !== strpos( $commerce_styles, 'body.cforex-edd-checkout-page' ) && false !== strpos( $commerce_styles, 'body.cforex-edd-account-page' ) && false !== strpos( $commerce_styles, 'edd-blocks__receipt' ) && false !== strpos( $commerce_styles, 'cf-edd-result' ) && false !== strpos( $commerce_styles, 'cf-local-invoice' ), 'the dedicated stylesheet must cover cart, checkout, account, confirmation, receipt, failure and invoice surfaces' );
$assert( false !== strpos( $commerce_styles, 'html[dir="rtl"]' ) && false !== strpos( $commerce_styles, '@media (max-width: 900px)' ) && false !== strpos( $commerce_styles, '@media (max-width: 680px)' ), 'commerce styling must preserve RTL typography and responsive tablet/mobile layouts' );
$assert( false !== strpos( $commerce_styles, 'body.cforex-product-page .cf-product-buy-panel' ) && false !== strpos( $commerce_styles, 'body.cforex-site .cf-header-menu' ), 'the product purchase panel and shared header cart/account links must match the storefront design' );
$assert( false !== strpos( $header, 'cf-mobile-menu-slot' ) && false !== strpos( $theme, 'cf-mobile-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>' ) && false !== strpos( $styles, '.cf-header-inner .cf-mobile-menu-toggle' ) && false !== strpos( $styles, '@media(max-width:900px)' ) && false !== strpos( $styles, '@media(min-width:901px)' ), 'the mobile menu must use explicit icon bars and be forcibly hidden on desktop' );

$mobile_controls_position = strpos( $header, 'cf-mobile-header-controls' );
$mobile_toggle_position = strpos( $header, 'cf-mobile-menu-slot' );
$brand_position = strpos( $header, 'cf-brand' );
$assert(
	false !== $brand_position &&
	false !== $mobile_controls_position &&
	false !== $mobile_toggle_position &&
	$brand_position < $mobile_controls_position &&
	$mobile_controls_position < $mobile_toggle_position &&
	false !== strpos( $header, '[cforex_language_switcher]' ) &&
	false !== strpos( $header, '[cforex_cart_link]' ) &&
	false !== strpos( $header, '[cforex_account_link]' ),
	'the mobile header must place language, cart and account controls between the logo and menu toggle'
);
$assert(
	false !== strpos( $core, 'cf-account-link__label' ) &&
	false !== strpos( $styles, '.cf-mobile-header-controls :where(.cf-cart-link, .cf-account-link)' ) &&
	false !== strpos( $styles, 'width: 44px;' ) &&
	false !== strpos( $styles, 'height: 44px;' ) &&
	false !== strpos( $styles, '.cf-mobile-header-controls .cf-language-options' ),
	'the mobile language, account and cart controls must use compact square accessible buttons'
);
$assert(
	false !== strpos( $styles, '.cforex-primary-nav .cforex-nav-cta' ) &&
	false !== strpos( $styles, 'grid-column: 1 / -1;' ) &&
	false !== strpos( $styles, 'width: 100%;' ),
	'the mobile package-purchase CTA must span the full navigation menu width'
);

$assert(
	false !== strpos( $styles, '--cf-gutter: clamp(18px, 4.5vw, 24px);' ) &&
	false !== strpos( $styles, '.cf-main > .wp-block-post-content > :not(.alignfull)' ) &&
	false !== strpos( $styles, '.cf-main > .wp-block-post-content > .alignfull:not(.cf-hero) > .alignwide' ) &&
	false !== strpos( $styles, 'width: calc(100% - 2 * var(--cf-gutter)) !important;' ),
	'all normal mobile homepage content and inner content of full-bleed sections must share a consistent safe horizontal gutter'
);
$assert(
	false !== strpos( $styles, '.cf-mobile-header-controls' ) &&
	false !== strpos( $styles, 'gap: 9px;' ) &&
	false !== strpos( $styles, 'gap: 8px;' ) &&
	false !== strpos( $styles, 'width: calc(100% - 2 * var(--cf-gutter));' ) &&
	false !== strpos( $commerce_styles, 'width: calc(100% - 2 * var(--cf-gutter, 18px));' ),
	'mobile header controls, inner pages and EDD pages must keep increased spacing and the same safe side gutters'
);
$assert(
	false !== strpos( $styles, 'width:min(100% - 2 * var(--cf-gutter),920px)' ) &&
	false !== strpos( $styles, 'width:calc(100% - 2 * var(--cf-gutter));margin:28px auto' ) &&
	false !== strpos( $commerce_styles, 'overflow-x: auto;' ),
	'mobile invoices and customer account panels must stay inset while long EDD tables retain internal scrolling'
);

$assert(
	false !== strpos( $theme, 'pll_get_post( $current_post_id, $slug )' ) &&
	false !== strpos( $theme, 'pll_home_url( $slug )' ) &&
	false !== strpos( $core, '! is_front_page() && ! is_home()' ),
	'language switching must follow the selected page translation or its language homepage and geo preference must not override interior pages'
);
$assert(
	false !== strpos( $theme, 'cf-language-current-name' ) &&
	false !== strpos( $theme, 'cf-language-current-code' ) &&
	false !== strpos( $styles, '.cforex-primary-nav .cforex-language-switcher > summary' ) &&
	false !== strpos( $styles, 'width: 44px;' ) &&
	false !== strpos( $styles, 'height: 44px;' ) &&
	false !== strpos( $styles, '.cforex-primary-nav .cf-language-current' ) &&
	false !== strpos( $styles, '.cforex-primary-nav .cf-language-chevron' ) &&
	false !== strpos( $styles, 'grid-auto-rows: minmax(44px, auto)' ) &&
	false !== strpos( $styles, '.cf-language-options > li' ) &&
	false !== strpos( $styles, '.cforex-primary-nav .cforex-language-switcher:not([open]) > .cf-language-options' ) &&
	false !== strpos( $styles, '.cf-mobile-header-controls .cforex-language-switcher > summary' ) &&
	false !== strpos( $styles, '.cf-mobile-header-controls .cforex-language-switcher[open] > .cf-language-options' ) &&
	false !== strpos( $styles, "  .cforex-primary-nav .cforex-language-menu-item {\n    display: none !important;" ),
	'the desktop language selector must be a 44px icon-only control, while its duplicate in the mobile dropdown is hidden and the top-header switcher remains available'
);
$assert(
	false !== strpos( $styles, ".cf-brand {\n  display: flex;\n  flex: 0 0 auto;\n  align-items: center;\n  justify-content: center;" ) &&
	false !== strpos( $styles, ".cf-brand-logo {\n  display: flex;\n  align-items: center;\n  align-self: center;\n  justify-content: center;" ) &&
	false === strpos( $styles, ".cf-brand-logo img {\n    width: clamp(112px, 17vw, 142px);" ) &&
	false !== strpos( $styles, "  .cf-brand-logo {\n    min-height: 40px;\n    gap: 8px;" ) &&
	false !== strpos( $styles, ".cf-brand-wordmark {\n  display: inline-flex;\n  align-items: center;\n  align-self: center;" ) &&
	false !== strpos( $styles, ".cf-footer-brand {\n  display: flex;\n  width: 100%;\n  flex-direction: column;\n  align-items: center;\n  justify-content: center;" ) &&
	false !== strpos( $styles, ".cf-footer-tagline {\n  align-self: center;" ) &&
	false !== strpos( $styles, 'text-align: center;' ),
	'the CFOREX mark and wordmark must be centered together in the header and the footer brand/tagline must be centered as one group'
);
$assert(
	false !== strpos( $setup, 'function visual_icon_markup' ) &&
	false !== strpos( $setup, 'function visual_icon_paragraph' ) &&
	false !== strpos( $setup, 'migrate_home_visual_icons' ) &&
	false !== strpos( $setup, '<img class="cf-icon-svg"' ) &&
	false === strpos( $setup, "sprintf( '%02d'" ) &&
	false !== strpos( $core, "migrate_home_visual_icons' ), 105" ),
	'homepage value, feature, product and methodology cards must use sanitizer-safe SVG images instead of numeric markers'
);
$icon_names = array( 'monitor', 'chart', 'layers', 'shield-check', 'timer', 'activity', 'sliders', 'brain', 'target' );
foreach ( $icon_names as $icon_name ) {
	$assert( is_file( $root . '/wp-content/themes/cforex/assets/icons/cf-' . $icon_name . '.svg' ), 'homepage SVG icon asset must exist: ' . $icon_name );
}
$assert(
	false !== strpos( $core, "'brand_logo_id'        => 0" ) &&
	false !== strpos( $admin, "admin_post_cforex_save_brand" ) &&
	false !== strpos( $admin, "update_option( 'site_icon', \$logo_id" ) &&
	false !== strpos( $admin, 'data-cforex-select-brand-image' ) &&
	false !== strpos( $admin_js, 'data-cforex-select-brand-image' ) &&
	false !== strpos( $theme, 'brand_logo_id' ) &&
	false !== strpos( $theme, "add_action( 'wp_head', 'cforex_theme_brand_favicon', 1 )" ) &&
	false !== strpos( $theme, 'cf-brand-mark' ) &&
	false !== strpos( $theme, 'cf-language-globe' ),
	'the same configurable brand image must power the header identity and browser icon, with a working media-library selector'
);
$assert(
	false !== strpos( $styles, 'position: sticky !important' ) &&
	false !== strpos( $styles, 'body.admin-bar .cf-site-header' ) &&
	false !== strpos( $styles, 'left: 50%' ) &&
	false !== strpos( $styles, 'margin: 28px auto 40px' ) &&
	false !== strpos( $styles, 'width: min(calc(100% - 2 * var(--cf-gutter)), 1160px)' ),
	'the header must remain sticky, the mobile language menu centered and risk/legal copy inset from the viewport edges'
);
$assert(
	false !== strpos( $styles, 'body.cforex-site .cf-mobile-header-controls :where(.cf-cart-link, .cf-account-link)' ) &&
	false !== strpos( $styles, 'width: 44px' ) &&
	false !== strpos( $styles, 'display: none !important' ) &&
	false !== strpos( $styles, '.cf-language-globe' ),
	'header account, cart and language controls must be consistent square icon-only controls across desktop and mobile'
);

$assert(
	false !== strpos( $admin_global_styles, '.wp-list-table .row-actions' ) &&
	false !== strpos( $admin_global_styles, '.components-modal__frame' ) &&
	false !== strpos( $admin_global_styles, '.edd-admin .edd-dashboard-widget' ) &&
	false !== strpos( $admin_global_styles, '.pll-wrap' ) &&
	false !== strpos( $admin_global_styles, '--ca-lime' ),
	'the global CFOREX dashboard theme must cover list tables, editor chrome, EDD and Polylang admin surfaces without styling editor canvas content'
);
$assert(
	false !== strpos( $admin_global_styles, 'font-display:swap' ) &&
	false !== strpos( $admin_global_styles, 'font-family:"Estedad",Arial,Tahoma,sans-serif!important' ) &&
	false !== strpos( $admin_global_styles, 'font-family:inherit!important' ) &&
	false !== strpos( $admin_global_styles, ':not(.dashicons *)' ) &&
	false !== strpos( $admin_global_styles, 'font-family:dashicons!important' ) &&
	false !== strpos( $admin_global_styles, 'font-family:ui-monospace,SFMono-Regular,Consolas,monospace!important' ) &&
	false !== strpos( $admin_global_styles, ':not(.CodeMirror):not(.CodeMirror *):not(.ace_editor):not(.ace_editor *)' ) &&
	false !== strpos( $admin_fonts, 'font-display:swap' ),
	'all WordPress admin controls must inherit the local Estedad variable font while Dashicons, editor canvas typography and monospace code remain protected'
);
$assert(
	false === strpos( $admin_global_styles, 'table.wp-list-table{width:100%;max-width:100%;table-layout:fixed}' ) &&
	false === strpos( $admin_global_styles, 'table.wp-list-table{width:100%;max-width:100%;table-layout:auto' ) &&
	false === strpos( $admin_global_styles, 'table.wp-list-table.plugins{width:100%;max-width:100%;margin:0 0 14px;table-layout:' ) &&
	false === strpos( $admin_global_styles, '.wp-list-table{display:block' ) &&
	false === strpos( $admin_global_styles, 'table.wp-list-table.plugins{display:block' ) &&
	false === strpos( $admin_global_styles, 'row-actions{display:flex;flex-wrap:wrap' ) &&
	false !== strpos( $admin_global_styles, '.plugin-title.column-primary{width:27%;min-width:0' ) &&
	false !== strpos( $admin_global_styles, 'table.form-table{width:100%;max-width:100%;border-collapse:collapse' ) &&
	false !== strpos( $admin_global_styles, '.form-table>tbody>tr>th{width:200px' ),
	'WordPress list tables must retain semantic markup, WordPress core class-based column sizing and native row-action interaction on desktop and mobile'
);
$assert(
	false !== strpos( $admin_global_styles, '--wp-admin-theme-color:#c7f36b' ) &&
	false !== strpos( $admin_global_styles, '.components-button.is-primary:hover:not(:disabled)' ) &&
	false !== strpos( $admin_global_styles, '.components-toggle-control .components-form-toggle:focus-within' ) &&
	false !== strpos( $admin_global_styles, ':active:not(:disabled)' ) &&
	false !== strpos( $admin_global_styles, 'input[type=datetime-local]' ) &&
	false !== strpos( $admin_global_styles, 'file-selector-button:hover' ) &&
	false !== strpos( $admin_global_styles, 'prefers-reduced-motion:reduce' ),
	'WordPress core controls, editor components, active states and reduced-motion behavior must share the CFOREX interaction system'
);
$assert(
	false !== strpos( $admin_native_styles, '--wp-admin-theme-color:#8fb844' ) &&
	false !== strpos( $admin_native_styles, '.cforex-admin-wrap .cforex-field select' ) &&
	false !== strpos( $admin_native_styles, '.cforex-admin-tabs a:focus-visible' ),
	'native WordPress appearance must retain its light surfaces while using CFOREX brand accents and complete control states'
);
$assert(
	false !== strpos( $admin_styles, '.cforex-admin-wrap .cforex-field select' ) &&
	false !== strpos( $admin_styles, '.cforex-admin-tabs a:focus-visible' ) &&
	false !== strpos( $admin_styles, '.cforex-admin-wrap :where(.button,.button-primary,.button-secondary,button,input[type=submit]):active' ),
	'the CFOREX control centre must style select fields and complete hover, focus, active and disabled states'
);
$assert(
	false !== strpos( $styles, 'Storefront interaction states — one accessible CFOREX accent across every locale.' ) &&
	false !== strpos( $styles, 'html[dir] body.cforex-site :where(input:not([type=checkbox])' ) &&
	false !== strpos( $styles, ':focus-visible' ) &&
	false !== strpos( $styles, 'input[type=datetime-local]' ) &&
	false !== strpos( $styles, 'file-selector-button:hover' ) &&
	false !== strpos( $styles, ':focus-visible' ) &&
	false !== strpos( $styles, 'prefers-reduced-motion:reduce' ),
	'all storefront components and form controls must use the same accessible interaction language across RTL and LTR locales'
);
$assert(
	false !== strpos( $commerce_styles, 'Commerce interaction completion: hover, pressed, disabled, keyboard and validation states.' ) &&
	false !== strpos( $commerce_styles, '.edd-gateway-option:focus-within' ) &&
	false !== strpos( $commerce_styles, ':active:not(:disabled)' ),
	'EDD checkout, customer account, payment options and invoice actions must expose consistent interaction states'
);
$assert(
	false !== strpos( $editor_styles, '.editor-styles-wrapper :where(a,button,input,select,textarea,.wp-block-button__link):focus-visible' ) &&
	false !== strpos( $editor_styles, 'prefers-reduced-motion:reduce' ),
	'the block editor canvas must preview the same accessible CFOREX interaction states as the storefront'
);
$assert(
	false !== strpos( $theme, '$admin_font_css_path = get_theme_file_path' ) &&
	false !== strpos( $theme, 'filemtime( $admin_font_css_path )' ) &&
	false === strpos( $theme, "'assets/css/admin-fonts.css' ), array(), '2.8.5'" ),
	'theme fallback admin fonts must use a real file timestamp so updates cannot remain trapped behind a stale stylesheet cache'
);
$dusdt_admin_css = $read( 'wp-content/plugins/direct-usdt-gateway/assets/css/admin.css' );
$dusdt_settings = $read( 'wp-content/plugins/direct-usdt-gateway/includes/class-settings.php' );
$dusdt_fa_po = $read( 'wp-content/plugins/direct-usdt-gateway/languages/direct-usdt-gateway-fa_IR.po' );
$dusdt_fa_mo_path = $root . '/wp-content/plugins/direct-usdt-gateway/languages/direct-usdt-gateway-fa_IR.mo';
$dusdt_fa_mo = is_file( $dusdt_fa_mo_path ) ? file_get_contents( $dusdt_fa_mo_path ) : '';
$assert(
	false !== strpos( $dusdt_settings, "is_rtl() ? 'rtl' : 'ltr'" ) &&
	false !== strpos( $dusdt_settings, "__(" . " 'TRON — USDT / TRC20'" ) &&
	false !== strpos( $dusdt_settings, "esc_html_e( 'SELF-HOSTED PAYMENT GATEWAY'" ) &&
	false !== strpos( $dusdt_fa_po, 'Language: fa_IR' ) &&
	false !== strpos( $dusdt_fa_po, 'msgstr "درگاه مستقیم USDT"' ) &&
	"\xDE\x12\x04\x95" === substr( $dusdt_fa_mo, 0, 4 ) &&
	false !== strpos( $dusdt_fa_mo, "Language: fa_IR\n" ) &&
	false !== strpos( $gateway_plugin, "add_action( 'init', array( __CLASS__, 'load_textdomain' ), 0 );" ) &&
	false !== strpos( $gateway_plugin, "load_textdomain( 'direct-usdt-gateway'" ) &&
	false !== strpos( $dusdt_settings, 'Readiness is based on a live mainnet check of the provider, chain ID and allowlisted token contract.' ) &&
	false !== strpos( $dusdt_settings, 'آمادگی هر شبکه بر اساس آزمون زندهٔ اتصال به شبکهٔ اصلی، شناسهٔ زنجیره و قرارداد توکن بررسی می‌شود.' ) &&
	false !== strpos( $dusdt_installer, "update_option( 'dusdt_db_version', DUSDT_DB_VERSION, false )" ),
	'the Direct USDT Gateway must load Persian translations explicitly, clarify network readiness and keep schema version independent'
);
$assert(
	false !== strpos( $dusdt_settings, 'enqueue_admin_assets' ) &&
	false !== strpos( $dusdt_settings, 'global_checks' ) &&
	false !== strpos( $dusdt_settings, 'network_status' ) &&
	false !== strpos( $dusdt_settings, 'is_public_https_site' ) &&
	false !== strpos( $dusdt_admin_css, '.dusdt-summary-grid' ) &&
	false !== strpos( $dusdt_admin_css, '.dusdt-check-grid' ) &&
	false !== strpos( $dusdt_admin_css, '.dusdt-network-settings' ) &&
	false !== strpos( $dusdt_admin_css, '.dusdt-admin .dusdt-field label{font-size:13px}' ) &&
	false !== strpos( $dusdt_admin_css, '.dusdt-admin .dusdt-field input,.dusdt-admin .dusdt-field textarea{font-family:inherit;font-size:14px}' ) &&
	false !== strpos( $dusdt_admin_css, '.dusdt-admin[dir="rtl"]{font-family:inherit;text-align:right}' ) &&
	false !== strpos( $dusdt_admin_css, '.dusdt-admin .dusdt-field select' ) &&
	false !== strpos( $dusdt_admin_css, '.dusdt-admin .dusdt-field :where(input,select,textarea):focus-visible' ) &&
	false !== strpos( $dusdt_admin_css, '.dusdt-admin :where(.button,button,input[type=submit]):active:not(:disabled)' ),
	'the standalone USDT settings screen must expose readable typography along with its CFOREX-aligned readiness checks'
);
$assert(
	false !== strpos( $admin, 'cforex-payment-blocker' ) &&
	false !== strpos( $admin, 'cforex-payment-network-grid' ) &&
	false !== strpos( $admin, 'cforex_save_payments' ) &&
	false !== strpos( $admin, 'aria-current="page"' ),
	'the CFOREX payment screen must explain blockers, report each network and expose accessible active admin tabs'
);

$assert(
	false !== strpos( $dusdt_settings, "'cart_page', 'purchase_page', 'success_page', 'confirmation_page'" ) &&
	false !== strpos( $dusdt_settings, "'cart' => array(" ) &&
	false !== strpos( $dusdt_settings, "'receipt' => array(" ) &&
	false !== strpos( $core, "DUSDT_Settings::global_checks()" ),
	'the gateway must require and diagnose the EDD cart, checkout, confirmation and receipt pages before enabling a network'
);

$assert(
	false !== strpos( $admin_styles, '.cforex-admin-theme-grid' ) &&
	false !== strpos( $admin_styles, '.cforex-admin-theme-choice.is-selected' ) &&
	false !== strpos( $admin, 'function render_admin_appearance' ) &&
	false !== strpos( $admin, 'function install_direct_usdt_gateway' ) &&
	false !== strpos( $admin, 'function sync_direct_usdt_gateway' ) &&
	false !== strpos( $admin, "admin_post_cforex_sync_direct_usdt_gateway" ) &&
	false !== strpos( $admin, 'version_compare(' ) &&
	false !== strpos( $admin, 'function direct_usdt_source_dir' ) &&
	false !== strpos( $admin, 'copy_dir( $source_dir, $target_dir )' ) &&
	false !== strpos( $admin, 'function direct_usdt_plugin_info' ) &&
	false !== strpos( $admin, 'get_plugins()' ) &&
	false !== strpos( $admin, "'direct-usdt-gateway/direct-usdt-gateway.php'" ) &&
	false !== strpos( $admin_styles, '.cforex-admin-mark{display:block;flex:0 0 36px;width:36px;height:36px' ) &&
	false !== strpos( $admin_styles, 'box-shadow:none' ) &&
	false === strpos( $admin_styles, 'overflow-anchor:none' ) &&
	false === strpos( $admin_styles, 'scroll-behavior:auto!important' ),
	'the CFOREX admin emblem must use a compact balanced 36px box at desktop and mobile, without an oversized shadow'
);
$assert(
	false === strpos( $admin, 'manage_cforex_navigation_scroll_restoration' ) &&
	false === strpos( $admin, 'CFOREX_SCROLL_DIAGNOSTIC' ) &&
	false === strpos( $admin, 'window.history.scrollRestoration' ) &&
	false !== strpos( $admin, 'public function prevent_initial_focus_scroll()' ) &&
	false !== strpos( $admin, 'HTMLElement.prototype.focus' ) &&
	false !== strpos( $admin, 'contains( \'wp-initial-focus\' )' ) &&
	false !== strpos( $admin, 'preventScroll: true' ) &&
	false !== strpos( $admin, 'wp_enqueue_media();' ) &&
	false !== strpos( $admin, 'class="cforex-admin-content" aria-live="polite"' ) &&
	false !== strpos( $admin_js, "action: 'cforex_load_admin_tab'" ) &&
	false !== strpos( $admin_js, 'response.json()' ) &&
	false === strpos( $admin_js, 'window.history.scrollRestoration' ) &&
	false === strpos( $admin_js, 'const mediaTabs' ) &&
	false !== strpos( $admin_js, 'history.pushState' ) &&
	false !== strpos( $admin_js, "window.addEventListener('popstate'" ) &&
	false !== strpos( $admin_js, "credentials: 'same-origin'" ) &&
	false !== strpos( $admin_js, 'const previousScroll = { x: window.scrollX || 0, y: window.scrollY || 0 };' ) &&
	false !== strpos( $admin_js, 'window.scrollTo(previousScroll.x, previousScroll.y)' ) &&
	false === strpos( $admin_js, 'window.location.assign(url.href)' ),
	'CFOREX tab changes must prevent initial-focus scroll, preserve the current viewport during AJAX replacement and avoid reload fallbacks'
);

$assert(
	false !== strpos( $theme, 'function cforex_theme_admin_typography( $hook_suffix )' ) &&
	false !== strpos( $theme, "'toplevel_page_cforex-core' === \$hook_suffix" ),
	'the theme must not inject a remote admin font into the CFOREX dashboard, where late font metrics can shift the viewport'
);

$assert(
	false !== strpos( $admin_styles, '.cforex-brand-image-picker .cforex-hero-image-picker__preview{display:grid;width:160px;aspect-ratio:1' ) &&
	false !== strpos( $admin_styles, '.cforex-brand-image-picker .cforex-hero-image-picker__preview img{width:100%;height:100%' ),
	'the brand mark preview must reserve a fixed square area before its image finishes loading'
);

$assert(
	false !== strpos( $setup, 'private static function edd_store_pages_signature' ) &&
	false !== strpos( $setup, 'cforex-edd-system-pages-v4' ) &&
	false !== strpos( $setup, 'get_option( \'cforex_core_edd_page_translation_signature\' ) === $cached_signature[\'signature\']' ) &&
	false !== strpos( $setup, 'trim( (string) $page->post_content ) !== (string) $definition[\'content\']' ),
	'EDD system-page checks must short-circuit unchanged requests but still validate assigned page content before using the cache'
);

$assert(
	false !== strpos( $setup, "const OPTION_MIGRATION_REGISTRY = 'cforex_core_migration_registry'" ) &&
	false !== strpos( $setup, 'private static function migration_is_current' ) &&
	false !== strpos( $setup, 'private static function mark_migration_current' ) &&
	false !== strpos( $setup, 'update_option( self::OPTION_MIGRATION_REGISTRY, self::$migration_registry, true )' ) &&
	false !== strpos( $setup, "self::migration_is_current( 'english_layout_baseline'" ),
	'one-time page migrations must share an autoloaded request-cached registry while retaining their legacy version flags'
);

$assert(
	false !== strpos( $core, 'function cforex_core_autoload_hot_options()' ) &&
	false !== strpos( $core, "update_option( 'cforex_core_settings', \$settings, true )" ) &&
	false !== strpos( $core, "update_option( 'cforex_core_page_map', \$page_map, true )" ) &&
	false !== strpos( $core, "update_option( \$migration_flag, 1, true )" ) &&
	false !== strpos( $core, "add_action( 'plugins_loaded', 'cforex_core_autoload_hot_options', 2 )" ),
	'frequently-read CFOREX settings and page-map options must be migrated into the WordPress autoload cache without replacing existing values'
);
$assert(
	false !== strpos( $admin, "update_option( 'cforex_core_settings', \$settings, true )" ) &&
	false !== strpos( $setup, "update_option( self::OPTION_PAGES, \$map, true )" ) &&
	false !== strpos( $setup, "update_option( self::OPTION_PAGES, \$new_map, true )" ) &&
	false !== strpos( $setup, "update_option( 'cforex_core_edd_page_translation_signature', \$signature, true )" ),
	'normal saves must preserve autoload for small, frequently-read CFOREX options'
);
$assert(
	false !== strpos( $core, "is_admin() && ( ! function_exists( 'wp_doing_ajax' ) || ! wp_doing_ajax() )" ) &&
	false !== strpos( $core, "add_filter( 'the_content', array( 'CFOREX_Site_Setup', 'repair_atlas_numbered_copy_content' ), 7 )" ) &&
	false !== strpos( $setup, "false === stripos( \$content, 'Market' ) || false === stripos( \$content, 'Position' )" ),
	'content migrations must run only on non-AJAX admin or WP-CLI requests while the public numbered-copy filter uses a safe fast path'
);
$assert(
	false !== strpos( $setup, "wp_doing_ajax() )" ) &&
	false !== strpos( $core, "update_option( 'cforex_core_direct_usdt_migration_v1', 1, true )" ),
	'EDD system-page maintenance and one-time cleanup must avoid repeated public/AJAX database work'
);
$assert(
	false !== strpos( $site_script, 'if (!/[0-9]/.test(source)) return;' ) &&
	false !== strpos( $site_chart_script, 'timestamp - lastFrame < 1000 / 30' ),
	'frontend number localization must skip text nodes without digits and the decorative chart must cap continuous redraws at 30 FPS'
);
$assert(
	false !== strpos( $theme, "'/(?<![A-Za-z&#])[0-9]+(?![A-Za-z;])/'" ) &&
	false !== strpos( $theme, "strtr( \$match[0], \$map )" ),
	'native numeral conversion must preserve decimal and hexadecimal HTML entities such as the EDD USD dollar symbol'
);
$currency_digits = preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY );
$currency_digit_map = array_combine( range( 0, 9 ), $currency_digits );
$localized_decimal_currency = preg_replace_callback(
	'/(?<![A-Za-z&#])[0-9]+(?![A-Za-z;])/',
	static function ( $match ) use ( $currency_digit_map ) {
		return strtr( $match[0], $currency_digit_map );
	},
	'&#36;139'
);
$localized_hex_currency = preg_replace_callback(
	'/(?<![A-Za-z&#])[0-9]+(?![A-Za-z;])/',
	static function ( $match ) use ( $currency_digit_map ) {
		return strtr( $match[0], $currency_digit_map );
	},
	'&#x24;139'
);
$assert( '&#36;۱۳۹' === $localized_decimal_currency && '&#x24;۱۳۹' === $localized_hex_currency, 'currency symbols encoded as decimal or hexadecimal HTML entities must remain valid while the price digits become Persian' );
$assert(
	false !== strpos( $admin_global_styles, '#screen-options-wrap' ) &&
	false !== strpos( $admin_global_styles, '#contextual-help-wrap' ) &&
	false !== strpos( $admin_global_styles, '.contextual-help-tabs' ) &&
	false !== strpos( $admin_global_styles, '#screen-meta' ),
	'WordPress Screen Options and contextual Help drawers must follow the global dashboard theme'
);
$assert(
	false !== strpos( $admin_global_styles, '#edd-header' ) &&
	false !== strpos( $admin_global_styles, '.edd-nav__wrapper' ) &&
	false !== strpos( $admin_global_styles, '.edd-form-group__input' ) &&
	false !== strpos( $admin_global_styles, '.edd-vertical-sections' ) &&
	false !== strpos( $admin_global_styles, '.edd-status-badge' ),
	'EDD admin header, navigation, settings forms, section panels and order badges must use the same admin theme'
);
$assert(
	false !== strpos( $admin, "add_action( 'admin_enqueue_scripts', array( \$this, 'enqueue_assets' ), PHP_INT_MAX );" ),
	'the CFOREX dashboard theme must load after third-party admin styles so plugin assets cannot silently override it'
);
$assert(
	false !== strpos( $admin_global_styles, '.show-settings.screen-meta-active' ) &&
	false !== strpos( $admin_global_styles, '.show-settings[aria-expanded="true"]' ) &&
	false !== strpos( $admin_global_styles, '.show-settings:focus-visible' ) &&
	false === strpos( $admin_global_styles, '#contextual-help-link:focus{' ) &&
	false === strpos( $admin_global_styles, '#screen-meta-links .show-settings:focus{' ),
	'Screen Options and Help must retain independent expanded states, keep the other toggle visible and avoid mouse-focus styling'
);
$assert(
	false !== strpos( $admin_global_styles, 'tbody>tr:not(.plugin-update-tr):hover>td' ) &&
	false !== strpos( $admin_global_styles, 'tbody>tr.active:not(.plugin-update-tr):hover>td' ) &&
	false !== strpos( $admin_global_styles, '.plugin-title .row-actions a:hover' ) &&
	false !== strpos( $admin_global_styles, '.plugin-card:hover' ),
	'installed and discoverable plugin lists must have visible hover states that override status-row backgrounds and cover their actions'
);
$assert(
	false !== strpos( $admin, "add_action( 'admin_enqueue_scripts', array( \$this, 'enqueue_assets' ), PHP_INT_MAX );" ) &&
	false !== strpos( $admin, "wp_enqueue_script( 'cforex-core-admin-interactions'" ) &&
	false !== strpos( $admin, "array( 'jquery', 'common' )" ),
	'the CFOREX admin theme and Screen Meta behavior must load after WordPress core and third-party dashboard assets on every admin screen'
);
$assert(
	false !== strpos( $theme, "'cforex' === get_option( 'cforex_admin_appearance', 'cforex' )" ) &&
	false !== strpos( $theme, "wp_style_is( 'cforex-core-admin-global', 'enqueued' )" ),
	'the theme font fallback must not add a competing stylesheet when the complete CFOREX admin theme is selected'
);
$assert(
	false !== strpos( $admin_global_styles, '--wp-admin-theme-color--rgb:199,243,107' ) &&
	false !== strpos( $admin_global_styles, '#wpcontent #screen-meta-links .screen-meta-toggle{visibility:visible!important}' ) &&
	false !== strpos( $admin_global_styles, '#wpcontent #screen-meta-links .show-settings.screen-meta-active' ) &&
	false !== strpos( $admin_global_styles, '#wpbody-content table.wp-list-table.plugins #the-list>tr.active' ) &&
	false !== strpos( $admin_global_styles, '#wpbody-content table.wp-list-table.plugins #the-list>tr.inactive' ),
	'WordPress core must receive the RGB theme token, keep both Screen Meta controls visible and use explicit high-specificity plugin list row states'
);
$assert(
	false !== strpos( $admin_interactions_js, "off('click', window.screenMeta.toggleEvent)" ) &&
	false !== strpos( $admin_interactions_js, "aria-controls" ) &&
	false !== strpos( $admin_interactions_js, "split('#').pop()" ) &&
	false !== strpos( $admin_interactions_js, "screen-meta-active" ) &&
	false !== strpos( $admin_interactions_js, "visibility', 'visible'" ) &&
	false !== strpos( $admin_interactions_js, "screen:options:open" ) &&
	false !== strpos( $admin_interactions_js, "screen:options:close" ),
	'the Screen Options and Help buttons must switch mutually exclusive panels without hiding either button and preserve WordPress accessibility events'
);
echo "CFOREX site architecture regression tests passed.\n";

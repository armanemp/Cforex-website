<?php
/**
 * CFOREX theme bootstrap.
 *
 * @package CFOREX
 */

defined( 'ABSPATH' ) || exit;

/** Register theme supports and translations. */
function cforex_theme_setup() {
	load_theme_textdomain( 'cforex', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'automatic-feed-links' );
	// CFOREX uses one shared brand-mark setting for the header and browser icon.
	remove_action( 'wp_head', 'wp_site_icon', 99 );
	add_editor_style( 'assets/css/editor.css' );
}
add_action( 'after_setup_theme', 'cforex_theme_setup' );

/** Load only the font resources needed by the active language. */
function cforex_theme_assets() {
	$version  = wp_get_theme()->get( 'Version' );
	$css_path = get_theme_file_path( 'assets/css/site.css' );
	$js_path  = get_theme_file_path( 'assets/js/site.js' );
	$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : $version;
	$js_ver   = file_exists( $js_path ) ? (string) filemtime( $js_path ) : $version;
	$language = cforex_theme_language();
	$theme_dependencies = array();

	if ( 'fa' === $language ) {
		$font_path = get_theme_file_path( 'assets/fonts/estedad/Estedad-Variable.woff2' );
		$font_url  = get_theme_file_uri( 'assets/fonts/estedad/Estedad-Variable.woff2' );
		wp_register_style( 'cforex-local-fonts', false, array(), file_exists( $font_path ) ? (string) filemtime( $font_path ) : $version );
		wp_enqueue_style( 'cforex-local-fonts' );
		wp_add_inline_style( 'cforex-local-fonts', '@font-face{font-family:"Estedad";src:url("' . esc_url( $font_url ) . '") format("woff2");font-style:normal;font-weight:100 900;font-display:block;font-synthesis:none;}' );
		$theme_dependencies[] = 'cforex-local-fonts';
	} else {
		wp_enqueue_style( 'cforex-font-inter', 'https://fonts.bunny.net/css?family=Inter:400,500,600,700,800,900&display=swap', array(), null );
		$theme_dependencies[] = 'cforex-font-inter';
		$regional_font_families = array(
			'ar' => 'Noto+Sans+Arabic:wght@400;500;600;700;800;900',
			'ru' => 'Noto+Sans:wght@400;500;600;700;800;900',
			'uk' => 'Noto+Sans:wght@400;500;600;700;800;900',
			'hi' => 'Noto+Sans+Devanagari:wght@400;500;600;700;800;900',
			'zh' => 'Noto+Sans:wght@400;500;600;700;800;900&family=Noto+Sans+SC:wght@400;500;600;700;800;900',
			'ja' => 'Noto+Sans:wght@400;500;600;700;800;900&family=Noto+Sans+JP:wght@400;500;600;700;800;900',
			'ko' => 'Noto+Sans:wght@400;500;600;700;800;900&family=Noto+Sans+KR:wght@400;500;600;700;800;900',
			'th' => 'Noto+Sans+Thai:wght@400;500;600;700;800;900',
			'vi' => 'Be+Vietnam+Pro:wght@400;500;600;700;800;900',
		);
		if ( isset( $regional_font_families[ $language ] ) ) {
			wp_enqueue_style( 'cforex-regional-fonts', 'https://fonts.googleapis.com/css2?family=' . $regional_font_families[ $language ] . '&display=swap', array( 'cforex-font-inter' ), null );
			$theme_dependencies[] = 'cforex-regional-fonts';
		}
	}

	wp_enqueue_style( 'cforex-theme', get_theme_file_uri( 'assets/css/site.css' ), $theme_dependencies, $css_ver );

	if ( cforex_theme_should_enqueue_commerce_assets() ) {
		$commerce_css_path = get_theme_file_path( 'assets/css/commerce.css' );
		$commerce_css_version = file_exists( $commerce_css_path ) ? (string) filemtime( $commerce_css_path ) : $version;
		wp_enqueue_style( 'cforex-commerce', get_theme_file_uri( 'assets/css/commerce.css' ), array( 'cforex-theme' ), $commerce_css_version );
	}

	wp_enqueue_script( 'cforex-theme', get_theme_file_uri( 'assets/js/site.js' ), array(), $js_ver, true );
	$settings = function_exists( 'cforex_core_get_settings' ) ? cforex_core_get_settings() : array();
	if ( is_front_page() && isset( $settings['hero_visual_mode'] ) && 'chart' === $settings['hero_visual_mode'] ) {
		$chart_path = get_theme_file_path( 'assets/js/site-chart.js' );
		$chart_ver = file_exists( $chart_path ) ? (string) filemtime( $chart_path ) : $version;
		wp_enqueue_script( 'cforex-theme-chart', get_theme_file_uri( 'assets/js/site-chart.js' ), array( 'cforex-theme' ), $chart_ver, true );
	}
}
add_action( 'wp_enqueue_scripts', 'cforex_theme_assets' );

/** Load the commerce stylesheet only where commerce components are rendered. */
function cforex_theme_should_enqueue_commerce_assets() {
	$page_id = absint( get_queried_object_id() );
	if ( $page_id && 'product' === (string) get_post_meta( $page_id, '_cforex_core_page_key', true ) ) {
		return true;
	}
	if ( $page_id && in_array( (string) get_post_meta( $page_id, '_cforex_edd_page', true ), array( 'cart_page', 'purchase_page', 'confirmation_page', 'success_page', 'purchase_history_page', 'failure_page' ), true ) ) {
		return true;
	}
	if ( $page_id && function_exists( 'edd_get_option' ) ) {
		$current_language = cforex_theme_language();
		foreach ( array( 'cart_page', 'purchase_page', 'confirmation_page', 'success_page', 'purchase_history_page', 'failure_page' ) as $option_key ) {
			$base_page_id = absint( edd_get_option( $option_key, 0 ) );
			$page_ids = array( $base_page_id );
			if ( $base_page_id && function_exists( 'pll_get_post' ) ) {
				$translated_id = absint( pll_get_post( $base_page_id, $current_language ) );
				if ( $translated_id ) $page_ids[] = $translated_id;
			}
			if ( in_array( $page_id, array_filter( $page_ids ), true ) ) return true;
		}
	}
	return false;
}

/** Add only the early font connections needed by the active locale. */
function cforex_theme_font_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' !== $relation_type || 'fa' === cforex_theme_language() ) return $urls;
	$urls[] = array( 'href' => 'https://fonts.bunny.net', 'crossorigin' => 'anonymous' );
	if ( in_array( cforex_theme_language(), array( 'ar', 'ru', 'uk', 'hi', 'zh', 'ja', 'ko', 'th', 'vi' ), true ) ) {
		$urls[] = array( 'href' => 'https://fonts.googleapis.com' );
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous' );
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'cforex_theme_font_resource_hints', 10, 2 );

/** Preload Estedad before the first stylesheet can request it. */
function cforex_theme_preload_estedad() {
	if ( is_admin() || 'fa' !== cforex_theme_language() ) return;
	$font_url = get_theme_file_uri( 'assets/fonts/estedad/Estedad-Variable.woff2' );
	echo '<link rel="preload" href="' . esc_url( $font_url ) . '" as="font" type="font/woff2" crossorigin fetchpriority="high">' . "\n";
}
add_action( 'wp_head', 'cforex_theme_preload_estedad', 1 );

/** Load the active language's editor typefaces without global @import waterfalls. */
function cforex_theme_editor_font_assets() {
	$language = cforex_theme_language();
	if ( 'fa' === $language ) return;
	wp_enqueue_style( 'cforex-editor-font-inter', 'https://fonts.bunny.net/css?family=Inter:400,500,600,700,800,900&display=swap', array(), null );
	$regional = array(
		'ar' => 'Noto+Sans+Arabic:wght@400;500;600;700;800;900',
		'ru' => 'Noto+Sans:wght@400;500;600;700;800;900',
		'uk' => 'Noto+Sans:wght@400;500;600;700;800;900',
		'hi' => 'Noto+Sans+Devanagari:wght@400;500;600;700;800;900',
		'zh' => 'Noto+Sans:wght@400;500;600;700;800;900&family=Noto+Sans+SC:wght@400;500;600;700;800;900',
		'ja' => 'Noto+Sans:wght@400;500;600;700;800;900&family=Noto+Sans+JP:wght@400;500;600;700;800;900',
		'ko' => 'Noto+Sans:wght@400;500;600;700;800;900&family=Noto+Sans+KR:wght@400;500;600;700;800;900',
		'th' => 'Noto+Sans+Thai:wght@400;500;600;700;800;900',
		'vi' => 'Be+Vietnam+Pro:wght@400;500;600;700;800;900',
	);
	if ( isset( $regional[ $language ] ) ) {
		wp_enqueue_style( 'cforex-editor-regional-fonts', 'https://fonts.googleapis.com/css2?family=' . $regional[ $language ] . '&display=swap', array( 'cforex-editor-font-inter' ), null );
	}
}
add_action( 'enqueue_block_editor_assets', 'cforex_theme_editor_font_assets', 1 );

/** Use Estedad in the Persian WordPress administration interface outside CFOREX's fixed dashboard. */
function cforex_theme_admin_typography( $hook_suffix ) {
	// CFOREX Core enqueues Estedad as a dependency of the global admin theme.
	// Skip this fallback when that stylesheet is already present to avoid duplicate requests.
	if (
		'toplevel_page_cforex-core' === $hook_suffix ||
		'wordpress' === get_option( 'cforex_admin_appearance', 'cforex' ) ||
		wp_style_is( 'cforex-core-admin-fonts', 'enqueued' )
	) {
		return;
	}
	$font_url = 'https://fonts.googleapis.com/css2?family=Estedad:wght@400;500;600;700;800;900&display=swap';
	wp_enqueue_style( 'cforex-admin-fonts', $font_url, array(), '3.0.0' );

	$css = '
		body.wp-admin {
			font-family: "Estedad", Arial, Tahoma, "Segoe UI", sans-serif !important;
			font-size: 14px;
			line-height: 1.75;
			letter-spacing: 0;
			font-kerning: normal;
			font-synthesis: none;
			font-feature-settings: "kern" 1, "liga" 1;
			text-rendering: optimizeLegibility;
		}

		/* Apply the Persian face to WordPress core, plugin screens, menus and forms. */
		body.wp-admin :where(*:not(code):not(pre):not(kbd):not(samp):not(.dashicons):not(.ab-icon):not(.mce-ico):not(.material-icons):not(.fa):not(.fas):not(.far):not(.fab):not(.fa-solid):not(.fa-regular):not(.fa-brands)) {
			font-family: "Estedad", Arial, Tahoma, "Segoe UI", sans-serif !important;
			letter-spacing: 0;
			font-kerning: normal;
			font-synthesis: none;
		}

		body.wp-admin :where(h1,h2,h3,h4,h5,h6,.wp-heading-inline,.page-title-action) {
			letter-spacing: 0 !important;
			line-height: 1.55;
		}
		body.wp-admin .wrap > h1,
		body.wp-admin .wrap > h2 { font-weight: 800; }
		body.wp-admin .wrap > h1 { font-size: 25px; line-height: 1.5; }
		body.wp-admin .wrap > h2 { font-size: 20px; line-height: 1.6; }
		body.wp-admin .wrap > h3 { font-size: 16px; line-height: 1.65; }

		body.wp-admin #adminmenu a,
		body.wp-admin #adminmenu .wp-submenu a,
		body.wp-admin #wpadminbar a,
		body.wp-admin .wp-core-ui .button,
		body.wp-admin .button,
		body.wp-admin .button-primary,
		body.wp-admin .button-secondary,
		body.wp-admin .nav-tab {
			font-family: "Estedad", Arial, Tahoma, "Segoe UI", sans-serif !important;
			letter-spacing: 0;
			line-height: 1.6;
		}

		body.wp-admin input:not([type="checkbox"]):not([type="radio"]),
		body.wp-admin select,
		body.wp-admin textarea {
			font-family: "Estedad", Arial, Tahoma, "Segoe UI", sans-serif !important;
			font-size: 14px;
			line-height: 1.65;
		}
		body.wp-admin input[type="url"],
		body.wp-admin input[type="email"],
		body.wp-admin input[type="password"],
		body.wp-admin input.code,
		body.wp-admin .code,
		body.wp-admin .regular-text.ltr {
			direction: ltr;
			text-align: left;
		}
		body.wp-admin .form-table th,
		body.wp-admin .form-table td,
		body.wp-admin .widefat th,
		body.wp-admin .widefat td,
		body.wp-admin .notice,
		body.wp-admin .update-nag,
		body.wp-admin .error,
		body.wp-admin .updated {
			line-height: 1.8;
		}

		/* Keep icon fonts and technical code intact. */
		body.wp-admin .dashicons,
		body.wp-admin .dashicons:before,
		body.wp-admin #adminmenu .wp-menu-image:before,
		body.wp-admin #wpadminbar .ab-icon:before,
		body.wp-admin .ab-icon:before { font-family: dashicons !important; }
		body.wp-admin .mce-ico { font-family: tinymce, Arial, sans-serif !important; }
		body.wp-admin .material-icons { font-family: "Material Icons" !important; }
		body.wp-admin code,
		body.wp-admin pre,
		body.wp-admin kbd,
		body.wp-admin samp,
		body.wp-admin .CodeMirror,
		body.wp-admin .CodeMirror *,
		body.wp-admin .ace_editor,
		body.wp-admin .ace_editor * {
			font-family: ui-monospace, SFMono-Regular, Consolas, monospace !important;
			font-kerning: auto;
			font-feature-settings: normal;
			direction: ltr;
		}
	';

	wp_add_inline_style( 'cforex-admin-fonts', $css );
}
add_action( 'admin_enqueue_scripts', 'cforex_theme_admin_typography', 20 );

/** Add semantic classes for language-specific layout and managed page templates. */
function cforex_theme_body_classes( $classes ) {
	$classes[] = 'cforex-site';
	$classes[] = 'cforex-lang-' . cforex_theme_language();

	$queried_id = absint( get_queried_object_id() );
	if ( $queried_id ) {
		$page_key = (string) get_post_meta( $queried_id, '_cforex_core_page_key', true );
		if ( 'home' === $page_key ) {
			$classes[] = 'cforex-managed-home';
		}
		if ( 'product' === $page_key ) {
			$classes[] = 'cforex-product-page';
		}
	}

	// Resolve EDD system-page classes from CFOREX metadata first. The metadata
	// is written to every Polylang copy and remains reliable if EDD's configured
	// page ID points only to the default-language page.
	if ( is_page() ) {
		$commerce_pages = array(
			'cart_page'             => 'cforex-edd-cart-page',
			'purchase_page'         => 'cforex-edd-checkout-page',
			'confirmation_page'     => 'cforex-edd-confirmation-page',
			'success_page'          => 'cforex-edd-receipt-page',
			'purchase_history_page' => 'cforex-edd-account-page',
			'failure_page'          => 'cforex-edd-failed-page',
		);

		$managed_page_key = sanitize_key( (string) get_post_meta( $queried_id, '_cforex_edd_page', true ) );
		if ( isset( $commerce_pages[ $managed_page_key ] ) ) {
			$classes[] = 'cforex-edd-page';
			$classes[] = $commerce_pages[ $managed_page_key ];
		}

		// Retain the EDD/Polylang ID lookup for pre-existing pages not yet
		// adopted by the CFOREX page manager.
		if ( function_exists( 'edd_get_option' ) ) {
			$current_language = cforex_theme_language();
			foreach ( $commerce_pages as $option_key => $class_name ) {
				$base_page_id = absint( edd_get_option( $option_key, 0 ) );
				if ( ! $base_page_id ) {
					continue;
				}

				$page_ids = array( $base_page_id );
				if ( function_exists( 'pll_get_post' ) ) {
					$translated_id = absint( pll_get_post( $base_page_id, $current_language ) );
					if ( $translated_id ) {
						$page_ids[] = $translated_id;
					}
				}

				if ( in_array( $queried_id, array_unique( $page_ids ), true ) ) {
					$classes[] = 'cforex-edd-page';
					$classes[] = $class_name;
				}
			}
		}
	}

	return array_values( array_unique( $classes ) );
}
add_filter( 'body_class', 'cforex_theme_body_classes' );

/** Resolve the storefront language without changing the WordPress dashboard locale. */
function cforex_theme_language() {
	$language = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : 'fa';
	if ( ! $language && function_exists( 'pll_default_language' ) ) {
		$language = pll_default_language( 'slug' );
	}
	$language = $language ? sanitize_key( $language ) : 'fa';
	return preg_match( '/^[a-z][a-z0-9_-]*$/', $language ) ? $language : 'fa';
}

/** Resolve the current language's configured writing direction from Polylang. */
function cforex_theme_language_direction() {
	$current_language = cforex_theme_language();
	if ( function_exists( 'pll_the_languages' ) ) {
		$language_data = pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0 ) );
		if ( is_array( $language_data ) ) {
			foreach ( $language_data as $item ) {
				if ( ! is_array( $item ) || empty( $item['slug'] ) || $current_language !== sanitize_key( $item['slug'] ) ) {
					continue;
				}
				if ( isset( $item['direction'] ) && in_array( $item['direction'], array( 'ltr', 'rtl' ), true ) ) {
					return $item['direction'];
				}
				if ( array_key_exists( 'is_rtl', $item ) ) {
					return ! empty( $item['is_rtl'] ) ? 'rtl' : 'ltr';
				}
			}
		}
	}
	return function_exists( 'is_rtl' ) && is_rtl() ? 'rtl' : 'ltr';
}

/** Set the public document language and direction without changing wp-admin. */
function cforex_theme_language_attributes( $output ) {
	if ( is_admin() ) {
		return $output;
	}

	$locale = function_exists( 'pll_current_language' ) ? pll_current_language( 'locale' ) : get_locale();
	$locale = str_replace( '_', '-', sanitize_text_field( $locale ? $locale : get_locale() ) );
	$direction = cforex_theme_language_direction();

	$language = cforex_theme_language();
	$number_systems = array(
		'fa' => 'arabext',
		'ar' => 'arab',
		'hi' => 'deva',
		'th' => 'thai',
	);
	$number_system = isset( $number_systems[ $language ] ) ? $number_systems[ $language ] : 'latn';

	$server_localized = in_array( $language, array( 'fa', 'ar', 'hi', 'th' ), true );
	return 'lang="' . esc_attr( $locale ) . '" dir="' . esc_attr( $direction ) . '" data-cforex-number-system="' . esc_attr( $number_system ) . '"' . ( $server_localized ? ' data-cforex-numerals-server="1"' : '' );
}
add_filter( 'language_attributes', 'cforex_theme_language_attributes', 20 );

/** Convert locale-native digits in HTML text before the browser paints the page. */
function cforex_theme_localize_html_numbers( $html ) {
	if ( ! is_string( $html ) || '' === $html ) return $html;
	$digit_sets = array(
		'fa' => '۰۱۲۳۴۵۶۷۸۹',
		'ar' => '٠١٢٣٤٥٦٧٨٩',
		'hi' => '०१२३४५६७८९',
		'th' => '๐๑๒๓๔๕๖७८९',
	);
	$language = cforex_theme_language();
	if ( ! isset( $digit_sets[ $language ] ) ) return $html;
	$digits = preg_split( '//u', $digit_sets[ $language ], -1, PREG_SPLIT_NO_EMPTY );
	$map = array_combine( range( 0, 9 ), $digits );
	$parts = preg_split( '/(<[^>]+>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $parts ) ) return $html;
	$stack = array();
	$void_tags = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr' );
	$skip_tags = array( 'script', 'style', 'noscript', 'code', 'pre', 'kbd', 'samp', 'svg', 'canvas', 'input', 'textarea', 'select', 'option' );

	foreach ( $parts as &$part ) {
		if ( '' === $part ) continue;
		if ( '<' !== $part[0] ) {
			$skip = ! empty( $stack ) && ! empty( $stack[ count( $stack ) - 1 ]['skip'] );
			if ( ! $skip ) {
				$part = preg_replace_callback(
					'/(?<![A-Za-z])[0-9]+(?![A-Za-z])/',
					static function ( $match ) use ( $map ) {
						return strtr( $match[0], $map );
					},
					$part
				);
			}
			continue;
		}
		if ( 1 !== preg_match( '/^<\s*(\/?)\s*([a-z0-9:-]+)/i', $part, $tag_match ) ) continue;
		$closing = '/' === $tag_match[1];
		$tag_name = strtolower( $tag_match[2] );
		if ( $closing ) {
			for ( $i = count( $stack ) - 1; $i >= 0; $i-- ) {
				if ( $tag_name === $stack[ $i ]['tag'] ) {
					$stack = array_slice( $stack, 0, $i );
					break;
				}
			}
			continue;
		}
		if ( in_array( $tag_name, $void_tags, true ) || preg_match( '/\/\s*>$/', $part ) ) continue;
		$parent_skip = ! empty( $stack ) && ! empty( $stack[ count( $stack ) - 1 ]['skip'] );
		$skip_self = in_array( $tag_name, $skip_tags, true )
			|| 1 === preg_match( '/\bcontenteditable\s*=\s*(["\'])?true\1/i', $part )
			|| 1 === preg_match( '/\bdata-cforex-chart-widget(?:\s|=|>)/i', $part )
			|| 1 === preg_match( '/\bdata-cforex-numerals\s*=\s*(["\'])latn\1/i', $part )
			|| 1 === preg_match( '/\bclass\s*=\s*(["\'])[^"\']*(?:^|\s)cf-chart-widget(?:\s|$)[^"\']*\1/i', $part );
		$stack[] = array( 'tag' => $tag_name, 'skip' => $parent_skip || $skip_self );
	}
	unset( $part );
	return implode( '', $parts );
}

/** Dynamic/AJAX documents still need the same locale numeral policy. */
function cforex_theme_buffer_native_numerals() {
	if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! in_array( cforex_theme_language(), array( 'fa', 'ar', 'hi', 'th' ), true ) ) return;
	ob_start( 'cforex_theme_localize_html_numbers' );
}
add_action( 'template_redirect', 'cforex_theme_buffer_native_numerals', 0 );

/** Resolve a CFOREX-managed page for the active public language. */
function cforex_theme_page_url( $page_key, $fallback = '' ) {
	$language = cforex_theme_language();

	if ( class_exists( 'CFOREX_Site_Setup' ) ) {
		$map = CFOREX_Site_Setup::get_page_map();
		$default_language = function_exists( 'pll_default_language' ) ? pll_default_language( 'slug' ) : 'fa';
		$source_id = ! empty( $map[ $default_language ][ $page_key ] ) ? absint( $map[ $default_language ][ $page_key ] ) : 0;

		if ( ! $source_id && ! empty( $map['fa'][ $page_key ] ) ) {
			$source_id = absint( $map['fa'][ $page_key ] );
		}

		$page_id = 0;
		if ( $source_id && function_exists( 'pll_get_post' ) ) {
			// Polylang's translation relationship is authoritative; the CFOREX map
			// only identifies the original managed page for this page key.
			$page_id = absint( pll_get_post( $source_id, $language ) );
		} elseif ( ! function_exists( 'pll_get_post' ) && ! empty( $map[ $language ][ $page_key ] ) ) {
			$page_id = absint( $map[ $language ][ $page_key ] );
		}

		if ( $page_id && 'page' === get_post_type( $page_id ) && 'publish' === get_post_status( $page_id ) ) {
			return get_permalink( $page_id );
		}
	}

	return $fallback ? $fallback : '';
}

/** Redirect retired managed shop pages to the single product and pricing page. */
function cforex_theme_redirect_legacy_shop_page() {
	if ( is_admin() || is_preview() || ! is_page() ) {
		return;
	}

	$page_id = absint( get_queried_object_id() );
	if (
		! $page_id ||
		! get_post_meta( $page_id, '_cforex_core_managed', true ) ||
		'shop' !== get_post_meta( $page_id, '_cforex_core_page_key', true )
	) {
		return;
	}

	$product_url = cforex_theme_page_url( 'product' );
	if ( $product_url ) {
		wp_safe_redirect( $product_url, 301, 'CFOREX legacy shop redirect' );
		exit;
	}
}
add_action( 'template_redirect', 'cforex_theme_redirect_legacy_shop_page', 1 );

/** Build a focused, conversion-led navigation in the active storefront language. */
function cforex_theme_navigation() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array( 'خانه', 'محصول', 'سؤالات', 'درباره ما' ),
		'en' => array( 'Home', 'Product', 'FAQ', 'About' ),
		'de' => array( 'Startseite', 'Produkt', 'FAQ', 'Über uns' ),
		'es' => array( 'Inicio', 'Producto', 'Preguntas', 'Nosotros' ),
		'fr' => array( 'Accueil', 'Produit', 'FAQ', 'À propos' ),
		'pt' => array( 'Início', 'Produto', 'FAQ', 'Sobre' ),
		'ar' => array( 'الرئيسية', 'المنتج', 'الأسئلة', 'من نحن' ),
		'ru' => array( 'Главная', 'Продукт', 'Вопросы', 'О CFOREX' ),
		'zh' => array( '首页', '产品', '常见问题', '关于我们' ),
		'ja' => array( 'ホーム', '製品', 'FAQ', '会社概要' ),
		'tr' => array( 'Ana sayfa', 'Ürün', 'SSS', 'Hakkımızda' ),
		'it' => array( 'Home', 'Prodotto', 'FAQ', 'Chi siamo' ),
		'hi' => array( 'होम', 'उत्पाद', 'सामान्य प्रश्न', 'हमारे बारे में' ),
		'id' => array( 'Beranda', 'Produk', 'FAQ', 'Tentang' ),
		'nl' => array( 'Home', 'Product', 'FAQ', 'Over ons' ),
		'pl' => array( 'Strona główna', 'Produkt', 'FAQ', 'O nas' ),
		'ko' => array( '홈', '제품', '자주 묻는 질문', '소개' ),
		'vi' => array( 'Trang chủ', 'Sản phẩm', 'Câu hỏi', 'Giới thiệu' ),
		'th' => array( 'หน้าแรก', 'ผลิตภัณฑ์', 'คำถามที่พบบ่อย', 'เกี่ยวกับเรา' ),
		'ms' => array( 'Laman utama', 'Produk', 'Soalan Lazim', 'Tentang kami' ),
		'uk' => array( 'Головна', 'Продукт', 'Питання', 'Про нас' ),
	);
	$labels = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];

	$buy_labels = array(
		'fa' => 'خرید بسته', 'en' => 'Buy bundle', 'de' => 'Bundle kaufen',
		'es' => 'Comprar paquete', 'fr' => 'Acheter le pack', 'pt' => 'Comprar pacote',
		'ar' => 'شراء الحزمة', 'ru' => 'Купить пакет', 'zh' => '购买套餐', 'ja' => 'パッケージを購入',
		'tr' => 'Paketi satın al', 'it' => 'Acquista il pacchetto', 'hi' => 'पैकेज खरीदें',
		'id' => 'Beli paket', 'nl' => 'Bundel kopen', 'pl' => 'Kup pakiet',
		'ko' => '번들 구매', 'vi' => 'Mua gói', 'th' => 'ซื้อแพ็กเกจ',
		'ms' => 'Beli pakej', 'uk' => 'Купити пакет',
	);

	$home = function_exists( 'pll_home_url' ) ? pll_home_url( $language ) : home_url( '/' );
	$product = cforex_theme_page_url( 'product', $home . '#bundle' );
	$faq     = cforex_theme_page_url( 'faq', $home . '#faq' );
	$about   = cforex_theme_page_url( 'about', $home . '#about' );
	$links   = array(
		array( $home, $labels[0] ),
		array( $product, $labels[1] ),
		array( $faq, $labels[2] ),
		array( $about, $labels[3] ),
	);

	$nav_aria = array( 'fa' => 'ناوبری اصلی', 'en' => 'Primary navigation', 'de' => 'Hauptnavigation', 'es' => 'Navegación principal', 'fr' => 'Navigation principale', 'pt' => 'Navegação principal', 'ar' => 'التنقل الرئيسي', 'ru' => 'Основная навигация', 'zh' => '主导航', 'ja' => 'メインナビゲーション', 'tr' => 'Ana gezinme', 'it' => 'Navigazione principale', 'hi' => 'मुख्य नेविगेशन', 'id' => 'Navigasi utama', 'nl' => 'Hoofdnavigatie', 'pl' => 'Nawigacja główna', 'ko' => '기본 탐색', 'vi' => 'Điều hướng chính', 'th' => 'เมนูหลัก', 'ms' => 'Navigasi utama', 'uk' => 'Основна навігація' );
	$nav_aria_label = isset( $nav_aria[ $language ] ) ? $nav_aria[ $language ] : $nav_aria['en'];
	$html = '<nav class="cforex-primary-nav" aria-label="' . esc_attr( $nav_aria_label ) . '"><ul>';
	foreach ( $links as $link ) {
		$html .= '<li><a href="' . esc_url( $link[0] ) . '">' . esc_html( $link[1] ) . '</a></li>';
	}
	$youtube_url = cforex_theme_youtube_url();
	$youtube_labels = array( 'fa' => 'CFOREX در یوتیوب', 'en' => 'CFOREX on YouTube', 'de' => 'CFOREX auf YouTube', 'es' => 'CFOREX en YouTube', 'fr' => 'CFOREX sur YouTube', 'pt' => 'CFOREX no YouTube', 'ar' => 'CFOREX على YouTube', 'ru' => 'CFOREX на YouTube', 'zh' => 'YouTube 上的 CFOREX', 'ja' => 'YouTube の CFOREX', 'tr' => 'YouTube\'da CFOREX', 'it' => 'CFOREX su YouTube', 'hi' => 'YouTube पर CFOREX', 'id' => 'CFOREX di YouTube', 'nl' => 'CFOREX op YouTube', 'pl' => 'CFOREX w YouTube', 'ko' => 'YouTube의 CFOREX', 'vi' => 'CFOREX trên YouTube', 'th' => 'CFOREX บน YouTube', 'ms' => 'CFOREX di YouTube', 'uk' => 'CFOREX на YouTube' );
	$youtube_label = isset( $youtube_labels[ $language ] ) ? $youtube_labels[ $language ] : $youtube_labels['en'];
	$html .= '<li class="cforex-nav-youtube"><a href="' . esc_url( $youtube_url ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $youtube_label ) . '" title="' . esc_attr( $youtube_label ) . '">' . cforex_theme_youtube_icon_svg() . '<span class="cf-youtube-label">YouTube</span></a></li>';
	$html .= '<li class="cforex-nav-cta"><a href="' . esc_url( $product ) . '">' . esc_html( isset( $buy_labels[ $language ] ) ? $buy_labels[ $language ] : $buy_labels['en'] ) . '<span aria-hidden="true">↗</span></a></li>';
	$language_menu = cforex_theme_language_switcher();
	if ( $language_menu ) {
		$html .= '<li class="cforex-language-menu-item">' . $language_menu . '</li>';
	}
	$html .= '</ul></nav>';
	return $html;
}
add_shortcode( 'cforex_navigation', 'cforex_theme_navigation' );

/** Render the animated, explicitly simulated CFOREX Atlas hero chart. */
function cforex_theme_hero_chart_shortcode() {
	$language = cforex_theme_language();
	$settings = function_exists( 'cforex_core_get_settings' ) ? cforex_core_get_settings() : array();
	$mode = isset( $settings['hero_visual_mode'] ) ? sanitize_key( $settings['hero_visual_mode'] ) : 'image';

	if ( 'image' === $mode ) {
		$labels = array(
			'fa' => array( 'aria' => 'اسکرین‌شات محیط معاملاتی CFOREX Atlas', 'alt' => 'نمایی از داشبورد و ابزار تشخیص الگوهای معاملاتی CFOREX Atlas در MetaTrader 5', 'workspace' => 'محیط MetaTrader 5', 'product_view' => 'نمای محصول', 'badge' => 'تحلیل الگوهای هوشمند' ),
			'en' => array( 'aria' => 'CFOREX Atlas trading workspace screenshot', 'alt' => 'CFOREX Atlas MetaTrader 5 trading dashboard with market pattern analysis', 'workspace' => 'MT5 WORKSPACE', 'product_view' => 'PRODUCT VIEW', 'badge' => 'SMART PATTERN ANALYSIS' ),
			'de' => array( 'aria' => 'Screenshot der CFOREX Atlas Handelsoberfläche', 'alt' => 'CFOREX Atlas MetaTrader 5 Dashboard mit Marktstruktur- und Musteranalyse', 'workspace' => 'MT5-ARBEITSBEREICH', 'product_view' => 'PRODUKTANSICHT', 'badge' => 'INTELLIGENTE MUSTERANALYSE' ),
		);
		$extra_labels = json_decode( '{"es":{"aria":"Captura del espacio de trabajo de CFOREX Atlas","alt":"Panel de MetaTrader 5 de CFOREX Atlas con análisis de estructura y patrones del mercado","workspace":"ESPACIO DE TRABAJO MT5","product_view":"VISTA DEL PRODUCTO","badge":"ANÁLISIS INTELIGENTE DE PATRONES"},"fr":{"aria":"Capture de l’espace de travail CFOREX Atlas","alt":"Tableau de bord MetaTrader 5 CFOREX Atlas avec analyse de la structure et des configurations du marché","workspace":"ESPACE DE TRAVAIL MT5","product_view":"VUE DU PRODUIT","badge":"ANALYSE INTELLIGENTE DES CONFIGURATIONS"},"pt":{"aria":"Captura do ambiente de trabalho CFOREX Atlas","alt":"Painel MetaTrader 5 do CFOREX Atlas com análise da estrutura e dos padrões do mercado","workspace":"AMBIENTE MT5","product_view":"VISÃO DO PRODUTO","badge":"ANÁLISE INTELIGENTE DE PADRÕES"},"ar":{"aria":"لقطة شاشة لمساحة عمل CFOREX Atlas","alt":"لوحة CFOREX Atlas في MetaTrader 5 مع تحليل هيكل السوق والأنماط","workspace":"مساحة عمل MT5","product_view":"عرض المنتج","badge":"تحليل الأنماط الذكي"},"ru":{"aria":"Снимок рабочего пространства CFOREX Atlas","alt":"Панель CFOREX Atlas для MetaTrader 5 с анализом структуры и моделей рынка","workspace":"РАБОЧЕЕ ПРОСТРАНСТВО MT5","product_view":"ВИД ПРОДУКТА","badge":"ИНТЕЛЛЕКТУАЛЬНЫЙ АНАЛИЗ МОДЕЛЕЙ"},"zh":{"aria":"CFOREX Atlas 工作区截图","alt":"CFOREX Atlas 的 MetaTrader 5 仪表板，展示市场结构与形态分析","workspace":"MT5 工作区","product_view":"产品视图","badge":"智能形态分析"},"ja":{"aria":"CFOREX Atlas ワークスペースのスクリーンショット","alt":"市場構造とパターン分析を表示する CFOREX Atlas MetaTrader 5 ダッシュボード","workspace":"MT5 ワークスペース","product_view":"製品ビュー","badge":"スマートパターン分析"},"tr":{"aria":"CFOREX Atlas çalışma alanı ekran görüntüsü","alt":"Piyasa yapısı ve formasyon analizini gösteren CFOREX Atlas MetaTrader 5 paneli","workspace":"MT5 ÇALIŞMA ALANI","product_view":"ÜRÜN GÖRÜNÜMÜ","badge":"AKILLI FORMASYON ANALİZİ"},"it":{"aria":"Schermata dell’ambiente di lavoro CFOREX Atlas","alt":"Dashboard CFOREX Atlas per MetaTrader 5 con analisi della struttura e dei pattern di mercato","workspace":"AREA DI LAVORO MT5","product_view":"VISTA PRODOTTO","badge":"ANALISI INTELLIGENTE DEI PATTERN"},"hi":{"aria":"CFOREX Atlas ट्रेडिंग वर्कस्पेस का स्क्रीनशॉट","alt":"बाज़ार संरचना और पैटर्न विश्लेषण वाला CFOREX Atlas MetaTrader 5 डैशबोर्ड","workspace":"MT5 वर्कस्पेस","product_view":"उत्पाद दृश्य","badge":"स्मार्ट पैटर्न विश्लेषण"},"id":{"aria":"Tangkapan layar ruang kerja CFOREX Atlas","alt":"Dasbor CFOREX Atlas MetaTrader 5 dengan analisis struktur dan pola pasar","workspace":"RUANG KERJA MT5","product_view":"TAMPILAN PRODUK","badge":"ANALISIS POLA CERDAS"},"nl":{"aria":"Schermafbeelding van de CFOREX Atlas-werkruimte","alt":"CFOREX Atlas MetaTrader 5-dashboard met analyse van marktstructuur en patronen","workspace":"MT5-WERKRUIMTE","product_view":"PRODUCTWEERGAVE","badge":"SLIMME PATROONANALYSE"},"pl":{"aria":"Zrzut ekranu przestrzeni roboczej CFOREX Atlas","alt":"Panel CFOREX Atlas MetaTrader 5 z analizą struktury i formacji rynkowych","workspace":"OBSZAR ROBOCZY MT5","product_view":"WIDOK PRODUKTU","badge":"INTELIGENTNA ANALIZA FORMACJI"},"ko":{"aria":"CFOREX Atlas 작업 공간 스크린샷","alt":"시장 구조와 패턴 분석을 보여 주는 CFOREX Atlas MetaTrader 5 대시보드","workspace":"MT5 작업 공간","product_view":"제품 보기","badge":"스마트 패턴 분석"},"vi":{"aria":"Ảnh chụp không gian làm việc CFOREX Atlas","alt":"Bảng điều khiển CFOREX Atlas MetaTrader 5 với phân tích cấu trúc và mô hình thị trường","workspace":"KHÔNG GIAN MT5","product_view":"GÓC NHÌN SẢN PHẨM","badge":"PHÂN TÍCH MÔ HÌNH THÔNG MINH"},"th":{"aria":"ภาพหน้าจอพื้นที่ทำงาน CFOREX Atlas","alt":"แดชบอร์ด CFOREX Atlas สำหรับ MetaTrader 5 พร้อมการวิเคราะห์โครงสร้างและรูปแบบตลาด","workspace":"พื้นที่ทำงาน MT5","product_view":"มุมมองผลิตภัณฑ์","badge":"วิเคราะห์รูปแบบอัจฉริยะ"},"ms":{"aria":"Tangkapan skrin ruang kerja CFOREX Atlas","alt":"Papan pemuka CFOREX Atlas MetaTrader 5 dengan analisis struktur dan corak pasaran","workspace":"RUANG KERJA MT5","product_view":"PAPARAN PRODUK","badge":"ANALISIS CORAK PINTAR"},"uk":{"aria":"Знімок робочого простору CFOREX Atlas","alt":"Панель CFOREX Atlas для MetaTrader 5 з аналізом ринкової структури та моделей","workspace":"РОБОЧИЙ ПРОСТІР MT5","product_view":"ВИГЛЯД ПРОДУКТУ","badge":"ІНТЕЛЕКТУАЛЬНИЙ АНАЛІЗ МОДЕЛЕЙ"}}', true );
		$labels = array_merge( $labels, is_array( $extra_labels ) ? $extra_labels : array() );
		$copy = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];
		$image_id = isset( $settings['hero_visual_image_id'] ) ? absint( $settings['hero_visual_image_id'] ) : 0;
		$image_html = '';

		if ( $image_id && wp_attachment_is_image( $image_id ) ) {
			$image_html = wp_get_attachment_image(
				$image_id,
				'full',
				false,
				array( 'class' => 'cf-hero-screenshot__image', 'alt' => $copy['alt'], 'loading' => 'eager', 'decoding' => 'async', 'fetchpriority' => 'high' )
			);
		}

		if ( ! $image_html ) {
			$asset_path = get_theme_file_path( 'assets/images/hero-smart-patterns.webp.b64' );
			$encoded_image = is_readable( $asset_path ) ? trim( (string) file_get_contents( $asset_path ) ) : '';
			if ( $encoded_image && preg_match( '/^[A-Za-z0-9+\\/=]+$/', $encoded_image ) ) {
				$image_html = '<img class="cf-hero-screenshot__image" src="data:image/webp;base64,' . esc_attr( $encoded_image ) . '" width="512" height="341" alt="' . esc_attr( $copy['alt'] ) . '" loading="eager" decoding="async" fetchpriority="high">';
			}
		}
		if ( ! $image_html ) return '';

		ob_start();
		?>
		<div class="cf-hero-screenshot" role="group" aria-label="<?php echo esc_attr( $copy['aria'] ); ?>">
			<div class="cf-hero-screenshot__chrome">
				<div class="cf-hero-screenshot__topbar" aria-hidden="true">
					<span class="cf-hero-screenshot__lights"><i></i><i></i><i></i></span>
					<span class="cf-hero-screenshot__topbar-label">CFOREX <span>·</span> <?php echo esc_html( $copy['workspace'] ); ?></span>
					<span class="cf-hero-screenshot__topbar-meta"><?php echo esc_html( $copy['product_view'] ); ?></span>
				</div>
				<div class="cf-hero-screenshot__media"><?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress generated image markup or escaped bundled data URI. ?></div>
			</div>
			<span class="cf-hero-screenshot__badge"><i aria-hidden="true"></i> <?php echo esc_html( $copy['badge'] ); ?></span>
		</div>
		<?php
		return ob_get_clean();
	}

	$labels = array(
		'fa' => array(
			'aria' => 'نمودار نمایشی و متحرک XAUUSD با ساختار سوینگ، سیگنال‌ها و نواحی تحلیلی',
			'screen_reader' => 'داده‌های این چارت نمایشی و شبیه‌سازی‌شده‌اند. فلش‌های سوینگ و تریگر، نواحی FVG و Order Block و Breaker و خطوط ثابت حد ضرر و حد سود برای نمایش بصری ابزارها رسم شده‌اند.',
			'pair' => 'طلا / دلار آمریکا', 'feed' => 'شبیه‌سازی نمایشی · بدون اتصال به بروکر',
			'price' => 'قیمت نمایشی', 'timeframe' => '۵ دقیقه', 'signals' => 'سیگنال‌ها',
			'ema' => 'EMA 21', 'fvg' => 'FVG', 'zones' => 'OB / Breaker',
			'session' => 'زمان شبیه‌سازی', 'footer' => 'ساختار سوینگ · نواحی تحلیلی · حدضرر و حدسود ثابت',
		),
		'en' => array(
			'aria' => 'Illustrative animated XAUUSD chart with swing structure, signal markers and analytical zones',
			'screen_reader' => 'Illustrative synthetic chart with separate swing and trigger arrows, FVG, Order Block and Breaker zones, and fixed stop-loss and take-profit guide lines.',
			'pair' => 'Gold / US Dollar', 'feed' => 'Illustrative simulation · no broker feed',
			'price' => 'SIMULATED PRICE', 'timeframe' => '5 MIN', 'signals' => 'Signals',
			'ema' => 'EMA 21', 'fvg' => 'FVG', 'zones' => 'OB / Breaker',
			'session' => 'SIMULATED SESSION', 'footer' => 'Swing structure · analytical zones · fixed SL / TP',
		),
		'de' => array(
			'aria' => 'Animiertes XAUUSD-Beispieldiagramm mit Swing-Struktur, Signalen und Analysezonen',
			'screen_reader' => 'Simuliertes Diagramm mit getrennten Swing- und Trigger-Pfeilen, FVG-, Order-Block- und Breaker-Zonen sowie festen Stop-Loss- und Take-Profit-Hilfslinien.',
			'pair' => 'Gold / US-Dollar', 'feed' => 'Simulierte Darstellung · kein Broker-Feed',
			'price' => 'SIMULIERTER PREIS', 'timeframe' => '5 MIN', 'signals' => 'Signale',
			'ema' => 'EMA 21', 'fvg' => 'FVG', 'zones' => 'OB / Breaker',
			'session' => 'SIMULIERTE SESSION', 'footer' => 'Swing-Struktur · Analysezonen · feste SL / TP',
		),
	);
	$extra_labels = json_decode( '{"es":{"aria":"Gráfico ilustrativo animado de XAUUSD con estructura de swings, señales y zonas de análisis","screen_reader":"Gráfico simulado con flechas independientes para swings y activadores, zonas FVG, Order Block y Breaker, y líneas guía fijas de stop-loss y take-profit.","pair":"Oro / dólar estadounidense","feed":"Simulación ilustrativa · sin conexión con bróker","price":"PRECIO SIMULADO","timeframe":"5 MIN","signals":"Señales","session":"SESIÓN SIMULADA","footer":"Estructura de swings · zonas de análisis · SL / TP fijos","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"fr":{"aria":"Graphique XAUUSD animé à titre illustratif avec structure des swings, signaux et zones d’analyse","screen_reader":"Graphique synthétique avec flèches distinctes pour les swings et les déclencheurs, zones FVG, Order Block et Breaker, et lignes fixes de stop-loss et take-profit.","pair":"Or / dollar américain","feed":"Simulation illustrative · sans flux de courtier","price":"PRIX SIMULÉ","timeframe":"5 MIN","signals":"Signaux","session":"SESSION SIMULÉE","footer":"Structure des swings · zones d’analyse · SL / TP fixes","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"pt":{"aria":"Gráfico ilustrativo animado de XAUUSD com estrutura de swings, sinais e zonas de análise","screen_reader":"Gráfico simulado com setas separadas para swings e gatilhos, zonas FVG, Order Block e Breaker, e linhas fixas de stop-loss e take-profit.","pair":"Ouro / dólar americano","feed":"Simulação ilustrativa · sem conexão com corretora","price":"PREÇO SIMULADO","timeframe":"5 MIN","signals":"Sinais","session":"SESSÃO SIMULADA","footer":"Estrutura de swings · zonas de análise · SL / TP fixos","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"ar":{"aria":"رسم توضيحي متحرك لزوج XAUUSD مع بنية القمم والقيعان والإشارات ومناطق التحليل","screen_reader":"مخطط اصطناعي يتضمن أسهماً منفصلة للقمم والقيعان ومحفزات الدخول ومناطق FVG وOrder Block وBreaker وخطوطاً ثابتة لوقف الخسارة وجني الأرباح.","pair":"الذهب / الدولار الأمريكي","feed":"محاكاة توضيحية · دون اتصال بوسيط","price":"السعر الافتراضي","timeframe":"٥ دقائق","signals":"الإشارات","session":"الجلسة الافتراضية","footer":"بنية القمم والقيعان · مناطق التحليل · وقف الخسارة وجني الأرباح الثابتان","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"ru":{"aria":"Иллюстративный анимированный график XAUUSD со структурой свингов, сигналами и аналитическими зонами","screen_reader":"Синтетический график с отдельными стрелками свингов и триггеров, зонами FVG, Order Block и Breaker, а также фиксированными линиями Stop Loss и Take Profit.","pair":"Золото / доллар США","feed":"Иллюстративная симуляция · без потока брокера","price":"СИМУЛИРУЕМАЯ ЦЕНА","timeframe":"5 МИН","signals":"Сигналы","session":"СИМУЛИРУЕМАЯ СЕССИЯ","footer":"Структура свингов · аналитические зоны · фиксированные SL / TP","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"zh":{"aria":"XAUUSD 动态示意图，展示摆动结构、信号标记和分析区域","screen_reader":"模拟图表包含独立的摆动与触发箭头、FVG、Order Block 和 Breaker 区域，以及固定的止损和止盈参考线。","pair":"黄金 / 美元","feed":"示意模拟 · 未连接经纪商行情","price":"模拟价格","timeframe":"5 分钟","signals":"信号","session":"模拟时段","footer":"摆动结构 · 分析区域 · 固定止损 / 止盈","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"ja":{"aria":"スイング構造、シグナル、分析ゾーンを示す XAUUSD のアニメーション例示チャート","screen_reader":"スイングとトリガーの個別矢印、FVG・Order Block・Breaker ゾーン、固定された損切り・利確ガイドラインを表示する合成チャートです。","pair":"金 / 米ドル","feed":"表示用シミュレーション · ブローカー接続なし","price":"シミュレーション価格","timeframe":"5分","signals":"シグナル","session":"シミュレーションセッション","footer":"スイング構造 · 分析ゾーン · 固定 SL / TP","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"tr":{"aria":"Swing yapısı, sinyal işaretleri ve analiz bölgelerini içeren temsili animasyonlu XAUUSD grafiği","screen_reader":"Swing ve tetikleyici okları, FVG, Order Block ve Breaker bölgeleri ile sabit stop-loss ve take-profit kılavuz çizgileri içeren simülasyon grafiği.","pair":"Altın / ABD doları","feed":"Temsili simülasyon · aracı kurum verisi yok","price":"SİMÜLE EDİLEN FİYAT","timeframe":"5 DK","signals":"Sinyaller","session":"SİMÜLE EDİLEN OTURUM","footer":"Swing yapısı · analiz bölgeleri · sabit SL / TP","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"it":{"aria":"Grafico XAUUSD animato illustrativo con struttura swing, segnali e zone di analisi","screen_reader":"Grafico sintetico con frecce distinte per swing e trigger, zone FVG, Order Block e Breaker e linee guida fisse di stop-loss e take-profit.","pair":"Oro / dollaro USA","feed":"Simulazione illustrativa · nessun flusso del broker","price":"PREZZO SIMULATO","timeframe":"5 MIN","signals":"Segnali","session":"SESSIONE SIMULATA","footer":"Struttura swing · zone di analisi · SL / TP fissi","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"hi":{"aria":"स्विंग संरचना, संकेत और विश्लेषण क्षेत्रों वाला XAUUSD का उदाहरणात्मक एनिमेटेड चार्ट","screen_reader":"स्विंग और ट्रिगर के अलग-अलग तीरों, FVG, Order Block और Breaker क्षेत्रों तथा स्थिर स्टॉप-लॉस और टेक-प्रॉफिट गाइड लाइनों वाला सिम्युलेटेड चार्ट।","pair":"सोना / अमेरिकी डॉलर","feed":"उदाहरणात्मक सिमुलेशन · ब्रोकर फ़ीड नहीं","price":"सिम्युलेटेड कीमत","timeframe":"5 मिनट","signals":"संकेत","session":"सिम्युलेटेड सत्र","footer":"स्विंग संरचना · विश्लेषण क्षेत्र · स्थिर SL / TP","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"id":{"aria":"Grafik ilustratif XAUUSD animasi dengan struktur swing, penanda sinyal, dan zona analisis","screen_reader":"Grafik simulasi dengan panah swing dan pemicu yang terpisah, zona FVG, Order Block dan Breaker, serta garis panduan stop-loss dan take-profit tetap.","pair":"Emas / dolar AS","feed":"Simulasi ilustratif · tanpa data broker","price":"HARGA SIMULASI","timeframe":"5 MENIT","signals":"Sinyal","session":"SESI SIMULASI","footer":"Struktur swing · zona analisis · SL / TP tetap","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"nl":{"aria":"Illustratieve geanimeerde XAUUSD-grafiek met swingstructuur, signalen en analysezones","screen_reader":"Gesimuleerde grafiek met afzonderlijke swing- en triggerpijlen, FVG-, Order Block- en Breaker-zones en vaste richtlijnen voor stop-loss en take-profit.","pair":"Goud / Amerikaanse dollar","feed":"Illustratieve simulatie · geen brokerfeed","price":"GESIMULEERDE PRIJS","timeframe":"5 MIN","signals":"Signalen","session":"GESIMULEERDE SESSIE","footer":"Swingstructuur · analysezones · vaste SL / TP","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"pl":{"aria":"Ilustracyjny animowany wykres XAUUSD ze strukturą swingów, sygnałami i strefami analizy","screen_reader":"Symulowany wykres z oddzielnymi strzałkami swingów i wyzwalaczy, strefami FVG, Order Block i Breaker oraz stałymi liniami Stop Loss i Take Profit.","pair":"Złoto / dolar amerykański","feed":"Symulacja ilustracyjna · bez danych brokera","price":"CENA SYMULOWANA","timeframe":"5 MIN","signals":"Sygnały","session":"SESJA SYMULOWANA","footer":"Struktura swingów · strefy analizy · stałe SL / TP","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"ko":{"aria":"스윙 구조, 신호 표시 및 분석 구역을 보여 주는 XAUUSD 예시 애니메이션 차트","screen_reader":"스윙 및 트리거 화살표, FVG·Order Block·Breaker 구역, 고정 손절·익절 안내선을 표시하는 시뮬레이션 차트입니다.","pair":"금 / 미국 달러","feed":"예시 시뮬레이션 · 브로커 피드 연결 없음","price":"시뮬레이션 가격","timeframe":"5분","signals":"신호","session":"시뮬레이션 세션","footer":"스윙 구조 · 분석 구역 · 고정 SL / TP","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"vi":{"aria":"Biểu đồ XAUUSD minh họa dạng động với cấu trúc swing, tín hiệu và vùng phân tích","screen_reader":"Biểu đồ mô phỏng với mũi tên swing và điểm kích hoạt riêng biệt, vùng FVG, Order Block và Breaker, cùng các đường hướng dẫn Stop Loss và Take Profit cố định.","pair":"Vàng / đô la Mỹ","feed":"Mô phỏng minh họa · không có dữ liệu từ nhà môi giới","price":"GIÁ MÔ PHỎNG","timeframe":"5 PHÚT","signals":"Tín hiệu","session":"PHIÊN MÔ PHỎNG","footer":"Cấu trúc swing · vùng phân tích · SL / TP cố định","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"th":{"aria":"กราฟ XAUUSD แบบภาพประกอบเคลื่อนไหว แสดงโครงสร้างสวิง สัญญาณ และโซนวิเคราะห์","screen_reader":"กราฟจำลองที่มีลูกศรสวิงและจุดกระตุ้นแยกกัน โซน FVG, Order Block และ Breaker รวมถึงเส้น Stop-Loss และ Take-Profit คงที่","pair":"ทองคำ / ดอลลาร์สหรัฐ","feed":"การจำลองเพื่อประกอบคำอธิบาย · ไม่มีข้อมูลจากโบรกเกอร์","price":"ราคาจำลอง","timeframe":"5 นาที","signals":"สัญญาณ","session":"ช่วงเวลาจำลอง","footer":"โครงสร้างสวิง · โซนวิเคราะห์ · SL / TP คงที่","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"ms":{"aria":"Carta XAUUSD animasi ilustrasi dengan struktur swing, penanda isyarat dan zon analisis","screen_reader":"Carta simulasi dengan anak panah swing dan pencetus yang berasingan, zon FVG, Order Block dan Breaker serta garis panduan stop-loss dan take-profit tetap.","pair":"Emas / dolar AS","feed":"Simulasi ilustrasi · tiada suapan broker","price":"HARGA SIMULASI","timeframe":"5 MIN","signals":"Isyarat","session":"SESI SIMULASI","footer":"Struktur swing · zon analisis · SL / TP tetap","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"},"uk":{"aria":"Ілюстративний анімований графік XAUUSD зі структурою свінгів, сигналами та аналітичними зонами","screen_reader":"Симульований графік з окремими стрілками свінгів і тригерів, зонами FVG, Order Block і Breaker, а також фіксованими лініями Stop Loss і Take Profit.","pair":"Золото / долар США","feed":"Ілюстративна симуляція · без потоку брокера","price":"СИМУЛЬОВАНА ЦІНА","timeframe":"5 ХВ","signals":"Сигнали","session":"СИМУЛЬОВАНА СЕСІЯ","footer":"Структура свінгів · аналітичні зони · фіксовані SL / TP","ema":"EMA 21","fvg":"FVG","zones":"OB / Breaker"}}', true );
	$labels = array_merge( $labels, is_array( $extra_labels ) ? $extra_labels : array() );
	$copy = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];
	ob_start();
	?>
	<div class="cf-chart-widget" data-cforex-chart-widget role="group" aria-label="<?php echo esc_attr( $copy['aria'] ); ?>">
		<header class="cf-chart-topbar">
			<div class="cf-chart-instrument">
				<span class="cf-chart-symbol-mark" aria-hidden="true">Au</span>
				<div class="cf-chart-instrument-copy">
					<strong>XAUUSD</strong>
					<span><?php echo esc_html( $copy['pair'] ); ?></span>
				</div>
				<span class="cf-chart-timeframe"><?php echo esc_html( $copy['timeframe'] ); ?></span>
			</div>
			<div class="cf-chart-quote">
				<span><?php echo esc_html( $copy['price'] ); ?></span>
				<strong data-cf-live-price>—</strong>
				<small>USD</small>
			</div>
		</header>
		<div class="cf-chart-tools" aria-hidden="true">
			<span class="cf-chart-simulation"><i></i><?php echo esc_html( $copy['feed'] ); ?></span>
			<div class="cf-chart-indicators">
				<span><i class="is-ema"></i><?php echo esc_html( $copy['ema'] ); ?></span>
				<span><i class="is-signal"></i><?php echo esc_html( $copy['signals'] ); ?></span>
				<span><i class="is-zone"></i><?php echo esc_html( $copy['fvg'] . ' · ' . $copy['zones'] ); ?></span>
			</div>
		</div>
		<div class="cf-chart-stage"><canvas data-cf-price-chart aria-hidden="true"></canvas></div>
		<div class="cf-chart-statusbar">
			<span class="cf-chart-status"><i></i><?php echo esc_html( $copy['feed'] ); ?></span>
			<span class="cf-chart-session-label"><?php echo esc_html( $copy['session'] ); ?> <b data-cf-session>—</b></span>
		</div>
		<div class="cf-chart-footer-note"><?php echo esc_html( $copy['footer'] ); ?></div>
		<span class="screen-reader-text"><?php echo esc_html( $copy['screen_reader'] ); ?></span>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'cforex_hero_chart', 'cforex_theme_hero_chart_shortcode' );

/**
 * Replace the known decorative Atlas-era hero panel with the live-rendered chart.
 * This is a front-end fallback for pages whose stored Gutenberg content could not
 * be migrated automatically. It runs before do_blocks()/do_shortcode().
 */
function cforex_theme_replace_legacy_hero_markup( $content ) {
	if (
		! is_string( $content ) ||
		false !== strpos( $content, '[cforex_hero_chart]' ) ||
		false === strpos( $content, 'cf-visual-panel' )
	) {
		return $content;
	}

	$pattern = '/<div[^>]*class="[^"]*cf-visual-panel[^"]*"[^>]*>/i';
	if ( ! preg_match( $pattern, $content, $opening, PREG_OFFSET_CAPTURE ) ) {
		return $content;
	}

	$opening_offset = $opening[0][1];
	$depth          = 0;
	$visual_end     = false;
	if ( preg_match_all( '/<\/?div[^>]*>/i', $content, $div_tags, PREG_OFFSET_CAPTURE, $opening_offset ) ) {
		foreach ( $div_tags[0] as $tag_match ) {
			$tag = $tag_match[0];
			if ( 0 === stripos( $tag, '</div' ) ) {
				$depth--;
				if ( 0 === $depth ) {
					$visual_end = $tag_match[1] + strlen( $tag );
					break;
				}
			} else {
				$depth++;
			}
		}
	}
	if ( false === $visual_end ) {
		return $content;
	}

	$prefix         = substr( $content, 0, $opening_offset );
	$block_start    = strrpos( $prefix, '<!-- wp:group' );
	$block_open_end = false === $block_start ? false : strpos( $content, '-->', $block_start );
	if ( false === $block_open_end || $block_open_end >= $opening_offset ) {
		return $content;
	}
	$block_comment = substr( $content, $block_start, $block_open_end + 3 - $block_start );
	if ( false === strpos( $block_comment, 'cf-visual-panel' ) ) {
		return $content;
	}

	$close_comment = strpos( $content, '<!-- /wp:group -->', $visual_end );
	if ( false === $close_comment ) {
		return $content;
	}
	$block_end = $close_comment + strlen( '<!-- /wp:group -->' );
	$replacement = '<!-- wp:group {"className":"cf-visual-panel cf-chart-panel","layout":{"type":"constrained"}} --><div class="wp-block-group cf-visual-panel cf-chart-panel"><!-- wp:shortcode -->[cforex_hero_chart]<!-- /wp:shortcode --></div><!-- /wp:group -->';

	return substr( $content, 0, $block_start ) . $replacement . substr( $content, $block_end );
}

/** Render the chart in the real homepage even if the one-time DB migration is pending. */
function cforex_theme_frontpage_hero_chart_fallback( $content ) {
	if ( is_admin() || is_feed() || ! is_front_page() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	return cforex_theme_replace_legacy_hero_markup( $content );
}
add_filter( 'the_content', 'cforex_theme_frontpage_hero_chart_fallback', 8 );




/** Accessible mobile menu control with labels in the active public language. */
function cforex_theme_mobile_menu_toggle() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array( 'باز کردن منو', 'بستن منو' ), 'en' => array( 'Open menu', 'Close menu' ),
		'de' => array( 'Menü öffnen', 'Menü schließen' ), 'es' => array( 'Abrir menú', 'Cerrar menú' ),
		'fr' => array( 'Ouvrir le menu', 'Fermer le menu' ), 'pt' => array( 'Abrir menu', 'Fechar menu' ),
		'ar' => array( 'فتح القائمة', 'إغلاق القائمة' ), 'ru' => array( 'Открыть меню', 'Закрыть меню' ),
		'zh' => array( '打开菜单', '关闭菜单' ), 'ja' => array( 'メニューを開く', 'メニューを閉じる' ),
		'tr' => array( 'Menüyü aç', 'Menüyü kapat' ), 'it' => array( 'Apri menu', 'Chiudi menu' ),
		'hi' => array( 'मेनू खोलें', 'मेनू बंद करें' ), 'id' => array( 'Buka menu', 'Tutup menu' ),
		'nl' => array( 'Menu openen', 'Menu sluiten' ), 'pl' => array( 'Otwórz menu', 'Zamknij menu' ),
		'ko' => array( '메뉴 열기', '메뉴 닫기' ), 'vi' => array( 'Mở menu', 'Đóng menu' ),
		'th' => array( 'เปิดเมนู', 'ปิดเมนู' ), 'ms' => array( 'Buka menu', 'Tutup menu' ),
		'uk' => array( 'Відкрити меню', 'Закрити меню' ),
	);
	$label = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];

	return '<button type="button" class="cf-mobile-menu-toggle" data-cforex-menu-toggle data-open-label="' . esc_attr( $label[0] ) . '" data-close-label="' . esc_attr( $label[1] ) . '" aria-expanded="false" aria-controls="cforex-header-menu" aria-label="' . esc_attr( $label[0] ) . '"><span class="cf-mobile-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span><span class="screen-reader-text">' . esc_html( $label[0] ) . '</span></button>';
}
add_shortcode( 'cforex_mobile_menu_toggle', 'cforex_theme_mobile_menu_toggle' );


/** Render Polylang's configured languages using its own translation URLs and metadata. */
function cforex_theme_language_switcher() {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return '';
	}

	$languages = pll_the_languages(
		array(
			'raw'                    => true,
			'show_labels'            => 'names',
			'hide_if_empty'          => false,
			'hide_if_no_translation' => false,
		)
	);

	if ( ! is_array( $languages ) || empty( $languages ) ) {
		return '';
	}

	$current_slug = cforex_theme_language();
	$current_name = function_exists( 'pll_current_language' ) ? pll_current_language( 'name' ) : $current_slug;
	$current_name = $current_name ? $current_name : strtoupper( $current_slug );
	$current_post_id = absint( get_queried_object_id() );
	$use_singular_context = $current_post_id && is_singular() && function_exists( 'pll_get_post' );
	$items_html = '';

	foreach ( $languages as $language_key => $language_data ) {
		if ( ! is_array( $language_data ) ) {
			continue;
		}

		$slug = ! empty( $language_data['slug'] ) ? sanitize_key( $language_data['slug'] ) : sanitize_key( $language_key );
		if ( '' === $slug ) {
			continue;
		}

		$name = isset( $language_data['name'] ) ? sanitize_text_field( $language_data['name'] ) : strtoupper( $slug );
		$locale = ! empty( $language_data['locale'] ) ? str_replace( '_', '-', sanitize_text_field( $language_data['locale'] ) ) : $slug;
		$url = ! empty( $language_data['url'] ) ? $language_data['url'] : '';

		// Use the translation relationship for singular pages. If the target
		// language has no matching page, route to that language's homepage.
		// This avoids stale or same-language URLs after the first switch.
		if ( $use_singular_context ) {
			$translated_id = absint( pll_get_post( $current_post_id, $slug ) );
			if ( $translated_id && 'publish' === get_post_status( $translated_id ) ) {
				$url = get_permalink( $translated_id );
			} elseif ( function_exists( 'pll_home_url' ) ) {
				$url = pll_home_url( $slug );
			}
		}

		if ( ! $url && function_exists( 'pll_home_url' ) ) {
			$url = pll_home_url( $slug );
		}
		if ( ! $url ) {
			continue;
		}

		$is_current = ! empty( $language_data['is_current'] ) || $slug === $current_slug;
		$is_rtl = ! empty( $language_data['is_rtl'] ) || ( isset( $language_data['direction'] ) && 'rtl' === $language_data['direction'] );
		$item_class = 'cf-language-option' . ( $is_current ? ' is-current' : '' ) . ( $is_rtl ? ' is-rtl' : '' );
		$aria_current = $is_current ? ' aria-current="page"' : '';
		$items_html .= '<li><a class="' . esc_attr( $item_class ) . '" href="' . esc_url( $url ) . '" lang="' . esc_attr( $locale ) . '" hreflang="' . esc_attr( $locale ) . '"' . $aria_current . '><span class="cf-language-code">' . esc_html( strtoupper( $slug ) ) . '</span><span class="cf-language-name">' . esc_html( $name ) . '</span>' . ( $is_current ? '<span class="cf-language-check" aria-hidden="true">✓</span>' : '' ) . '</a></li>';

		if ( $is_current ) {
			$current_name = $name;
		}
	}

	if ( ! $items_html ) {
		return '';
	}

	$label = sprintf(
		/* translators: %s: current language name supplied by Polylang. */
		__( 'Change language. Current language: %s', 'cforex' ),
		$current_name
	);

	$html = '<details class="cforex-language-switcher">';
	$html .= '<summary aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '"><svg class="cf-language-globe" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg><span class="cf-language-current"><span class="cf-language-current-code">' . esc_html( strtoupper( $current_slug ) ) . '</span><span class="cf-language-current-name">' . esc_html( $current_name ) . '</span></span><svg class="cf-language-chevron" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3.5 6 4.5 4 4.5-4"/></svg></summary>';
	$html .= '<ul class="cf-language-options" aria-label="' . esc_attr__( 'Available languages', 'cforex' ) . '">' . $items_html . '</ul>';
	$html .= '</details>';

	return $html;
}
add_shortcode( 'cforex_language_switcher', 'cforex_theme_language_switcher' );


/** Render the footer legal/support links in the active language. */
function cforex_theme_footer_links() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array( 'حریم خصوصی', 'شرایط استفاده', 'بازپرداخت', 'بیانیه ریسک', 'تماس' ),
		'en' => array( 'Privacy', 'Terms', 'Refunds', 'Risk disclosure', 'Contact' ),
		'de' => array( 'Datenschutz', 'AGB', 'Erstattung', 'Risikohinweis', 'Kontakt' ),
		'es' => array( 'Privacidad', 'Términos', 'Reembolsos', 'Aviso de riesgo', 'Contacto' ),
		'fr' => array( 'Confidentialité', 'Conditions', 'Remboursements', 'Avis de risque', 'Contact' ),
		'pt' => array( 'Privacidade', 'Termos', 'Reembolsos', 'Aviso de risco', 'Contato' ),
		'ar' => array( 'الخصوصية', 'الشروط', 'استرداد الأموال', 'إخلاء المخاطر', 'اتصل بنا' ),
		'ru' => array( 'Конфиденциальность', 'Условия', 'Возврат', 'Предупреждение о рисках', 'Контакты' ),
		'zh' => array( '隐私政策', '使用条款', '退款', '风险披露', '联系' ),
		'ja' => array( 'プライバシー', '利用規約', '返金', 'リスク開示', 'お問い合わせ' ),
		'tr' => array( 'Gizlilik', 'Şartlar', 'İadeler', 'Risk bildirimi', 'İletişim' ),
		'it' => array( 'Privacy', 'Termini', 'Rimborsi', 'Informativa sui rischi', 'Contatti' ),
		'hi' => array( 'गोपनीयता', 'शर्तें', 'रिफंड', 'जोखिम प्रकटीकरण', 'संपर्क' ),
		'id' => array( 'Privasi', 'Ketentuan', 'Pengembalian dana', 'Pengungkapan risiko', 'Kontak' ),
		'nl' => array( 'Privacy', 'Voorwaarden', 'Terugbetalingen', 'Risicowaarschuwing', 'Contact' ),
		'pl' => array( 'Prywatność', 'Warunki', 'Zwroty', 'Informacja o ryzyku', 'Kontakt' ),
		'ko' => array( '개인정보', '이용약관', '환불', '위험 고지', '문의' ),
		'vi' => array( 'Quyền riêng tư', 'Điều khoản', 'Hoàn tiền', 'Cảnh báo rủi ro', 'Liên hệ' ),
		'th' => array( 'ความเป็นส่วนตัว', 'ข้อกำหนด', 'การคืนเงิน', 'การเปิดเผยความเสี่ยง', 'ติดต่อ' ),
		'ms' => array( 'Privasi', 'Terma', 'Bayaran balik', 'Pendedahan risiko', 'Hubungi' ),
		'uk' => array( 'Конфіденційність', 'Умови', 'Повернення', 'Розкриття ризиків', 'Контакти' ),
	);
	$labels = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];
	$keys = array( 'privacy-policy', 'terms', 'refund-policy', 'risk-disclosure', 'contact' );
	$links = array();
	foreach ( $keys as $index => $key ) {
		$url = cforex_theme_page_url( $key );
		if ( ! $url ) {
			continue;
		}
		$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $labels[ $index ] ) . '</a>';
	}
	if ( empty( $links ) ) {
		return '';
	}
	$nav_labels = array( 'fa' => 'پیوندهای حقوقی و پشتیبانی', 'en' => 'Legal and support links', 'de' => 'Rechtliches und Support', 'es' => 'Enlaces legales y de soporte', 'fr' => 'Liens juridiques et assistance', 'pt' => 'Links legais e de suporte', 'ar' => 'الروابط القانونية والدعم', 'ru' => 'Юридическая информация и поддержка', 'zh' => '法律与支持链接', 'ja' => '法的情報とサポートへのリンク', 'tr' => 'Yasal bilgiler ve destek bağlantıları', 'it' => 'Collegamenti legali e assistenza', 'hi' => 'कानूनी और सहायता लिंक', 'id' => 'Tautan hukum dan dukungan', 'nl' => 'Juridische en ondersteuningslinks', 'pl' => 'Informacje prawne i pomoc', 'ko' => '법률 및 지원 링크', 'vi' => 'Liên kết pháp lý và hỗ trợ', 'th' => 'ลิงก์ด้านกฎหมายและการสนับสนุน', 'ms' => 'Pautan undang-undang dan sokongan', 'uk' => 'Юридична інформація та підтримка' );
	$nav_label = isset( $nav_labels[ $language ] ) ? $nav_labels[ $language ] : $nav_labels['en'];
	return '<nav class="footer-links" aria-label="' . esc_attr( $nav_label ) . '">' . implode( '<span aria-hidden="true">·</span>', $links ) . '</nav>';
}
add_shortcode( 'cforex_footer_links', 'cforex_theme_footer_links' );

/** Render a compact copyright line in the public storefront language. */
function cforex_theme_footer_copy() {
	$language = cforex_theme_language();
	$messages = array(
		'fa' => 'تمامی حقوق محفوظ است.', 'en' => 'All rights reserved.', 'de' => 'Alle Rechte vorbehalten.',
		'es' => 'Todos los derechos reservados.', 'fr' => 'Tous droits réservés.', 'pt' => 'Todos os direitos reservados.',
		'ar' => 'جميع الحقوق محفوظة.', 'ru' => 'Все права защищены.', 'zh' => '版权所有。', 'ja' => '無断転載を禁じます。',
		'tr' => 'Tüm hakları saklıdır.', 'it' => 'Tutti i diritti riservati.', 'hi' => 'सर्वाधिकार सुरक्षित।',
		'id' => 'Hak cipta dilindungi.', 'nl' => 'Alle rechten voorbehouden.', 'pl' => 'Wszelkie prawa zastrzeżone.',
		'ko' => '모든 권리 보유.', 'vi' => 'Đã đăng ký bản quyền.', 'th' => 'สงวนลิขสิทธิ์.', 'ms' => 'Hak cipta terpelihara.', 'uk' => 'Усі права захищені.',
	);
	$message = isset( $messages[ $language ] ) ? $messages[ $language ] : $messages['en'];
	return '<p class="footer-copy">© ' . esc_html( wp_date( 'Y' ) ) . ' CFOREX. ' . esc_html( $message ) . '</p>';
}
add_shortcode( 'cforex_footer_copy', 'cforex_theme_footer_copy' );

/** Localized footer tagline, kept editable as a Shortcode block in the Site Editor. */
function cforex_theme_footer_tagline() {
	$language = cforex_theme_language();
	$messages = array(
		'fa' => 'ابزارهای تخصصی برای MetaTrader 5', 'en' => 'Specialist tools for MetaTrader 5', 'de' => 'Spezialisierte Tools für MetaTrader 5',
		'es' => 'Herramientas especializadas para MetaTrader 5', 'fr' => 'Outils spécialisés pour MetaTrader 5', 'pt' => 'Ferramentas especializadas para MetaTrader 5',
		'ar' => 'أدوات متخصصة لمنصة MetaTrader 5', 'ru' => 'Специализированные инструменты для MetaTrader 5', 'zh' => 'MetaTrader 5 专业工具', 'ja' => 'MetaTrader 5 専門ツール',
		'tr' => 'MetaTrader 5 için uzman araçlar', 'it' => 'Strumenti specializzati per MetaTrader 5', 'hi' => 'MetaTrader 5 के लिए विशेष टूल',
		'id' => 'Alat khusus untuk MetaTrader 5', 'nl' => 'Gespecialiseerde tools voor MetaTrader 5', 'pl' => 'Specjalistyczne narzędzia dla MetaTrader 5',
		'ko' => 'MetaTrader 5 전문 도구', 'vi' => 'Công cụ chuyên dụng cho MetaTrader 5', 'th' => 'เครื่องมือเฉพาะทางสำหรับ MetaTrader 5',
		'ms' => 'Alat khusus untuk MetaTrader 5', 'uk' => 'Спеціалізовані інструменти для MetaTrader 5',
	);
	$message = isset( $messages[ $language ] ) ? $messages[ $language ] : $messages['en'];
	return '<p class="cf-footer-tagline">' . esc_html( $message ) . '</p>';
}
add_shortcode( 'cforex_footer_tagline', 'cforex_theme_footer_tagline' );

/** Shared CFOREX wordmark used by the editable header and footer template parts. */
function cforex_theme_brand_logo() {
	$language = cforex_theme_language();
	$home = function_exists( 'pll_home_url' ) ? pll_home_url( $language ) : home_url( '/' );
	$logo = get_theme_file_uri( 'assets/images/cforex-mark.svg' );

	if ( function_exists( 'cforex_core_get_settings' ) ) {
		$settings = cforex_core_get_settings();
		$logo_id = isset( $settings['brand_logo_id'] ) ? absint( $settings['brand_logo_id'] ) : 0;
		if ( $logo_id && wp_attachment_is_image( $logo_id ) ) {
			$custom_logo = wp_get_attachment_image_url( $logo_id, 'full' );
			if ( $custom_logo ) {
				$logo = $custom_logo;
			}
		}
	}

	$home_labels = array( 'fa' => 'صفحه اصلی CFOREX', 'en' => 'CFOREX home', 'de' => 'CFOREX Startseite', 'es' => 'Inicio de CFOREX', 'fr' => 'Accueil CFOREX', 'pt' => 'Página inicial da CFOREX', 'ar' => 'الصفحة الرئيسية لـ CFOREX', 'ru' => 'Главная страница CFOREX', 'zh' => 'CFOREX 首页', 'ja' => 'CFOREX ホーム', 'tr' => 'CFOREX ana sayfa', 'it' => 'Home CFOREX', 'hi' => 'CFOREX मुखपृष्ठ', 'id' => 'Beranda CFOREX', 'nl' => 'CFOREX-startpagina', 'pl' => 'Strona główna CFOREX', 'ko' => 'CFOREX 홈', 'vi' => 'Trang chủ CFOREX', 'th' => 'หน้าแรก CFOREX', 'ms' => 'Laman utama CFOREX', 'uk' => 'Головна сторінка CFOREX' );
	$home_label = isset( $home_labels[ $language ] ) ? $home_labels[ $language ] : $home_labels['en'];

	return '<a class="cf-brand-logo" href="' . esc_url( $home ) . '" aria-label="' . esc_attr( $home_label ) . '"><img class="cf-brand-mark" src="' . esc_url( $logo ) . '" width="48" height="48" alt="" decoding="async"><span class="cf-brand-wordmark">CFOREX</span></a>';
}
add_shortcode( 'cforex_brand_logo', 'cforex_theme_brand_logo' );

/** Use the YouTube destination saved in CFOREX settings; fall back to a safe brand search. */
function cforex_theme_youtube_url() {
	$url = 'https://www.youtube.com/results?search_query=CFOREX+Atlas';
	if ( function_exists( 'cforex_core_get_settings' ) ) {
		$settings = cforex_core_get_settings();
		$candidate = ! empty( $settings['youtube_url'] ) ? esc_url_raw( $settings['youtube_url'] ) : '';
		$host = strtolower( (string) wp_parse_url( $candidate, PHP_URL_HOST ) );
		if ( $candidate && in_array( $host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be' ), true ) ) {
			$url = $candidate;
		}
	}
	return $url;
}

/** Compact YouTube brand mark shared by navigation and footer links. */
function cforex_theme_youtube_icon_svg() {
	return '<svg class="cf-youtube-icon" viewBox="0 0 24 24" width="21" height="21" aria-hidden="true" focusable="false"><path fill="#FF0033" d="M23.5 6.2a3.02 3.02 0 0 0-2.12-2.13C19.5 3.55 12 3.55 12 3.55s-7.5 0-9.38.52A3.02 3.02 0 0 0 .5 6.2C0 8.08 0 12 0 12s0 3.92.5 5.8a3.02 3.02 0 0 0 2.12 2.13c1.88.52 9.38.52 9.38.52s7.5 0 9.38-.52a3.02 3.02 0 0 0 2.12-2.13c.5-1.88.5-5.8.5-5.8s0-3.92-.5-5.8Z"/><path fill="#fff" d="m9.55 15.58 6.26-3.58-6.26-3.58v7.16Z"/></svg>';
}

/** Footer social link; channel URL remains editable in CFOREX business settings. */
function cforex_theme_footer_social() {
	$language = cforex_theme_language();
	$url = cforex_theme_youtube_url();
	$labels = array(
		'fa' => array( 'شبکه‌های اجتماعی', 'CFOREX در یوتیوب' ),
		'en' => array( 'Social channels', 'CFOREX on YouTube' ),
		'de' => array( 'Soziale Netzwerke', 'CFOREX auf YouTube' ),
	);
	$copy = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];
	return '<nav class="cf-footer-social" aria-label="' . esc_attr( $copy[0] ) . '"><a class="cf-footer-social__youtube" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $copy[1] ) . '" title="' . esc_attr( $copy[1] ) . '">' . cforex_theme_youtube_icon_svg() . '</a></nav>';
}
add_shortcode( 'cforex_footer_social', 'cforex_theme_footer_social' );

/** Use the exact same configured brand mark in the header and browser tab. */
function cforex_theme_brand_favicon() {
	$icon = get_theme_file_uri( 'assets/images/cforex-mark.svg' );
	$type = 'image/svg+xml';

	if ( function_exists( 'cforex_core_get_settings' ) ) {
		$settings = cforex_core_get_settings();
		$logo_id = isset( $settings['brand_logo_id'] ) ? absint( $settings['brand_logo_id'] ) : 0;
		if ( $logo_id && wp_attachment_is_image( $logo_id ) ) {
			$custom_icon = wp_get_attachment_image_url( $logo_id, 'full' );
			$mime_type = get_post_mime_type( $logo_id );
			if ( $custom_icon && $mime_type ) {
				$icon = $custom_icon;
				$type = sanitize_mime_type( $mime_type );
			}
		}
	}

	echo '<link rel="icon" href="' . esc_url( $icon ) . '" type="' . esc_attr( $type ) . '" sizes="any">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( $icon ) . '">' . "\n";
}
add_action( 'wp_head', 'cforex_theme_brand_favicon', 1 );

/** Register the CFOREX pattern category for the WordPress block inserter. */
function cforex_theme_register_pattern_category() {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category(
			'cforex',
			array( 'label' => __( 'CFOREX Sections', 'cforex' ) )
		);
	}
}
add_action( 'init', 'cforex_theme_register_pattern_category' );



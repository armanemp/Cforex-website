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
	add_theme_support( 'custom-logo', array( 'height' => 64, 'width' => 220, 'flex-height' => true, 'flex-width' => true ) );
	add_editor_style( 'assets/css/editor.css' );
}
add_action( 'after_setup_theme', 'cforex_theme_setup' );

/** Enqueue the theme design system. */
function cforex_theme_assets() {
	$version  = wp_get_theme()->get( 'Version' );
	$css_path = get_theme_file_path( 'assets/css/site.css' );
	$js_path  = get_theme_file_path( 'assets/js/site.js' );
	$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : $version;
	$js_ver   = file_exists( $js_path ) ? (string) filemtime( $js_path ) : $version;

	// A Latin UI family and a native Persian typeface keep all storefront languages consistent.
	wp_enqueue_style(
		'cforex-font-inter',
		'https://fonts.bunny.net/css?family=Inter:400,500,600,700,800,900&display=swap',
		array(),
		null
	);
	wp_enqueue_style(
		'cforex-font-vazirmatn',
		'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css',
		array(),
		'33.003'
	);
	wp_enqueue_style(
		'cforex-theme',
		get_theme_file_uri( 'assets/css/site.css' ),
		array( 'cforex-font-inter', 'cforex-font-vazirmatn' ),
		$css_ver
	);
	wp_enqueue_script( 'cforex-theme', get_theme_file_uri( 'assets/js/site.js' ), array(), $js_ver, true );
}
add_action( 'wp_enqueue_scripts', 'cforex_theme_assets' );

/** Establish early connections to the font providers without changing wp-admin typography. */
function cforex_theme_font_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = array(
			'href'        => 'https://fonts.bunny.net',
			'crossorigin' => 'anonymous',
		);
		$urls[] = array(
			'href'        => 'https://cdn.jsdelivr.net',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'cforex_theme_font_resource_hints', 10, 2 );

/** Add semantic body classes without forcing text direction. */
function cforex_theme_body_classes( $classes ) {
	$classes[] = 'cforex-site';
	$classes[] = 'cforex-lang-' . cforex_theme_language();
	return $classes;
}
add_filter( 'body_class', 'cforex_theme_body_classes' );

/** Resolve the storefront language without changing the WordPress dashboard locale. */
function cforex_theme_language() {
	$language = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : 'fa';
	$language = $language ? sanitize_key( $language ) : 'fa';
	return in_array( $language, array( 'fa', 'en', 'de' ), true ) ? $language : 'en';
}

/** Set the public document language and direction without changing wp-admin. */
function cforex_theme_language_attributes( $output ) {
	if ( is_admin() || function_exists( 'pll_current_language' ) ) {
		return $output;
	}

	$attributes = array(
		'fa' => 'lang="fa-IR" dir="rtl"',
		'en' => 'lang="en-US" dir="ltr"',
		'de' => 'lang="de-DE" dir="ltr"',
	);

	$language = cforex_theme_language();
	return isset( $attributes[ $language ] ) ? $attributes[ $language ] : $attributes['fa'];
}
add_filter( 'language_attributes', 'cforex_theme_language_attributes', 20 );

/** Resolve a CFOREX-managed page for the active public language. */
function cforex_theme_page_url( $page_key, $fallback = '' ) {
	$language = cforex_theme_language();
	if ( class_exists( 'CFOREX_Site_Setup' ) ) {
		$map = CFOREX_Site_Setup::get_page_map();
		$page_id = ! empty( $map[ $language ][ $page_key ] ) ? absint( $map[ $language ][ $page_key ] ) : 0;
		if ( ! $page_id && ! empty( $map['fa'][ $page_key ] ) && function_exists( 'pll_get_post' ) ) {
			$page_id = absint( pll_get_post( absint( $map['fa'][ $page_key ] ), $language ) );
		}
		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			return get_permalink( $page_id );
		}
	}
	return $fallback ? $fallback : '';
}

/** Build translated links that work from every page and follow the active Polylang home URL. */
function cforex_theme_navigation() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array( 'خانه', 'بسته ابزارها', 'ویژگی‌ها', 'پرداخت', 'سؤالات' ),
		'de' => array( 'Startseite', 'Bundle', 'Vorteile', 'Zahlung', 'FAQ' ),
		'en' => array( 'Home', 'Bundle', 'Features', 'Payment', 'FAQ' ),
	);
	$labels = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];
	$home = function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
	$product = cforex_theme_page_url( 'product', $home . '#bundle' );
	$faq = cforex_theme_page_url( 'faq', $home . '#faq' );
	$links = array(
		array( $home, $labels[0] ),
		array( $product, $labels[1] ),
		array( $home . '#features', $labels[2] ),
		array( $home . '#payment', $labels[3] ),
		array( $faq, $labels[4] ),
	);
	$html = '<nav class="cforex-primary-nav" aria-label="' . esc_attr( $labels[0] ) . '"><ul>';
	foreach ( $links as $link ) {
		$html .= '<li><a href="' . esc_url( $link[0] ) . '">' . esc_html( $link[1] ) . '</a></li>';
	}
	$html .= '</ul></nav>';
	return $html;
}
add_shortcode( 'cforex_navigation', 'cforex_theme_navigation' );

/** Accessible mobile menu control with labels in the active public language. */
function cforex_theme_mobile_menu_toggle() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array( 'باز کردن منو', 'بستن منو' ),
		'en' => array( 'Open menu', 'Close menu' ),
		'de' => array( 'Menü öffnen', 'Menü schließen' ),
	);
	$label = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];

	return '<button type="button" class="cf-mobile-menu-toggle" data-cforex-menu-toggle data-open-label="' . esc_attr( $label[0] ) . '" data-close-label="' . esc_attr( $label[1] ) . '" aria-expanded="false" aria-controls="cforex-header-menu" aria-label="' . esc_attr( $label[0] ) . '"><span class="cf-mobile-menu-icon" aria-hidden="true"><i></i><i></i><i></i></span><span class="screen-reader-text">' . esc_html( $label[0] ) . '</span></button>';
}
add_shortcode( 'cforex_mobile_menu_toggle', 'cforex_theme_mobile_menu_toggle' );


/** Render an accessible, page-aware language menu using Polylang's raw API. */
function cforex_theme_language_switcher() {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return '';
	}

	$languages = pll_the_languages(
		array(
			'raw'                    => true,
			'hide_if_empty'          => false,
			'hide_if_no_translation' => false,
		)
	);
	if ( ! is_array( $languages ) || empty( $languages ) ) {
		return '';
	}

	$current_slug = cforex_theme_language();
	$names        = array(
		'fa' => 'فارسی',
		'en' => 'English',
		'de' => 'Deutsch',
	);
	$current_name = isset( $names[ $current_slug ] ) ? $names[ $current_slug ] : strtoupper( $current_slug );
	$items_html   = '';

	foreach ( $languages as $slug => $language ) {
		if ( ! is_array( $language ) ) {
			continue;
		}

		$slug = sanitize_key( ! empty( $language['slug'] ) ? $language['slug'] : $slug );
		if ( ! $slug ) {
			continue;
		}

		$name = isset( $names[ $slug ] ) ? $names[ $slug ] : ( ! empty( $language['name'] ) ? sanitize_text_field( $language['name'] ) : strtoupper( $slug ) );
		$code = strtoupper( $slug );
		$is_current = ! empty( $language['is_current'] ) || $slug === $current_slug;
		$url = ! empty( $language['url'] ) ? $language['url'] : '';

		// If this page has no translation yet, send the visitor to that language's homepage.
		if ( ! $is_current && empty( $language['has_translations'] ) && function_exists( 'pll_home_url' ) ) {
			$url = pll_home_url( $slug );
		}
		if ( ! $url && function_exists( 'pll_home_url' ) ) {
			$url = pll_home_url( $slug );
		}
		if ( ! $url ) {
			continue;
		}

		$locale = ! empty( $language['locale'] ) ? str_replace( '_', '-', sanitize_text_field( $language['locale'] ) ) : $slug;
		$aria_current = $is_current ? ' aria-current="page"' : '';
		$current_class = $is_current ? ' class="is-current"' : '';
		if ( $is_current ) {
			$current_name = $name;
		}

		$items_html .= '<li><a href="' . esc_url( $url ) . '" lang="' . esc_attr( $locale ) . '" hreflang="' . esc_attr( $locale ) . '"' . $aria_current . $current_class . '><span class="cf-language-code">' . esc_html( $code ) . '</span><span class="cf-language-name">' . esc_html( $name ) . '</span>' . ( $is_current ? '<span class="cf-language-check" aria-hidden="true">✓</span>' : '' ) . '</a></li>';
	}

	if ( ! $items_html ) {
		return '';
	}

	$label = cforex_theme_language() === 'fa' ? 'انتخاب زبان' : ( cforex_theme_language() === 'de' ? 'Sprache wählen' : 'Choose language' );
	$html  = '<details class="cforex-language-switcher">';
	$html .= '<summary aria-label="' . esc_attr( $label ) . '"><span class="cf-language-current-code">' . esc_html( strtoupper( $current_slug ) ) . '</span><span class="cf-language-current-name">' . esc_html( $current_name ) . '</span><svg class="cf-language-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m3.5 6 4.5 4 4.5-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></summary>';
	$html .= '<ul class="cf-language-options">' . $items_html . '</ul>';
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
	return '<nav class="footer-links" aria-label="' . esc_attr__( 'Legal and support links', 'cforex' ) . '">' . implode( '<span aria-hidden="true">·</span>', $links ) . '</nav>';
}
add_shortcode( 'cforex_footer_links', 'cforex_theme_footer_links' );

/** Render a compact copyright line in the public storefront language. */
function cforex_theme_footer_copy() {
	$language = cforex_theme_language();
	$messages = array(
		'fa' => 'تمامی حقوق محفوظ است.',
		'en' => 'All rights reserved.',
		'de' => 'Alle Rechte vorbehalten.',
	);
	$message = isset( $messages[ $language ] ) ? $messages[ $language ] : $messages['en'];
	return '<p class="footer-copy">© ' . esc_html( wp_date( 'Y' ) ) . ' CFOREX. ' . esc_html( $message ) . '</p>';
}
add_shortcode( 'cforex_footer_copy', 'cforex_theme_footer_copy' );

/** Localized footer tagline, kept editable as a Shortcode block in the Site Editor. */
function cforex_theme_footer_tagline() {
	$language = cforex_theme_language();
	$messages = array(
		'fa' => 'ابزارهای تخصصی برای MetaTrader 5',
		'en' => 'Specialist tools for MetaTrader 5',
		'de' => 'Spezialisierte Tools für MetaTrader 5',
	);
	$message = isset( $messages[ $language ] ) ? $messages[ $language ] : $messages['fa'];
	return '<p class="cf-footer-tagline">' . esc_html( $message ) . '</p>';
}
add_shortcode( 'cforex_footer_tagline', 'cforex_theme_footer_tagline' );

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



<?php
/**
 * Plugin Name: CFOREX Core
 * Plugin URI: https://github.com/armanemp/Cforex-website
 * Description: CFOREX site setup, Persian administration, EDD/Polylang integration and verified USDT checkout.
 * Version: 2.7.2
 * Requires at least: 6.8
 * Requires PHP: 8.0
 * Author: CFOREX
 * License: GPL-2.0-or-later
 * Text Domain: cforex-core
 * Domain Path: /languages
 *
 * @package CFOREX_Core
 */
defined( 'ABSPATH' ) || exit;

define( 'CFOREX_CORE_VERSION', '2.7.2' );
define( 'CFOREX_CORE_FILE', __FILE__ );
define( 'CFOREX_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'CFOREX_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once CFOREX_CORE_PATH . 'includes/class-polylang-bridge.php';
require_once CFOREX_CORE_PATH . 'includes/class-nowpayments-gateway.php';
require_once CFOREX_CORE_PATH . 'includes/class-site-setup.php';
require_once CFOREX_CORE_PATH . 'includes/class-admin.php';

/**
 * Map visitor countries to the CFOREX language set.
 * Countries with multiple commonly used languages are deliberately left to browser preference.
 */
function cforex_core_country_language_map() {
	return array(
		'fa' => array( 'IR', 'AF' ),
		'en' => array( 'US', 'GB', 'IE', 'AU', 'NZ', 'ZA' ),
		'de' => array( 'DE', 'AT', 'LI' ),
		'es' => array( 'ES', 'MX', 'AR', 'BO', 'CL', 'CO', 'CR', 'CU', 'DO', 'EC', 'GT', 'HN', 'NI', 'PA', 'PE', 'PR', 'PY', 'SV', 'UY', 'VE' ),
		'fr' => array( 'FR', 'BE', 'LU', 'MC', 'SN', 'CI', 'ML', 'BF', 'NE', 'TG', 'BJ', 'CD', 'CG', 'GA', 'GN', 'MG' ),
		'pt' => array( 'BR', 'PT', 'AO', 'MZ' ),
		'ar' => array( 'SA', 'AE', 'QA', 'KW', 'BH', 'OM', 'YE', 'IQ', 'JO', 'LB', 'SY', 'PS', 'EG', 'MA', 'DZ', 'TN', 'LY', 'SD', 'MR' ),
		'ru' => array( 'RU', 'BY', 'KZ', 'KG' ),
		'zh' => array( 'CN', 'SG' ),
		'ja' => array( 'JP' ),
		'tr' => array( 'TR' ),
		'it' => array( 'IT', 'SM', 'VA' ),
		'hi' => array( 'IN' ),
		'id' => array( 'ID' ),
		'nl' => array( 'NL' ),
		'pl' => array( 'PL' ),
		'ko' => array( 'KR' ),
		'vi' => array( 'VN' ),
		'th' => array( 'TH' ),
		'ms' => array( 'MY', 'BN' ),
		'uk' => array( 'UA' ),
	);
}

/** Read the country code from a trusted edge header or a locally configured GeoIP database. */
function cforex_core_detect_visitor_country() {
	$country = '';
	if ( isset( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) {
		$country = strtoupper( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) );
	}
	if ( ! preg_match( '/^[A-Z]{2}$/', $country ) || in_array( $country, array( 'XX', 'T1' ), true ) ) {
		$country = '';
	}

	if ( ! $country && function_exists( 'geoip_detect2_get_info_from_current_ip' ) ) {
		$location = geoip_detect2_get_info_from_current_ip();
		if ( is_object( $location ) && isset( $location->country ) && is_object( $location->country ) && ! empty( $location->country->isoCode ) ) {
			$candidate = strtoupper( sanitize_text_field( $location->country->isoCode ) );
			if ( preg_match( '/^[A-Z]{2}$/', $candidate ) ) {
				$country = $candidate;
			}
		}
	}
	return $country;
}

/**
 * Prefer the IP-derived language only for a first homepage visit.
 * Polylang's own language cookie records manual choice and always wins on return visits.
 */
function cforex_core_geo_preferred_language( $preferred_language ) {
	if ( is_admin() || ! function_exists( 'pll_languages_list' ) ) {
		return $preferred_language;
	}

	$cookie_name = defined( 'PLL_COOKIE' ) ? PLL_COOKIE : 'pll_language';
	if ( $cookie_name && isset( $_COOKIE[ $cookie_name ] ) && '' !== (string) $_COOKIE[ $cookie_name ] ) {
		return $preferred_language;
	}

	$country = cforex_core_detect_visitor_country();
	if ( ! $country ) {
		return $preferred_language;
	}

	$detected_language = '';
	foreach ( cforex_core_country_language_map() as $language => $countries ) {
		if ( in_array( $country, $countries, true ) ) {
			$detected_language = $language;
			break;
		}
	}
	if ( ! $detected_language ) {
		return $preferred_language;
	}

	$active_languages = pll_languages_list( array( 'fields' => 'slug' ) );
	if ( ! is_array( $active_languages ) || ! in_array( $detected_language, $active_languages, true ) ) {
		return $preferred_language;
	}

	// Never redirect a visitor to a language whose homepage is still an untranslated draft.
	$page_map = CFOREX_Site_Setup::get_page_map();
	$home_id  = ! empty( $page_map[ $detected_language ]['home'] ) ? absint( $page_map[ $detected_language ]['home'] ) : 0;
	if ( ! $home_id && absint( get_option( 'page_on_front' ) ) && function_exists( 'pll_get_post' ) ) {
		$home_id = absint( pll_get_post( absint( get_option( 'page_on_front' ) ), $detected_language ) );
	}
	if ( ! $home_id || 'publish' !== get_post_status( $home_id ) ) {
		return $preferred_language;
	}

	return $detected_language;
}
add_filter( 'pll_preferred_language', 'cforex_core_geo_preferred_language', 20 );

/** Return normalized settings with secure, non-public defaults. */
function cforex_core_get_settings() {
	$defaults = array(
		'download_id'          => 0,
		'nowpayments_api_key'  => '',
		'ipn_secret'           => '',
		'payment_enabled'      => 0,
		'support_email'        => '',
		'business_name'        => '',
		'legal_name'           => '',
		'registered_address'   => '',
		'business_country'     => '',
		'registration_number'  => '',
		'vat_number'           => '',
		'youtube_url'          => 'https://www.youtube.com/results?search_query=CFOREX+Atlas',
		'hero_visual_mode'     => 'image',
		'hero_visual_image_id' => 0,
	);
	$settings = get_option( 'cforex_core_settings', array() );
	return wp_parse_args( is_array( $settings ) ? $settings : array(), $defaults );
}

/** Return a localized public-facing string while keeping wp-admin Persian. */
/** Concise, consistent product summary for all three storefront languages. */
function cforex_core_product_summary_text() {
	return cforex_core_public_text(
		'سه اندیکاتور Market Signals، Smart Zones و Candle Timer، به‌همراه اکسپرت Position Manager M1 برای MetaTrader 5.',
		'Three indicators—Market Signals, Smart Zones and Candle Timer—plus the Position Manager M1 EA for MetaTrader 5.',
		'Drei Indikatoren – Market Signals, Smart Zones und Candle Timer – sowie der Position Manager M1 für MetaTrader 5.'
	);
}

/** Render the same short summary on every localized EDD product page. */
function cforex_core_product_summary_shortcode() {
	return '<div class="cf-product-content__summary"><p>' . esc_html( cforex_core_product_summary_text() ) . '</p></div>';
}
add_shortcode( 'cforex_product_summary', 'cforex_core_product_summary_shortcode' );

/** Keep the configured EDD download summary localized even when Site Editor templates are overridden. */
function cforex_core_localize_bundle_download_content( $content ) {
	if ( is_admin() || ! is_singular( 'download' ) || ! function_exists( 'cforex_core_get_localized_download_id' ) ) {
		return $content;
	}
	$current_download_id = absint( get_queried_object_id() );
	$configured_download_id = absint( cforex_core_get_localized_download_id() );
	if ( ! $current_download_id || $current_download_id !== $configured_download_id ) {
		return $content;
	}
	return cforex_core_product_summary_shortcode();
}
add_filter( 'the_content', 'cforex_core_localize_bundle_download_content', 7 );


function cforex_core_public_text( $fa, $en, $de ) {
	$language = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : 'fa';
	if ( 'fa' === $language || ! $language ) {
		return $fa;
	}
	if ( 'de' === $language ) {
		return $de;
	}
	// Until a dedicated translation is supplied, use the international fallback rather than Persian copy.
	return $en;
}

/** Check if the configured product is a published EDD Download. */
function cforex_core_bundle_is_ready() {
	$settings = cforex_core_get_settings();
	$download_id = absint( $settings['download_id'] );
	return $download_id > 0 && 'publish' === get_post_status( $download_id ) && 'download' === get_post_type( $download_id );
}

/** Check whether the owner enabled every CFOREX network in EDD settings. */
function cforex_core_edd_gateways_enabled() {
	if ( ! function_exists( 'edd_is_gateway_active' ) ) {
		return false;
	}
	foreach ( array( 'cforex_usdt_trc20', 'cforex_usdt_erc20', 'cforex_usdt_bsc' ) as $gateway ) {
		if ( ! edd_is_gateway_active( $gateway ) ) {
			return false;
		}
	}
	return true;
}

/** Report why live checkout is not ready yet. */
function cforex_core_gateway_readiness() {
	$settings = cforex_core_get_settings();
	if ( ! function_exists( 'edd_get_currency' ) ) {
		return 'افزونه Easy Digital Downloads نصب و فعال نیست.';
	}
	if ( ! class_exists( '\\EDD\\Gateways\\Gateway' ) ) {
		return 'نسخه EDD باید با درگاه‌های کلاس‌محور CFOREX سازگار باشد.';
	}
	if ( empty( $settings['download_id'] ) || ! cforex_core_bundle_is_ready() ) {
		return 'شناسه محصول منتشرشده بسته MT5 در EDD ثبت نشده است.';
	}
	if ( ! cforex_core_bundle_purchase_is_ready( absint( $settings['download_id'] ) ) ) {
		return 'سه قیمت معتبر، فایل ZIP اختصاصی هر پلن و حالت انتخاب یک پلن در EDD باید تکمیل شوند.';
	}
	$checkout_page = absint( edd_get_option( 'purchase_page', 0 ) );
	if ( ! $checkout_page || 'publish' !== get_post_status( $checkout_page ) ) return 'صفحه Checkout فروشگاه ایجاد یا منتشر نشده است.';
	if ( empty( $settings['nowpayments_api_key'] ) || empty( $settings['ipn_secret'] ) ) {
		return 'اطلاعات API و IPN درگاه پرداخت تکمیل نشده است.';
	}
	if ( function_exists( 'edd_is_test_mode' ) && edd_is_test_mode() ) {
		return 'حالت آزمایشی EDD فعال است؛ پرداخت واقعی در این حالت غیرفعال می‌ماند.';
	}
	$scheme = wp_parse_url( home_url(), PHP_URL_SCHEME );
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$local_hosts = array( 'localhost', '127.0.0.1', '::1' );
	if (
		'https' !== strtolower( (string) $scheme ) ||
		in_array( strtolower( (string) $host ), $local_hosts, true ) ||
		( $host && ( false !== strpos( $host, '.local' ) || false !== strpos( $host, '.test' ) ) )
	) {
		return 'برای دریافت IPN واقعی، سایت باید روی دامنه عمومی و HTTPS در دسترس باشد.';
	}
	return '';
}

/** Resolve the translated product ID when Polylang has a translation. */
function cforex_core_get_localized_download_id() {
	$settings = cforex_core_get_settings();
	$download_id = absint( $settings['download_id'] );
	if ( $download_id && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		$translated_id = absint( pll_get_post( $download_id, pll_current_language( 'slug' ) ) );
		if ( $translated_id ) {
			$download_id = $translated_id;
		}
	}
	return $download_id;
}

/** Resolve the translated EDD checkout page for the active language. */
function cforex_core_get_checkout_url() {
	if ( ! function_exists( 'edd_get_checkout_uri' ) ) {
		return home_url( '/' );
	}
	$page_id = function_exists( 'edd_get_option' ) ? absint( edd_get_option( 'purchase_page', 0 ) ) : 0;
	if ( $page_id && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		$translated_id = absint( pll_get_post( $page_id, pll_current_language( 'slug' ) ) );
		if ( $translated_id ) {
			$page_id = $translated_id;
		}
	}
	return $page_id ? get_permalink( $page_id ) : edd_get_checkout_uri();
}

/** Resolve the translated EDD confirmation page for the active language. */
function cforex_core_get_success_url() {
	if ( ! function_exists( 'edd_get_success_page_uri' ) || ! function_exists( 'edd_get_option' ) ) {
		return home_url( '/' );
	}
	$page_id = absint( edd_get_option( 'confirmation_page', edd_get_option( 'success_page', 0 ) ) );
	if ( $page_id && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		$translated_id = absint( pll_get_post( $page_id, pll_current_language( 'slug' ) ) );
		if ( $translated_id ) {
			$page_id = $translated_id;
		}
	}
	return $page_id ? get_permalink( $page_id ) : edd_get_success_page_uri();
}

/** Resolve the product page so every purchase path requires an explicit plan choice. */
function cforex_core_get_bundle_url() {
	$page_map = get_option( 'cforex_core_page_map', array() );
	$language = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : '';
	$default_language = function_exists( 'pll_default_language' ) ? pll_default_language( 'slug' ) : 'fa';
	$product_page_id = 0;

	if ( is_array( $page_map ) ) {
		if ( $language && ! empty( $page_map[ $language ]['product'] ) ) {
			$product_page_id = absint( $page_map[ $language ]['product'] );
		}
		if ( ! $product_page_id && $default_language && ! empty( $page_map[ $default_language ]['product'] ) ) {
			$product_page_id = absint( $page_map[ $default_language ]['product'] );
		}
	}

	return $product_page_id ? get_permalink( $product_page_id ) : home_url( '/product/' );
}

/** Return the real EDD price; never display a fabricated placeholder. */
function cforex_core_get_bundle_price_html() {
	$download_id = cforex_core_get_localized_download_id();
	if ( ! function_exists( 'edd_get_download_price' ) || ! cforex_core_bundle_is_ready() || ! $download_id ) {
		return '';
	}
	$price = edd_get_download_price( $download_id );
	if ( function_exists( 'edd_currency_filter' ) && function_exists( 'edd_format_amount' ) ) {
		return edd_currency_filter( edd_format_amount( $price ) );
	}
	return esc_html( number_format_i18n( (float) $price, 2 ) );
}

/** Return EDD variable-price options. EDD remains the single source of truth for plans and amounts. */
function cforex_core_get_bundle_variable_prices( $download_id ) {
	if ( ! $download_id || ! function_exists( 'edd_has_variable_prices' ) || ! function_exists( 'edd_get_variable_prices' ) || ! edd_has_variable_prices( $download_id ) ) {
		return array();
	}
	$prices = edd_get_variable_prices( $download_id );
	return is_array( $prices ) ? $prices : array();
}

/** Validate that EDD option order, names and positive amounts match the three public plans. */
function cforex_core_bundle_plans_are_ready( $download_id ) {
	if ( ! $download_id || ! cforex_core_bundle_is_ready() ) {
		return false;
	}
	$prices = cforex_core_get_bundle_variable_prices( $download_id );
	if ( 3 !== count( $prices ) ) {
		return false;
	}

	$accepted_names = array(
		array( '۱ ماهه', 'یک ماهه', '1 month', '30 days', 'monthly', '1 monat', '30 tage', 'monatlich' ),
		array( '۱ ساله', 'یک ساله', '1 year', '365 days', 'annual', 'yearly', '1 jahr', '365 tage', 'jährlich' ),
		array( 'نامحدود', 'دائمی', 'lifetime', 'unlimited', 'perpetual', 'unbegrenzt', 'dauerhaft' ),
	);

	foreach ( array_values( $prices ) as $index => $price ) {
		if ( ! is_array( $price ) || ! isset( $price['amount'], $price['name'] ) || (float) $price['amount'] <= 0 ) {
			return false;
		}
		$name = trim( (string) $price['name'] );
		$name = str_replace( "\u{200C}", '', $name );
		$name = function_exists( 'mb_strtolower' ) ? mb_strtolower( $name, 'UTF-8' ) : strtolower( $name );
		$name = preg_replace( '/\\s+/u', ' ', $name );
		$aliases = array_map(
			static function ( $alias ) {
				$alias = str_replace( "\u{200C}", '', $alias );
				$alias = function_exists( 'mb_strtolower' ) ? mb_strtolower( $alias, 'UTF-8' ) : strtolower( $alias );
				return preg_replace( '/\\s+/u', ' ', trim( $alias ) );
			},
			$accepted_names[ $index ]
		);
		if ( ! in_array( $name, $aliases, true ) ) {
			return false;
		}
	}
	return true;
}

/** Require one correctly assigned customer ZIP for every public price option. */
function cforex_core_bundle_plan_files_are_ready( $download_id ) {
	if ( ! $download_id || ! cforex_core_bundle_plans_are_ready( $download_id ) ) return false;
	$prices = cforex_core_get_bundle_variable_prices( $download_id );
	$files = get_post_meta( $download_id, 'edd_download_files', true );
	if ( ! is_array( $files ) || empty( $files ) ) return false;
	$assigned_files = array();
	foreach ( array_keys( $prices ) as $price_id ) {
		$assigned = false;
		foreach ( $files as $file ) {
			if ( ! is_array( $file ) || ! isset( $file['condition'] ) || (string) $price_id !== (string) $file['condition'] ) continue;
			if ( empty( $file['file'] ) && empty( $file['attachment_id'] ) ) continue;
			$file_reference = ! empty( $file['file'] ) ? trim( (string) $file['file'] ) : 'attachment:' . absint( $file['attachment_id'] );
			if ( isset( $assigned_files[ $file_reference ] ) ) return false;
			$assigned_files[ $file_reference ] = true;
			$assigned = true;
			break;
		}
		if ( ! $assigned ) return false;
	}
	return true;
}

/** Require EDD single-price-option mode for the one-bundle store. */
function cforex_core_bundle_single_option_mode_is_ready( $download_id ) {
	if ( ! $download_id ) return false;
	if ( function_exists( 'edd_single_price_option_mode' ) ) return (bool) edd_single_price_option_mode( $download_id );
	return (bool) get_post_meta( $download_id, '_edd_price_options_mode', true );
}

/** All conditions required before the public plan buttons become active. */
function cforex_core_bundle_purchase_is_ready( $download_id ) {
	return cforex_core_bundle_plans_are_ready( $download_id )
		&& cforex_core_bundle_plan_files_are_ready( $download_id )
		&& cforex_core_bundle_single_option_mode_is_ready( $download_id );
}


/** Render EDD plan choices with per-tier, direct-to-checkout links. */
function cforex_core_get_bundle_plan_cards_html( $download_id ) {
	$prices = cforex_core_get_bundle_variable_prices( $download_id );
	$price_ids = array_keys( $prices );
	$prices_ready = cforex_core_bundle_plans_are_ready( $download_id );
	$files_ready = cforex_core_bundle_plan_files_are_ready( $download_id );
	$single_mode_ready = cforex_core_bundle_single_option_mode_is_ready( $download_id );
	$store_settings = cforex_core_get_settings();
	$purchase_ready = ! empty( $store_settings['payment_enabled'] ) && cforex_core_edd_gateways_enabled() && $prices_ready && $files_ready && $single_mode_ready && '' === cforex_core_gateway_readiness();
	$plans = array(
		array( 'name' => cforex_core_public_text( 'ماهانه', 'Monthly', 'Monatlich' ), 'subtitle' => cforex_core_public_text( 'دسترسی ۳۰ روزه', '30-day access', '30 Tage Zugriff' ), 'duration' => cforex_core_public_text( '۳۰ روز', '30 days', '30 Tage' ) ),
		array( 'name' => cforex_core_public_text( 'سالانه', 'Annual', 'Jährlich' ), 'subtitle' => cforex_core_public_text( 'دسترسی ۳۶۵ روزه', '365-day access', '365 Tage Zugriff' ), 'duration' => cforex_core_public_text( '۳۶۵ روز', '365 days', '365 Tage' ) ),
		array( 'name' => cforex_core_public_text( 'دائمی', 'Lifetime', 'Dauerhaft' ), 'subtitle' => cforex_core_public_text( 'پرداخت یک‌باره', 'One-time purchase', 'Einmaliger Kauf' ), 'duration' => cforex_core_public_text( 'بدون محدودیت زمانی', 'No time limit', 'Ohne zeitliche Begrenzung' ) ),
	);
	$button_label = cforex_core_public_text( 'خرید پلن', 'Buy plan', 'Tarif kaufen' );
	$pending_label = cforex_core_public_text( 'قیمت ثبت نشده', 'Price not set', 'Preis nicht festgelegt' );
	$pending_button = cforex_core_public_text( 'در حال آماده‌سازی خرید', 'Preparing checkout', 'Checkout wird vorbereitet' );
	$cards = '';
	foreach ( $plans as $index => $plan ) {
		$price_html = '<span class="cf-plan-card__pending">' . esc_html( $pending_label ) . '</span>';
		$button_html = '<span class="cf-plan-card__status">' . esc_html( $pending_button ) . '</span>';
		$card_class = 'cf-plan-card is-coming-soon';
		if ( $prices_ready && isset( $price_ids[ $index ] ) ) {
			$price_id = $price_ids[ $index ];
			$amount = (float) $prices[ $price_id ]['amount'];
			$formatted = function_exists( 'edd_currency_filter' ) && function_exists( 'edd_format_amount' ) ? edd_currency_filter( edd_format_amount( $amount ) ) : esc_html( number_format_i18n( $amount, 2 ) );
			$price_html = '<strong class="cf-plan-card__price">' . wp_kses_post( $formatted ) . '</strong>';
			$card_class = 'cf-plan-card';
			if ( $purchase_ready ) {
				$purchase_url = add_query_arg( array( 'edd_action' => 'add_to_cart', 'download_id' => absint( $download_id ), 'edd_options[price_id]' => absint( $price_id ) ), cforex_core_get_checkout_url() );
				$button_html = '<a class="edd-submit button cf-plan-card__button" href="' . esc_url( $purchase_url ) . '">' . esc_html( $button_label ) . '</a>';
			}
		}
		$cards .= '<li class="' . esc_attr( $card_class ) . '"><div class="cf-plan-card__top"><span class="cf-plan-card__name">' . esc_html( $plan['name'] ) . '</span>' . $price_html . '</div><p class="cf-plan-card__subtitle">' . esc_html( $plan['subtitle'] ) . '</p><p class="cf-plan-card__duration">' . esc_html( $plan['duration'] ) . '</p>' . $button_html . '</li>';
	}
	$shared_note = cforex_core_public_text( 'هر پلن شامل سه اندیکاتور و یک اکسپرت برای MetaTrader 5 است.', 'Every plan includes three indicators and one Expert Advisor for MetaTrader 5.', 'Jeder Tarif umfasst drei Indikatoren und einen Expert Advisor für MetaTrader 5.' );
	$guide_note = cforex_core_public_text( 'راهنمای نصب همراه بسته ارائه می‌شود.', 'An installation guide is included.', 'Eine Installationsanleitung ist enthalten.' );
	return '<section class="cf-plan-section"><ul class="cf-plan-grid" aria-label="' . esc_attr( cforex_core_public_text( 'پلن‌های CFOREX Atlas', 'CFOREX Atlas plans', 'CFOREX Atlas-Tarife' ) ) . '">' . $cards . '</ul><p class="cf-plan-grid__shared-note">' . esc_html( $shared_note ) . '</p><p class="cf-plan-guide-link">' . esc_html( $guide_note ) . '</p></section>';
}

/** Render the configured product catalogue card. */
/** Render the configured product catalogue card with concise localized copy. */
function cforex_core_product_catalog_shortcode() {
	$download_id = cforex_core_get_localized_download_id();
	$configured = function_exists( 'edd_get_download_price' ) && cforex_core_bundle_is_ready() && $download_id > 0;
	$title = $configured ? get_the_title( $download_id ) : 'CFOREX Atlas';
	$description = cforex_core_product_summary_text();
	$purchase_options = cforex_core_get_bundle_plan_cards_html( $download_id );

	return '<article class="cf-card cf-store-product"><p class="cf-eyebrow">' . esc_html__( 'CFOREX ATLAS · METATRADER 5', 'cforex-core' ) . '</p><h2>' . esc_html( $title ) . '</h2><div class="cf-store-product__description"><p>' . esc_html( $description ) . '</p></div>' . $purchase_options . '</article>';
}

/** Render the purchase panel for the one configured bundle. */
function cforex_core_purchase_panel_shortcode() {
	$download_id = cforex_core_get_localized_download_id();
	return cforex_core_get_bundle_plan_cards_html( $download_id );
}

/** Render only an address configured by the store owner; do not invent contact data. */
function cforex_core_support_email_shortcode() {
	$settings = cforex_core_get_settings();
	$email = sanitize_email( $settings['support_email'] );
	if ( ! $email || ! is_email( $email ) ) {
		return '<span class="cf-contact-address">' . esc_html( cforex_core_public_text( 'نشانی رسمی پشتیبانی در تنظیمات CFOREX ثبت نشده است.', 'The official support email has not been configured.', 'Die offizielle Support-E-Mail wurde noch nicht eingerichtet.' ) ) . '</span>';
	}
	return '<a class="cf-contact-address" href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>';
}

/** Register frontend shortcodes used inside editable WordPress Shortcode blocks. */
function cforex_core_register_shortcodes() {
	add_shortcode( 'cforex_product_catalog', 'cforex_core_product_catalog_shortcode' );
	add_shortcode( 'cforex_purchase_panel', 'cforex_core_purchase_panel_shortcode' );
	add_shortcode( 'cforex_support_email', 'cforex_core_support_email_shortcode' );
}
add_action( 'init', 'cforex_core_register_shortcodes', 20 );

/** Activate the custom core without deleting any content on deactivation. */
function cforex_core_activate() {
	if ( ! get_option( 'cforex_core_settings' ) ) {
		add_option( 'cforex_core_settings', array(), '', false );
	}
	CFOREX_Site_Setup::create_pages();
}
register_activation_hook( CFOREX_CORE_FILE, 'cforex_core_activate' );

/** Boot integrations after all plugins are loaded. */
function cforex_core_init() {
	load_plugin_textdomain( 'cforex-core', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	CFOREX_Polylang_Bridge::instance();
	add_action( 'init', array( 'CFOREX_Site_Setup', 'ensure_edd_store_pages' ), 6 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'synchronize_primary_language_pages' ), 7 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_position_manager_copy' ), 99 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_branding' ), 101 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_hero_chart' ), 102 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_marketing_layout' ), 100 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_smart_trading_content' ), 103 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_suite_copy' ), 104 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_independent_plans_copy' ), 105 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_repair_numbered_copy' ), 106 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_customer_facing_copy' ), 107 );
	add_filter( 'the_content', array( 'CFOREX_Site_Setup', 'repair_atlas_numbered_copy_content' ), 7 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_suite_copy' ), 104 );
	if ( class_exists( '\\EDD\\Gateways\\Gateway' ) ) {
		require_once CFOREX_CORE_PATH . 'includes/class-edd-gateway-classes.php';
	}
	CFOREX_NowPayments_Gateway::instance();
	if ( is_admin() ) {
		CFOREX_Admin::instance();
	}
}
add_action( 'plugins_loaded', 'cforex_core_init', 20 );

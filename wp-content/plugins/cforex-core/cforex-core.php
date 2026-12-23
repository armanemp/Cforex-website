<?php
/**
 * Plugin Name: CFOREX Core
 * Plugin URI: https://github.com/armanemp/Cforex-website
 * Description: CFOREX site setup, Persian administration, EDD/Polylang integration and verified USDT checkout.
 * Version: 2.8.71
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

define( 'CFOREX_CORE_VERSION', '2.8.71' );
define( 'CFOREX_CORE_FILE', __FILE__ );
define( 'CFOREX_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'CFOREX_CORE_URL', plugin_dir_url( __FILE__ ) );

/**
 * One-time retirement of the hosted NOWPayments integration.
 * Keep historical order metadata for audit, but remove obsolete credentials and queued jobs.
 */
function cforex_core_migrate_direct_usdt_gateway() {
	if ( get_option( 'cforex_core_direct_usdt_migration_v1' ) ) {
		update_option( 'cforex_core_direct_usdt_migration_v1', 1, true );
		return;
	}
	$settings = get_option( 'cforex_core_settings', array() );
	if ( is_array( $settings ) ) {
		unset( $settings['nowpayments_api_key'], $settings['ipn_secret'] );
		update_option( 'cforex_core_settings', $settings, true );
	}
	if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
		wp_clear_scheduled_hook( 'cforex_process_nowpayments_ipn' );
	}
	update_option( 'cforex_core_direct_usdt_migration_v1', 1, true );
}
add_action( 'plugins_loaded', 'cforex_core_migrate_direct_usdt_gateway', 1 );


/** Enforce whole-dollar precision for all Easy Digital Downloads amounts. */
function cforex_core_edd_zero_price_decimals( $decimals, $amount = null, $currency = null ) {
	return 0;
}
add_filter( 'edd_sanitize_amount_decimals', 'cforex_core_edd_zero_price_decimals', 99, 2 );
add_filter( 'edd_format_amount_decimals', 'cforex_core_edd_zero_price_decimals', 99, 3 );

require_once CFOREX_CORE_PATH . 'includes/class-polylang-bridge.php';
require_once CFOREX_CORE_PATH . 'includes/class-site-setup.php';
require_once CFOREX_CORE_PATH . 'includes/class-admin.php';
require_once CFOREX_CORE_PATH . 'includes/class-product-admin.php';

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
	if (
		is_admin() ||
		( ! is_front_page() && ! is_home() ) ||
		! function_exists( 'pll_languages_list' )
	) {
		return $preferred_language;
	}

	// A language encoded in the current Polylang URL always wins. Geo preference
	// is only a first-visit homepage hint and must never override a manual choice.
	if ( function_exists( 'pll_current_language' ) && function_exists( 'pll_default_language' ) ) {
		$current_language = pll_current_language( 'slug' );
		$default_language = pll_default_language( 'slug' );
		if ( $current_language && $default_language && $current_language !== $default_language ) {
			return $preferred_language;
		}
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
		'payment_enabled'      => 0,
		'support_email'        => '',
		'business_name'        => '',
		'legal_name'           => '',
		'registered_address'   => '',
		'business_country'     => '',
		'registration_number'  => '',
		'vat_number'           => '',
		'youtube_url'          => 'https://www.youtube.com/results?search_query=CFOREX+MT5',
		'hero_visual_mode'     => 'image',
		'hero_visual_image_id' => 0,
		'brand_logo_id'        => 0,
	);
	$stored = get_option( 'cforex_core_settings', array() );
	return wp_parse_args( is_array( $stored ) ? $stored : array(), $defaults );
}

/**
 * Convert small, frequently-read CFOREX options to WordPress's autoloaded option cache.
 * Existing values are preserved; the migration flag is itself autoloaded.
 */
function cforex_core_autoload_hot_options() {
	$migration_flag = 'cforex_core_hot_option_autoload_v1';
	if ( get_option( $migration_flag ) ) {
		update_option( $migration_flag, 1, true );
		return;
	}

	$settings = get_option( 'cforex_core_settings', null );
	if ( null === $settings ) {
		$settings = cforex_core_get_settings();
	}
	if ( is_array( $settings ) ) {
		update_option( 'cforex_core_settings', $settings, true );
	}

	$page_map = get_option( 'cforex_core_page_map', null );
	if ( null === $page_map ) {
		$page_map = array();
	}
	if ( is_array( $page_map ) ) {
		update_option( 'cforex_core_page_map', $page_map, true );
	}

	foreach ( array( 'cforex_core_direct_usdt_migration_v1', 'cforex_core_edd_page_translation_signature' ) as $option_name ) {
		$value = get_option( $option_name, null );
		if ( null !== $value ) {
			update_option( $option_name, $value, true );
		}
	}

	update_option( $migration_flag, 1, true );
}
add_action( 'plugins_loaded', 'cforex_core_autoload_hot_options', 2 );

/** Get a translated commerce string for the active Polylang locale. */
function cforex_core_commerce_text( $key ) {
	static $translations = null;
	if ( null === $translations ) {
		$file = CFOREX_CORE_PATH . 'includes/data/multilingual-commerce-copy.php';
		$translations = is_readable( $file ) ? require $file : array();
		if ( ! is_array( $translations ) ) {
			$translations = array();
		}
	}
	$language = '';
	if ( function_exists( 'pll_get_post_language' ) ) {
		$queried_id = function_exists( 'get_queried_object_id' ) ? absint( get_queried_object_id() ) : 0;
		if ( $queried_id ) {
			$language = (string) pll_get_post_language( $queried_id, 'slug' );
		}
	}
	if ( ! $language && function_exists( 'pll_current_language' ) ) {
		$language = (string) pll_current_language( 'slug' );
	}
	if ( ! $language ) {
		$language = 'en';
	}
	if ( isset( $translations[ $language ][ $key ] ) && is_string( $translations[ $language ][ $key ] ) ) {
		return $translations[ $language ][ $key ];
	}
	return isset( $translations['en'][ $key ] ) && is_string( $translations['en'][ $key ] )
		? $translations['en'][ $key ]
		: '';
}

/** Localized short product summary used by every EDD download translation. */
function cforex_core_product_summary_text() {
	return cforex_core_commerce_text( 'product_summary' );
}

/** Check if the configured product is a published EDD Download. */
function cforex_core_bundle_is_ready() {
	$settings = cforex_core_get_settings();
	$download_id = absint( $settings['download_id'] );
	return $download_id > 0 && 'publish' === get_post_status( $download_id ) && 'download' === get_post_type( $download_id );
}

/** Check whether the owner enabled every CFOREX network in EDD settings. */
function cforex_core_edd_gateways_enabled() {
	if ( ! function_exists( 'edd_is_gateway_active' ) ) return false;
	foreach ( array( 'dusdt_tron', 'dusdt_ethereum', 'dusdt_bsc' ) as $gateway ) {
		if ( ! edd_is_gateway_active( $gateway ) ) return false;
	}
	return true;
}

/** Report why live checkout is not ready yet. */
function cforex_core_gateway_readiness() {
	$settings = cforex_core_get_settings();
	if ( ! function_exists( 'edd_get_currency' ) ) return 'افزونه Easy Digital Downloads نصب و فعال نیست.';
	if ( ! class_exists( '\\EDD\\Gateways\\Gateway' ) ) return 'نسخه EDD باید با درگاه‌های کلاس‌محور سازگار باشد.';
	if ( 'USD' !== strtoupper( (string) edd_get_currency() ) ) return 'واحد پول فروشگاه EDD باید USD باشد.';
	if ( ! class_exists( 'DUSDT_Settings' ) ) return 'افزونه مستقل Direct USDT Gateway نصب و فعال نیست.';
	$checks = DUSDT_Settings::global_checks();
	foreach ( array( 'https', 'database', 'live', 'cart', 'checkout', 'confirmation', 'receipt' ) as $key ) {
		if ( empty( $checks[ $key ]['ok'] ) ) {
			return 'پیش‌نیاز ' . $checks[ $key ]['label'] . ' کامل نیست: ' . $checks[ $key ]['detail'];
		}
	}
	if ( ! DUSDT_Settings::all_networks_ready() ) return 'برای هر سه شبکه، گزینه فعال‌سازی، RPC امن و حداقل یک آدرس دریافت استفاده‌نشده را تنظیم کن.';
	if ( ! cforex_core_edd_gateways_enabled() ) return 'هر سه روش پرداخت TRC20، ERC20 و BEP20 را در تنظیمات Payments افزونه EDD فعال کن.';
	if ( empty( $settings['download_id'] ) || ! cforex_core_bundle_is_ready() ) return 'شناسه محصول منتشرشده بسته MT5 در EDD ثبت نشده است.';
	if ( ! cforex_core_bundle_price_is_ready( absint( $settings['download_id'] ) ) ) return 'برای محصول یک قیمت ثابت مثبت ثبت و Variable Pricing در EDD غیرفعال شود.';
	if ( ! cforex_core_bundle_file_is_ready( absint( $settings['download_id'] ) ) ) return 'یک فایل ZIP معتبر را از پنل محصول بارگذاری کن؛ فایل فقط در پوشه خصوصی خارج از public root ذخیره و با روش Direct در EDD تحویل می‌شود.';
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

/** Return all translated IDs for the single purchasable CFOREX Atlas download. */
function cforex_core_get_bundle_download_ids() {
	$settings = cforex_core_get_settings();
	$download_id = isset( $settings['download_id'] ) ? absint( $settings['download_id'] ) : 0;
	if ( ! $download_id ) {
		return array();
	}

	$download_ids = array( $download_id );
	if ( function_exists( 'pll_languages_list' ) && function_exists( 'pll_get_post' ) ) {
		foreach ( (array) pll_languages_list( array( 'fields' => 'slug' ) ) as $language ) {
			$translated_id = absint( pll_get_post( $download_id, sanitize_key( $language ) ) );
			if ( $translated_id ) {
				$download_ids[] = $translated_id;
			}
		}
	}

	return array_values( array_unique( array_map( 'absint', $download_ids ) ) );
}

/** Determine whether any language version of the one CFOREX product is in the cart. */
function cforex_core_cart_contains_bundle() {
	if ( ! function_exists( 'edd_get_cart_contents' ) ) {
		return false;
	}

	$allowed_ids = cforex_core_get_bundle_download_ids();
	foreach ( (array) edd_get_cart_contents() as $item ) {
		$item_id = is_array( $item ) && isset( $item['id'] ) ? absint( $item['id'] ) : 0;
		if ( $item_id && in_array( $item_id, $allowed_ids, true ) ) {
			return true;
		}
	}

	return false;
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

/** Resolve the translated customer account / order history page. */
function cforex_core_get_purchase_history_url() {
	if ( ! function_exists( 'edd_get_option' ) ) {
		return home_url( '/' );
	}
	$page_id = absint( edd_get_option( 'purchase_history_page', 0 ) );
	if ( $page_id && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		$translated_id = absint( pll_get_post( $page_id, pll_current_language( 'slug' ) ) );
		if ( $translated_id ) {
			$page_id = $translated_id;
		}
	}
	return $page_id ? get_permalink( $page_id ) : home_url( '/' );
}

/** Resolve the native EDD shopping-cart page for the current Polylang locale. */
function cforex_core_get_cart_url() {
	if ( ! function_exists( 'edd_get_option' ) ) {
		return home_url( '/' );
	}

	$page_id = absint( edd_get_option( 'cart_page', 0 ) );
	if ( $page_id && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		$translated_id = absint( pll_get_post( $page_id, pll_current_language( 'slug' ) ) );
		if ( $translated_id ) {
			$page_id = $translated_id;
		}
	}

	return $page_id ? get_permalink( $page_id ) : home_url( '/' );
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

/** Read the standard fixed EDD price from its public download model. */
function cforex_core_get_bundle_price( $download_id ) {
	$download_id = absint( $download_id );
	if ( ! $download_id || 'download' !== get_post_type( $download_id ) ) {
		return 0.0;
	}
	$download = function_exists( 'edd_get_download' ) ? edd_get_download( $download_id ) : false;
	$amount = is_object( $download ) && method_exists( $download, 'get_price' )
		? $download->get_price()
		: ( function_exists( 'edd_get_download_price' ) ? edd_get_download_price( $download_id ) : get_post_meta( $download_id, 'edd_price', true ) );
	if ( function_exists( 'edd_sanitize_amount' ) ) {
		$amount = edd_sanitize_amount( $amount );
	}
	return is_numeric( $amount ) ? max( 0, (float) $amount ) : 0.0;
}

/** Require a positive fixed price and ensure EDD Variable Pricing is disabled. */
function cforex_core_bundle_price_is_ready( $download_id ) {
	$download_id = absint( $download_id );
	if ( ! $download_id || 'download' !== get_post_type( $download_id ) ) {
		return false;
	}
	$download = function_exists( 'edd_get_download' ) ? edd_get_download( $download_id ) : false;
	if ( is_object( $download ) && method_exists( $download, 'has_variable_prices' ) && $download->has_variable_prices() ) {
		return false;
	}
	if ( function_exists( 'edd_has_variable_prices' ) && edd_has_variable_prices( $download_id ) ) {
		return false;
	}
	if ( '1' === (string) get_post_meta( $download_id, '_variable_pricing', true ) ) {
		return false;
	}
	return cforex_core_get_bundle_price( $download_id ) > 0;
}

/**
 * Resolve private CFOREX download storage outside the public document root.
 */
function cforex_core_private_download_directory( $create = false ) {
	$document_root = isset( $_SERVER['DOCUMENT_ROOT'] ) ? realpath( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) : false;
	if ( ! $document_root || ! is_dir( $document_root ) ) {
		return '';
	}

	$base = trailingslashit( dirname( $document_root ) ) . '.cforex-private-downloads';
	$site_key = substr( hash( 'sha256', home_url( '/' ) ), 0, 20 );
	$target = trailingslashit( $base ) . $site_key;
	if ( $create && ! is_dir( $target ) && ! wp_mkdir_p( $target ) ) {
		return '';
	}

	$real_directory = realpath( $target );
	if ( ! $real_directory || ! is_dir( $real_directory ) || ! is_readable( $real_directory ) ) {
		return '';
	}

	$root_normalized = trailingslashit( wp_normalize_path( $document_root ) );
	$directory_normalized = trailingslashit( wp_normalize_path( $real_directory ) );
	if ( '\\' === DIRECTORY_SEPARATOR ) {
		$root_normalized = strtolower( $root_normalized );
		$directory_normalized = strtolower( $directory_normalized );
	}
	if ( 0 === strpos( $directory_normalized, $root_normalized ) ) {
		return '';
	}

	return trailingslashit( $real_directory );
}

/** Confirm a ZIP is a real, readable file inside the non-public CFOREX store. */
function cforex_core_is_private_download_file( $file_path ) {
	$directory = cforex_core_private_download_directory();
	$real_file = is_string( $file_path ) && '' !== $file_path ? realpath( $file_path ) : false;
	if ( ! $directory || ! $real_file || ! is_file( $real_file ) || ! is_readable( $real_file ) ) {
		return false;
	}
	if ( 'zip' !== strtolower( pathinfo( $real_file, PATHINFO_EXTENSION ) ) ) {
		return false;
	}

	$prefix = trailingslashit( wp_normalize_path( $directory ) );
	$normalized_file = wp_normalize_path( $real_file );
	if ( '\\' === DIRECTORY_SEPARATOR ) {
		$prefix = strtolower( $prefix );
		$normalized_file = strtolower( $normalized_file );
	}
	return 0 === strpos( $normalized_file, $prefix );
}

/**
 * Permit EDD's verified direct-download reader to access only the CFOREX
 * private directory; all other paths retain EDD's standard location policy.
 */
function cforex_core_allow_private_download_path( $allowed, $file_details, $schemas, $requested_file ) {
	if ( $allowed ) {
		return true;
	}
	return cforex_core_is_private_download_file( $requested_file );
}
add_filter( 'edd_local_file_location_is_allowed', 'cforex_core_allow_private_download_path', 20, 4 );

/**
 * WordPress rejects absolute Windows paths by default (validation code 2).
 * EDD's allowed-validation filter is scoped here to the same verified private
 * CFOREX ZIP directory, so XAMPP and Windows-hosted stores can deliver files.
 */
function cforex_core_allow_private_download_validation( $allowed_validations, $file_path ) {
	$allowed_validations = is_array( $allowed_validations ) ? $allowed_validations : array( 0 );
	if ( cforex_core_is_private_download_file( $file_path ) ) {
		$allowed_validations[] = 2;
	}
	return array_values( array_unique( array_map( 'absint', $allowed_validations ) ) );
}
add_filter( 'edd_file_allowed_validations', 'cforex_core_allow_private_download_validation', 20, 2 );


/** Require exactly one usable file, assigned to All rather than a price option. */
function cforex_core_bundle_file_is_ready( $download_id ) {
	$download_id = absint( $download_id );
	if (
		! $download_id ||
		'download' !== get_post_type( $download_id ) ||
		! function_exists( 'edd_get_file_download_method' ) ||
		'direct' !== strtolower( (string) edd_get_file_download_method() )
	) {
		return false;
	}

	$download = function_exists( 'edd_get_download' ) ? edd_get_download( $download_id ) : false;
	$files = is_object( $download ) && method_exists( $download, 'get_files' )
		? $download->get_files()
		: get_post_meta( $download_id, 'edd_download_files', true );
	if ( ! is_array( $files ) || 1 !== count( $files ) ) {
		return false;
	}

	$file = reset( $files );
	if ( ! is_array( $file ) || empty( $file['file'] ) || ! empty( $file['attachment_id'] ) ) {
		return false;
	}

	$condition = isset( $file['condition'] ) ? strtolower( trim( (string) $file['condition'] ) ) : 'all';
	return in_array( $condition, array( '', 'all' ), true )
		&& cforex_core_is_private_download_file( $file['file'] );
}

/** All conditions required before the one-time product purchase is offered. */
function cforex_core_bundle_purchase_is_ready( $download_id ) {
	return cforex_core_bundle_price_is_ready( $download_id )
		&& cforex_core_bundle_file_is_ready( $download_id );
}

/** Render a single fixed-price purchase panel from the EDD product record. */
function cforex_core_get_bundle_purchase_html( $download_id ) {
	$download_id = absint( $download_id );
	$settings = cforex_core_get_settings();
	$price_ready = cforex_core_bundle_price_is_ready( $download_id );
	$file_ready = cforex_core_bundle_file_is_ready( $download_id );
	$price = cforex_core_get_bundle_price( $download_id );
	$formatted_price = '';
	if ( $price_ready ) {
		$formatted_price = function_exists( 'edd_currency_filter' ) && function_exists( 'edd_format_amount' )
			? edd_currency_filter( edd_format_amount( $price ) )
			: number_format_i18n( $price, 0 );
	}
	$purchase_ready = ! empty( $settings['payment_enabled'] )
		&& cforex_core_edd_gateways_enabled()
		&& cforex_core_bundle_purchase_is_ready( $download_id )
		&& '' === cforex_core_gateway_readiness();
	$button_label = cforex_core_commerce_text( 'cart_add_button' );
	$access_note = cforex_core_commerce_text( 'access_note' );
	$price_label = cforex_core_commerce_text( 'price_label' );
	$pending_price = cforex_core_commerce_text( 'price_pending' );
	$status = '';
	if ( ! $price_ready ) {
		$status = cforex_core_commerce_text( 'price_missing' );
	} elseif ( ! $file_ready ) {
		$status = cforex_core_commerce_text( 'file_missing' );
	} elseif ( empty( $settings['payment_enabled'] ) || ! cforex_core_edd_gateways_enabled() || '' !== cforex_core_gateway_readiness() ) {
		$status = cforex_core_commerce_text( 'checkout_pending' );
	}
	$local_preview_action = class_exists( 'CFOREX_Checkout_Preview' )
		? CFOREX_Checkout_Preview::get_product_page_preview_html( $download_id )
		: '';

	if ( '' !== $local_preview_action ) {
		// On a safe local site, the administrator must see the test gateway rather than a live purchase button.
		$purchase_action = $local_preview_action;
	} elseif ( $purchase_ready ) {
		$already_in_cart = function_exists( 'cforex_core_cart_contains_bundle' ) && cforex_core_cart_contains_bundle();
		$button_label = $already_in_cart
			? cforex_core_commerce_text( 'cart_view_button' )
			: cforex_core_commerce_text( 'cart_add_button' );
		$cart_url = cforex_core_get_cart_url();
		$purchase_url = $already_in_cart
			? $cart_url
			: add_query_arg(
				array( 'edd_action' => 'add_to_cart', 'download_id' => $download_id ),
				$cart_url
			);
		$purchase_action = '<a class="edd-submit button cf-product-purchase__button" href="' . esc_url( $purchase_url ) . '">' . esc_html( $button_label ) . '</a>';
	} else {
		$purchase_action = '<p class="cf-product-purchase__status">' . esc_html( $status ? $status : $pending_price ) . '</p>';
	}
	$price_html = $price_ready
		? '<strong class="cf-product-purchase__price">' . wp_kses_post( $formatted_price ) . '</strong>'
		: '<strong class="cf-product-purchase__price is-unconfigured">' . esc_html( $pending_price ) . '</strong>';
	$footnote = cforex_core_commerce_text( 'footnote' );
	return '<section class="cf-product-purchase-section"><div class="cf-product-purchase__card"><div class="cf-product-purchase__details"><span class="cf-product-purchase__eyebrow">CFOREX · ' . esc_html( cforex_core_commerce_text( 'purchase_eyebrow' ) ) . '</span><strong class="cf-product-purchase__name">CFOREX Atlas</strong><p class="cf-product-purchase__subtitle">' . esc_html( $access_note ) . '</p></div><div class="cf-product-purchase__action"><span class="cf-product-purchase__price-label">' . esc_html( $price_label ) . '</span>' . $price_html . $purchase_action . '</div></div><p class="cf-product-purchase__footnote">' . esc_html( $footnote ) . '</p></section>';
}

/** Render the purchase panel for the localized CFOREX Atlas product. */
function cforex_core_product_purchase_shortcode() {
	return cforex_core_get_bundle_purchase_html( cforex_core_get_localized_download_id() );
}


/** Render only an address configured by the store owner; do not invent contact data. */
function cforex_core_support_email_shortcode() {
	$settings = cforex_core_get_settings();
	$email = sanitize_email( $settings['support_email'] );
	if ( ! $email || ! is_email( $email ) ) {
		return '<span class="cf-contact-address">' . esc_html( cforex_core_commerce_text( 'support_missing' ) ) . '</span>';
	}
	return '<a class="cf-contact-address" href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>';
}

/** Render the localized customer-account link used in the global header. */
function cforex_core_account_link_shortcode() {
	$url = function_exists( 'cforex_core_get_purchase_history_url' ) ? cforex_core_get_purchase_history_url() : home_url( '/' );
	$key = is_user_logged_in() ? 'account_nav_dashboard' : 'account_nav_login';
	$label = function_exists( 'cforex_core_commerce_text' ) ? cforex_core_commerce_text( $key ) : '';
	if ( '' === $label ) {
		$label = is_user_logged_in() ? 'My account' : 'Sign in';
	}
	return '<a class="cf-account-link" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '">' .
		'<svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>' .
		'<span class="cf-account-link__label">' . esc_html( $label ) . '</span>' .
		'</a>';
}

/** Render a compact, accessible cart link with the current EDD line-item count. */
function cforex_core_cart_link_shortcode() {
	$url = function_exists( 'cforex_core_get_cart_url' ) ? cforex_core_get_cart_url() : home_url( '/' );
	$items = function_exists( 'edd_get_cart_contents' ) ? (array) edd_get_cart_contents() : array();
	$count = count( $items );
	$label = function_exists( 'cforex_core_commerce_text' ) ? cforex_core_commerce_text( 'cart_nav_label' ) : 'Cart';

	return '<a class="cf-cart-link" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label . ': ' . $count ) . '">' .
		'<svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.2 10.1a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>' .
		'<span class="cf-cart-link__label">' . esc_html( $label ) . '</span>' .
		'<span class="cf-cart-link__count">' . esc_html( (string) $count ) . '</span>' .
		'</a>';
}

/** Register frontend shortcodes used inside editable WordPress Shortcode blocks. */
function cforex_core_register_shortcodes() {
	add_shortcode( 'cforex_product_purchase', 'cforex_core_product_purchase_shortcode' );
	add_shortcode( 'cforex_support_email', 'cforex_core_support_email_shortcode' );
	add_shortcode( 'cforex_account_link', 'cforex_core_account_link_shortcode' );
	add_shortcode( 'cforex_cart_link', 'cforex_core_cart_link_shortcode' );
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
	if (
		( is_admin() && ( ! function_exists( 'wp_doing_ajax' ) || ! wp_doing_ajax() ) ) ||
		( defined( 'WP_CLI' ) && WP_CLI )
	) {
		add_action( 'init', array( 'CFOREX_Site_Setup', 'ensure_edd_store_pages' ), 6 );
		add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_position_manager_copy' ), 99 );
		add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_branding' ), 101 );
		add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_hero_chart' ), 102 );
		add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_marketing_layout' ), 100 );
		add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_smart_trading_content' ), 103 );
		add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_suite_copy' ), 104 );
		add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_repair_numbered_copy' ), 106 );
		add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_lifetime_copy' ), 108 );
		add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_home_visual_icons' ), 105 );
		add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_product_name_scope' ), 109 );
	}
	add_filter( 'the_content', array( 'CFOREX_Site_Setup', 'repair_atlas_numbered_copy_content' ), 7 );

	if ( function_exists( 'edd_get_option' ) ) {
		require_once CFOREX_CORE_PATH . 'includes/class-edd-checkout.php';
		CFOREX_EDD_Checkout::instance();
	}

	if ( class_exists( '\\EDD\\Gateways\\Gateway' ) ) {
		require_once CFOREX_CORE_PATH . 'includes/class-edd-gateway-classes.php';
		require_once CFOREX_CORE_PATH . 'includes/class-checkout-preview.php';
		CFOREX_Checkout_Preview::instance();
	}
	if ( is_admin() ) {
		CFOREX_Admin::instance();
	}
}
add_action( 'plugins_loaded', 'cforex_core_init', 20 );

/**
 * Suppress EDD's decorative cart-loading visuals without disabling its controller.
 *
 * EDD 3.7+ adds a page-wide .edd-cart-loading overlay to the body during
 * asynchronous cart and checkout operations. Keep its aria-live status node
 * available to assistive technology, but remove the visible overlay/spinner.
 */
function cforex_core_suppress_edd_decorative_loaders() {
	if ( is_admin() || ! function_exists( 'edd_get_purchase_link' ) ) {
		return;
	}

	$css = '
		/* Inline spinner inside the purchase button. */
		.edd_download_purchase_form .edd-add-to-cart .edd-loading {
			display: none !important;
			visibility: hidden !important;
			opacity: 0 !important;
		}

		/* EDD 3.7+ full-screen cart/checkout loader: visually hide it only. */
		.edd-cart-loading:not([hidden]) {
			align-items: initial !important;
			background: transparent !important;
			bottom: auto !important;
			border: 0 !important;
			clip: rect(0, 0, 0, 0) !important;
			clip-path: inset(50%) !important;
			display: block !important;
			height: 1px !important;
			justify-content: initial !important;
			left: 0 !important;
			margin: -1px !important;
			overflow: hidden !important;
			padding: 0 !important;
			position: absolute !important;
			right: auto !important;
			top: 0 !important;
			white-space: nowrap !important;
			width: 1px !important;
			z-index: auto !important;
		}

		.edd-cart-loading .edd-cart-loading__spinner {
			display: none !important;
		}
	';

	wp_register_style( 'cforex-core-edd-loading', false, array(), CFOREX_CORE_VERSION );
	wp_enqueue_style( 'cforex-core-edd-loading' );
	wp_add_inline_style( 'cforex-core-edd-loading', $css );
}
add_action( 'wp_enqueue_scripts', 'cforex_core_suppress_edd_decorative_loaders', 99 );


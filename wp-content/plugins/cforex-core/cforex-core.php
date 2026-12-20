<?php
/**
 * Plugin Name: CFOREX Core
 * Plugin URI: https://github.com/armanemp/Cforex-website
 * Description: CFOREX site setup, Persian administration, EDD/Polylang integration and verified USDT checkout.
 * Version: 2.8.0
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

define( 'CFOREX_CORE_VERSION', '2.8.0' );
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
	if ( ! cforex_core_bundle_price_is_ready( absint( $settings['download_id'] ) ) ) {
		return 'برای محصول CFOREX Atlas یک قیمت ثابتِ مثبت ثبت و Variable Pricing در EDD غیرفعال شود.';
	}
	if ( ! cforex_core_bundle_file_is_ready( absint( $settings['download_id'] ) ) ) {
		return 'دقیقاً یک فایل ZIP نهایی و بدون محدودیت گزینه قیمت به محصول متصل شود.';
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

/** Read the standard fixed EDD price. Variable pricing is not used by CFOREX. */
function cforex_core_get_bundle_price( $download_id ) {
	$download_id = absint( $download_id );
	if ( ! $download_id || 'download' !== get_post_type( $download_id ) ) {
		return 0.0;
	}
	$amount = get_post_meta( $download_id, 'edd_price', true );
	if ( function_exists( 'edd_sanitize_amount' ) ) {
		$amount = edd_sanitize_amount( $amount );
	}
	return is_numeric( $amount ) ? max( 0, (float) $amount ) : 0.0;
}

/** Require one positive regular price and disabled EDD variable pricing. */
function cforex_core_bundle_price_is_ready( $download_id ) {
	$download_id = absint( $download_id );
	if ( ! $download_id || 'download' !== get_post_type( $download_id ) ) {
		return false;
	}
	if ( '1' === (string) get_post_meta( $download_id, '_variable_pricing', true ) ) {
		return false;
	}
	if ( function_exists( 'edd_has_variable_prices' ) && edd_has_variable_prices( $download_id ) ) {
		return false;
	}
	return cforex_core_get_bundle_price( $download_id ) > 0;
}

/** Require exactly one usable, unrestricted product file. */
function cforex_core_bundle_file_is_ready( $download_id ) {
	$download_id = absint( $download_id );
	if ( ! $download_id || 'download' !== get_post_type( $download_id ) ) {
		return false;
	}
	$files = get_post_meta( $download_id, 'edd_download_files', true );
	if ( ! is_array( $files ) || empty( $files ) ) {
		return false;
	}
	$usable_files = array();
	foreach ( $files as $file ) {
		if ( ! is_array( $file ) || ( empty( $file['file'] ) && empty( $file['attachment_id'] ) ) ) {
			continue;
		}
		$condition = isset( $file['condition'] ) ? strtolower( trim( (string) $file['condition'] ) ) : 'all';
		if ( ! in_array( $condition, array( '', 'all' ), true ) ) {
			continue;
		}
		$usable_files[] = $file;
	}
	return 1 === count( $usable_files );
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
			: number_format_i18n( $price, 2 );
	}
	$purchase_ready = ! empty( $settings['payment_enabled'] )
		&& cforex_core_edd_gateways_enabled()
		&& cforex_core_bundle_purchase_is_ready( $download_id )
		&& '' === cforex_core_gateway_readiness();
	$button_label = cforex_core_public_text( 'خرید بسته کامل', 'Buy the complete bundle', 'Das komplette Paket kaufen' );
	$access_note = cforex_core_public_text( 'پرداخت یک‌باره · دسترسی دائمی · بدون اشتراک و تمدید', 'One-time payment · Permanent access · No subscription or renewal', 'Einmalige Zahlung · Dauerhafter Zugriff · Kein Abonnement oder Verlängerung' );
	$price_label = cforex_core_public_text( 'قیمت بسته', 'Bundle price', 'Paketpreis' );
	$pending_price = cforex_core_public_text( 'قیمت هنوز تنظیم نشده', 'Price not configured', 'Preis noch nicht festgelegt' );
	$status = '';
	if ( ! $price_ready ) {
		$status = cforex_core_public_text( 'قیمت ثابت محصول هنوز در EDD ثبت نشده است.', 'The fixed product price has not been configured in EDD.', 'Der Festpreis wurde in EDD noch nicht eingerichtet.' );
	} elseif ( ! $file_ready ) {
		$status = cforex_core_public_text( 'فایل ZIP نهایی هنوز به محصول متصل نشده است.', 'The final ZIP file has not been attached to the product.', 'Die endgültige ZIP-Datei wurde dem Produkt noch nicht zugeordnet.' );
	} elseif ( empty( $settings['payment_enabled'] ) || ! cforex_core_edd_gateways_enabled() || '' !== cforex_core_gateway_readiness() ) {
		$status = cforex_core_public_text( 'خرید آنلاین پس از تکمیل تنظیمات پرداخت فعال می‌شود.', 'Online checkout will be enabled after payment setup is complete.', 'Der Online-Kauf wird nach Abschluss der Zahlungseinrichtung aktiviert.' );
	}
	if ( $purchase_ready ) {
		$purchase_url = add_query_arg(
			array( 'edd_action' => 'add_to_cart', 'download_id' => $download_id ),
			cforex_core_get_checkout_url()
		);
		$purchase_action = '<a class="edd-submit button cf-product-purchase__button" href="' . esc_url( $purchase_url ) . '">' . esc_html( $button_label ) . '</a>';
	} else {
		$purchase_action = '<p class="cf-product-purchase__status">' . esc_html( $status ? $status : $pending_price ) . '</p>';
	}
	$price_html = $price_ready
		? '<strong class="cf-product-purchase__price">' . wp_kses_post( $formatted_price ) . '</strong>'
		: '<strong class="cf-product-purchase__price is-unconfigured">' . esc_html( $pending_price ) . '</strong>';
	$footnote = cforex_core_public_text( 'هر چهار ابزار در یک بسته ارائه می‌شوند. فایل کامل و راهنمای نصب پس از تأیید پرداخت از حساب مشتری قابل دریافت هستند.', 'All four tools are included in one bundle. The complete file and installation guide are available in the customer account after payment verification.', 'Alle vier Tools sind in einem Paket enthalten. Die vollständige Datei und die Installationsanleitung sind nach bestätigter Zahlung im Kundenkonto verfügbar.' );
	return '<section class="cf-product-purchase-section"><div class="cf-product-purchase__card"><div class="cf-product-purchase__details"><span class="cf-product-purchase__eyebrow">CFOREX ATLAS · PERMANENT ACCESS</span><strong class="cf-product-purchase__name">CFOREX Atlas</strong><p class="cf-product-purchase__subtitle">' . esc_html( $access_note ) . '</p></div><div class="cf-product-purchase__action"><span class="cf-product-purchase__price-label">' . esc_html( $price_label ) . '</span>' . $price_html . $purchase_action . '</div></div><p class="cf-product-purchase__footnote">' . esc_html( $footnote ) . '</p></section>';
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
		return '<span class="cf-contact-address">' . esc_html( cforex_core_public_text( 'نشانی رسمی پشتیبانی در تنظیمات CFOREX ثبت نشده است.', 'The official support email has not been configured.', 'Die offizielle Support-E-Mail wurde noch nicht eingerichtet.' ) ) . '</span>';
	}
	return '<a class="cf-contact-address" href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>';
}

/** Register frontend shortcodes used inside editable WordPress Shortcode blocks. */
function cforex_core_register_shortcodes() {
	add_shortcode( 'cforex_product_purchase', 'cforex_core_product_purchase_shortcode' );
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

	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_position_manager_copy' ), 99 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_branding' ), 101 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_hero_chart' ), 102 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_marketing_layout' ), 100 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_smart_trading_content' ), 103 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_suite_copy' ), 104 );
		add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_repair_numbered_copy' ), 106 );
		add_filter( 'the_content', array( 'CFOREX_Site_Setup', 'repair_atlas_numbered_copy_content' ), 7 );
	add_action( 'init', array( 'CFOREX_Site_Setup', 'migrate_atlas_lifetime_copy' ), 108 );

	if ( class_exists( '\\EDD\\Gateways\\Gateway' ) ) {
		require_once CFOREX_CORE_PATH . 'includes/class-edd-gateway-classes.php';
	}
	CFOREX_NowPayments_Gateway::instance();
	if ( is_admin() ) {
		CFOREX_Admin::instance();
	}
}
add_action( 'plugins_loaded', 'cforex_core_init', 20 );

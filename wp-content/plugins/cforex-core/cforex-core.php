<?php
/**
 * Plugin Name: CFOREX Core
 * Plugin URI: https://github.com/armanemp/Cforex-website
 * Description: CFOREX administration, Easy Digital Downloads and Polylang bridge, and verified USDT checkout for the CFOREX MT5 bundle.
 * Version: 1.0.0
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

define( 'CFOREX_CORE_VERSION', '1.0.0' );
define( 'CFOREX_CORE_FILE', __FILE__ );
define( 'CFOREX_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'CFOREX_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once CFOREX_CORE_PATH . 'includes/class-polylang-bridge.php';
require_once CFOREX_CORE_PATH . 'includes/class-nowpayments-gateway.php';
require_once CFOREX_CORE_PATH . 'includes/class-admin.php';

/** Return sanitized CFOREX settings with stable defaults. */
function cforex_core_get_settings() {
	$defaults = array(
		'download_id'       => 0,
		'nowpayments_api_key' => '',
		'ipn_secret'        => '',
		'payment_enabled'   => 0,
	);
	$settings = get_option( 'cforex_core_settings', array() );
	return wp_parse_args( is_array( $settings ) ? $settings : array(), $defaults );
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
	$gateways = array( 'cforex_usdt_trc20', 'cforex_usdt_erc20', 'cforex_usdt_bsc' );
	foreach ( $gateways as $gateway ) {
		if ( ! edd_is_gateway_active( $gateway ) ) {
			return false;
		}
	}
	return true;
}

/** Return a human-readable reason why live checkout is not ready. */
function cforex_core_gateway_readiness() {
	$settings = cforex_core_get_settings();
	if ( ! function_exists( 'edd_get_currency' ) ) {
		return 'افزونه Easy Digital Downloads نصب و فعال نیست.';
	}
	if ( ! class_exists( '\\EDD\\Gateways\\Gateway' ) ) {
		return 'برای سازگاری با درگاه اختصاصی، نسخه EDD باید ۳.۳.۹ یا بالاتر باشد.';
	}
	if ( empty( $settings['download_id'] ) || ! cforex_core_bundle_is_ready() ) {
		return 'شناسه یک محصول دانلودی منتشرشده EDD را وارد کنید.';
	}
	if ( empty( $settings['nowpayments_api_key'] ) || empty( $settings['ipn_secret'] ) ) {
		return 'کلید API و IPN Secret درگاه NOWPayments هنوز ثبت نشده‌اند.';
	}
	if ( empty( $settings['payment_enabled'] ) ) {
		return 'درگاه پس از تکمیل تنظیمات باید به‌صورت دستی فعال شود.';
	}
	if ( function_exists( 'edd_is_test_mode' ) && edd_is_test_mode() ) {
		return 'حالت آزمایشی EDD فعال است؛ برای جلوگیری از ایجاد فاکتور واقعی هنگام تست، ابتدا حالت آزمایشی را خاموش کنید.';
	}
	$scheme = wp_parse_url( home_url(), PHP_URL_SCHEME );
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$local_hosts = array( 'localhost', '127.0.0.1', '::1' );
	if ( 'https' !== strtolower( (string) $scheme ) || in_array( strtolower( (string) $host ), $local_hosts, true ) || ( $host && ( false !== strpos( $host, '.local' ) || false !== strpos( $host, '.test' ) ) ) ) {
		return 'برای دریافت IPN واقعی، سایت باید روی دامنه عمومی و HTTPS در دسترس باشد؛ localhost پشتیبانی نمی‌شود.';
	}
	return '';
}

/** Resolve a translated EDD Download when Polylang has a translation for the active language. */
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

/** Resolve the translated EDD checkout page for the active Polylang language. */
function cforex_core_get_checkout_url() {
	if ( ! function_exists( 'edd_get_checkout_uri' ) ) {
		return home_url( '/' );
	}
	$checkout_page_id = function_exists( 'edd_get_option' ) ? absint( edd_get_option( 'purchase_page', 0 ) ) : 0;
	if ( $checkout_page_id && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		$translated_id = absint( pll_get_post( $checkout_page_id, pll_current_language( 'slug' ) ) );
		if ( $translated_id ) {
			$checkout_page_id = $translated_id;
		}
	}
	return $checkout_page_id ? get_permalink( $checkout_page_id ) : edd_get_checkout_uri();
}

/** Resolve the translated EDD confirmation/success page for the active language. */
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

/** Public helper used by the theme CTA. */
function cforex_core_get_bundle_url() {
	$download_id = cforex_core_get_localized_download_id();
	if ( ! function_exists( 'edd_get_checkout_uri' ) || ! cforex_core_bundle_is_ready() || ! $download_id ) {
		return '#bundle';
	}
	return add_query_arg(
		array(
			'edd_action'  => 'add_to_cart',
			'download_id' => $download_id,
		),
		cforex_core_get_checkout_url()
	);
}

/** Public helper used by the theme price area. */
function cforex_core_get_bundle_price_html() {
	$download_id = cforex_core_get_localized_download_id();
	if ( ! function_exists( 'edd_get_download_price' ) || ! cforex_core_bundle_is_ready() || ! $download_id ) {
		return '<span>—</span>';
	}
	$price = edd_get_download_price( $download_id );
	if ( function_exists( 'edd_currency_filter' ) && function_exists( 'edd_format_amount' ) ) {
		return edd_currency_filter( edd_format_amount( $price ) );
	}
	return esc_html( number_format_i18n( (float) $price, 2 ) );
}

/** Boot integrations once WordPress has loaded plugins. */
function cforex_core_init() {
	load_plugin_textdomain( 'cforex-core', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	CFOREX_Polylang_Bridge::instance();
	if ( class_exists( '\\EDD\\Gateways\\Gateway' ) ) {
		require_once CFOREX_CORE_PATH . 'includes/class-edd-gateway-classes.php';
	}
	CFOREX_NowPayments_Gateway::instance();
	if ( is_admin() ) {
		CFOREX_Admin::instance();
	}
}
add_action( 'plugins_loaded', 'cforex_core_init', 20 );

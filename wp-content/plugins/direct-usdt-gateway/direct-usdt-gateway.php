<?php
/**
 * Plugin Name: Direct USDT Gateway
 * Plugin URI: https://github.com/armanemp/Cforex-website
 * Description: Self-hosted, non-custodial USDT gateway for WordPress and Easy Digital Downloads.
 * Version: 0.4.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Requires Plugins: easy-digital-downloads
 * Author: Arman Emp
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: direct-usdt-gateway
 * Domain Path: /languages
 *
 * @package Direct_USDT_Gateway
 */
defined( 'ABSPATH' ) || exit;

define( 'DUSDT_VERSION', '0.4.0' );
define( 'DUSDT_FILE', __FILE__ );
define( 'DUSDT_PATH', plugin_dir_path( __FILE__ ) );
define( 'DUSDT_URL', plugin_dir_url( __FILE__ ) );

require_once DUSDT_PATH . 'includes/class-installer.php';
require_once DUSDT_PATH . 'includes/class-address-pool.php';
require_once DUSDT_PATH . 'includes/class-settings.php';
require_once DUSDT_PATH . 'includes/class-chain-verifier.php';
require_once DUSDT_PATH . 'includes/class-edd-gateway.php';

register_activation_hook( __FILE__, array( 'DUSDT_Installer', 'install' ) );

final class DUSDT_Plugin {
	public static function init() {
		load_plugin_textdomain( 'direct-usdt-gateway', false, dirname( plugin_basename( DUSDT_FILE ) ) . '/languages' );
		if ( get_option( 'dusdt_db_version' ) !== DUSDT_VERSION ) DUSDT_Installer::install();
		DUSDT_Settings::init();
		if ( function_exists( 'edd_get_currency' ) ) DUSDT_EDD_Gateway::init();
	}
}
add_action( 'plugins_loaded', array( 'DUSDT_Plugin', 'init' ), 15 );


function dusdt_plugin_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=direct-usdt-gateway' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'direct-usdt-gateway' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'dusdt_plugin_action_links' );

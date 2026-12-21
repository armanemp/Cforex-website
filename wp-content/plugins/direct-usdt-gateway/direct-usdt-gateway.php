<?php
/**
 * Plugin Name: Direct USDT Gateway
 * Description: Self-hosted, non-custodial USDT transaction verification engine for WordPress.
 * Version: 0.1.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Author: Arman Emp
 * License: GPL-2.0-or-later
 * Text Domain: direct-usdt-gateway
 */
defined( 'ABSPATH' ) || exit;
define( 'DUSDT_VERSION', '0.1.0' );
define( 'DUSDT_PATH', plugin_dir_path( __FILE__ ) );
require_once DUSDT_PATH . 'includes/class-chain-verifier.php';

<?php
/**
 * Persistent tables for address allocation and transaction replay protection.
 */
defined( 'ABSPATH' ) || exit;
final class DUSDT_Installer {
	public static function addresses_table() {
		global $wpdb;
		return $wpdb->prefix . 'dusdt_addresses';
	}
	public static function transactions_table() {
		global $wpdb;
		return $wpdb->prefix . 'dusdt_transactions';
	}
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$addresses = self::addresses_table();
		$transactions = self::transactions_table();
		dbDelta( "CREATE TABLE {$addresses} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			network varchar(20) NOT NULL,
			address varchar(128) NOT NULL,
			payment_id bigint(20) unsigned DEFAULT NULL,
			status varchar(20) NOT NULL DEFAULT 'available',
			created_at datetime NOT NULL,
			assigned_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY network_address (network,address),
			UNIQUE KEY payment_id (payment_id),
			KEY network_status (network,status)
		) {$charset};" );
		dbDelta( "CREATE TABLE {$transactions} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			network varchar(20) NOT NULL,
			tx_hash varchar(128) NOT NULL,
			payment_id bigint(20) unsigned NOT NULL,
			amount_units varchar(78) NOT NULL,
			verified_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY network_tx (network,tx_hash),
			UNIQUE KEY payment_id (payment_id)
		) {$charset};" );
		if ( self::tables_ready() ) update_option( 'dusdt_db_version', DUSDT_DB_VERSION, false );
	}

	public static function tables_ready() {
		global $wpdb;
		$addresses = self::addresses_table();
		$transactions = self::transactions_table();
		$found_addresses = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $addresses ) ) );
		$found_transactions = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $transactions ) ) );
		return $addresses === $found_addresses && $transactions === $found_transactions;
	}
}

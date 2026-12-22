<?php
/**
 * Atomic one-time address allocation and transaction replay protection.
 */
defined( 'ABSPATH' ) || exit;
final class DUSDT_Address_Pool {
	public static function sync( $network, $addresses ) {
		global $wpdb;
		$table = DUSDT_Installer::addresses_table();
		$network = sanitize_key( $network );
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = 'disabled' WHERE network = %s AND status = 'available'", $network ) );
		foreach ( (array) $addresses as $address ) {
			$address = trim( (string) $address );
			if ( ! DUSDT_Settings::valid_wallet_address( $network, $address ) ) continue;
			$wpdb->query( $wpdb->prepare(
				"INSERT INTO {$table} (network,address,status,created_at) VALUES (%s,%s,'available',UTC_TIMESTAMP())
				ON DUPLICATE KEY UPDATE status = IF(status = 'disabled','available',status)",
				$network, $address
			) );
		}
	}
	public static function allocate( $network, $payment_id ) {
		global $wpdb;
		$table = DUSDT_Installer::addresses_table();
		$network = sanitize_key( $network );
		$payment_id = absint( $payment_id );
		if ( ! $payment_id ) return false;
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT address FROM {$table} WHERE payment_id = %d AND network = %s LIMIT 1", $payment_id, $network ) );
		if ( $existing ) return $existing;
		$updated = $wpdb->query( $wpdb->prepare(
			"UPDATE {$table} SET status = 'assigned', payment_id = %d, assigned_at = UTC_TIMESTAMP()
			WHERE network = %s AND status = 'available' AND payment_id IS NULL ORDER BY id ASC LIMIT 1",
			$payment_id, $network
		) );
		if ( 1 !== (int) $updated ) return false;
		return $wpdb->get_var( $wpdb->prepare( "SELECT address FROM {$table} WHERE payment_id = %d AND network = %s LIMIT 1", $payment_id, $network ) );
	}
	public static function available_count( $network ) {
		global $wpdb;
		$table = DUSDT_Installer::addresses_table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE network = %s AND status = 'available'", sanitize_key( $network ) ) );
	}
	public static function assigned_count( $network ) {
		global $wpdb;
		$table = DUSDT_Installer::addresses_table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE network = %s AND status = 'assigned'", sanitize_key( $network ) ) );
	}
	public static function claim_transaction( $network, $tx_hash, $payment_id, $amount_units ) {
		global $wpdb;
		$table = DUSDT_Installer::transactions_table();
		$network = sanitize_key( $network );
		$tx_hash = strtolower( sanitize_text_field( $tx_hash ) );
		$payment_id = absint( $payment_id );
		$amount_units = (string) $amount_units;
		$inserted = $wpdb->insert(
			$table,
			array(
				'network' => $network,
				'tx_hash' => $tx_hash,
				'payment_id' => $payment_id,
				'amount_units' => $amount_units,
				'verified_at' => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%d', '%s', '%s' )
		);
		if ( 1 === (int) $inserted ) {
			return true;
		}

		// Idempotent for a duplicate callback on the same order, but never for another order.
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT payment_id, amount_units FROM {$table} WHERE network = %s AND tx_hash = %s LIMIT 1",
				$network,
				$tx_hash
			),
			ARRAY_A
		);
		return is_array( $existing )
			&& absint( $existing['payment_id'] ?? 0 ) === $payment_id
			&& (string) ( $existing['amount_units'] ?? '' ) === $amount_units;
	}
	public static function release_transaction_claim( $network, $tx_hash, $payment_id ) {
		global $wpdb;
		$wpdb->delete(
			DUSDT_Installer::transactions_table(),
			array( 'network' => sanitize_key( $network ), 'tx_hash' => strtolower( sanitize_text_field( $tx_hash ) ), 'payment_id' => absint( $payment_id ) ),
			array( '%s', '%s', '%d' )
		);
	}
}

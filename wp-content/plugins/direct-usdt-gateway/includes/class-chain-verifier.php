<?php
/**
 * Read-only USDT transfer verification. No signing, custody, keys or seed phrases.
 */
defined( 'ABSPATH' ) || exit;

final class DUSDT_Chain_Verifier {
	const TRANSFER_TOPIC = 'ddf252ad1be2c89b69c2b068fc378daa952ba7f163c4a11628f55a4df523b3ef';

	public static function verify( $network, $txid, $amount, $config ) {
		$network = sanitize_key( $network );
		if ( ! in_array( $network, array( 'tron', 'ethereum', 'bsc' ), true ) || ! is_array( $config ) ) {
			return new WP_Error( 'dusdt_invalid_network', 'Unsupported network or configuration.' );
		}
		foreach ( array( 'rpc_url', 'token_contract', 'receiver' ) as $required ) {
			if ( empty( $config[ $required ] ) ) return new WP_Error( 'dusdt_config_missing', 'Network configuration is incomplete.' );
		}
		$parts = wp_parse_url( $config['rpc_url'] );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) ) {
			return new WP_Error( 'dusdt_rpc_https', 'RPC endpoint must use HTTPS.' );
		}
		$decimals = isset( $config['decimals'] ) ? absint( $config['decimals'] ) : ( 'bsc' === $network ? 18 : 6 );
		$units = self::decimal_to_units( $amount, $decimals );
		if ( false === $units || '0' === $units ) return new WP_Error( 'dusdt_amount_invalid', 'Invalid exact payment amount.' );
		return 'tron' === $network
			? self::verify_tron( strtolower( trim( $txid ) ), $units, $config, $decimals )
			: self::verify_evm( $network, strtolower( trim( $txid ) ), $units, $config, $decimals );
	}

	private static function verify_evm( $network, $txid, $units, $config, $decimals ) {
		if ( ! preg_match( '/^0x[a-f0-9]{64}$/', $txid ) ) return new WP_Error( 'dusdt_txid_invalid', 'Invalid transaction hash.' );
		$contract = self::evm_address( $config['token_contract'] );
		$receiver = self::evm_address( $config['receiver'] );
		if ( ! $contract || ! $receiver ) return new WP_Error( 'dusdt_address_invalid', 'Invalid token or receiver address.' );
		$receipt = self::rpc( $config['rpc_url'], 'eth_getTransactionReceipt', array( $txid ) );
		if ( is_wp_error( $receipt ) ) return $receipt;
		if ( ! is_array( $receipt ) || empty( $receipt['blockNumber'] ) ) return new WP_Error( 'dusdt_pending', 'Transaction is not mined.' );
		if ( '0x1' !== strtolower( (string) ( $receipt['status'] ?? '' ) ) ) return new WP_Error( 'dusdt_failed', 'Transaction execution failed.' );

		$matched = false;
		$sender = '';
		foreach ( (array) ( $receipt['logs'] ?? array() ) as $log ) {
			if ( ! is_array( $log ) || strtolower( (string) ( $log['address'] ?? '' ) ) !== $contract ) continue;
			$t = isset( $log['topics'] ) && is_array( $log['topics'] ) ? $log['topics'] : array();
			if ( count( $t ) < 3 || strtolower( $t[0] ) !== '0x' . self::TRANSFER_TOPIC ) continue;
			if ( strtolower( substr( $t[2], -40 ) ) !== substr( $receiver, 2 ) ) continue;
			$data = strtolower( (string) ( $log['data'] ?? '' ) );
			if ( ! preg_match( '/^0x[0-9a-f]{64}$/', $data ) || self::hex_to_decimal( substr( $data, 2 ) ) !== $units ) continue;
			$sender = '0x' . substr( strtolower( $t[1] ), -40 );
			$matched = true;
			break;
		}
		if ( ! $matched ) return new WP_Error( 'dusdt_transfer_mismatch', 'No exact token transfer to the merchant wallet was found.' );
		$latest = self::rpc( $config['rpc_url'], 'eth_blockNumber', array() );
		if ( is_wp_error( $latest ) || ! is_string( $latest ) || ! preg_match( '/^0x[0-9a-f]+$/i', $latest ) ) return new WP_Error( 'dusdt_chain_unavailable', 'Could not read the latest block.' );
		$block = hexdec( $receipt['blockNumber'] );
		$count = max( 0, hexdec( $latest ) - $block + 1 );
		$required = isset( $config['confirmations'] ) ? max( 1, absint( $config['confirmations'] ) ) : ( 'ethereum' === $network ? 12 : 15 );
		if ( $count < $required ) return new WP_Error( 'dusdt_confirmations_pending', 'Waiting for required confirmations.', array( 'confirmations' => $count, 'required' => $required ) );
		return array( 'verified' => true, 'network' => $network, 'transaction_id' => $txid, 'from' => $sender, 'to' => $receiver, 'amount_units' => $units, 'decimals' => $decimals, 'confirmations' => $count, 'block_number' => $block );
	}

	private static function verify_tron( $txid, $units, $config, $decimals ) {
		if ( ! preg_match( '/^[a-f0-9]{64}$/', $txid ) ) return new WP_Error( 'dusdt_txid_invalid', 'Invalid TRON transaction ID.' );
		$contract = self::tron_address( $config['token_contract'] );
		$receiver = self::tron_address( $config['receiver'] );
		if ( ! $contract || ! $receiver ) return new WP_Error( 'dusdt_address_invalid', 'Invalid TRON token or receiver address.' );
		$base = untrailingslashit( esc_url_raw( $config['rpc_url'] ) );
		$r = self::tron_post( $base . '/walletsolidity/gettransactioninfobyid', array( 'value' => $txid ), $config );
		if ( is_wp_error( $r ) ) return $r;
		if ( empty( $r['id'] ) || empty( $r['blockNumber'] ) ) return new WP_Error( 'dusdt_not_solidified', 'Transaction is not yet solidified on TRON.' );
		if ( 'FAILED' === strtoupper( (string) ( $r['result'] ?? '' ) ) || 'SUCCESS' !== strtoupper( (string) ( $r['receipt']['result'] ?? '' ) ) ) {
			return new WP_Error( 'dusdt_failed', 'TRON transaction or contract execution failed.' );
		}
		$matched = false;
		$sender = '';
		foreach ( (array) ( $r['log'] ?? array() ) as $log ) {
			$log_address = strtolower( preg_replace( '/^0x/', '', (string) ( $log['address'] ?? '' ) ) );
			if ( 42 === strlen( $log_address ) && 0 === strpos( $log_address, '41' ) ) $log_address = substr( $log_address, 2 );
			if ( $log_address !== substr( $contract, 2 ) ) continue;
			$t = isset( $log['topics'] ) && is_array( $log['topics'] ) ? $log['topics'] : array();
			if ( count( $t ) < 3 || strtolower( $t[0] ) !== self::TRANSFER_TOPIC || strtolower( substr( $t[2], -40 ) ) !== substr( $receiver, 2 ) ) continue;
			$data = strtolower( (string) ( $log['data'] ?? '' ) );
			if ( ! preg_match( '/^[0-9a-f]{64}$/', $data ) || self::hex_to_decimal( $data ) !== $units ) continue;
			$sender = '41' . substr( strtolower( $t[1] ), -40 );
			$matched = true;
			break;
		}
		if ( ! $matched ) return new WP_Error( 'dusdt_transfer_mismatch', 'No exact TRC-20 transfer to the merchant wallet was found.' );
		return array( 'verified' => true, 'network' => 'tron', 'transaction_id' => $txid, 'from' => $sender, 'to' => $receiver, 'amount_units' => $units, 'decimals' => $decimals, 'confirmations' => 'solidified', 'block_number' => absint( $r['blockNumber'] ) );
	}

	private static function rpc( $url, $method, $params ) {
		$res = wp_remote_post( esc_url_raw( $url ), array(
			'timeout' => 15, 'redirection' => 0,
			'headers' => array( 'Content-Type' => 'application/json', 'Accept' => 'application/json' ),
			'body' => wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params ) ),
		) );
		if ( is_wp_error( $res ) ) return new WP_Error( 'dusdt_rpc_error', 'Blockchain RPC request failed.' );
		$code = (int) wp_remote_retrieve_response_code( $res );
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code < 200 || $code >= 300 || ! is_array( $data ) || isset( $data['error'] ) || ! array_key_exists( 'result', $data ) ) return new WP_Error( 'dusdt_rpc_invalid', 'Blockchain RPC returned an invalid response.' );
		return $data['result'];
	}

	private static function tron_post( $url, $body, $config ) {
		$headers = array( 'Content-Type' => 'application/json', 'Accept' => 'application/json' );
		if ( ! empty( $config['api_key'] ) ) $headers['TRON-PRO-API-KEY'] = sanitize_text_field( $config['api_key'] );
		$res = wp_remote_post( esc_url_raw( $url ), array( 'timeout' => 15, 'redirection' => 0, 'headers' => $headers, 'body' => wp_json_encode( $body ) ) );
		if ( is_wp_error( $res ) ) return new WP_Error( 'dusdt_tron_rpc_error', 'TRON RPC request failed.' );
		$code = (int) wp_remote_retrieve_response_code( $res );
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code < 200 || $code >= 300 || ! is_array( $data ) || isset( $data['Error'] ) ) return new WP_Error( 'dusdt_tron_rpc_invalid', 'TRON RPC returned an invalid response.' );
		return $data;
	}

	public static function decimal_to_units( $amount, $decimals ) {
		$amount = trim( (string) $amount );
		$decimals = absint( $decimals );
		if ( $decimals > 18 || ! preg_match( '/^(?:0|[1-9][0-9]*)(?:\\.[0-9]+)?$/', $amount ) ) return false;
		$p = explode( '.', $amount, 2 );
		$f = $p[1] ?? '';
		if ( strlen( $f ) > $decimals && trim( substr( $f, $decimals ), '0' ) !== '' ) return false;
		$f = substr( str_pad( $f, $decimals, '0' ), 0, $decimals );
		$v = ltrim( $p[0] . $f, '0' );
		return '' === $v ? '0' : $v;
	}

	public static function hex_to_decimal( $hex ) {
		$n = '0';
		$hex = strtolower( (string) $hex );
		if ( '' === $hex || ! preg_match( '/^[0-9a-f]+$/', $hex ) ) return false;
		foreach ( str_split( $hex ) as $d ) {
			$carry = hexdec( $d );
			$out = '';
			for ( $i = strlen( $n ) - 1; $i >= 0; $i-- ) {
				$x = (int) $n[ $i ] * 16 + $carry;
				$out = (string) ( $x % 10 ) . $out;
				$carry = (int) floor( $x / 10 );
			}
			while ( $carry > 0 ) { $out = (string) ( $carry % 10 ) . $out; $carry = (int) floor( $carry / 10 ); }
			$n = ltrim( $out, '0' ) ?: '0';
		}
		return $n;
	}

	private static function evm_address( $v ) {
		$v = strtolower( trim( (string) $v ) );
		return preg_match( '/^(?:0x)?[0-9a-f]{40}$/', $v ) ? '0x' . substr( $v, -40 ) : false;
	}

	private static function tron_address( $v ) {
		$v = trim( (string) $v );
		if ( preg_match( '/^(?:41)?[0-9a-fA-F]{40}$/', $v ) ) return '0x' . strtolower( substr( $v, -40 ) );
		$alphabet = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
		$b = array( 0 );
		foreach ( str_split( $v ) as $c ) {
			$x = strpos( $alphabet, $c );
			if ( false === $x ) return false;
			$carry = $x;
			for ( $i = count( $b ) - 1; $i >= 0; $i-- ) { $carry += $b[$i] * 58; $b[$i] = $carry & 255; $carry >>= 8; }
			while ( $carry > 0 ) { array_unshift( $b, $carry & 255 ); $carry >>= 8; }
		}
		$zeros = 0;
		for ( $i = 0; $i < strlen( $v ) && '1' === $v[$i]; $i++ ) $zeros++;
		$raw = str_repeat( "\\x00", $zeros );
		foreach ( $b as $byte ) $raw .= chr( $byte );
		if ( 25 !== strlen( $raw ) ) return false;
		$payload = substr( $raw, 0, 21 );
		$check = substr( $raw, 21, 4 );
		$valid = substr( hash( 'sha256', hash( 'sha256', $payload, true ), true ), 0, 4 );
		if ( ! hash_equals( $valid, $check ) || "\\x41" !== $payload[0] ) return false;
		return '0x' . bin2hex( substr( $payload, 1 ) );
	}
}

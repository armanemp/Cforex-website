<?php
/**
 * Read-only USDT transfer verification. No wallet signing, custody, keys or seed phrases.
 */
defined( 'ABSPATH' ) || exit;
final class DUSDT_Chain_Verifier {
	const TRANSFER_TOPIC = 'ddf252ad1be2c89b69c2b068fc378daa952ba7f163c4a11628f55a4df523b3ef';
	private static $verified_rpc_endpoints = array();
	private static $failed_rpc_endpoints = array();
	private static $selected_rpc_endpoints = array();

	public static function decimal_to_units( $amount, $decimals ) {
		$amount = trim( (string) $amount );
		$decimals = absint( $decimals );
		if ( $decimals > 18 || ! preg_match( '/^(?:0|[1-9][0-9]*)(?:\\.[0-9]+)?$/', $amount ) ) return false;
		$p = explode( '.', $amount, 2 );
		$f = $p[1] ?? '';
		if ( strlen( $f ) > $decimals && trim( substr( $f, $decimals ), '0' ) !== '' ) return false;
		$v = ltrim( $p[0] . substr( str_pad( $f, $decimals, '0' ), 0, $decimals ), '0' );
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

	public static function decimal_add( $left, $right ) {
		$left = (string) $left;
		$right = (string) $right;
		if ( ! preg_match( '/^[0-9]+$/', $left ) || ! preg_match( '/^[0-9]+$/', $right ) ) return false;
		$i = strlen( $left ) - 1;
		$j = strlen( $right ) - 1;
		$carry = 0;
		$out = '';
		while ( $i >= 0 || $j >= 0 || $carry > 0 ) {
			$sum = $carry;
			if ( $i >= 0 ) $sum += (int) $left[ $i-- ];
			if ( $j >= 0 ) $sum += (int) $right[ $j-- ];
			$out = (string) ( $sum % 10 ) . $out;
			$carry = (int) floor( $sum / 10 );
		}
		return ltrim( $out, '0' ) ?: '0';
	}

	/**
	 * Test configured mainnet providers against the expected chain and token.
	 * A provider is healthy only when it serves a recent block and the allowlisted
	 * token contract reports the expected precision on that exact chain.
	 */
	public static function test_rpc_connection( $network, $config ) {
		$network = sanitize_key( $network );
		if ( ! in_array( $network, DUSDT_Settings::NETWORKS, true ) || ! is_array( $config ) ) {
			return new WP_Error( 'dusdt_config_invalid', __( 'The network configuration is invalid.', 'direct-usdt-gateway' ) );
		}

		$urls = DUSDT_Settings::rpc_urls( $config );
		if ( empty( $urls ) ) {
			return new WP_Error( 'dusdt_rpc_missing', __( 'Add at least one HTTPS mainnet RPC endpoint.', 'direct-usdt-gateway' ) );
		}

		$healthy = array();
		$failed = array();
		$tron_api_key_missing = false;
		foreach ( $urls as $url ) {
			$host = (string) wp_parse_url( $url, PHP_URL_HOST );
			if ( 'tron' === $network ) {
				if ( 'api.trongrid.io' === strtolower( $host ) && empty( $config['api_key'] ) ) {
					$failed[] = $host;
					$tron_api_key_missing = true;
					continue;
				}
				$headers = array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				);
				if ( ! empty( $config['api_key'] ) ) {
					$headers['TRON-PRO-API-KEY'] = sanitize_text_field( $config['api_key'] );
				}
				$response = wp_safe_remote_post(
					untrailingslashit( $url ) . '/walletsolidity/getnowblock',
					array(
						'timeout'     => 8,
						'redirection' => 0,
						'headers'     => $headers,
						'body'        => '{}',
					)
				);
				if ( is_wp_error( $response ) ) {
					$failed[] = $host;
					continue;
				}
				$status = (int) wp_remote_retrieve_response_code( $response );
				$body = json_decode( wp_remote_retrieve_body( $response ), true );
				$height = is_array( $body ) ? absint( $body['block_header']['raw_data']['number'] ?? 0 ) : 0;
				if ( $status < 200 || $status >= 300 || ! $height || ! empty( $body['Error'] ) ) {
					$failed[] = $host;
					continue;
				}

				$contract = DUSDT_Settings::token_contract( 'tron' );
				$contract_response = wp_safe_remote_post(
					untrailingslashit( $url ) . '/walletsolidity/triggerconstantcontract',
					array(
						'timeout'     => 8,
						'redirection' => 0,
						'headers'     => $headers,
						'body'        => wp_json_encode(
							array(
								'owner_address'    => $contract,
								'contract_address' => $contract,
								'function_selector' => 'decimals()',
								'parameter'        => '',
								'call_value'       => 0,
								'visible'          => true,
							)
						),
					)
				);
				if ( is_wp_error( $contract_response ) ) {
					$failed[] = $host;
					continue;
				}
				$contract_status = (int) wp_remote_retrieve_response_code( $contract_response );
				$contract_result = json_decode( wp_remote_retrieve_body( $contract_response ), true );
				$precision_hex = is_array( $contract_result ) && isset( $contract_result['constant_result'][0] )
					? (string) $contract_result['constant_result'][0]
					: '';
				$precision = preg_match( '/^[0-9a-f]+$/i', $precision_hex )
					? self::hex_to_decimal( $precision_hex )
					: false;
				if (
					$contract_status < 200 ||
					$contract_status >= 300 ||
					empty( $contract_result['result']['result'] ) ||
					'6' !== (string) $precision
				) {
					$failed[] = $host;
					continue;
				}
				$healthy[] = array(
					'host'         => $host,
					'block_height' => $height,
					'contract'     => $contract,
					'decimals'     => $precision,
				);
				continue;
			}

			$chain = self::rpc( $url, 'eth_chainId', array() );
			$expected_chain = '0x' . dechex( DUSDT_Settings::chain_id( $network ) );
			if ( is_wp_error( $chain ) || strtolower( (string) $chain ) !== $expected_chain ) {
				$failed[] = $host;
				continue;
			}

			$block = self::rpc( $url, 'eth_blockNumber', array() );
			if ( is_wp_error( $block ) || ! is_string( $block ) || ! preg_match( '/^0x[0-9a-f]+$/i', $block ) ) {
				$failed[] = $host;
				continue;
			}
			$block_height = self::hex_to_decimal( substr( $block, 2 ) );
			if ( false === $block_height || '0' === $block_height ) {
				$failed[] = $host;
				continue;
			}

			$contract = DUSDT_Settings::token_contract( $network );
			$decimals = self::rpc(
				$url,
				'eth_call',
				array(
					array(
						'to'   => $contract,
						'data' => '0x313ce567',
					),
					'latest',
				)
			);
			if (
				is_wp_error( $decimals ) ||
				! is_string( $decimals ) ||
				! preg_match( '/^0x[0-9a-f]+$/i', $decimals ) ||
				self::hex_to_decimal( substr( $decimals, 2 ) ) !== (string) DUSDT_Settings::decimals( $network )
			) {
				$failed[] = $host;
				continue;
			}

			$code = self::rpc( $url, 'eth_getCode', array( $contract, 'latest' ) );
			if ( is_wp_error( $code ) || ! is_string( $code ) || ! preg_match( '/^0x[0-9a-f]+$/i', $code ) || '0x' === strtolower( $code ) ) {
				$failed[] = $host;
				continue;
			}

			$healthy[] = array(
				'host'         => $host,
				'block_height' => $block_height,
				'chain_id'     => DUSDT_Settings::chain_id( $network ),
				'contract'     => $contract,
			);
		}

		if ( empty( $healthy ) ) {
			$message = $tron_api_key_missing
				? __( 'TronGrid mainnet requires a provider API key in the TRON network settings.', 'direct-usdt-gateway' )
				: __( 'No configured provider passed the live mainnet, chain ID, block and token-contract checks.', 'direct-usdt-gateway' );
			return new WP_Error(
				'dusdt_rpc_unavailable',
				$message,
				array( 'failed_hosts' => $failed )
			);
		}

		return array(
			'ok'                => true,
			'network'           => $network,
			'healthy_endpoints' => $healthy,
			'failed_hosts'      => $failed,
			'checked_at'        => time(),
		);
	}

	public static function verify( $network, $txid, $amount, $config ) {
		self::$verified_rpc_endpoints = array();
		self::$failed_rpc_endpoints = array();
		self::$selected_rpc_endpoints = array();
		$network = sanitize_key( $network );
		if ( ! in_array( $network, array( 'tron', 'ethereum', 'bsc' ), true ) || ! is_array( $config ) ) {
			return new WP_Error( 'dusdt_config_invalid', __('The network is not configured.', 'direct-usdt-gateway') );
		}
		$config['rpc_urls'] = DUSDT_Settings::rpc_urls( $config );
		if ( empty( $config['rpc_urls'] ) ) return new WP_Error( 'dusdt_rpc_https', __('At least one valid HTTPS RPC endpoint is required.', 'direct-usdt-gateway') );
		if ( (string) ( $config['token_contract'] ?? '' ) !== DUSDT_Settings::token_contract( $network ) ) return new WP_Error( 'dusdt_token_not_allowed', __('The token contract is not on the supported asset allowlist.', 'direct-usdt-gateway') );
		$decimals = DUSDT_Settings::decimals( $network );
		$units = self::decimal_to_units( $amount, $decimals );
		if ( false === $units || '0' === $units ) return new WP_Error( 'dusdt_amount_invalid', __('The invoice amount is invalid.', 'direct-usdt-gateway') );
		return 'tron' === $network
			? self::verify_tron( strtolower( trim( $txid ) ), $units, $config, $decimals )
			: self::verify_evm( $network, strtolower( trim( $txid ) ), $units, $config, $decimals );
	}

	private static function verify_evm( $network, $txid, $expected_units, $config, $decimals ) {
		if ( ! preg_match( '/^0x[a-f0-9]{64}$/', $txid ) ) return new WP_Error( 'dusdt_txid_invalid', __('Invalid transaction hash.', 'direct-usdt-gateway') );
		$contract = strtolower( DUSDT_Settings::token_contract( $network ) );
		$receiver = self::evm_address( $config['receiver'] );
		if ( ! $receiver ) return new WP_Error( 'dusdt_receiver_invalid', __('Invalid receiving address.', 'direct-usdt-gateway') );

		$precision = self::rpc_with_fallback( $config, $network, 'eth_call', array( array( 'to' => $contract, 'data' => '0x313ce567' ), 'latest' ) );
		if ( is_wp_error( $precision ) ) return $precision;
		if ( ! is_string( $precision ) || ! preg_match( '/^0x[0-9a-f]+$/i', $precision ) || self::hex_to_decimal( substr( $precision, 2 ) ) !== (string) $decimals ) {
			return new WP_Error( 'dusdt_token_precision', __('The token contract does not report the expected decimal precision.', 'direct-usdt-gateway') );
		}

		$receipt = self::rpc_with_fallback( $config, $network, 'eth_getTransactionReceipt', array( $txid ) );
		if ( is_wp_error( $receipt ) ) return $receipt;
		if ( ! is_array( $receipt ) || empty( $receipt['blockNumber'] ) ) return new WP_Error( 'dusdt_not_mined', __('The transaction is not mined yet.', 'direct-usdt-gateway') );
		if ( '0x1' !== strtolower( (string) ( $receipt['status'] ?? '' ) ) ) return new WP_Error( 'dusdt_execution_failed', __('The transaction did not execute successfully.', 'direct-usdt-gateway') );
		if ( ! empty( $receipt['transactionHash'] ) && strtolower( $receipt['transactionHash'] ) !== $txid ) return new WP_Error( 'dusdt_receipt_mismatch', __('The RPC returned a receipt for a different transaction.', 'direct-usdt-gateway') );

		$total_units = '0';
		$match_count = 0;
		$senders = array();
		foreach ( (array) ( $receipt['logs'] ?? array() ) as $log ) {
			if ( ! is_array( $log ) || strtolower( (string) ( $log['address'] ?? '' ) ) !== $contract ) continue;
			$topics = isset( $log['topics'] ) && is_array( $log['topics'] ) ? $log['topics'] : array();
			if ( count( $topics ) < 3 || strtolower( $topics[0] ) !== '0x' . self::TRANSFER_TOPIC ) continue;
			if ( strtolower( substr( $topics[2], -40 ) ) !== substr( $receiver, 2 ) ) continue;
			$data = strtolower( (string) ( $log['data'] ?? '' ) );
			if ( ! preg_match( '/^0x[0-9a-f]{64}$/', $data ) ) return new WP_Error( 'dusdt_transfer_log_invalid', __('The token transfer event data is invalid.', 'direct-usdt-gateway') );
			$units = self::hex_to_decimal( substr( $data, 2 ) );
			if ( false === $units ) return new WP_Error( 'dusdt_transfer_log_invalid', __('The token transfer amount could not be decoded.', 'direct-usdt-gateway') );
			$total_units = self::decimal_add( $total_units, $units );
			$match_count++;
			$senders[] = '0x' . substr( strtolower( $topics[1] ), -40 );
		}
		if ( 0 === $match_count || $total_units !== $expected_units ) return new WP_Error( 'dusdt_transfer_mismatch', __('The total token amount sent to this order address does not exactly match the invoice.', 'direct-usdt-gateway') );
		$senders = array_values( array_unique( $senders ) );
		$sender = 1 === count( $senders ) ? $senders[0] : 'multiple';

		$latest = self::rpc_with_fallback( $config, $network, 'eth_blockNumber', array() );
		if ( is_wp_error( $latest ) || ! is_string( $latest ) || ! preg_match( '/^0x[0-9a-f]+$/i', $latest ) ) return new WP_Error( 'dusdt_chain_unavailable', __('Could not read the latest block.', 'direct-usdt-gateway') );
		$block = hexdec( $receipt['blockNumber'] );
		$count = max( 0, hexdec( $latest ) - $block + 1 );
		$required = isset( $config['confirmations'] ) ? max( 1, absint( $config['confirmations'] ) ) : ( 'ethereum' === $network ? 12 : 15 );
		if ( $count < $required ) return new WP_Error( 'dusdt_confirmations_pending', sprintf( __( 'Waiting for confirmations (%1$d/%2$d).', 'direct-usdt-gateway' ), $count, $required ) );
		return array( 'verified' => true, 'network' => $network, 'transaction_id' => $txid, 'from' => $sender, 'to' => $receiver, 'amount_units' => $total_units, 'decimals' => $decimals, 'confirmations' => $count, 'block_number' => $block );
	}

	private static function verify_tron( $txid, $expected_units, $config, $decimals ) {
		if ( ! preg_match( '/^[a-f0-9]{64}$/', $txid ) ) return new WP_Error( 'dusdt_txid_invalid', __('Invalid TRON transaction ID.', 'direct-usdt-gateway') );
		$contract = self::tron_address_hex( DUSDT_Settings::token_contract( 'tron' ) );
		$receiver = self::tron_address_hex( $config['receiver'] );
		if ( ! $contract || ! $receiver ) return new WP_Error( 'dusdt_receiver_invalid', __('Invalid TRON address.', 'direct-usdt-gateway') );
		$headers = array( 'Content-Type' => 'application/json', 'Accept' => 'application/json' );
		if ( ! empty( $config['api_key'] ) ) $headers['TRON-PRO-API-KEY'] = sanitize_text_field( $config['api_key'] );
		$info = false;
		foreach ( DUSDT_Settings::rpc_urls( $config ) as $rpc_url ) {
			$base = untrailingslashit( esc_url_raw( $rpc_url ) );
			$res = wp_safe_remote_post( $base . '/walletsolidity/gettransactioninfobyid', array( 'timeout' => 8, 'redirection' => 0, 'headers' => $headers, 'body' => wp_json_encode( array( 'value' => $txid ) ) ) );
			if ( is_wp_error( $res ) ) continue;
			$code = (int) wp_remote_retrieve_response_code( $res );
			if ( $code < 200 || $code >= 300 ) continue;
			$candidate = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( ! is_array( $candidate ) || empty( $candidate['id'] ) || strtolower( $candidate['id'] ) !== $txid || empty( $candidate['blockNumber'] ) ) continue;
			$info = $candidate;
			break;
		}
		if ( ! is_array( $info ) ) return new WP_Error( 'dusdt_not_solidified', __('The transaction is not yet available in the solidified TRON chain through the configured endpoints.', 'direct-usdt-gateway') );
		if ( 'FAILED' === strtoupper( (string) ( $info['result'] ?? '' ) ) || 'SUCCESS' !== strtoupper( (string) ( $info['receipt']['result'] ?? '' ) ) ) return new WP_Error( 'dusdt_execution_failed', __('TRON transaction execution failed.', 'direct-usdt-gateway') );

		$total_units = '0';
		$match_count = 0;
		$senders = array();
		foreach ( (array) ( $info['log'] ?? array() ) as $log ) {
			$log_address = strtolower( preg_replace( '/^0x/', '', (string) ( $log['address'] ?? '' ) ) );
			if ( 42 === strlen( $log_address ) && 0 === strpos( $log_address, '41' ) ) $log_address = substr( $log_address, 2 );
			if ( $log_address !== substr( $contract, 2 ) ) continue;
			$topics = isset( $log['topics'] ) && is_array( $log['topics'] ) ? $log['topics'] : array();
			if ( count( $topics ) < 3 || strtolower( $topics[0] ) !== self::TRANSFER_TOPIC || strtolower( substr( $topics[2], -40 ) ) !== substr( $receiver, 2 ) ) continue;
			$data = strtolower( (string) ( $log['data'] ?? '' ) );
			if ( ! preg_match( '/^[0-9a-f]{64}$/', $data ) ) return new WP_Error( 'dusdt_transfer_log_invalid', __('The TRC-20 transfer event data is invalid.', 'direct-usdt-gateway') );
			$units = self::hex_to_decimal( $data );
			if ( false === $units ) return new WP_Error( 'dusdt_transfer_log_invalid', __('The TRC-20 transfer amount could not be decoded.', 'direct-usdt-gateway') );
			$total_units = self::decimal_add( $total_units, $units );
			$match_count++;
			$senders[] = '41' . substr( strtolower( $topics[1] ), -40 );
		}
		if ( 0 === $match_count || $total_units !== $expected_units ) return new WP_Error( 'dusdt_transfer_mismatch', __('The total TRC-20 amount sent to this order address does not exactly match the invoice.', 'direct-usdt-gateway') );
		$senders = array_values( array_unique( $senders ) );
		$sender = 1 === count( $senders ) ? $senders[0] : 'multiple';

		return array( 'verified' => true, 'network' => 'tron', 'transaction_id' => $txid, 'from' => $sender, 'to' => $config['receiver'], 'amount_units' => $total_units, 'decimals' => $decimals, 'confirmations' => 'solidified', 'block_number' => absint( $info['blockNumber'] ) );
	}

	private static function rpc_with_fallback( $config, $network, $method, $params ) {
		$expected_chain = '0x' . dechex( DUSDT_Settings::chain_id( $network ) );
		$wrong_chain = false;
		$not_mined = false;
		$urls = DUSDT_Settings::rpc_urls( $config );
		if ( ! empty( self::$selected_rpc_endpoints[ $network ] ) ) {
			$urls = array_values( array_unique( array_merge( array( self::$selected_rpc_endpoints[ $network ] ), $urls ) ) );
		}
		foreach ( $urls as $url ) {
			if ( isset( self::$failed_rpc_endpoints[ $url ] ) ) continue;
			if ( empty( self::$verified_rpc_endpoints[ $url ] ) ) {
				$chain = self::rpc( $url, 'eth_chainId', array() );
				if ( is_wp_error( $chain ) ) { self::$failed_rpc_endpoints[ $url ] = true; continue; }
				if ( strtolower( (string) $chain ) !== $expected_chain ) {
					$wrong_chain = true;
					self::$failed_rpc_endpoints[ $url ] = true;
					continue;
				}
				self::$verified_rpc_endpoints[ $url ] = true;
			}
			$result = self::rpc( $url, $method, $params );
			if ( is_wp_error( $result ) ) { self::$failed_rpc_endpoints[ $url ] = true; continue; }
			if ( null === $result ) {
				if ( 'eth_getTransactionReceipt' === $method ) $not_mined = true;
				continue;
			}
			self::$selected_rpc_endpoints[ $network ] = $url;
			return $result;
		}
		if ( $not_mined ) return new WP_Error( 'dusdt_not_mined', __('The transaction is not yet available from the configured EVM RPC endpoints.', 'direct-usdt-gateway') );
		if ( $wrong_chain ) return new WP_Error( 'dusdt_wrong_chain', __('All reachable EVM RPC endpoints are connected to the wrong blockchain.', 'direct-usdt-gateway') );
		return new WP_Error( 'dusdt_rpc_unavailable', __('No configured EVM RPC endpoint returned a usable response.', 'direct-usdt-gateway') );
	}

	private static function rpc( $url, $method, $params ) {
		$res = wp_safe_remote_post( esc_url_raw( $url ), array(
			'timeout' => 8, 'redirection' => 0,
			'headers' => array( 'Content-Type' => 'application/json', 'Accept' => 'application/json' ),
			'body' => wp_json_encode( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params ) ),
		) );
		if ( is_wp_error( $res ) ) return new WP_Error( 'dusdt_rpc_error', __('Blockchain RPC request failed.', 'direct-usdt-gateway') );
		$code = (int) wp_remote_retrieve_response_code( $res );
		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code < 200 || $code >= 300 || ! is_array( $data ) || isset( $data['error'] ) || ! array_key_exists( 'result', $data ) ) return new WP_Error( 'dusdt_rpc_invalid', __('Blockchain RPC returned an invalid response.', 'direct-usdt-gateway') );
		return $data['result'];
	}

	private static function evm_address( $address ) {
		$address = strtolower( trim( (string) $address ) );
		return preg_match( '/^0x[0-9a-f]{40}$/', $address ) ? $address : false;
	}

	private static function tron_address_hex( $address ) {
		if ( preg_match( '/^(?:41)?[0-9a-fA-F]{40}$/', (string) $address ) ) return '0x' . strtolower( substr( $address, -40 ) );
		$alphabet = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
		$bytes = array( 0 );
		foreach ( str_split( (string) $address ) as $char ) {
			$value = strpos( $alphabet, $char );
			if ( false === $value ) return false;
			$carry = $value;
			for ( $i = count( $bytes ) - 1; $i >= 0; $i-- ) { $carry += $bytes[ $i ] * 58; $bytes[ $i ] = $carry & 255; $carry >>= 8; }
			while ( $carry > 0 ) { array_unshift( $bytes, $carry & 255 ); $carry >>= 8; }
		}
		$leading = 0;
		for ( $i = 0; $i < strlen( $address ) && '1' === $address[ $i ]; $i++ ) $leading++;
		$binary = str_repeat( "\x00", $leading );
		foreach ( $bytes as $byte ) $binary .= chr( $byte );
		if ( 25 !== strlen( $binary ) ) return false;
		$payload = substr( $binary, 0, 21 );
		$checksum = substr( $binary, 21, 4 );
		$expected = substr( hash( 'sha256', hash( 'sha256', $payload, true ), true ), 0, 4 );
		if ( ! hash_equals( $expected, $checksum ) || "\x41" !== $payload[0] ) return false;
		return '0x' . bin2hex( substr( $payload, 1 ) );
	}
}

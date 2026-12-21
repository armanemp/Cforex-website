<?php
/**
 * NOWPayments EDD gateway. Only USDT on TRON, Ethereum and BNB Smart Chain.
 * A payment is completed only after a signed IPN and server-side API verification.
 */

defined( 'ABSPATH' ) || exit;

class CFOREX_NowPayments_Gateway {
	const API_BASE = 'https://api.nowpayments.io/v1';
	const REST_NAMESPACE = 'cforex/v1';
	const GATEWAY_TRON = 'cforex_usdt_trc20';
	const GATEWAY_ETHEREUM = 'cforex_usdt_erc20';
	const GATEWAY_BSC = 'cforex_usdt_bsc';

	/** @var self|null */
	private static $instance = null;

	/** @var array<string,string> */
	private $networks = array(
		self::GATEWAY_TRON     => 'usdttrc20',
		self::GATEWAY_ETHEREUM => 'usdterc20',
		self::GATEWAY_BSC      => 'usdtbsc',
	);

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'edd_registered_gateways', array( $this, 'register_gateways' ) );
		foreach ( array_keys( $this->networks ) as $gateway_id ) {
			add_action( 'edd_gateway_' . $gateway_id, array( $this, 'process_payment' ) );
			add_action( 'edd_' . $gateway_id . '_cc_form', '__return_false' );
			add_filter( 'edd_is_gateway_setup_' . $gateway_id, array( $this, 'is_gateway_ready' ) );
		}
		add_action( 'rest_api_init', array( $this, 'register_webhook_route' ) );
		add_action( 'cforex_process_nowpayments_ipn', array( $this, 'process_queued_ipn' ), 10, 2 );
	}

	/** Register gateways with the current EDD class-based gateway registry (3.3.9+). */
	public function register_gateways( $gateways ) {
		$settings = cforex_core_get_settings();
		if ( empty( $settings['payment_enabled'] ) || ! class_exists( '\\EDD\\Gateways\\Gateway' ) || '' !== cforex_core_gateway_readiness() ) {
			return $gateways;
		}
		$gateways[ self::GATEWAY_TRON ] = CFOREX_USDT_TRON_Gateway::class;
		$gateways[ self::GATEWAY_ETHEREUM ] = CFOREX_USDT_ETHEREUM_Gateway::class;
		$gateways[ self::GATEWAY_BSC ] = CFOREX_USDT_BSC_Gateway::class;
		return $gateways;
	}

	public function is_gateway_ready( $ready ) {
		$settings = cforex_core_get_settings();
		return ! empty( $settings['payment_enabled'] ) && '' === cforex_core_gateway_readiness();
	}

	/** Create an EDD pending order and a hosted NOWPayments invoice. */
	public function process_payment( $purchase_data ) {
		$gateway = isset( $purchase_data['gateway'] ) ? sanitize_key( $purchase_data['gateway'] ) : '';
		$settings = cforex_core_get_settings();
		if ( empty( $settings['payment_enabled'] ) || ! isset( $this->networks[ $gateway ] ) || '' !== cforex_core_gateway_readiness() || ! $this->is_bundle_purchase( $purchase_data ) ) {
			$this->checkout_error( $gateway );
		}
		if ( empty( $purchase_data['gateway_nonce'] ) || ! wp_verify_nonce( $purchase_data['gateway_nonce'], 'edd-gateway' ) ) {
			$this->checkout_error( $gateway );
		}
		$precision = function_exists( 'edd_currency_decimal_filter' ) ? absint( edd_currency_decimal_filter() ) : 2;
		$precision = min( 8, max( 0, $precision ) );
		$amount = isset( $purchase_data['price'] ) ? round( (float) $purchase_data['price'], $precision ) : 0;
		$email = isset( $purchase_data['user_email'] ) ? sanitize_email( $purchase_data['user_email'] ) : '';
		if ( $amount <= 0 || ! is_email( $email ) ) {
			$this->checkout_error( $gateway );
		}

		$purchase_data['status'] = 'pending';
		$purchase_data['mode'] = function_exists( 'edd_is_test_mode' ) && edd_is_test_mode() ? 'test' : 'live';
		$purchase_data['gateway'] = $gateway;
		$purchase_data['currency'] = function_exists( 'edd_get_currency' ) ? edd_get_currency() : 'USD';
		$payment_id = edd_insert_payment( $purchase_data );
		if ( ! $payment_id ) {
			$this->checkout_error( $gateway );
		}

		$settings = cforex_core_get_settings();
		$pay_currency = $this->networks[ $gateway ];
		$payload = array(
			'price_amount'       => $amount,
			'price_currency'     => strtolower( sanitize_text_field( $purchase_data['currency'] ) ),
			'pay_currency'       => $pay_currency,
			'ipn_callback_url'   => rest_url( self::REST_NAMESPACE . '/nowpayments/ipn' ),
			'order_id'           => (string) absint( $payment_id ),
			'order_description'  => 'CFOREX MT5 Bundle order #' . absint( $payment_id ),
			'success_url'        => function_exists( 'edd_get_receipt_page_uri' ) ? esc_url_raw( edd_get_receipt_page_uri( $payment_id ) ) : ( function_exists( 'cforex_core_get_success_url' ) ? cforex_core_get_success_url() : home_url( '/' ) ),
			'cancel_url'         => function_exists( 'edd_get_failed_transaction_uri' ) ? add_query_arg( 'payment-id', absint( $payment_id ), edd_get_failed_transaction_uri() ) : ( function_exists( 'cforex_core_get_checkout_url' ) ? cforex_core_get_checkout_url() : home_url( '/' ) ),
			'is_fixed_rate'      => true,
		);

		$response = $this->api_request( 'POST', '/invoice', $payload );
		if ( is_wp_error( $response ) || empty( $response['id'] ) || empty( $response['invoice_url'] ) || ! $this->is_valid_invoice_url( $response['invoice_url'] ) ) {
			if ( function_exists( 'edd_update_payment_status' ) ) {
				edd_update_payment_status( $payment_id, 'failed' );
			}
			$this->add_payment_note( $payment_id, 'NOWPayments invoice creation failed. Check gateway logs and merchant API settings.' );
			$this->checkout_error( $gateway );
		}

		$meta = array(
			'invoice_id'   => sanitize_text_field( (string) $response['id'] ),
			'pay_currency' => $pay_currency,
			'gateway'      => $gateway,
			'price_amount' => $amount,
			'price_currency' => strtoupper( sanitize_text_field( $purchase_data['currency'] ) ),
			'created_at'   => time(),
		);
		if ( function_exists( 'edd_update_payment_meta' ) ) {
			edd_update_payment_meta( $payment_id, 'cforex_nowpayments', $meta );
		}
		$this->add_payment_note( $payment_id, 'NOWPayments invoice created (' . $pay_currency . '). The order remains pending until verified IPN status is finished.' );

		if ( function_exists( 'edd_empty_cart' ) ) {
			edd_empty_cart();
		}
		wp_redirect( esc_url_raw( $response['invoice_url'] ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	private function checkout_error( $gateway ) {
		if ( function_exists( 'edd_set_error' ) ) {
			$message = function_exists( 'cforex_core_commerce_text' )
				? cforex_core_commerce_text( 'payment_error' )
				: 'Payment is currently unavailable.';
			edd_set_error( 'cforex_payment_error', $message );
		}
		$target = function_exists( 'cforex_core_get_checkout_url' ) ? cforex_core_get_checkout_url() : ( function_exists( 'edd_get_checkout_uri' ) ? edd_get_checkout_uri() : home_url( '/' ) );
		if ( $gateway ) {
			$target = add_query_arg( 'payment-mode', rawurlencode( $gateway ), $target );
		}
		wp_safe_redirect( $target );
		exit;
	}

	/** Register the public but HMAC-protected provider callback. */
	public function register_webhook_route() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/nowpayments/ipn',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_ipn' ),
				'permission_callback' => '__return_true',
			),
		);
	}

	/** Verify the signed callback, persist the event and enqueue canonical verification. */
	public function handle_ipn( WP_REST_Request $request ) {
		$settings = cforex_core_get_settings();
		$secret = trim( (string) $settings['ipn_secret'] );
		$signature = trim( (string) $request->get_header( 'x-nowpayments-sig' ) );
		$event = json_decode( $request->get_body(), true );
		if ( '' === $secret || '' === $signature || ! is_array( $event ) || ! $this->verify_signature( $event, $signature, $secret ) ) {
			return new WP_REST_Response( array( 'received' => false, 'reason' => 'invalid_signature' ), 403 );
		}

		$order_id = isset( $event['order_id'] ) ? absint( $event['order_id'] ) : 0;
		$payment_id = isset( $event['payment_id'] ) ? sanitize_text_field( (string) $event['payment_id'] ) : '';
		$status = isset( $event['payment_status'] ) ? sanitize_key( $event['payment_status'] ) : '';
		if ( ! $order_id || '' === $payment_id ) {
			return new WP_REST_Response( array( 'received' => false, 'reason' => 'missing_order_or_payment' ), 400 );
		}

		// In-progress and partial-payment states never grant delivery. Only final provider states
		// are queued for a fresh server-side lookup; the browser redirect is not trusted.
		$terminal_statuses = array( 'finished', 'failed', 'expired', 'refunded', 'partially_paid' );
		if ( ! in_array( $status, $terminal_statuses, true ) ) {
			return new WP_REST_Response( array( 'received' => true, 'queued' => false, 'status' => $status ), 200 );
		}

		if ( ! function_exists( 'edd_get_payment' ) || ! function_exists( 'edd_get_payment_meta' ) || ! function_exists( 'edd_update_payment_meta' ) || ! function_exists( 'edd_update_payment_status' ) ) {
			return new WP_REST_Response( array( 'received' => false, 'reason' => 'edd_unavailable' ), 503 );
		}
		$payment = edd_get_payment( $order_id );
		if ( ! $payment ) {
			return new WP_REST_Response( array( 'received' => false, 'reason' => 'order_not_found' ), 404 );
		}
		if ( 'refunded' === edd_get_payment_status( $order_id ) ) {
			return new WP_REST_Response( array( 'received' => true, 'completed' => false, 'duplicate' => true ), 200 );
		}

		$meta = edd_get_payment_meta( $order_id, 'cforex_nowpayments', true );
		if (
			! is_array( $meta ) ||
			empty( $meta['pay_currency'] ) ||
			empty( $meta['gateway'] ) ||
			! isset( $this->networks[ $payment->gateway ] ) ||
			$this->networks[ $payment->gateway ] !== $meta['pay_currency'] ||
			$payment->gateway !== $meta['gateway']
		) {
			return new WP_REST_Response( array( 'received' => false, 'reason' => 'gateway_metadata_mismatch' ), 409 );
		}
		if ( isset( $event['invoice_id'], $meta['invoice_id'] ) && (string) $event['invoice_id'] !== (string) $meta['invoice_id'] ) {
			return new WP_REST_Response( array( 'received' => false, 'reason' => 'invoice_mismatch' ), 409 );
		}

		// Store the signed event status only as a queue marker. The authoritative status is
		// always fetched from the provider API in process_queued_ipn().
		$pending = array(
			'payment_id' => $payment_id,
			'order_id'   => $order_id,
			'event_status' => $status,
			'received'   => time(),
			'attempts'   => 0,
		);
		edd_update_payment_meta( $order_id, 'cforex_nowpayments_ipn_pending', $pending );
		if ( ! wp_next_scheduled( 'cforex_process_nowpayments_ipn', array( $order_id, $payment_id ) ) ) {
			wp_schedule_single_event( time() + 5, 'cforex_process_nowpayments_ipn', array( $order_id, $payment_id ) );
		}
		return new WP_REST_Response( array( 'received' => true, 'queued' => true, 'status' => $status ), 200 );
	}

	/** Process a previously signed callback outside the provider's short IPN response window. */
	public function process_queued_ipn( $order_id, $payment_id ) {
		$order_id = absint( $order_id );
		$payment_id = sanitize_text_field( (string) $payment_id );
		if ( ! $order_id || '' === $payment_id || ! function_exists( 'edd_get_payment' ) ) {
			return;
		}

		$payment = edd_get_payment( $order_id );
		if ( ! $payment ) {
			return;
		}
		$current_status = function_exists( 'edd_get_payment_status' ) ? edd_get_payment_status( $order_id ) : '';
		if ( 'refunded' === $current_status ) {
			edd_update_payment_meta( $order_id, 'cforex_nowpayments_ipn_pending', array() );
			return;
		}

		$pending = edd_get_payment_meta( $order_id, 'cforex_nowpayments_ipn_pending', true );
		$meta = edd_get_payment_meta( $order_id, 'cforex_nowpayments', true );
		if (
			! is_array( $pending ) ||
			! isset( $pending['payment_id'], $pending['order_id'], $pending['event_status'] ) ||
			! is_array( $meta ) ||
			$payment_id !== (string) $pending['payment_id'] ||
			$order_id !== absint( $pending['order_id'] ) ||
			! in_array( $pending['event_status'], array( 'finished', 'failed', 'expired', 'refunded', 'partially_paid' ), true ) ||
			empty( $meta['gateway'] ) ||
			! isset( $meta['pay_currency'], $meta['price_amount'], $meta['price_currency'], $meta['invoice_id'] )
		) {
			return;
		}

		$remote = $this->api_request( 'GET', '/payment/' . rawurlencode( $payment_id ) );
		if ( is_wp_error( $remote ) ) {
			$this->retry_queued_ipn( $order_id, $payment_id, $pending, 'NOWPayments status lookup temporarily failed. Verification will be retried.' );
			return;
		}

		$remote_order = isset( $remote['order_id'] ) ? (string) $remote['order_id'] : '';
		$remote_status = isset( $remote['payment_status'] ) ? sanitize_key( $remote['payment_status'] ) : '';
		$remote_currency = isset( $remote['pay_currency'] ) ? strtolower( sanitize_text_field( $remote['pay_currency'] ) ) : '';
		$remote_price_currency = isset( $remote['price_currency'] ) ? strtoupper( sanitize_text_field( $remote['price_currency'] ) ) : '';
		$precision = function_exists( 'edd_currency_decimal_filter' ) ? absint( edd_currency_decimal_filter() ) : 2;
		$expected_amount = round( (float) $payment->total, $precision );
		$meta_amount = round( (float) $meta['price_amount'], $precision );
		$remote_amount = isset( $remote['price_amount'] ) && is_numeric( $remote['price_amount'] ) ? round( (float) $remote['price_amount'], $precision ) : -1;
		$final_statuses = array( 'finished', 'failed', 'expired', 'refunded', 'partially_paid' );

		if ( ! in_array( $remote_status, $final_statuses, true ) ) {
			$this->retry_queued_ipn( $order_id, $payment_id, $pending, 'NOWPayments has not reached a final payment status yet. Verification will be retried.' );
			return;
		}

		if (
			(string) $order_id !== $remote_order ||
			( isset( $remote['invoice_id'] ) && (string) $remote['invoice_id'] !== (string) $meta['invoice_id'] ) ||
			! isset( $this->networks[ $payment->gateway ] ) ||
			$payment->gateway !== $meta['gateway'] ||
			$this->networks[ $payment->gateway ] !== $remote_currency ||
			$this->networks[ $payment->gateway ] !== $meta['pay_currency'] ||
			strtoupper( (string) $payment->currency ) !== $remote_price_currency ||
			strtoupper( (string) $payment->currency ) !== strtoupper( (string) $meta['price_currency'] ) ||
			abs( $expected_amount - $meta_amount ) > 0.02 ||
			abs( $expected_amount - $remote_amount ) > 0.02 ||
			( isset( $remote['payment_id'] ) && (string) $remote['payment_id'] !== $payment_id )
		) {
			$this->add_payment_note( $order_id, 'NOWPayments IPN received but did not pass canonical payment/order/network/amount verification. Manual review required.' );
			edd_update_payment_meta( $order_id, 'cforex_nowpayments_ipn_pending', array() );
			return;
		}

		$last_verified = edd_get_payment_meta( $order_id, 'cforex_nowpayments_last_verified_state', true );
		if (
			is_array( $last_verified ) &&
			isset( $last_verified['payment_id'], $last_verified['status'] ) &&
			$payment_id === (string) $last_verified['payment_id'] &&
			$remote_status === (string) $last_verified['status']
		) {
			edd_update_payment_meta( $order_id, 'cforex_nowpayments_ipn_pending', array() );
			return;
		}

		// Never downgrade a completed order because of a stale failure event. A verified refund
		// is the sole terminal event allowed to move a completed order to refunded.
		if ( 'finished' === $remote_status ) {
			if ( 'complete' !== $current_status ) {
				if ( ! edd_update_payment_status( $order_id, 'complete' ) ) {
					$this->retry_queued_ipn( $order_id, $payment_id, $pending, 'Verified payment could not update the EDD order status. Verification will be retried.' );
					return;
				}
			}
			if ( class_exists( 'EDD_Payment' ) ) {
				$payment_object = new EDD_Payment( $order_id );
				$payment_object->transaction_id = $payment_id;
				$payment_object->save();
			}
			edd_update_payment_meta( $order_id, 'cforex_nowpayments_payment_id', $payment_id );
			edd_update_payment_meta( $order_id, 'cforex_nowpayments_manual_review', array() );
			$this->add_payment_note( $order_id, 'USDT payment verified by NOWPayments. Network: ' . $remote_currency . '; payment ID: ' . $payment_id . '.' );
		} elseif ( in_array( $remote_status, array( 'failed', 'expired' ), true ) ) {
			if ( ! in_array( $current_status, array( 'complete', 'refunded', 'failed' ), true ) ) {
				if ( ! edd_update_payment_status( $order_id, 'failed' ) ) {
					$this->retry_queued_ipn( $order_id, $payment_id, $pending, 'Verified unsuccessful payment could not update the EDD order status. Verification will be retried.' );
					return;
				}
				$this->add_payment_note( $order_id, 'NOWPayments confirmed the payment as ' . $remote_status . '. No download access was granted.' );
			} elseif ( 'complete' === $current_status ) {
				$this->add_payment_note( $order_id, 'NOWPayments reported ' . $remote_status . ' after the order was completed. The completed order was not downgraded; review provider records.' );
			}
		} elseif ( 'partially_paid' === $remote_status ) {
			edd_update_payment_meta(
				$order_id,
				'cforex_nowpayments_manual_review',
				array( 'status' => 'partially_paid', 'payment_id' => $payment_id, 'checked_at' => time() )
			);
			$this->add_payment_note( $order_id, 'NOWPayments reports a partial payment. No download access was granted; manual review is required.' );
		} elseif ( 'refunded' === $remote_status ) {
			if ( 'refunded' !== $current_status ) {
				if ( ! edd_update_payment_status( $order_id, 'refunded' ) ) {
					$this->retry_queued_ipn( $order_id, $payment_id, $pending, 'Verified refund could not update the EDD order status. Verification will be retried.' );
					return;
				}
				$this->add_payment_note( $order_id, 'NOWPayments confirmed a refund for payment ID: ' . $payment_id . '.' );
			}
		}

		edd_update_payment_meta( $order_id, 'cforex_nowpayments_last_verified_state', array( 'payment_id' => $payment_id, 'status' => $remote_status, 'verified_at' => time() ) );
		edd_update_payment_meta( $order_id, 'cforex_nowpayments_ipn_pending', array() );
	}

	/** Retry provider lookups on transient failure without holding the IPN request open. */
	private function retry_queued_ipn( $order_id, $payment_id, $pending, $note ) {
		$attempts = isset( $pending['attempts'] ) ? absint( $pending['attempts'] ) + 1 : 1;
		$pending['attempts'] = $attempts;
		if ( function_exists( 'edd_update_payment_meta' ) ) {
			edd_update_payment_meta( $order_id, 'cforex_nowpayments_ipn_pending', $pending );
		}
		if ( $attempts <= 8 && ! wp_next_scheduled( 'cforex_process_nowpayments_ipn', array( $order_id, $payment_id ) ) ) {
			wp_schedule_single_event( time() + min( 900, 30 * $attempts ), 'cforex_process_nowpayments_ipn', array( $order_id, $payment_id ) );
		} else {
			$this->add_payment_note( $order_id, $note . ' Automatic retries exhausted; review provider dashboard and order manually.' );
		}
	}

	/** Validate that checkout can contain only the configured one-bundle product. */
	private function is_bundle_purchase( $purchase_data ) {
		$settings = cforex_core_get_settings();
		$bundle_id = absint( $settings['download_id'] );
		$allowed_ids = array( $bundle_id );
		if ( $bundle_id && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
			$translated_id = absint( pll_get_post( $bundle_id, pll_current_language( 'slug' ) ) );
			if ( $translated_id ) {
				$allowed_ids[] = $translated_id;
			}
		}
		$downloads = isset( $purchase_data['downloads'] ) && is_array( $purchase_data['downloads'] ) ? array_values( $purchase_data['downloads'] ) : array();
		if ( ! $bundle_id || 1 !== count( $downloads ) || ! is_array( $downloads[0] ) || ! isset( $downloads[0]['id'] ) ) {
			return false;
		}
		return in_array( absint( $downloads[0]['id'] ), array_unique( $allowed_ids ), true );
	}

	/** NOWPayments signature uses recursively key-sorted JSON and HMAC SHA-512. */
	private function verify_signature( $payload, $received_signature, $secret ) {
		$this->sort_recursively( $payload );
		$json = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( ! is_string( $json ) ) {
			return false;
		}
		$expected = hash_hmac( 'sha512', $json, $secret );
		return hash_equals( strtolower( $expected ), strtolower( $received_signature ) );
	}

	private function sort_recursively( &$value ) {
		if ( ! is_array( $value ) ) {
			return;
		}
		ksort( $value );
		foreach ( $value as &$item ) {
			if ( is_array( $item ) ) {
				$this->sort_recursively( $item );
			}
		}
		unset( $item );
	}

	/** Make an authenticated HTTPS request to NOWPayments. */
	private function api_request( $method, $path, $body = null ) {
		$settings = cforex_core_get_settings();
		$api_key = trim( (string) $settings['nowpayments_api_key'] );
		if ( '' === $api_key ) {
			return new WP_Error( 'cforex_missing_api_key', 'NOWPayments API key is missing.' );
		}
		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => 20,
			'headers' => array(
				'x-api-key'    => $api_key,
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}
		$response = wp_remote_request( self::API_BASE . $path, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			return new WP_Error( 'cforex_nowpayments_api_error', 'NOWPayments API request failed.', array( 'status' => $code ) );
		}
		return $data;
	}

	/** Redirect only to the official provider invoice host over HTTPS. */
	private function is_valid_invoice_url( $url ) {
		$url = esc_url_raw( $url );
		$parts = wp_parse_url( $url );
		return is_array( $parts ) && isset( $parts['scheme'], $parts['host'] ) && 'https' === strtolower( $parts['scheme'] ) && 'nowpayments.io' === strtolower( $parts['host'] );
	}

	private function add_payment_note( $payment_id, $note ) {
		if ( function_exists( 'edd_insert_payment_note' ) ) {
			edd_insert_payment_note( absint( $payment_id ), sanitize_text_field( $note ) );
		}
	}
}

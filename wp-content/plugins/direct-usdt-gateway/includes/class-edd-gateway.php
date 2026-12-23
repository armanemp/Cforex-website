<?php
/**
 * EDD checkout and customer-submitted transaction verification.
 */
defined( 'ABSPATH' ) || exit;
final class DUSDT_EDD_Gateway {
	private static $gateways = array( 'dusdt_tron' => 'tron', 'dusdt_ethereum' => 'ethereum', 'dusdt_bsc' => 'bsc' );

	public static function init() {
		if ( ! DUSDT_Settings::edd_compatible() ) return;
		require_once DUSDT_PATH . 'includes/class-edd-gateway-classes.php';
		add_filter( 'edd_registered_gateways', array( __CLASS__, 'register_gateways' ) );
		foreach ( self::$gateways as $gateway_id => $network ) {
			add_action( 'edd_gateway_' . $gateway_id, array( __CLASS__, 'process_payment' ) );
			add_action( 'edd_' . $gateway_id . '_cc_form', '__return_false' );
			add_filter( 'edd_is_gateway_setup_' . $gateway_id, function( $ready ) use ( $network ) {
				return DUSDT_Settings::is_network_ready( $network );
			} );
		}
		add_filter( 'the_content', array( __CLASS__, 'append_invoice' ), 99 );
		add_action( 'admin_post_dusdt_submit_tx', array( __CLASS__, 'submit_transaction' ) );
		add_action( 'dusdt_recheck_pending_payment', array( __CLASS__, 'recheck_pending_payment' ), 10, 1 );
		add_action( 'admin_post_dusdt_admin_recheck_tx', array( __CLASS__, 'admin_recheck_transaction' ) );
		add_action( 'edd_view_order_details_payment_meta_after', array( __CLASS__, 'render_manual_review_meta' ), 10, 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ), 120 );
		add_action( 'template_redirect', array( __CLASS__, 'disable_invoice_cache' ), 0 );
	}

	public static function enqueue_assets() {
		if ( empty( $_GET['dusdt_payment_id'] ) ) {
			return;
		}
		$css_path = DUSDT_PATH . 'assets/css/invoice.css';
		$css_version = is_file( $css_path ) ? (string) filemtime( $css_path ) : DUSDT_VERSION;
		wp_enqueue_style( 'dusdt-invoice', DUSDT_URL . 'assets/css/invoice.css', array(), $css_version );

		$qr_path = DUSDT_PATH . 'assets/js/qrcode.min.js';
		$qr_version = is_file( $qr_path ) ? (string) filemtime( $qr_path ) : DUSDT_VERSION;
		wp_enqueue_script( 'dusdt-qr-code', DUSDT_URL . 'assets/js/qrcode.min.js', array(), $qr_version, true );

		$invoice_js_path = DUSDT_PATH . 'assets/js/invoice.js';
		$invoice_js_version = is_file( $invoice_js_path ) ? (string) filemtime( $invoice_js_path ) : DUSDT_VERSION;
		wp_enqueue_script( 'dusdt-invoice', DUSDT_URL . 'assets/js/invoice.js', array( 'dusdt-qr-code' ), $invoice_js_version, true );
	}

	/** Invoice pages contain private order state and must never be page-cached. */
	public static function disable_invoice_cache() {
		if ( is_admin() || empty( $_GET['dusdt_payment_id'] ) ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}
		if ( ! headers_sent() ) {
			header( 'Cache-Control: no-store, private, max-age=0, must-revalidate', true );
			header( 'Pragma: no-cache', true );
		}
	}

	public static function register_gateways( $gateways ) {
		$classes = array( 'tron' => 'DUSDT_TRON_Gateway', 'ethereum' => 'DUSDT_ETHEREUM_Gateway', 'bsc' => 'DUSDT_BSC_Gateway' );
		foreach ( self::$gateways as $gateway_id => $network ) {
			if ( DUSDT_Settings::is_network_ready( $network ) ) $gateways[ $gateway_id ] = $classes[ $network ];
		}
		return $gateways;
	}

	private static function payment_status( $payment ) {
		if ( function_exists( 'edd_get_payment_status' ) ) return (string) edd_get_payment_status( $payment );
		return is_object( $payment ) && isset( $payment->status ) ? (string) $payment->status : '';
	}
	private static function is_complete( $payment ) {
		return in_array( self::payment_status( $payment ), array( 'complete', 'publish' ), true );
	}

	public static function process_payment( $purchase_data ) {
		$gateway = isset( $purchase_data['gateway'] ) ? sanitize_key( $purchase_data['gateway'] ) : '';
		$network = self::$gateways[ $gateway ] ?? '';
		if (
			! is_user_logged_in() ||
			! $network ||
			! DUSDT_Settings::is_network_ready( $network ) ||
			! function_exists( 'edd_insert_payment' )
		) {
			self::checkout_error( $gateway );
		}
		if ( empty( $purchase_data['gateway_nonce'] ) || ! wp_verify_nonce( $purchase_data['gateway_nonce'], 'edd-gateway' ) ) {
			self::checkout_error( $gateway );
		}

		$current_user = wp_get_current_user();
		$email = $current_user instanceof WP_User ? sanitize_email( $current_user->user_email ) : '';
		$currency = isset( $purchase_data['currency'] ) ? strtoupper( sanitize_text_field( $purchase_data['currency'] ) ) : 'USD';
		$amount = isset( $purchase_data['price'] ) ? trim( (string) $purchase_data['price'] ) : '0';
		$amount_units = DUSDT_Chain_Verifier::decimal_to_units( $amount, DUSDT_Settings::decimals( $network ) );

		if ( 'USD' !== $currency || ! is_email( $email ) || false === $amount_units || '0' === $amount_units ) {
			self::checkout_error( $gateway );
		}

		// The order is always bound to the authenticated WordPress customer;
		// never trust a guest email or a client-supplied user ID.
		$purchase_data['user_email'] = $email;
		$purchase_data['user_info'] = isset( $purchase_data['user_info'] ) && is_array( $purchase_data['user_info'] )
			? $purchase_data['user_info']
			: array();
		$purchase_data['user_info']['id'] = absint( $current_user->ID );
		$purchase_data['user_info']['email'] = $email;
		$purchase_data['user_info']['first_name'] = sanitize_text_field( $current_user->first_name );
		$purchase_data['user_info']['last_name'] = sanitize_text_field( $current_user->last_name );
		$purchase_data['status'] = 'pending';
		$purchase_data['mode'] = 'live';
		$purchase_data['gateway'] = $gateway;
		$purchase_data['currency'] = 'USD';

		$payment_id = edd_insert_payment( $purchase_data );
		if ( ! $payment_id ) {
			self::checkout_error( $gateway );
		}

		$address = DUSDT_Address_Pool::allocate( $network, $payment_id );
		if ( ! $address ) {
			edd_update_payment_status( $payment_id, 'failed' );
			self::checkout_error( $gateway );
		}

		$invoice = array(
			'network' => $network,
			'address' => $address,
			'amount' => $amount,
			'amount_units' => $amount_units,
			'customer_id' => absint( $current_user->ID ),
			'created_at' => time(),
			'expires_at' => time() + 1800,
		);
		edd_update_payment_meta( $payment_id, 'dusdt_invoice', $invoice );
		if ( function_exists( 'edd_empty_cart' ) ) {
			edd_empty_cart();
		}

		$key = self::payment_key( $payment_id );
		if ( '' === $key ) {
			edd_update_payment_status( $payment_id, 'failed' );
			self::checkout_error( $gateway );
		}

		$receipt = self::receipt_url();
		wp_safe_redirect( add_query_arg( array( 'dusdt_payment_id' => absint( $payment_id ), 'payment_key' => $key ), $receipt ) );
		exit;
	}

	private static function receipt_url() {
		if ( function_exists( 'edd_get_success_page_uri' ) ) return edd_get_success_page_uri();
		if ( function_exists( 'edd_get_receipt_page_uri' ) ) return edd_get_receipt_page_uri();
		return home_url( '/' );
	}

	private static function payment_key( $payment_id ) {
		if ( function_exists( 'edd_get_payment_key' ) ) return (string) edd_get_payment_key( $payment_id );
		$payment = function_exists( 'edd_get_payment' ) ? edd_get_payment( $payment_id ) : false;
		return is_object( $payment ) && isset( $payment->key ) ? (string) $payment->key : '';
	}

	/** Validate the transaction-hash format for the invoice's actual network. */
	public static function valid_transaction_hash( $network, $txid ) {
		$network = sanitize_key( $network );
		$txid = strtolower( trim( (string) $txid ) );

		if ( 'tron' === $network ) {
			return 1 === preg_match( '/^[a-f0-9]{64}$/', $txid );
		}

		return in_array( $network, array( 'ethereum', 'bsc' ), true )
			&& 1 === preg_match( '/^0x[a-f0-9]{64}$/', $txid );
	}

	/** Identify verifier failures that are expected to clear after propagation or provider recovery. */
	public static function is_retryable_verification_error( $error ) {
		$code = is_wp_error( $error )
			? (string) $error->get_error_code()
			: sanitize_key( (string) $error );

		return in_array(
			$code,
			array(
				'dusdt_not_mined',
				'dusdt_confirmations_pending',
				'dusdt_not_solidified',
				'dusdt_chain_unavailable',
				'dusdt_rpc_unavailable',
				'dusdt_rpc_error',
				'dusdt_rpc_invalid',
			),
			true
		);
	}

	/** Queue one bounded, one-minute retry without creating a permanent cron loop. */
	private static function schedule_pending_recheck( $payment_id ) {
		$payment_id = absint( $payment_id );
		if ( ! $payment_id || ! function_exists( 'wp_schedule_single_event' ) ) {
			return false;
		}

		$args = array( $payment_id );
		if ( wp_next_scheduled( 'dusdt_recheck_pending_payment', $args ) ) {
			return true;
		}

		return false !== wp_schedule_single_event( time() + 60, 'dusdt_recheck_pending_payment', $args );
	}

	/** Remove order metadata through the EDD 3.x payment object API. */
	private static function delete_payment_meta( $payment_id, $meta_key ) {
		$payment = function_exists( 'edd_get_payment' ) ? edd_get_payment( absint( $payment_id ) ) : false;
		if ( $payment && is_object( $payment ) && method_exists( $payment, 'delete_meta' ) ) {
			$payment->delete_meta( sanitize_key( $meta_key ) );
		}
	}

	/** Move an order to a visible manual-review state and stop its retry queue. */
	private static function mark_manual_review( $payment_id, $network, $txid, $reason, $message ) {
		$payment_id = absint( $payment_id );
		if ( ! $payment_id ) {
			return;
		}

		edd_update_payment_meta( $payment_id, 'dusdt_invoice_status', 'manual_review' );
		edd_update_payment_meta( $payment_id, 'dusdt_last_error', sanitize_text_field( $message ) );
		if ( '' !== (string) $txid ) {
			edd_update_payment_meta( $payment_id, 'dusdt_last_attempted_tx_hash', sanitize_text_field( $txid ) );
			self::record_manual_review( $payment_id, $network, $txid, $reason, $message );
		}
		delete_transient( 'dusdt_recheck_attempts_' . $payment_id );
		self::delete_payment_meta( $payment_id, 'dusdt_pending_tx_hash' );
		self::delete_payment_meta( $payment_id, 'dusdt_pending_tx_submitted_at' );
		if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
			wp_clear_scheduled_hook( 'dusdt_recheck_pending_payment', array( $payment_id ) );
		}
	}

	/** Finalize a verified transfer exactly once and only after EDD confirms completion. */
	private static function complete_verified_transaction( $payment_id, $payment, $network, $txid, $result ) {
		if ( ! DUSDT_Address_Pool::claim_transaction( $network, $txid, $payment_id, $result['amount_units'] ) ) {
			$message = __( 'This transaction hash was already claimed by another order. Manual investigation is required.', 'direct-usdt-gateway' );
			self::mark_manual_review( $payment_id, $network, $txid, 'duplicate_transaction', $message );
			return new WP_Error( 'dusdt_duplicate_transaction', $message );
		}

		edd_update_payment_meta( $payment_id, 'dusdt_transaction', $result );
		edd_update_payment_meta( $payment_id, 'dusdt_invoice_status', 'verified' );
		edd_update_payment_meta( $payment_id, 'dusdt_last_error', '' );
		if ( method_exists( $payment, 'save' ) ) {
			$payment->transaction_id = $txid;
			$payment->save();
		}
		edd_update_payment_status( $payment_id, 'complete' );
		$updated = function_exists( 'edd_get_payment' ) ? edd_get_payment( $payment_id ) : false;
		if ( ! $updated || ! is_object( $updated ) || ! self::is_complete( $updated ) ) {
			$message = __( 'The chain transfer was verified, but EDD did not complete the order. Manual reconciliation is required.', 'direct-usdt-gateway' );
			DUSDT_Address_Pool::release_transaction_claim( $network, $txid, $payment_id );
			self::mark_manual_review( $payment_id, $network, $txid, 'order_completion_failed', $message );
			return new WP_Error( 'dusdt_order_completion_failed', $message );
		}

		self::delete_payment_meta( $payment_id, 'dusdt_pending_tx_hash' );
		self::delete_payment_meta( $payment_id, 'dusdt_pending_tx_submitted_at' );
		delete_transient( 'dusdt_recheck_attempts_' . $payment_id );
		delete_transient( 'dusdt_attempts_' . $payment_id );
		if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
			wp_clear_scheduled_hook( 'dusdt_recheck_pending_payment', array( absint( $payment_id ) ) );
		}
		return true;
	}

	/** Recheck a submitted hash after propagation and confirmation delays. */
	public static function recheck_pending_payment( $payment_id ) {
		$payment_id = absint( $payment_id );
		if ( ! $payment_id || ! function_exists( 'edd_get_payment' ) ) {
			return;
		}

		$payment = edd_get_payment( $payment_id );
		if ( ! $payment || ! is_object( $payment ) || 'pending' !== self::payment_status( $payment ) ) {
			return;
		}

		$invoice = edd_get_payment_meta( $payment_id, 'dusdt_invoice', true );
		$txid = (string) edd_get_payment_meta( $payment_id, 'dusdt_pending_tx_hash', true );
		$invoice_status = (string) edd_get_payment_meta( $payment_id, 'dusdt_invoice_status', true );
		if ( ! is_array( $invoice ) || empty( $invoice['network'] ) || '' === $txid || 'awaiting_confirmations' !== $invoice_status ) {
			return;
		}

		$network = sanitize_key( $invoice['network'] );
		$attempts = absint( get_transient( 'dusdt_recheck_attempts_' . $payment_id ) ) + 1;
		set_transient( 'dusdt_recheck_attempts_' . $payment_id, $attempts, 3 * HOUR_IN_SECONDS );
		if ( $attempts >= 120 ) {
			self::mark_manual_review(
				$payment_id,
				$network,
				$txid,
				'automatic_verification_timeout',
				__( 'Automatic verification did not reach the required finality within two hours. Please review this transaction manually.', 'direct-usdt-gateway' )
			);
			return;
		}

		$config = DUSDT_Settings::network( $network );
		$config['token_contract'] = DUSDT_Settings::token_contract( $network );
		$config['receiver'] = $invoice['address'];
		$config['decimals'] = DUSDT_Settings::decimals( $network );
		$config['chain_id'] = DUSDT_Settings::chain_id( $network );
		$result = DUSDT_Chain_Verifier::verify( $network, $txid, $invoice['amount'], $config );

		if ( is_wp_error( $result ) ) {
			if ( self::is_retryable_verification_error( $result ) && $attempts < 120 && self::schedule_pending_recheck( $payment_id ) ) {
				edd_update_payment_meta( $payment_id, 'dusdt_last_error', sanitize_text_field( $result->get_error_message() ) );
				return;
			}

			$message = self::is_retryable_verification_error( $result )
				? __( 'Automatic verification could not be scheduled or did not finish in time. Manual review is required.', 'direct-usdt-gateway' )
				: $result->get_error_message();
			self::mark_manual_review( $payment_id, $network, $txid, $result->get_error_code(), $message );
			return;
		}

		$completed = self::complete_verified_transaction( $payment_id, $payment, $network, $txid, $result );
		if ( is_wp_error( $completed ) ) {
			edd_update_payment_meta( $payment_id, 'dusdt_last_error', sanitize_text_field( $completed->get_error_message() ) );
		}
	}

	private static function invoice_text( $key, $fallback ) {
		$translated = apply_filters( 'dusdt_invoice_text', $fallback, sanitize_key( $key ) );
		return is_string( $translated ) && '' !== $translated ? $translated : $fallback;
	}

	private static function invoice_network_label( $network ) {
		$fallback = DUSDT_Settings::network_label( $network );
		$translated = apply_filters( 'dusdt_network_label', $fallback, sanitize_key( $network ) );
		return is_string( $translated ) && '' !== $translated ? $translated : $fallback;
	}

	/**
	 * Bind invoice access and transaction submission to the WordPress customer
	 * who owns the EDD order. The payment key is an additional receipt check,
	 * never a substitute for account ownership.
	 */
	private static function current_customer_owns_invoice( $payment, $invoice ) {
		if ( ! is_user_logged_in() || ! is_object( $payment ) || ! is_array( $invoice ) ) {
			return false;
		}

		$invoice_owner = isset( $invoice['customer_id'] ) ? absint( $invoice['customer_id'] ) : 0;
		$payment_owner = function_exists( 'edd_get_payment_user_id' )
			? absint( edd_get_payment_user_id( $payment ) )
			: ( isset( $payment->user_id ) ? absint( $payment->user_id ) : 0 );

		if ( $invoice_owner && $payment_owner && $invoice_owner !== $payment_owner ) {
			return false;
		}

		$owner_id = $invoice_owner ? $invoice_owner : $payment_owner;
		return $owner_id > 0 && $owner_id === get_current_user_id();
	}

	public static function append_invoice( $content ) {
		if ( is_admin() || ! is_main_query() || ! in_the_loop() || empty( $_GET['dusdt_payment_id'] ) ) {
			return $content;
		}
		$id = absint( wp_unslash( $_GET['dusdt_payment_id'] ) );
		$payment = function_exists( 'edd_get_payment' ) ? edd_get_payment( $id ) : false;
		$key = isset( $_GET['payment_key'] ) ? sanitize_text_field( wp_unslash( $_GET['payment_key'] ) ) : '';
		if (
			! $payment ||
			! is_object( $payment ) ||
			'' === $key ||
			! isset( $payment->key ) ||
			! hash_equals( (string) $payment->key, $key )
		) {
			return $content;
		}
		$invoice = edd_get_payment_meta( $id, 'dusdt_invoice', true );
		if ( ! is_array( $invoice ) || empty( $invoice['network'] ) || empty( $invoice['address'] ) ) {
			return $content;
		}
		if ( ! self::current_customer_owns_invoice( $payment, $invoice ) ) {
			return $content;
		}

		$network = sanitize_key( $invoice['network'] );
		if ( ! in_array( $network, array( 'tron', 'ethereum', 'bsc' ), true ) || ! DUSDT_Settings::valid_wallet_address( $network, (string) $invoice['address'] ) ) {
			return $content;
		}
		$dir = is_rtl() ? 'rtl' : 'ltr';
		$heading_id = 'dusdt-invoice-title-' . $id;
		$network_label = self::invoice_network_label( $network );
		$amount = isset( $invoice['amount'] ) ? (string) $invoice['amount'] : '';
		$asset = DUSDT_Settings::asset_symbol( $network );
		$address = (string) $invoice['address'];

		if ( self::is_complete( $payment ) ) {
			$html  = '<section class="dusdt-invoice" dir="' . esc_attr( $dir ) . '" aria-labelledby="' . esc_attr( $heading_id ) . '" role="status">';
			$html .= '<header class="dusdt-invoice__header"><span class="dusdt-invoice__eyebrow">' . esc_html( $network_label ) . '</span>';
			$html .= '<h2 id="' . esc_attr( $heading_id ) . '">' . esc_html( self::invoice_text( 'confirmed_title', __( 'Payment confirmed', 'direct-usdt-gateway' ) ) ) . '</h2></header>';
			$html .= '<p class="dusdt-invoice__success">' . esc_html( self::invoice_text( 'confirmed_text', __( 'Your payment has been verified on the blockchain. Your order is complete.', 'direct-usdt-gateway' ) ) ) . '</p>';
			$html .= '</section>';
			return $content . $html;
		}
		if ( 'pending' !== self::payment_status( $payment ) ) {
			return $content;
		}

		$expired = time() > absint( $invoice['expires_at'] ?? 0 );
		$invoice_status = (string) edd_get_payment_meta( $id, 'dusdt_invoice_status', true );
		$error = 'awaiting_confirmations' === $invoice_status ? '' : (string) edd_get_payment_meta( $id, 'dusdt_last_error', true );
		$manual_review = 'manual_review' === $invoice_status;
		$pending_txid = (string) edd_get_payment_meta( $id, 'dusdt_pending_tx_hash', true );
		$html  = '<section class="dusdt-invoice" dir="' . esc_attr( $dir ) . '" aria-labelledby="' . esc_attr( $heading_id ) . '">';
		$html .= '<header class="dusdt-invoice__header"><h2 id="' . esc_attr( $heading_id ) . '">' . esc_html( self::invoice_text( 'title', __( 'Complete your payment', 'direct-usdt-gateway' ) ) ) . '</h2>';
		$html .= '<p>' . esc_html( self::invoice_text( 'intro', __( 'Send the exact amount below to the receiving address on the selected network.', 'direct-usdt-gateway' ) ) ) . '</p></header>';
		if ( '' !== $error ) {
			$html .= '<div class="dusdt-invoice__error" role="alert">' . esc_html( $error ) . '</div>';
		}
		$html .= '<div class="dusdt-invoice__summary">';
		$html .= '<div class="dusdt-invoice__summary-item"><span>' . esc_html( self::invoice_text( 'network_label', __( 'Network', 'direct-usdt-gateway' ) ) ) . '</span><strong>' . esc_html( $network_label ) . '</strong></div>';
		$html .= '<div class="dusdt-invoice__summary-item"><span>' . esc_html( self::invoice_text( 'amount_label', __( 'Amount due', 'direct-usdt-gateway' ) ) ) . '</span><strong class="dusdt-invoice__amount" dir="ltr">' . esc_html( $amount ) . ' ' . esc_html( $asset ) . '</strong></div>';
		$html .= '<div class="dusdt-invoice__summary-item dusdt-invoice__summary-item--address"><span>' . esc_html( self::invoice_text( 'address_label', __( 'Receiving address', 'direct-usdt-gateway' ) ) ) . '</span>';
		$html .= '<code class="dusdt-invoice__address" dir="ltr">' . esc_html( $address ) . '</code>';
		$html .= '<button type="button" class="dusdt-invoice__copy" data-dusdt-copy="' . esc_attr( $address ) . '" data-copy-label="' . esc_attr( self::invoice_text( 'copy_button', __( 'Copy address', 'direct-usdt-gateway' ) ) ) . '" data-copied-label="' . esc_attr( self::invoice_text( 'copy_success', __( 'Address copied', 'direct-usdt-gateway' ) ) ) . '">' . esc_html( self::invoice_text( 'copy_button', __( 'Copy address', 'direct-usdt-gateway' ) ) ) . '</button></div>';
		$html .= '</div>';

		if ( ! $expired && ! $manual_review && 'awaiting_confirmations' !== $invoice_status ) {
			$html .= '<div class="dusdt-invoice__qr-panel"><p>' . esc_html( self::invoice_text( 'qr_label', __( 'Scan this code with your wallet', 'direct-usdt-gateway' ) ) ) . '</p>';
			$html .= '<div class="dusdt-invoice__qr" data-dusdt-qr data-address="' . esc_attr( $address ) . '" role="img" aria-label="' . esc_attr( self::invoice_text( 'qr_label', __( 'Scan this code with your wallet', 'direct-usdt-gateway' ) ) ) . '"></div>';
			$html .= '<noscript><span>' . esc_html( $address ) . '</span></noscript></div>';
		}
		$html .= '<p class="dusdt-invoice__transfer-note">' . esc_html( self::invoice_text( 'transfer_note', __( 'Send only the specified token on this network. Network fees are paid separately; do not send native TRX, ETH or BNB.', 'direct-usdt-gateway' ) ) ) . '</p>';
		if ( 'bsc' === $network ) {
			$html .= '<p class="dusdt-invoice__asset-notice" role="note">' . esc_html( self::invoice_text( 'bsc_notice', __( 'This network uses Binance-Peg BSC-USD, not Tether-issued USD₮. Send only if your wallet explicitly supports this exact asset on BNB Smart Chain.', 'direct-usdt-gateway' ) ) ) . '</p>';
		}

		if ( 'awaiting_confirmations' === $invoice_status && '' !== $pending_txid ) {
			$html .= '<div class="dusdt-invoice__waiting" role="status"><strong>' . esc_html( self::invoice_text( 'waiting_title', __( 'Transaction received — verification in progress', 'direct-usdt-gateway' ) ) ) . '</strong><p>' . esc_html( self::invoice_text( 'waiting_text', __( 'Your transaction hash was saved. The gateway will recheck it automatically while confirmations are pending. Do not submit the same hash again.', 'direct-usdt-gateway' ) ) ) . '</p><code dir="ltr">' . esc_html( $pending_txid ) . '</code></div>';
			$refresh_url = add_query_arg( array( 'dusdt_payment_id' => $id, 'payment_key' => $key ), get_permalink() );
			$html .= '<a class="dusdt-invoice__refresh" href="' . esc_url( $refresh_url ) . '">' . esc_html( self::invoice_text( 'refresh_button', __( 'Refresh payment status', 'direct-usdt-gateway' ) ) ) . '</a>';
		} elseif ( $manual_review ) {
			$html .= '<p class="dusdt-invoice__expired" role="alert">' . esc_html( self::invoice_text( 'manual_review', __( 'This invoice is on hold for manual review. Please contact store support.', 'direct-usdt-gateway' ) ) ) . '</p>';
		} elseif ( $expired || 'expired' === $invoice_status ) {
			$html .= '<p class="dusdt-invoice__expired" role="alert">' . esc_html( self::invoice_text( 'expired_text', __( 'This invoice has expired. Do not send funds to this address. If you already paid, contact the store for manual review.', 'direct-usdt-gateway' ) ) ) . '</p>';
		} else {
			$html .= '<p class="dusdt-invoice__tx-help">' . esc_html( self::invoice_text( 'tx_help', __( 'After sending, submit the blockchain transaction hash. The order remains pending until the server verifies the transfer on-chain.', 'direct-usdt-gateway' ) ) ) . '</p>';
			$html .= '<form class="dusdt-invoice__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dusdt_submit_tx"><input type="hidden" name="payment_id" value="' . esc_attr( $id ) . '"><input type="hidden" name="payment_key" value="' . esc_attr( $key ) . '">';
			$html .= wp_nonce_field( 'dusdt_submit_tx_' . $id, '_wpnonce', true, false );
			$html .= '<label for="dusdt-tx-hash">' . esc_html( self::invoice_text( 'tx_label', __( 'Blockchain transaction hash', 'direct-usdt-gateway' ) ) ) . '</label><input id="dusdt-tx-hash" name="tx_hash" type="text" required autocomplete="off" spellcheck="false" dir="ltr">';
			$html .= '<button type="submit">' . esc_html( self::invoice_text( 'verify_button', __( 'Verify payment', 'direct-usdt-gateway' ) ) ) . '</button></form>';
		}
		return $content . $html . '</section>';
	}

	private static function record_manual_review( $payment_id, $network, $txid, $reason, $message ) {
		if ( ! $payment_id || '' === $txid ) return;
		$records = edd_get_payment_meta( $payment_id, 'dusdt_manual_review', true );
		if ( ! is_array( $records ) ) $records = array();
		$records[] = array(
			'network' => sanitize_key( $network ),
			'transaction_id' => sanitize_text_field( $txid ),
			'reason' => sanitize_key( $reason ),
			'message' => sanitize_text_field( $message ),
			'submitted_at' => current_time( 'mysql', true ),
		);
		edd_update_payment_meta( $payment_id, 'dusdt_manual_review', array_slice( $records, -10 ) );
	}

	public static function render_manual_review_meta( $payment_id ) {
		if ( ! current_user_can( 'edit_shop_payments' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$payment_id = absint( $payment_id );
		$payment = function_exists( 'edd_get_payment' ) ? edd_get_payment( $payment_id ) : false;
		$can_recheck = $payment && is_object( $payment ) && 'pending' === self::payment_status( $payment );
		$invoice_status = (string) edd_get_payment_meta( $payment_id, 'dusdt_invoice_status', true );
		$records = edd_get_payment_meta( $payment_id, 'dusdt_manual_review', true );
		if ( ! is_array( $records ) || empty( $records ) ) {
			return;
		}

		$notice = '';
		if ( isset( $_GET['dusdt_recheck_payment'], $_GET['dusdt_recheck_result'] ) && $payment_id === absint( wp_unslash( $_GET['dusdt_recheck_payment'] ) ) ) {
			$result = sanitize_key( wp_unslash( $_GET['dusdt_recheck_result'] ) );
			$messages = array(
				'verified' => __( 'The transaction was verified on-chain and the EDD order is complete.', 'direct-usdt-gateway' ),
				'queued' => __( 'The transaction is still waiting for confirmation. Automatic rechecks have been scheduled.', 'direct-usdt-gateway' ),
				'failed' => __( 'The transaction could not be verified. The order remains pending for manual review.', 'direct-usdt-gateway' ),
				'already_pending' => __( 'Automatic verification is already in progress for this order.', 'direct-usdt-gateway' ),
			);
			if ( isset( $messages[ $result ] ) ) {
				$notice = '<div class="notice ' . ( 'verified' === $result ? 'notice-success' : ( 'queued' === $result || 'already_pending' === $result ? 'notice-info' : 'notice-warning' ) ) . ' inline"><p>' . esc_html( $messages[ $result ] ) . '</p></div>';
			}
		}

		echo '<div class="edd-admin-box dusdt-manual-review"><h3>' . esc_html__( 'Direct USDT — manual review required', 'direct-usdt-gateway' ) . '</h3>' . $notice . '<ul>';
		foreach ( $records as $record ) {
			$network = isset( $record['network'] ) ? sanitize_key( $record['network'] ) : '';
			$txid = isset( $record['transaction_id'] ) ? strtolower( sanitize_text_field( $record['transaction_id'] ) ) : '';
			$label = DUSDT_Settings::network_label( $network );
			echo '<li><strong>' . esc_html( $label ) . '</strong> — <code dir="ltr">' . esc_html( $txid ) . '</code>';
			echo '<p>' . esc_html( $record['message'] ?? '' ) . '</p>';
			echo '<small>' . esc_html( $record['submitted_at'] ?? '' ) . ' UTC · ' . esc_html( $record['reason'] ?? '' ) . '</small>';
			if ( $can_recheck && 'awaiting_confirmations' !== $invoice_status && self::valid_transaction_hash( $network, $txid ) ) {
				$recheck_url = add_query_arg(
					array(
						'action' => 'dusdt_admin_recheck_tx',
						'payment_id' => $payment_id,
						'tx_hash' => $txid,
					),
					admin_url( 'admin-post.php' )
				);
				$recheck_url = wp_nonce_url( $recheck_url, 'dusdt_admin_recheck_tx_' . $payment_id );
				echo '<p><a class="button button-secondary" href="' . esc_url( $recheck_url ) . '">' . esc_html__( 'Recheck transaction on-chain', 'direct-usdt-gateway' ) . '</a></p>';
			}
			echo '</li>';
		}
		echo '</ul></div>';
	}

	/** Recheck a previously submitted hash from the protected EDD order screen. */
	public static function admin_recheck_transaction() {
		$payment_id = isset( $_GET['payment_id'] ) ? absint( wp_unslash( $_GET['payment_id'] ) ) : 0;
		$txid = isset( $_GET['tx_hash'] ) ? substr( strtolower( sanitize_text_field( wp_unslash( $_GET['tx_hash'] ) ) ), 0, 128 ) : '';

		if ( ! $payment_id || ( ! current_user_can( 'edit_shop_payments' ) && ! current_user_can( 'manage_options' ) ) ) {
			wp_die( esc_html__( 'You are not allowed to recheck this payment.', 'direct-usdt-gateway' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'dusdt_admin_recheck_tx_' . $payment_id );

		$result_code = 'failed';
		$payment = function_exists( 'edd_get_payment' ) ? edd_get_payment( $payment_id ) : false;
		if ( ! $payment || ! is_object( $payment ) || 'pending' !== self::payment_status( $payment ) || '' === $txid ) {
			self::redirect_admin_recheck( $payment_id, $result_code );
		}

		$attempt_key = 'dusdt_admin_recheck_' . $payment_id;
		$attempts = absint( get_transient( $attempt_key ) );
		if ( $attempts >= 5 ) {
			self::redirect_admin_recheck( $payment_id, 'failed' );
		}
		set_transient( $attempt_key, $attempts + 1, MINUTE_IN_SECONDS );

		$invoice = edd_get_payment_meta( $payment_id, 'dusdt_invoice', true );
		if ( ! is_array( $invoice ) || empty( $invoice['network'] ) || empty( $invoice['address'] ) || empty( $invoice['amount'] ) ) {
			self::mark_manual_review( $payment_id, '', $txid, 'invoice_data_invalid', __( 'The invoice data is unavailable or incomplete. Manual investigation is required.', 'direct-usdt-gateway' ) );
			self::redirect_admin_recheck( $payment_id, 'failed' );
		}

		$network = sanitize_key( $invoice['network'] );
		if ( ! in_array( $network, DUSDT_Settings::NETWORKS, true ) || ! DUSDT_Settings::valid_wallet_address( $network, $invoice['address'] ) ) {
			self::mark_manual_review( $payment_id, $network, $txid, 'invoice_network_invalid', __( 'The invoice network or receiving address is invalid. Manual investigation is required.', 'direct-usdt-gateway' ) );
			self::redirect_admin_recheck( $payment_id, 'failed' );
		}
		if ( ! self::valid_transaction_hash( $network, $txid ) ) {
			self::redirect_admin_recheck( $payment_id, 'failed' );
		}

		$submitted_hashes = array();
		$pending_hash = strtolower( (string) edd_get_payment_meta( $payment_id, 'dusdt_pending_tx_hash', true ) );
		if ( self::valid_transaction_hash( $network, $pending_hash ) ) {
			$submitted_hashes[] = $pending_hash;
		}
		$review_records = edd_get_payment_meta( $payment_id, 'dusdt_manual_review', true );
		if ( is_array( $review_records ) ) {
			foreach ( $review_records as $record ) {
				$record_network = sanitize_key( $record['network'] ?? '' );
				$record_hash = strtolower( sanitize_text_field( $record['transaction_id'] ?? '' ) );
				if ( $network === $record_network && self::valid_transaction_hash( $network, $record_hash ) ) {
					$submitted_hashes[] = $record_hash;
				}
			}
		}
		if ( ! in_array( $txid, array_unique( $submitted_hashes ), true ) ) {
			self::redirect_admin_recheck( $payment_id, 'failed' );
		}

		$invoice_status = (string) edd_get_payment_meta( $payment_id, 'dusdt_invoice_status', true );
		if ( 'awaiting_confirmations' === $invoice_status && '' !== (string) edd_get_payment_meta( $payment_id, 'dusdt_pending_tx_hash', true ) ) {
			self::redirect_admin_recheck( $payment_id, 'already_pending' );
		}

		$config = DUSDT_Settings::network( $network );
		$config['token_contract'] = DUSDT_Settings::token_contract( $network );
		$config['receiver'] = $invoice['address'];
		$config['decimals'] = DUSDT_Settings::decimals( $network );
		$config['chain_id'] = DUSDT_Settings::chain_id( $network );
		$result = DUSDT_Chain_Verifier::verify( $network, $txid, $invoice['amount'], $config );

		if ( is_wp_error( $result ) ) {
			if ( self::is_retryable_verification_error( $result ) ) {
				edd_update_payment_meta( $payment_id, 'dusdt_pending_tx_hash', $txid );
				edd_update_payment_meta( $payment_id, 'dusdt_pending_tx_submitted_at', time() );
				edd_update_payment_meta( $payment_id, 'dusdt_last_error', sanitize_text_field( $result->get_error_message() ) );
				edd_update_payment_meta( $payment_id, 'dusdt_invoice_status', 'awaiting_confirmations' );
				set_transient( 'dusdt_recheck_attempts_' . $payment_id, 0, 3 * HOUR_IN_SECONDS );
				if ( self::schedule_pending_recheck( $payment_id ) ) {
					self::redirect_admin_recheck( $payment_id, 'queued' );
				}
				self::mark_manual_review( $payment_id, $network, $txid, 'admin_recheck_schedule_failed', __( 'The transaction is still pending, but automatic verification could not be scheduled. Manual review is required.', 'direct-usdt-gateway' ) );
				self::redirect_admin_recheck( $payment_id, 'failed' );
			}

			self::mark_manual_review( $payment_id, $network, $txid, $result->get_error_code(), $result->get_error_message() );
			self::redirect_admin_recheck( $payment_id, 'failed' );
		}

		$completed = self::complete_verified_transaction( $payment_id, $payment, $network, $txid, $result );
		if ( ! is_wp_error( $completed ) ) {
			$result_code = 'verified';
		} else {
			edd_update_payment_meta( $payment_id, 'dusdt_last_error', sanitize_text_field( $completed->get_error_message() ) );
		}
		self::redirect_admin_recheck( $payment_id, $result_code );
	}

	/** Return the administrator to the EDD order detail page with a result notice. */
	private static function redirect_admin_recheck( $payment_id, $result ) {
		$target = wp_get_referer();
		if ( ! $target ) {
			$target = admin_url( 'edit.php?post_type=download&page=edd-payment-history' );
		}
		$target = add_query_arg(
			array(
				'dusdt_recheck_payment' => absint( $payment_id ),
				'dusdt_recheck_result' => sanitize_key( $result ),
			),
			$target
		);
		wp_safe_redirect( $target );
		exit;
	}

	public static function submit_transaction() {
		$id = isset( $_POST['payment_id'] ) ? absint( wp_unslash( $_POST['payment_id'] ) ) : 0;
		$key = isset( $_POST['payment_key'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_key'] ) ) : '';
		$txid = isset( $_POST['tx_hash'] ) ? substr( strtolower( sanitize_text_field( wp_unslash( $_POST['tx_hash'] ) ) ), 0, 128 ) : '';
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! $id || ! wp_verify_nonce( $nonce, 'dusdt_submit_tx_' . $id ) ) {
			wp_die( esc_html__( 'The verification request could not be validated.', 'direct-usdt-gateway' ), '', array( 'response' => 403 ) );
		}

		$payment = function_exists( 'edd_get_payment' ) ? edd_get_payment( $id ) : false;
		if ( ! $payment || ! is_object( $payment ) || ! hash_equals( (string) $payment->key, $key ) || 'pending' !== self::payment_status( $payment ) ) {
			wp_die( esc_html__( 'This order is not available for verification.', 'direct-usdt-gateway' ), '', array( 'response' => 403 ) );
		}

		$invoice = edd_get_payment_meta( $id, 'dusdt_invoice', true );
		if ( ! is_array( $invoice ) || empty( $invoice['network'] ) ) {
			self::redirect_error( $id, $key, __( 'The invoice data is unavailable. Contact the store.', 'direct-usdt-gateway' ) );
		}
		if ( ! self::current_customer_owns_invoice( $payment, $invoice ) ) {
			wp_die(
				esc_html__( 'Sign in to the customer account that placed this order to verify its payment.', 'direct-usdt-gateway' ),
				'',
				array( 'response' => 403 )
			);
		}

		$existing_txid = (string) edd_get_payment_meta( $id, 'dusdt_pending_tx_hash', true );
		$invoice_status = (string) edd_get_payment_meta( $id, 'dusdt_invoice_status', true );
		if ( 'awaiting_confirmations' === $invoice_status && '' !== $existing_txid ) {
			self::redirect_error( $id, $key, __( 'A transaction hash is already being checked. Please refresh the payment status instead of submitting it again.', 'direct-usdt-gateway' ) );
		}
		if ( in_array( $invoice_status, array( 'manual_review', 'expired' ), true ) ) {
			self::redirect_error( $id, $key, self::invoice_text( 'manual_review', __( 'This invoice is on hold for manual review. Please contact store support.', 'direct-usdt-gateway' ) ) );
		}

		$network = sanitize_key( $invoice['network'] );
		if ( ! self::valid_transaction_hash( $network, $txid ) ) {
			self::redirect_error( $id, $key, __( 'The transaction hash format does not match the selected blockchain.', 'direct-usdt-gateway' ) );
		}

		$attempt_key = 'dusdt_attempts_' . $id;
		$attempts = absint( get_transient( $attempt_key ) );
		if ( $attempts >= 5 ) {
			self::redirect_error( $id, $key, __( 'Too many verification attempts. Please wait one minute and try again.', 'direct-usdt-gateway' ) );
		}
		set_transient( $attempt_key, $attempts + 1, MINUTE_IN_SECONDS );

		if ( time() > absint( $invoice['expires_at'] ) ) {
			edd_update_payment_meta( $id, 'dusdt_invoice_status', 'expired' );
			self::record_manual_review( $id, $invoice['network'], $txid, 'invoice_expired', __( 'A transaction hash was submitted after the invoice expiry. Verify the transfer and arrange manual settlement if funds arrived.', 'direct-usdt-gateway' ) );
			self::redirect_error( $id, $key, __( 'The invoice has expired. Contact the store if you already sent funds.', 'direct-usdt-gateway' ) );
		}

		$config = DUSDT_Settings::network( $network );
		$config['token_contract'] = DUSDT_Settings::token_contract( $network );
		$config['receiver'] = $invoice['address'];
		$config['decimals'] = DUSDT_Settings::decimals( $network );
		$config['chain_id'] = DUSDT_Settings::chain_id( $network );
		$result = DUSDT_Chain_Verifier::verify( $network, $txid, $invoice['amount'], $config );

		if ( is_wp_error( $result ) ) {
			if ( self::is_retryable_verification_error( $result ) ) {
				edd_update_payment_meta( $id, 'dusdt_pending_tx_hash', $txid );
				edd_update_payment_meta( $id, 'dusdt_pending_tx_submitted_at', time() );
				edd_update_payment_meta( $id, 'dusdt_last_error', sanitize_text_field( $result->get_error_message() ) );
				edd_update_payment_meta( $id, 'dusdt_invoice_status', 'awaiting_confirmations' );
				set_transient( 'dusdt_recheck_attempts_' . $id, 0, 3 * HOUR_IN_SECONDS );

				if ( self::schedule_pending_recheck( $id ) ) {
					self::redirect_error( $id, $key, $result->get_error_message() );
				}

				$message = __( 'The transaction is not confirmed yet and the automatic recheck could not be scheduled. Please contact the store for manual review.', 'direct-usdt-gateway' );
				self::mark_manual_review( $id, $network, $txid, 'recheck_schedule_failed', $message );
				self::redirect_error( $id, $key, $message );
			}

			self::mark_manual_review( $id, $network, $txid, $result->get_error_code(), $result->get_error_message() );
			self::redirect_error( $id, $key, $result->get_error_message() );
		}

		$completed = self::complete_verified_transaction( $id, $payment, $network, $txid, $result );
		if ( is_wp_error( $completed ) ) {
			self::redirect_error( $id, $key, $completed->get_error_message() );
		}

		$url = self::receipt_url();
		wp_safe_redirect( add_query_arg( array( 'dusdt_payment_id' => $id, 'payment_key' => $key ), $url ) );
		exit;
	}

	private static function redirect_error( $id, $key, $message ) {
		edd_update_payment_meta( $id, 'dusdt_last_error', sanitize_text_field( $message ) );
		$url = self::receipt_url();
		wp_safe_redirect( add_query_arg( array( 'dusdt_payment_id' => $id, 'payment_key' => $key ), $url ) );
		exit;
	}
	private static function checkout_error( $gateway ) {
		if ( function_exists( 'edd_set_error' ) ) edd_set_error( 'dusdt_checkout_error', __( 'Direct USDT payments are not fully configured for this network.', 'direct-usdt-gateway' ) );
		$url = function_exists( 'edd_get_checkout_uri' ) ? edd_get_checkout_uri() : home_url( '/' );
		if ( $gateway ) $url = add_query_arg( 'payment-mode', rawurlencode( $gateway ), $url );
		wp_safe_redirect( $url );
		exit;
	}
}

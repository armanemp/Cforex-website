<?php
/**
 * CFOREX checkout configuration and EDD storefront integration.
 *
 * @package CFOREX_Core
 */

defined( 'ABSPATH' ) || exit;

class CFOREX_EDD_Checkout {
	/** @var self|null */
	private static $instance = null;

	/** @var array<string,array<string,string>> */
	private static $page_titles = array(
		'cart_page' => array(
			'fa' => 'سبد خرید', 'en' => 'Cart', 'de' => 'Warenkorb', 'es' => 'Carrito',
			'fr' => 'Panier', 'pt' => 'Carrinho', 'ar' => 'سلة التسوق', 'ru' => 'Корзина',
			'zh' => '购物车', 'ja' => 'カート', 'tr' => 'Sepet', 'it' => 'Carrello',
			'hi' => 'कार्ट', 'id' => 'Keranjang', 'nl' => 'Winkelwagen', 'pl' => 'Koszyk',
			'ko' => '장바구니', 'vi' => 'Giỏ hàng', 'th' => 'ตะกร้าสินค้า', 'ms' => 'Troli', 'uk' => 'Кошик',
		),
		'purchase_page' => array(
			'fa' => 'پرداخت', 'en' => 'Checkout', 'de' => 'Kasse', 'es' => 'Pago',
			'fr' => 'Paiement', 'pt' => 'Finalizar compra', 'ar' => 'الدفع', 'ru' => 'Оплата',
			'zh' => '结账', 'ja' => '購入手続き', 'tr' => 'Ödeme', 'it' => 'Pagamento',
			'hi' => 'भुगतान', 'id' => 'Pembayaran', 'nl' => 'Afrekenen', 'pl' => 'Zamówienie',
			'ko' => '결제', 'vi' => 'Thanh toán', 'th' => 'ชำระเงิน', 'ms' => 'Pembayaran', 'uk' => 'Оплата',
		),
		'success_page' => array(
			'fa' => 'رسید سفارش', 'en' => 'Order receipt', 'de' => 'Bestellbeleg', 'es' => 'Recibo del pedido',
			'fr' => 'Reçu de commande', 'pt' => 'Recibo do pedido', 'ar' => 'إيصال الطلب', 'ru' => 'Квитанция заказа',
			'zh' => '订单收据', 'ja' => '注文領収書', 'tr' => 'Sipariş makbuzu', 'it' => 'Ricevuta ordine',
			'hi' => 'ऑर्डर रसीद', 'id' => 'Tanda terima pesanan', 'nl' => 'Bestelbewijs', 'pl' => 'Potwierdzenie zamówienia',
			'ko' => '주문 영수증', 'vi' => 'Biên nhận đơn hàng', 'th' => 'ใบเสร็จคำสั่งซื้อ', 'ms' => 'Resit pesanan', 'uk' => 'Квитанція замовлення',
		),
		'confirmation_page' => array(
			'fa' => 'تأیید سفارش', 'en' => 'Order confirmation', 'de' => 'Bestellbestätigung', 'es' => 'Confirmación del pedido',
			'fr' => 'Confirmation de commande', 'pt' => 'Confirmação do pedido', 'ar' => 'تأكيد الطلب', 'ru' => 'Подтверждение заказа',
			'zh' => '订单确认', 'ja' => '注文確認', 'tr' => 'Sipariş onayı', 'it' => 'Conferma ordine',
			'hi' => 'ऑर्डर की पुष्टि', 'id' => 'Konfirmasi pesanan', 'nl' => 'Orderbevestiging', 'pl' => 'Potwierdzenie zamówienia',
			'ko' => '주문 확인', 'vi' => 'Xác nhận đơn hàng', 'th' => 'ยืนยันคำสั่งซื้อ', 'ms' => 'Pengesahan pesanan', 'uk' => 'Підтвердження замовлення',
		),
		'purchase_history_page' => array(
			'fa' => 'حساب من', 'en' => 'My Account', 'de' => 'Mein Konto', 'es' => 'Mi cuenta',
			'fr' => 'Mon compte', 'pt' => 'Minha conta', 'ar' => 'حسابي', 'ru' => 'Мой аккаунт',
			'zh' => '我的账户', 'ja' => 'マイアカウント', 'tr' => 'Hesabım', 'it' => 'Il mio account',
			'hi' => 'मेरा खाता', 'id' => 'Akun saya', 'nl' => 'Mijn account', 'pl' => 'Moje konto',
			'ko' => '내 계정', 'vi' => 'Tài khoản của tôi', 'th' => 'บัญชีของฉัน', 'ms' => 'Akaun saya', 'uk' => 'Мій обліковий запис',
		),
		'failure_page' => array(
			'fa' => 'پرداخت ناموفق', 'en' => 'Payment failed', 'de' => 'Zahlung fehlgeschlagen', 'es' => 'Pago fallido',
			'fr' => 'Échec du paiement', 'pt' => 'Pagamento falhou', 'ar' => 'فشل الدفع', 'ru' => 'Платёж не выполнен',
			'zh' => '付款失败', 'ja' => '支払いに失敗しました', 'tr' => 'Ödeme başarısız', 'it' => 'Pagamento non riuscito',
			'hi' => 'भुगतान विफल', 'id' => 'Pembayaran gagal', 'nl' => 'Betaling mislukt', 'pl' => 'Płatność nie powiodła się',
			'ko' => '결제 실패', 'vi' => 'Thanh toán không thành công', 'th' => 'การชำระเงินไม่สำเร็จ', 'ms' => 'Pembayaran gagal', 'uk' => 'Платіж не виконано',
		),
	);

	public static function get_store_page_title( $option_key, $language ) {
		if ( isset( self::$page_titles[ $option_key ][ $language ] ) ) {
			return self::$page_titles[ $option_key ][ $language ];
		}
		return isset( self::$page_titles[ $option_key ]['en'] ) ? self::$page_titles[ $option_key ]['en'] : 'CFOREX';
	}

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'configure_storefront' ), 99 );
		add_action( 'template_redirect', array( $this, 'prevent_account_page_cache' ), 0 );
		add_action( 'edd_purchase_form_after_user_info', array( $this, 'render_customer_fields' ), 1 );
		add_action( 'edd_checkout_error_checks', array( $this, 'validate_checkout_access' ), 1, 2 );
		add_filter( 'the_content', array( $this, 'render_guest_checkout_gate' ), 1 );
		add_action( 'edd_register_form_fields_before_submit', array( $this, 'render_registration_country_field' ) );
		add_action( 'edd_process_register_form', array( $this, 'validate_registration_country' ) );
		add_filter( 'edd_insert_user_args', array( $this, 'save_registration_country' ), 20, 2 );
		add_action( 'edd_checkout_error_checks', array( $this, 'validate_checkout_username' ), 20, 2 );
		add_filter( 'render_block', array( $this, 'render_customer_account_block' ), 20, 2 );
		add_filter( 'render_block', array( $this, 'render_edd_confirmation_block' ), 30, 2 );
		add_filter( 'the_content', array( $this, 'render_edd_confirmation_content' ), 99 );
		add_filter( 'the_content', array( $this, 'move_dusdt_invoice_into_confirmation_body' ), 100 );
		add_filter( 'gettext', array( $this, 'translate_edd_confirmation_text' ), 99, 3 );
		add_filter( 'gettext', array( $this, 'translate_direct_usdt_gateway_label' ), 100, 3 );
		add_filter( 'dusdt_invoice_text', array( $this, 'translate_direct_usdt_invoice_text' ), 10, 2 );
		add_filter( 'dusdt_network_label', array( $this, 'translate_direct_usdt_network_label' ), 10, 2 );
		add_filter( 'gettext_with_context', array( $this, 'translate_edd_confirmation_text_with_context' ), 99, 4 );
		add_filter( 'edd_purchase_form_required_fields', array( $this, 'filter_required_fields' ), 99 );
		add_filter( 'edd_add_to_cart_item', array( $this, 'enforce_single_bundle_cart_item' ), 20 );
		add_filter( 'edd_cart_contents', array( $this, 'normalize_cart_contents' ), 99 );
		add_filter( 'edd_checkout_cart_columns', array( $this, 'checkout_cart_columns' ), 99 );
		add_filter( 'edd_enabled_payment_gateways_before_sort', array( $this, 'restrict_cforex_payment_methods' ), 80 );
		add_filter( 'edd_enabled_payment_gateways', array( $this, 'restrict_cforex_payment_methods' ), 999 );
		add_filter( 'edd_get_checkout_uri', array( $this, 'localize_checkout_uri' ), 20 );
		add_filter( 'edd_get_success_page_uri', array( $this, 'localize_success_uri' ), 20 );
		add_filter( 'edd_get_failed_transaction_uri', array( $this, 'localize_failure_uri' ), 20 );
		add_filter( 'edd_is_success_page', array( $this, 'is_localized_success_page' ), 20 );
		add_filter( 'edd_is_failure_page', array( $this, 'is_localized_failure_page' ), 20 );
		add_filter( 'page_link', array( $this, 'localize_edd_page_link' ), 20, 2 );
		add_action( 'template_redirect', array( $this, 'redirect_download_routes' ), 20 );
		add_shortcode( 'cforex_edd_payment_failed', array( $this, 'render_payment_failed_page' ) );
	}

	/** Localize the standalone USDT gateway invoice through the shared 21-locale commerce dictionary. */
	public function translate_direct_usdt_invoice_text( $fallback, $key ) {
		$keys = array(
			'title' => 'gateway_invoice_title',
			'intro' => 'gateway_invoice_intro',
			'network_label' => 'gateway_invoice_network_label',
			'amount_label' => 'gateway_invoice_amount_label',
			'address_label' => 'gateway_invoice_address_label',
			'transfer_note' => 'gateway_invoice_transfer_note',
			'tx_help' => 'gateway_invoice_tx_help',
			'tx_label' => 'gateway_invoice_tx_label',
			'verify_button' => 'gateway_invoice_verify_button',
			'refresh_button' => 'gateway_invoice_refresh_button',
			'expired_text' => 'gateway_invoice_expired',
			'waiting_title' => 'gateway_invoice_waiting_title',
			'waiting_text' => 'gateway_invoice_waiting_text',
			'confirmed_title' => 'gateway_invoice_confirmed_title',
			'confirmed_text' => 'gateway_invoice_confirmed_text',
			'qr_label' => 'gateway_invoice_qr_label',
			'copy_button' => 'gateway_invoice_copy_button',
			'copy_success' => 'gateway_invoice_copy_success',
			'manual_review' => 'gateway_invoice_manual_review',
			'bsc_notice' => 'gateway_invoice_bsc_notice',
		);
		if ( ! isset( $keys[ $key ] ) ) {
			return $fallback;
		}
		$localized = cforex_core_commerce_text( $keys[ $key ] );
		return '' !== $localized ? $localized : $fallback;
	}

	/** Keep chain names and the BSC asset description consistent across every storefront locale. */
	public function translate_direct_usdt_network_label( $fallback, $network ) {
		$keys = array(
			'tron' => 'gateway_network_tron',
			'ethereum' => 'gateway_network_ethereum',
			'bsc' => 'gateway_network_bsc',
		);
		if ( ! isset( $keys[ $network ] ) ) {
			return $fallback;
		}
		$localized = cforex_core_commerce_text( $keys[ $network ] );
		return '' !== $localized ? $localized : $fallback;
	}

	/** Translate Direct USDT gateway labels in EDD checkout without changing other gateway strings. */
	public function translate_direct_usdt_gateway_label( $translated, $text, $domain ) {
		if ( 'direct-usdt-gateway' !== $domain ) {
			return $translated;
		}
		$keys = array(
			'USDT — TRON / TRC20' => 'gateway_checkout_tron',
			'USDT — Ethereum / ERC20' => 'gateway_checkout_ethereum',
			'Binance-Peg BSC-USD — BEP20' => 'gateway_checkout_bsc',
		);
		if ( ! isset( $keys[ $text ] ) ) {
			return $translated;
		}
		$localized = cforex_core_commerce_text( $keys[ $text ] );
		return '' !== $localized ? $localized : $translated;
	}

	/**
	 * Account pages contain user-specific login state, order history and profile data.
	 * Never let a page cache replay guest markup for a signed-in customer (or vice versa).
	 */
	public function prevent_account_page_cache() {
		if ( is_admin() || ! $this->is_current_edd_page( 'purchase_history_page' ) ) {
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

	/** Keep EDD focused on this store's one-product, three-network checkout. */
	public function configure_storefront() {
		if ( ! function_exists( 'edd_get_option' ) || ! function_exists( 'edd_update_option' ) ) {
			return;
		}

		$options = array(
			'checkout_address_fields'       => array(),
			'checkout_address_fields_order' => '',
			'redirect_to_checkout'         => false,
			'logged_in_only'                => true,
			'show_register_form'            => 'none',
			'item_quantities'               => false,
			'enable_cart_saving'            => false,
		);

		foreach ( $options as $key => $value ) {
			if ( edd_get_option( $key, null ) !== $value ) {
				edd_update_option( $key, $value );
			}
		}

		// EDD's default personal-info form asks for first and last names.
		remove_action( 'edd_purchase_form_after_user_info', 'edd_user_info_fields' );
		remove_action( 'edd_register_fields_before', 'edd_user_info_fields' );

		// Discount-code entry and payment-brand icons are not needed for this checkout.
		remove_action( 'edd_checkout_form_top', 'edd_discount_field', -1 );
		remove_action( 'edd_payment_mode_top', 'edd_show_payment_icons' );
		remove_action( 'edd_checkout_form_top', 'edd_show_payment_icons' );
		remove_action( 'edd_purchase_form_before_submit', 'edd_checkout_final_total', 999 );
		remove_action( 'edd_cc_form', 'edd_get_cc_form' );
	}

	/** Render only the buyer email and an optional account username. */
	public function render_customer_fields() {
		if ( ! is_user_logged_in() ) {
			echo '<fieldset id="edd_checkout_user_info" class="cf-edd-checkout__contact" hidden></fieldset>';
			return;
		}

		$current_user = wp_get_current_user();
		$email = $current_user instanceof WP_User ? sanitize_email( $current_user->user_email ) : '';
		echo '<fieldset id="edd_checkout_user_info" class="cf-edd-checkout__contact">';
		echo '<input type="hidden" name="edd_email" id="edd-email" value="' . esc_attr( $email ) . '" autocomplete="email">';
		echo '</fieldset>';
	}



	public function render_guest_checkout_gate( $content ) {
		if (
			is_admin() ||
			is_user_logged_in() ||
			! is_main_query() ||
			! in_the_loop() ||
			! $this->is_current_edd_page( 'purchase_page' )
		) {
			return $content;
		}

		$cart = function_exists( 'edd_get_cart_contents' ) ? edd_get_cart_contents() : array();
		if ( ! is_array( $cart ) || empty( $cart ) ) {
			return $content;
		}

		$account_url = function_exists( 'cforex_core_get_purchase_history_url' )
			? cforex_core_get_purchase_history_url()
			: home_url( '/' );
		$checkout_url = function_exists( 'cforex_core_get_checkout_url' )
			? cforex_core_get_checkout_url()
			: home_url( '/' );
		$login_url = add_query_arg(
			array( 'redirect_to' => $checkout_url, 'cforex_account_action' => 'login' ),
			$account_url
		);
		$register_url = add_query_arg(
			array( 'redirect_to' => $checkout_url, 'cforex_account_action' => 'register' ),
			$account_url
		);

		return '<section class="cf-checkout-auth-gate" dir="' . ( is_rtl() ? 'rtl' : 'ltr' ) . '" aria-labelledby="cf-checkout-auth-title">'
			. '<h1 id="cf-checkout-auth-title">' . esc_html( cforex_core_commerce_text( 'account_guest_intro' ) ) . '</h1>'
			. '<div class="cf-checkout-auth-gate__actions">'
			. '<a class="cf-checkout-auth-gate__button is-primary" href="' . esc_url( $login_url ) . '">' . esc_html( cforex_core_commerce_text( 'account_login_heading' ) ) . '</a>'
			. '<a class="cf-checkout-auth-gate__button" href="' . esc_url( $register_url ) . '">' . esc_html( cforex_core_commerce_text( 'account_register_heading' ) ) . '</a>'
			. '</div></section>';
	}

	/** Reject checkout submission without an authenticated customer account. */
	public function validate_checkout_access( $valid_data, $posted ) {
		if ( ! is_user_logged_in() && function_exists( 'edd_set_error' ) ) {
			edd_set_error( 'cforex_checkout_login_required', cforex_core_commerce_text( 'account_guest_intro' ) );
		}
	}
	/** Render the required country selector inside EDD's native registration form. */
	public function render_registration_country_field() {
		if ( is_user_logged_in() || ! function_exists( 'edd_get_country_list' ) ) {
			return;
		}

		$countries = edd_get_country_list();
		if ( ! is_array( $countries ) || empty( $countries ) ) {
			return;
		}

		$selected_country = isset( $_POST['cforex_registration_country'] )
			? strtoupper( sanitize_text_field( wp_unslash( $_POST['cforex_registration_country'] ) ) )
			: '';

		echo '<p id="cforex-registration-country-wrap" class="cf-edd-checkout__field cf-edd-registration-country">';
		echo '<label for="cforex-registration-country" class="edd-label">' . esc_html( cforex_core_commerce_text( 'account_country' ) ) . ' <span class="edd-required-indicator">*</span></label>';
		echo '<select name="cforex_registration_country" id="cforex-registration-country" class="edd-input required" autocomplete="country" required aria-required="true">';
		echo '<option value="">—</option>';
		foreach ( $countries as $country_code => $country_name ) {
			$country_code = strtoupper( sanitize_key( $country_code ) );
			if ( '' === $country_code ) {
				continue;
			}
			echo '<option value="' . esc_attr( $country_code ) . '"' . selected( $selected_country, $country_code, false ) . '>' . esc_html( $country_name ) . '</option>';
		}
		echo '</select></p>';
	}

	/** Reject missing or unsupported country codes before EDD creates the account. */
	public function validate_registration_country() {
		if ( is_user_logged_in() ) {
			return;
		}

		$countries = function_exists( 'edd_get_country_list' ) ? edd_get_country_list() : array();
		$country = isset( $_POST['cforex_registration_country'] )
			? strtoupper( sanitize_text_field( wp_unslash( $_POST['cforex_registration_country'] ) ) )
			: '';

		if ( ! is_array( $countries ) || '' === $country || ! isset( $countries[ $country ] ) ) {
			edd_set_error(
				'cforex_registration_country_required',
				cforex_core_commerce_text( 'account_country_required' )
			);
		}
	}

	/** Persist the validated country on the newly created WordPress customer. */
	public function save_registration_country( $user_args, $user_data ) {
		if ( ! is_array( $user_args ) || ! function_exists( 'edd_get_country_list' ) ) {
			return $user_args;
		}

		$countries = edd_get_country_list();
		$country = isset( $_POST['cforex_registration_country'] )
			? strtoupper( sanitize_text_field( wp_unslash( $_POST['cforex_registration_country'] ) ) )
			: '';

		if ( is_array( $countries ) && '' !== $country && isset( $countries[ $country ] ) ) {
			if ( empty( $user_args['meta_input'] ) || ! is_array( $user_args['meta_input'] ) ) {
				$user_args['meta_input'] = array();
			}
			$user_args['meta_input']['cforex_country'] = $country;
		}

		return $user_args;
	}

	/** Validate the optional username before EDD creates an order or account. */
	public function validate_checkout_username( $valid_data, $posted ) {
		if ( is_user_logged_in() || ! is_array( $posted ) || ! isset( $posted['cforex_username'] ) ) {
			return;
		}

		$raw = trim( (string) wp_unslash( $posted['cforex_username'] ) );
		if ( '' === $raw ) {
			return;
		}

		$username = sanitize_user( $raw, true );
		if ( $username !== $raw || strlen( $username ) > 60 || ! validate_username( $username ) ) {
			edd_set_error( 'cforex_invalid_username', cforex_core_commerce_text( 'checkout_username_invalid' ) );
			return;
		}

		if ( username_exists( $username ) ) {
			edd_set_error( 'cforex_username_taken', cforex_core_commerce_text( 'checkout_username_taken' ) );
		}
	}

	/** Return a same-site account destination supplied by a checkout sign-in link. */
	private function get_account_redirect_url() {
		$account_url = function_exists( 'cforex_core_get_purchase_history_url' )
			? cforex_core_get_purchase_history_url()
			: home_url( '/' );

		if ( isset( $_GET['redirect_to'] ) ) {
			$requested = esc_url_raw( wp_unslash( $_GET['redirect_to'] ) );
			if ( '' !== $requested ) {
				return wp_validate_redirect( $requested, $account_url );
			}
		}

		return $account_url;
	}

	/** Render the customer account's login, registration, order history and profile tools. */
	public function render_customer_account_block( $block_content, $block ) {
		if (
			is_admin() ||
			! is_array( $block ) ||
			empty( $block['blockName'] ) ||
			! $this->is_current_edd_page( 'purchase_history_page' )
		) {
			return $block_content;
		}

		$block_name = $block['blockName'];
		$account_url = function_exists( 'cforex_core_get_purchase_history_url' )
			? cforex_core_get_purchase_history_url()
			: home_url( '/' );

		// Profile editing is private to signed-in customers. Do not expose a
		// second login prompt beside the dedicated guest login/register panels.
		if ( 'edd/profile-editor' === $block_name ) {
			if ( ! is_user_logged_in() ) {
				return '';
			}

			return $this->render_compact_customer_profile();
		}

		if ( ! in_array( $block_name, array( 'edd/order-history', 'edd/downloads' ), true ) ) {
			return $block_content;
		}

		// The EDD account block is rendered separately from the receipt page.
		// Localize its final markup instead of relying only on EDD gettext calls.

		if ( ! is_user_logged_in() ) {
			$redirect = $this->get_account_redirect_url();
			$redirect_attribute = esc_url_raw( $redirect );
			$login_form = shortcode_exists( 'edd_login' )
				? do_shortcode( '[edd_login redirect="' . $redirect_attribute . '"]' )
				: wp_login_form( array( 'echo' => false, 'redirect' => $redirect ) );
			$register_form = shortcode_exists( 'edd_register' )
				? do_shortcode( '[edd_register redirect="' . $redirect_attribute . '"]' )
				: '';

			$intro = '<div class="cf-customer-account__intro"><p>' . esc_html( cforex_core_commerce_text( 'account_guest_intro' ) ) . '</p></div>';
			$panels = '';
			if ( '' !== trim( $register_form ) ) {
				$tab_label = cforex_core_commerce_text( 'account_login_heading' ) . ' / ' . cforex_core_commerce_text( 'account_register_heading' );
				$panels .= '<div class="cf-customer-account__tabs" role="tablist" aria-label="' . esc_attr( $tab_label ) . '">' .
					'<button type="button" class="cf-customer-account__tab is-active" id="cf-account-tab-login" role="tab" aria-selected="true" aria-controls="cf-account-panel-login" tabindex="0" data-cf-account-tab="login">' . esc_html( cforex_core_commerce_text( 'account_login_heading' ) ) . '</button>' .
					'<button type="button" class="cf-customer-account__tab" id="cf-account-tab-register" role="tab" aria-selected="false" aria-controls="cf-account-panel-register" tabindex="-1" data-cf-account-tab="register">' . esc_html( cforex_core_commerce_text( 'account_register_heading' ) ) . '</button>' .
					'</div>';
				$panels .= '<div class="cf-customer-account__panels" data-cf-account-tabs>' .
					'<section class="cf-customer-account__panel cf-customer-account__panel--login" id="cf-account-panel-login" role="tabpanel" aria-labelledby="cf-account-tab-login" data-cf-account-panel="login">' . $login_form . '</section>' .
					'<section class="cf-customer-account__panel cf-customer-account__panel--register" id="cf-account-panel-register" role="tabpanel" aria-labelledby="cf-account-tab-register" data-cf-account-panel="register" hidden>' . $register_form . '</section>' .
					'</div>';
			} else {
				$panels .= '<div class="cf-customer-account__panels"><section class="cf-customer-account__panel cf-customer-account__panel--login">' . $login_form . '</section></div>';
			}

			$default_tab = isset( $_GET['cforex_account_action'] )
				? sanitize_key( wp_unslash( $_GET['cforex_account_action'] ) )
				: 'login';
			if ( ! in_array( $default_tab, array( 'login', 'register' ), true ) ) {
				$default_tab = 'login';
			}
			return '<section class="cf-customer-account cf-customer-account--guest" data-cf-account-default-tab="' . esc_attr( $default_tab ) . '" dir="' . ( is_rtl() ? 'rtl' : 'ltr' ) . '">' . $intro . $panels . '</section>';
		}

		$logout_url = wp_logout_url( $account_url );
		return '<section class="cf-customer-account cf-customer-account--signed-in" dir="' . ( is_rtl() ? 'rtl' : 'ltr' ) . '">' .
			'<div class="cf-customer-account__intro"><div><p>' . esc_html( cforex_core_commerce_text( 'account_logged_in_intro' ) ) . '</p></div>' .
			'<a class="cf-customer-account__logout" href="' . esc_url( $logout_url ) . '">' . esc_html( cforex_core_commerce_text( 'account_logout_label' ) ) . '</a></div>' .
			$this->localize_edd_confirmation_markup( $block_content ) .
			'</section>';
	}

	/** Render one compact profile/billing table and keep password changes separate. */
	private function render_compact_customer_profile() {
		$user = wp_get_current_user();
		if ( ! $user instanceof WP_User || ! $user->exists() ) {
			return '';
		}

		$user_id = (int) $user->ID;
		$address = function_exists( 'edd_get_customer_address' ) ? edd_get_customer_address( $user_id ) : array();
		$country = is_array( $address ) && ! empty( $address['country'] )
			? $address['country']
			: (string) get_user_meta( $user_id, 'cforex_country', true );
		$countries = function_exists( 'edd_get_country_list' ) ? edd_get_country_list() : array();
		$countries = is_array( $countries ) ? $countries : array();
		$account_url = function_exists( 'cforex_core_get_purchase_history_url' ) ? cforex_core_get_purchase_history_url() : get_permalink();
		$form_action = function_exists( 'edd_get_current_page_url' ) ? edd_get_current_page_url() : $account_url;
		$nonce = wp_create_nonce( 'edd-profile-editor-nonce' );

		$html  = '<section class="cf-customer-account cf-customer-account--profile" dir="' . ( is_rtl() ? 'rtl' : 'ltr' ) . '">';
		$html .= '<section class="cf-customer-account__profile cf-account-card">';
		$html .= '<div class="cf-customer-account__profile-intro"><h2>' . esc_html( cforex_core_commerce_text( 'account_profile_heading' ) ) . '</h2>';
		$html .= '<p>' . esc_html( cforex_core_commerce_text( 'account_profile_intro' ) ) . '</p></div>';
		$html .= '<form id="edd_profile_editor_form" class="edd_form cf-account-profile-form" action="' . esc_url( $form_action ) . '" method="post">';
		$html .= '<table class="cf-account-settings-table"><tbody>';
		$html .= '<tr><th scope="row"><label for="edd_display_name">' . esc_html( cforex_core_commerce_text( 'account_display_name' ) ) . '</label></th><td><input type="text" name="edd_display_name" id="edd_display_name" value="' . esc_attr( $user->display_name ) . '" required></td></tr>';
		$html .= '<tr><th scope="row"><label for="edd_email">' . esc_html( cforex_core_commerce_text( 'account_email' ) ) . '</label></th><td><input type="email" name="edd_email" id="edd_email" value="' . esc_attr( $user->user_email ) . '" required></td></tr>';
		$html .= '<tr><th scope="row"><label for="edd_address_country">' . esc_html( cforex_core_commerce_text( 'account_country' ) ) . '</label></th><td><select name="edd_address_country" id="edd_address_country">';
		foreach ( $countries as $code => $name ) {
			$html .= '<option value="' . esc_attr( $code ) . '"' . selected( $country, $code, false ) . '>' . esc_html( $name ) . '</option>';
		}
		$html .= '</select></td></tr></tbody></table>';
		$html .= '<input type="hidden" name="edd_profile_editor_nonce" value="' . esc_attr( $nonce ) . '">';
		$html .= '<input type="hidden" name="edd_action" value="edit_user_profile">';
		$html .= '<input type="hidden" name="edd_redirect" value="' . esc_url( $account_url ) . '">';
		$html .= '<p class="cf-account-form-actions"><button type="submit" name="edd_profile_editor_submit" id="edd_profile_editor_submit" class="edd-submit">' . esc_html( cforex_core_commerce_text( 'account_save_changes' ) ) . '</button></p>';
		$html .= '</form></section>';

		// Password is intentionally kept as its own independent account card.
		$html .= '<section class="cf-account-password cf-account-card"><h3>' . esc_html( cforex_core_commerce_text( 'account_password_heading' ) ) . '</h3>';
		$html .= '<form id="edd_profile_password_form" class="edd_form" action="' . esc_url( $form_action ) . '" method="post">';
		$html .= '<div class="cf-account-password__fields"><p><label for="edd_new_user_pass1">' . esc_html( cforex_core_commerce_text( 'account_new_password' ) ) . '</label><input type="password" name="edd_new_user_pass1" id="edd_new_user_pass1" autocomplete="new-password"></p>';
		$html .= '<p><label for="edd_new_user_pass2">' . esc_html( cforex_core_commerce_text( 'account_confirm_password' ) ) . '</label><input type="password" name="edd_new_user_pass2" id="edd_new_user_pass2" autocomplete="new-password"></p></div>';
		$html .= '<input type="hidden" name="edd_profile_editor_nonce" value="' . esc_attr( $nonce ) . '"><input type="hidden" name="edd_action" value="edit_user_profile"><input type="hidden" name="edd_redirect" value="' . esc_url( $account_url ) . '">';
		$html .= '<p class="cf-account-form-actions"><button type="submit" name="edd_profile_editor_submit" class="edd-submit">' . esc_html( cforex_core_commerce_text( 'account_update_password' ) ) . '</button></p></form></section>';
		$html .= '</section>';

		return $html;
	}

	/** Keep the standalone gateway invoice inside the branded EDD receipt panel. */
	public function move_dusdt_invoice_into_confirmation_body( $content ) {
		if (
			is_admin() ||
			! is_string( $content ) ||
			false === strpos( $content, 'cf-edd-confirmation__body' ) ||
			false === strpos( $content, '<section class="dusdt-invoice"' )
		) {
			return $content;
		}

		$invoice_start = strpos( $content, '<section class="dusdt-invoice"' );
		$invoice_close = false === $invoice_start ? false : strpos( $content, '</section>', $invoice_start );
		$body_marker = '<div class="cf-edd-confirmation__body">';
		if ( false === $invoice_start || false === $invoice_close || false === strpos( $content, $body_marker ) ) {
			return $content;
		}

		$invoice_end = $invoice_close + strlen( '</section>' );
		$invoice = substr( $content, $invoice_start, $invoice_end - $invoice_start );
		$content = substr( $content, 0, $invoice_start ) . substr( $content, $invoice_end );
		$body_start = strpos( $content, $body_marker );
		$insert_at = $body_start + strlen( $body_marker );

		return substr( $content, 0, $insert_at ) . $invoice . substr( $content, $insert_at );
	}

	/** Add a localized CFOREX introduction to EDD receipt and confirmation blocks. */
	public function render_edd_confirmation_block( $block_content, $block ) {
		if (
			is_admin() ||
			! is_array( $block ) ||
			empty( $block['blockName'] ) ||
			! in_array( $block['blockName'], array( 'edd/confirmation', 'edd/receipt' ), true )
		) {
			return $block_content;
		}

		$is_receipt = 'edd/receipt' === $block['blockName'];
		$block_content = $this->localize_edd_confirmation_markup( $block_content );
		return $this->wrap_edd_confirmation_content( $block_content, $is_receipt );
	}

	/** Also cover legacy [edd_receipt] pages after their shortcode has rendered. */
	public function render_edd_confirmation_content( $content ) {
		if ( is_admin() || false !== strpos( $content, 'cf-edd-confirmation' ) ) {
			return $content;
		}

		$has_receipt_markup = false !== strpos( $content, 'edd_purchase_receipt' )
			|| false !== strpos( $content, 'edd_purchase_receipt_products' )
			|| false !== strpos( $content, 'edd_receipt' );

		// Translate known EDD receipt labels in the final rendered page content.
		// Do not rely on page IDs or EDD success-page detection: translated pages
		// and custom confirmation templates may not be recognized by EDD itself.
		$content = $this->localize_edd_confirmation_markup( $content );
		if ( ! $has_receipt_markup && ! $this->is_edd_confirmation_context() ) {
			return $content;
		}
		if ( ! $has_receipt_markup ) {
			return $content;
		}

		$is_receipt = $this->is_current_edd_page( 'success_page' ) || false !== strpos( $content, 'edd_purchase_receipt' );
		return $this->wrap_edd_confirmation_content( $content, $is_receipt );
	}

	/** Keep the same page context for EDD's block, shortcode and gettext rendering paths. */
	private function is_edd_confirmation_context() {
		if (
			is_admin() ||
			$this->is_current_edd_page( 'success_page' ) ||
			$this->is_current_edd_page( 'confirmation_page' )
		) {
			return ! is_admin();
		}

		if ( function_exists( 'edd_is_success_page' ) && edd_is_success_page() ) {
			return true;
		}

		if ( ! is_page() ) {
			return false;
		}

		$page_id = absint( get_queried_object_id() );
		$content = $page_id ? (string) get_post_field( 'post_content', $page_id ) : '';
		return false !== strpos( $content, 'edd/receipt' )
			|| false !== strpos( $content, 'edd/confirmation' )
			|| false !== strpos( $content, '[edd_receipt' );
	}

	/** Render the same translated heading and panel around either EDD output format. */
	private function wrap_edd_confirmation_content( $content, $is_receipt ) {
		$title_key = $is_receipt ? 'receipt_title' : 'confirmation_title';
		$intro_key = $is_receipt ? 'receipt_intro' : 'confirmation_intro';

		 $actions = '';
		if ( $is_receipt ) {
			$account_url = function_exists( 'cforex_core_get_purchase_history_url' ) ? cforex_core_get_purchase_history_url() : home_url( '/' );
			$actions = '<nav class="cf-edd-receipt-actions" aria-label="' . esc_attr( cforex_core_commerce_text( 'account_nav_dashboard' ) ) . '">' .
				'<a class="cf-edd-receipt-actions__primary" href="' . esc_url( $account_url ) . '">' . esc_html( cforex_core_commerce_text( 'account_nav_dashboard' ) ) . '</a>' .
				'<a class="cf-edd-receipt-actions__secondary" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( cforex_core_commerce_text( 'receipt_continue_shopping' ) ) . '</a>' .
				'</nav>';
		}

		return '<section class="cf-edd-confirmation" dir="' . ( is_rtl() ? 'rtl' : 'ltr' ) . '">' .
			'<header class="cf-edd-confirmation__intro">' .
			'<h2>' . esc_html( cforex_core_commerce_text( $title_key ) ) . '</h2>' .
			'<p>' . esc_html( cforex_core_commerce_text( $intro_key ) ) . '</p>' .
			'</header>' .
			'<div class="cf-edd-confirmation__body">' . $content . '</div>' .
			$actions .
			'</section>';
	}

	/** Translate visible EDD receipt text after blocks and shortcodes have rendered. */
	private function localize_edd_confirmation_markup( $html ) {
		if ( ! is_string( $html ) || '' === $html ) {
			return $html;
		}

		$strings = array(
			'Thank you for your purchase!' => 'edd_thank_you',
			'Thank you for your purchase.' => 'edd_thank_you',
			'Your purchase is complete.' => 'edd_purchase_complete',
			'Your purchase was successful.' => 'edd_purchase_complete',
			'Your order is being processed.' => 'edd_order_processing',
			'Your order has been received.' => 'edd_order_processing',
			'Order Details' => 'edd_order_details', 'Order details' => 'edd_order_details',
			'Purchase Details' => 'edd_order_details', 'Order' => 'edd_order_id',
			'Order ID' => 'edd_order_id', 'Order Number' => 'edd_order_id',
			'Payment ID' => 'edd_order_id', 'Payment Key' => 'edd_payment_key',
			'Purchase Key' => 'edd_payment_key',
			'Order Number:' => 'edd_order_id',
			'Transaction ID' => 'edd_order_id', 'Payment Method' => 'edd_payment_method',
			'Gateway' => 'edd_payment_method',
			'Payment method' => 'edd_payment_method', 'Date' => 'edd_date',
			'Order Date' => 'edd_date', 'Purchase Date' => 'edd_date',
			'Total' => 'edd_total', 'Grand Total' => 'edd_total',
			'Payment Total' => 'edd_total', 'Total Price' => 'edd_total',
			'Order Total' => 'edd_total',
			'Subtotal' => 'edd_subtotal', 'Status' => 'edd_status',
			'Payment Status' => 'edd_status',
			'Order Status:' => 'edd_status', 'Order Status' => 'edd_status',
			'Complete' => 'edd_complete', 'Completed' => 'edd_complete',
			'Pending' => 'edd_pending', 'Products' => 'edd_products',
			'Product' => 'edd_products',
			'Name' => 'edd_name', 'Price' => 'edd_price', 'SKU' => 'edd_sku',
			'Quantity' => 'edd_quantity', 'Discount' => 'edd_discount',
			'Discounts' => 'edd_discount', 'Discount(s)' => 'edd_discount',
			'Fee' => 'edd_fee', 'Fees' => 'edd_fee', 'Tax' => 'edd_tax',
			'Credit' => 'edd_credit', 'Checkout' => 'cart_checkout_button',
			'remove' => 'cart_remove_item',
			'Number of items in cart' => 'cart_items_count',
			'Your cart is empty.' => 'cart_empty',
			'Estimated Tax' => 'edd_tax',
			'Complete Purchase' => 'edd_complete_purchase',
			'View Details and Downloads' => 'edd_view_details_downloads',
			'View Order Details' => 'receipt_view_order_details',
			'View Receipt' => 'receipt_view',
			'Continue Shopping' => 'receipt_continue_shopping',
			'Sorry, you do not have permission to view this receipt.' => 'receipt_no_permission',
			'Please confirm your email address to access your downloads.' => 'receipt_confirm_email',
			'Please log in to view your order.' => 'receipt_login_order',
			'Please log in to access your downloads.' => 'receipt_login_downloads',
			'Sorry, trouble retrieving order receipt.' => 'receipt_retrieve_error',
			'Your purchase session could not be retrieved.' => 'receipt_retrieve_error',
			'Receipt could not be retrieved, your purchase session has expired.' => 'receipt_retrieve_error',
			'You have not made any purchases.' => 'edd_no_purchases',
			'Your account has been successfully verified!' => 'edd_account_verified',
			'ID' => 'edd_id',
			'Amount' => 'edd_amount',
			'Details' => 'edd_details',
			'Credits' => 'edd_credit',
			'The specified receipt ID appears to be invalid' => 'edd_invalid_receipt',
			'No downloadable files found' => 'edd_no_files',
			'No downloadable files found for this bundled item.' => 'edd_no_files',
		);
		$normalized = array();
		foreach ( $strings as $source => $key ) {
			$normalized[ strtolower( trim( preg_replace( '/[\\s:：.!?]+$/u', '', $source ) ) ) ] = $key;
		}

		return preg_replace_callback(
			'/(>)([^<>]+)(<)/u',
			function ( $match ) use ( $normalized ) {
				$decoded = html_entity_decode( $match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				$trimmed = trim( $decoded );
				$lookup = strtolower( trim( preg_replace( '/[\\s:：.!?]+$/u', '', $trimmed ) ) );
				if ( ! isset( $normalized[ $lookup ] ) ) {
					return $match[0];
				}
				$localized = cforex_core_commerce_text( $normalized[ $lookup ] );
				if ( '' === $localized ) {
					return $match[0];
				}
				$leading = substr( $decoded, 0, strlen( $decoded ) - strlen( ltrim( $decoded ) ) );
				$trailing = substr( $decoded, strlen( rtrim( $decoded ) ) );
				return '>' . $leading . esc_html( $localized ) . $trailing . '<';
			},
			$html
		);
	}

	/** Translate EDD's real receipt-template labels, independent of text domain. */
	public function translate_edd_confirmation_text( $translated, $text, $domain ) {
		$strings = array(
			'Thank you for your purchase!' => 'edd_thank_you',
			'Thank you for your purchase.' => 'edd_thank_you',
			'Your purchase is complete.' => 'edd_purchase_complete',
			'Your purchase was successful.' => 'edd_purchase_complete',
			'Your order is being processed.' => 'edd_order_processing',
			'Your order has been received.' => 'edd_order_processing',
			'Order Details' => 'edd_order_details',
			'Order details' => 'edd_order_details',
			'Purchase Details' => 'edd_order_details',
			'Order' => 'edd_order_id',
			'Order ID' => 'edd_order_id',
			'Order Number' => 'edd_order_id',
			'Payment' => 'edd_order_id',
			'Order date' => 'edd_date',
			'Customer' => 'edd_name',
			'Order total' => 'edd_total',
			'Payment ID' => 'edd_order_id',
			'Payment Key' => 'edd_payment_key',
			'Transaction ID' => 'edd_order_id',
			'Payment Method' => 'edd_payment_method',
			'Payment method' => 'edd_payment_method',
			'Date' => 'edd_date',
			'Order Date' => 'edd_date',
			'Purchase Date' => 'edd_date',
			'Total' => 'edd_total',
			'Grand Total' => 'edd_total',
			'Payment Total' => 'edd_total',
			'Total Price' => 'edd_total',
			'Subtotal' => 'edd_subtotal',
			'Status' => 'edd_status',
			'Payment Status' => 'edd_status',
			'Order Status' => 'edd_status',
			'Complete' => 'edd_complete',
			'Completed' => 'edd_complete',
			'Pending' => 'edd_pending',
			'Products' => 'edd_products',
			'Name' => 'edd_name',
			'Price' => 'edd_price',
			'SKU' => 'edd_sku',
			'Quantity' => 'edd_quantity',
			'Discount' => 'edd_discount',
			'Discounts' => 'edd_discount',
			'Discount(s)' => 'edd_discount',
			'Fee' => 'edd_fee',
			'Fees' => 'edd_fee',
			'Tax' => 'edd_tax',
			'Credit' => 'edd_credit',
			'Checkout' => 'cart_checkout_button',
			'remove' => 'cart_remove_item',
			'Number of items in cart' => 'cart_items_count',
			'Your cart is empty.' => 'cart_empty',
			'Estimated Tax' => 'edd_tax',
			'Complete Purchase' => 'edd_complete_purchase',
			'View Details and Downloads' => 'edd_view_details_downloads',
			'View Order Details' => 'receipt_view_order_details',
			'View Receipt' => 'receipt_view',
			'Continue Shopping' => 'receipt_continue_shopping',
			'Sorry, you do not have permission to view this receipt.' => 'receipt_no_permission',
			'Please confirm your email address to access your downloads.' => 'receipt_confirm_email',
			'Please log in to view your order.' => 'receipt_login_order',
			'Please log in to access your downloads.' => 'receipt_login_downloads',
			'Sorry, trouble retrieving order receipt.' => 'receipt_retrieve_error',
			'Your purchase session could not be retrieved.' => 'receipt_retrieve_error',
			'Receipt could not be retrieved, your purchase session has expired.' => 'receipt_retrieve_error',
			'You have not made any purchases.' => 'edd_no_purchases',
			'Your account has been successfully verified!' => 'edd_account_verified',
			'ID' => 'edd_id',
			'Amount' => 'edd_amount',
			'Details' => 'edd_details',
			'Credits' => 'edd_credit',
			'The specified receipt ID appears to be invalid' => 'edd_invalid_receipt',
			'The specified receipt ID appears to be invalid.' => 'edd_invalid_receipt',
			'No downloadable files found' => 'edd_no_files',
			'No downloadable files found.' => 'edd_no_files',
			'No downloadable files found for this bundled item.' => 'edd_no_files',
			'Order Confirmation' => 'confirmation_title',
			'Purchase Confirmation' => 'confirmation_title',
			'Receipt' => 'receipt_title',
			'Billing Details' => 'checkout_billing_details_hidden',
			'Billing details' => 'checkout_billing_details_hidden',
			'Billing Country' => 'account_country',
			'Billing country' => 'account_country',
			'Country of residence' => 'checkout_country_hint_hidden',
			'Your country of residence' => 'checkout_country_hint_hidden',
		);

		// EDD versions and receipt templates vary in capitalization and trailing punctuation.
		// Normalize the original msgid (not the already translated output) before lookup.
		$lookup_text = strtolower( trim( preg_replace( '/[\\s:：.!?]+$/u', '', (string) $text ) ) );
		$normalized_strings = array();
		foreach ( $strings as $source => $key ) {
			$normalized_strings[ strtolower( trim( preg_replace( '/[\\s:：.!?]+$/u', '', $source ) ) ) ] = $key;
		}
		if ( ! isset( $normalized_strings[ $lookup_text ] ) ) {
			return $translated;
		}

		$key = $normalized_strings[ $lookup_text ];
		if ( in_array( $key, array( 'checkout_billing_details_hidden', 'checkout_country_hint_hidden' ), true ) ) {
			return '';
		}
		$localized = cforex_core_commerce_text( $key );
		return '' !== $localized ? $localized : $translated;
	}

	/** Keep contextual EDD strings localized on receipt and confirmation pages. */
	public function translate_edd_confirmation_text_with_context( $translated, $text, $context, $domain ) {
		return $this->translate_edd_confirmation_text( $translated, $text, $domain );
	}

	/** Require email and country only; EDD keeps its standard validation pipeline. */
	public function filter_required_fields( $required_fields ) {
		$required_fields = is_array( $required_fields ) ? $required_fields : array();
		unset(
			$required_fields['edd_first'],
			$required_fields['edd_last'],
			$required_fields['card_state'],
			$required_fields['card_city'],
			$required_fields['card_zip'],
			$required_fields['billing_country']
		);

		if ( ! isset( $required_fields['edd_email'] ) ) {
			$required_fields['edd_email'] = array(
				'error_id'      => 'invalid_email',
				'error_message' => __( 'Please enter a valid customer account email address.', 'easy-digital-downloads' ),
			);
		}
		return $required_fields;
	}

	/** Use a valid unique username when supplied; otherwise EDD derives one from email. */
	public function filter_auto_register_user( $user_args, $order_id, $order_data ) {
		// CFOREX checkout requires an existing authenticated account; guest auto-registration is disabled.
		return is_array( $user_args ) ? $user_args : array();
	}

	/** Return the canonical product and every Polylang translation ID. */
	private function get_bundle_download_ids() {
		if ( ! function_exists( 'cforex_core_get_settings' ) ) {
			return array();
		}

		$settings = cforex_core_get_settings();
		$bundle_id = isset( $settings['download_id'] ) ? absint( $settings['download_id'] ) : 0;
		if ( ! $bundle_id ) {
			return array();
		}

		$allowed_ids = array( $bundle_id );
		if ( function_exists( 'pll_languages_list' ) && function_exists( 'pll_get_post' ) ) {
			foreach ( (array) pll_languages_list( array( 'fields' => 'slug' ) ) as $language ) {
				$translated_id = absint( pll_get_post( $bundle_id, sanitize_key( $language ) ) );
				if ( $translated_id ) {
					$allowed_ids[] = $translated_id;
				}
			}
		}

		return array_values( array_unique( array_map( 'absint', $allowed_ids ) ) );
	}

	/** Check whether any requested download ID is already represented in the EDD cart. */
	private function is_download_in_cart( $download_ids ) {
		if ( ! function_exists( 'edd_get_cart_contents' ) || empty( $download_ids ) ) {
			return false;
		}

		$download_ids = array_map( 'absint', (array) $download_ids );
		foreach ( (array) edd_get_cart_contents() as $item ) {
			$item_id = is_array( $item ) && isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			if ( $item_id && in_array( $item_id, $download_ids, true ) ) {
				return true;
			}
		}

		return false;
	}

	private function is_cforex_bundle_in_cart() {
		return $this->is_download_in_cart( $this->get_bundle_download_ids() );
	}

	/**
	 * Sanitize old EDD sessions as well as new add-to-cart requests. This removes
	 * duplicate/foreign line items that may already exist in a visitor cookie
	 * from before the one-product cart guard was deployed.
	 */
	public function normalize_cart_contents( $cart_contents ) {
		if ( ! is_array( $cart_contents ) ) {
			return array();
		}

		$allowed_ids = $this->get_bundle_download_ids();
		$normalized = array();
		$has_store_item = false;

		foreach ( $cart_contents as $key => $item ) {
			if ( ! is_array( $item ) || empty( $item['id'] ) ) {
				continue;
			}

			$item_id = absint( $item['id'] );
			$is_preview = class_exists( 'CFOREX_Checkout_Preview' )
				&& CFOREX_Checkout_Preview::is_preview_product( $item_id );
			if ( ! $is_preview && ! in_array( $item_id, $allowed_ids, true ) ) {
				continue;
			}

			// The storefront is a one-product/one-copy offer, regardless of stale sessions.
			if ( $has_store_item ) {
				continue;
			}

			if ( ! isset( $item['options'] ) || ! is_array( $item['options'] ) ) {
				$item['options'] = array();
			}
			$item['options']['quantity'] = 1;
			$normalized[ $key ] = $item;
			$has_store_item = true;
		}

		return $normalized;
	}

	/**
	 * This store sells one product only. Reject unrelated downloads and prevent
	 * the same CFOREX release (including another language's translated post)
	 * from being inserted as a second cart line. EDD applies this filter to
	 * standard and AJAX add-to-cart requests.
	 */
	public function enforce_single_bundle_cart_item( $item ) {
		if ( ! is_array( $item ) || empty( $item['id'] ) ) {
			return $item;
		}

		$item_id = absint( $item['id'] );
		$allowed_ids = $this->get_bundle_download_ids();
		$is_preview = class_exists( 'CFOREX_Checkout_Preview' )
			&& CFOREX_Checkout_Preview::is_preview_product( $item_id );

		if ( ! $is_preview && ! in_array( $item_id, $allowed_ids, true ) ) {
			if ( function_exists( 'edd_set_error' ) ) {
				edd_set_error( 'cforex_invalid_cart_item', cforex_core_commerce_text( 'cart_invalid_item' ) );
			}
			return false;
		}

		$already_added = $is_preview
			? $this->is_download_in_cart( array( $item_id ) )
			: $this->is_cforex_bundle_in_cart();

		if ( ! isset( $item['options'] ) || ! is_array( $item['options'] ) ) {
			$item['options'] = array();
		}
		$item['options']['quantity'] = 1;

		if ( $already_added ) {
			if ( function_exists( 'edd_set_error' ) ) {
				edd_set_error( 'cforex_bundle_already_added', cforex_core_commerce_text( 'cart_already_added' ) );
			}
			return false;
		}

		return $item;
	}

	/** Do not expose unrelated EDD gateways beside the three CFOREX USDT rails. */
	public function restrict_cforex_payment_methods( $gateways ) {
		if ( ! is_array( $gateways ) || ! $this->is_cforex_bundle_in_cart() ) {
			return $gateways;
		}

		$allowed = array(
			'dusdt_tron',
			'dusdt_ethereum',
			'dusdt_bsc',
		);

		return array_intersect_key( $gateways, array_fill_keys( $allowed, true ) );
	}

	/** The checkout is a single fixed-price product, so remove the action column. */
	public function checkout_cart_columns( $columns ) {
		return $columns;
	}

	/** Replace an EDD system page with the current Polylang translation when available. */
	private function localized_page_url( $option_key, $url ) {
		if (
			! function_exists( 'pll_current_language' ) ||
			! function_exists( 'pll_get_post' ) ||
			! function_exists( 'edd_get_option' )
		) {
			return $url;
		}

		$page_id = absint( edd_get_option( $option_key, 0 ) );
		$language = pll_current_language( 'slug' );
		if ( ! $page_id || ! $language ) {
			return $url;
		}

		$translated_id = absint( pll_get_post( $page_id, $language ) );
		if ( ! $translated_id ) {
			return $url;
		}

		$localized = get_permalink( $translated_id );
		if ( ! $localized ) {
			return $url;
		}

		$query = wp_parse_url( (string) $url, PHP_URL_QUERY );
		return $query ? add_query_arg( wp_parse_args( $query ), $localized ) : $localized;
	}

	public function localize_checkout_uri( $url ) {
		return $this->localized_page_url( 'purchase_page', $url );
	}

	public function localize_success_uri( $url ) {
		$option_key = wp_parse_url( (string) $url, PHP_URL_QUERY ) ? 'success_page' : 'confirmation_page';
		return $this->localized_page_url( $option_key, $url );
	}

	public function localize_failure_uri( $url ) {
		return $this->localized_page_url( 'failure_page', $url );
	}

	private function is_current_edd_page( $option_key ) {
		$current_page_id = absint( get_queried_object_id() );
		if (
			is_page() &&
			$current_page_id &&
			$option_key === get_post_meta( $current_page_id, '_cforex_edd_page', true )
		) {
			return true;
		}

		if ( ! function_exists( 'edd_get_option' ) ) {
			return false;
		}
		$page_id = absint( edd_get_option( $option_key, 0 ) );
		if ( ! $page_id ) {
			return false;
		}
		if ( function_exists( 'pll_current_language' ) && function_exists( 'pll_get_post' ) ) {
			$language = pll_current_language( 'slug' );
			$translated_id = $language ? absint( pll_get_post( $page_id, $language ) ) : 0;
			if ( $translated_id ) {
				$page_id = $translated_id;
			}
		}
		return is_page( $page_id );
	}

	public function is_localized_success_page( $is_success_page ) {
		return $is_success_page
			|| $this->is_current_edd_page( 'success_page' )
			|| $this->is_current_edd_page( 'confirmation_page' );
	}

	public function is_localized_failure_page( $is_failure_page ) {
		return $is_failure_page || $this->is_current_edd_page( 'failure_page' );
	}

	/** Translate all EDD system-page links, including receipt links inside order history. */
	public function localize_edd_page_link( $link, $page_id ) {
		if (
			is_admin() ||
			! function_exists( 'pll_current_language' ) ||
			! function_exists( 'pll_get_post' ) ||
			! function_exists( 'edd_get_option' )
		) {
			return $link;
		}

		$language = pll_current_language( 'slug' );
		if ( ! $language ) {
			return $link;
		}

		foreach ( array( 'cart_page', 'purchase_page', 'success_page', 'confirmation_page', 'purchase_history_page', 'failure_page' ) as $option_key ) {
			$base_id = absint( edd_get_option( $option_key, 0 ) );
			if ( ! $base_id || absint( $page_id ) !== $base_id ) {
				continue;
			}
			$translated_id = absint( pll_get_post( $base_id, $language ) );
			if ( $translated_id && $translated_id !== $base_id ) {
				$translated_link = get_permalink( $translated_id );
				return $translated_link ? $translated_link : $link;
			}
			break;
		}

		return $link;
	}

	/** Redirect EDD's product archive and single-download routes to the CFOREX product page. */
	public function redirect_download_routes() {
		if ( is_admin() || is_preview() ) {
			return;
		}

		$download_id = 0;
		if ( is_singular( 'download' ) ) {
			$download_id = absint( get_queried_object_id() );
			if ( ! $download_id || '1' === (string) get_post_meta( $download_id, '_cforex_internal_preview', true ) ) {
				return;
			}
		} elseif ( ! is_post_type_archive( 'download' ) ) {
			return;
		}

		$page_map = class_exists( 'CFOREX_Site_Setup' ) ? CFOREX_Site_Setup::get_page_map() : array();
		$language = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : '';
		$default_language = function_exists( 'pll_default_language' ) ? pll_default_language( 'slug' ) : '';
		$product_page_id = 0;
		if ( $language && ! empty( $page_map[ $language ]['product'] ) ) {
			$product_page_id = absint( $page_map[ $language ]['product'] );
		}
		if ( ! $product_page_id && $default_language && ! empty( $page_map[ $default_language ]['product'] ) ) {
			$product_page_id = absint( $page_map[ $default_language ]['product'] );
		}
		$target = $product_page_id ? get_permalink( $product_page_id ) : home_url( '/' );
		if ( $target ) {
			wp_safe_redirect( $target, 301 );
			exit;
		}
	}

	/** A matching branded failure page for EDD's failed-transaction route. */
	public function render_payment_failed_page() {
		$page_map = class_exists( 'CFOREX_Site_Setup' ) ? CFOREX_Site_Setup::get_page_map() : array();
		$language = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : '';
		$default_language = function_exists( 'pll_default_language' ) ? pll_default_language( 'slug' ) : '';
		$product_page_id = 0;
		if ( $language && ! empty( $page_map[ $language ]['product'] ) ) {
			$product_page_id = absint( $page_map[ $language ]['product'] );
		}
		if ( ! $product_page_id && $default_language && ! empty( $page_map[ $default_language ]['product'] ) ) {
			$product_page_id = absint( $page_map[ $default_language ]['product'] );
		}
		$product_url = $product_page_id ? get_permalink( $product_page_id ) : home_url( '/' );

		return '<section class="cf-edd-result cf-edd-result--failed" dir="' . ( is_rtl() ? 'rtl' : 'ltr' ) . '">' .
			'<h1>' . esc_html( cforex_core_commerce_text( 'payment_failed_title' ) ) . '</h1>' .
			'<p>' . esc_html( cforex_core_commerce_text( 'payment_failed_text' ) ) . '</p>' .
			'<a class="cf-edd-result__button" href="' . esc_url( $product_url ) . '">' . esc_html( cforex_core_commerce_text( 'payment_failed_button' ) ) . '</a>' .
			'</section>';
	}
}

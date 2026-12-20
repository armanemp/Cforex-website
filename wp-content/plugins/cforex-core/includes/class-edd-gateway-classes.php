<?php
/**
 * EDD 3.3.9+ gateway descriptors for the three CFOREX USDT networks.
 * Loaded only after EDD has registered its Gateway base class.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\\EDD\\Gateways\\Gateway' ) ) {
	return;
}

class CFOREX_USDT_TRON_Gateway extends \EDD\Gateways\Gateway {
	protected $id = 'cforex_usdt_trc20';
	public function get_admin_label(): string { return 'USDT — TRON (TRC20)'; }
	public function get_checkout_label(): string { return __( 'Tether (USDT) — TRON / TRC20', 'cforex-core' ); }
}

class CFOREX_USDT_ETHEREUM_Gateway extends \EDD\Gateways\Gateway {
	protected $id = 'cforex_usdt_erc20';
	public function get_admin_label(): string { return 'USDT — Ethereum (ERC20)'; }
	public function get_checkout_label(): string { return __( 'Tether (USDT) — Ethereum / ERC20', 'cforex-core' ); }
}

class CFOREX_USDT_BSC_Gateway extends \EDD\Gateways\Gateway {
	protected $id = 'cforex_usdt_bsc';
	public function get_admin_label(): string { return 'USDT — BNB Smart Chain (BEP20)'; }
	public function get_checkout_label(): string { return __( 'Tether (USDT) — BNB Smart Chain / BEP20', 'cforex-core' ); }
}

/**
 * Private local-only USDT payment simulators. These are deliberately separate
 * from the live NOWPayments gateways and never create blockchain transactions.
 */
class CFOREX_Local_USDT_TRON_Preview_Gateway extends \EDD\Gateways\Gateway {
	protected $id = 'cforex_local_usdt_trc20';
	public function get_admin_label(): string { return 'USDT — TRON (TRC20)'; }
	public function get_checkout_label(): string { return __( 'Tether (USDT) — TRON / TRC20', 'cforex-core' ); }
}

class CFOREX_Local_USDT_ETHEREUM_Preview_Gateway extends \EDD\Gateways\Gateway {
	protected $id = 'cforex_local_usdt_erc20';
	public function get_admin_label(): string { return 'USDT — Ethereum (ERC20)'; }
	public function get_checkout_label(): string { return __( 'Tether (USDT) — Ethereum / ERC20', 'cforex-core' ); }
}

class CFOREX_Local_USDT_BSC_Preview_Gateway extends \EDD\Gateways\Gateway {
	protected $id = 'cforex_local_usdt_bep20';
	public function get_admin_label(): string { return 'USDT — BNB Smart Chain (BEP20)'; }
	public function get_checkout_label(): string { return __( 'Tether (USDT) — BNB Smart Chain / BEP20', 'cforex-core' ); }
}

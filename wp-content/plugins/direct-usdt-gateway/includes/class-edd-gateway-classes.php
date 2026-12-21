<?php
defined( 'ABSPATH' ) || exit;
if ( ! class_exists( '\\EDD\\Gateways\\Gateway' ) ) return;
class DUSDT_TRON_Gateway extends \EDD\Gateways\Gateway {
	protected $id = 'dusdt_tron';
	public function get_admin_label(): string { return __( 'USDT — TRON (TRC20)', 'direct-usdt-gateway' ); }
	public function get_checkout_label(): string { return __( 'USDT — TRON / TRC20', 'direct-usdt-gateway' ); }
}
class DUSDT_ETHEREUM_Gateway extends \EDD\Gateways\Gateway {
	protected $id = 'dusdt_ethereum';
	public function get_admin_label(): string { return __( 'USDT — Ethereum (ERC20)', 'direct-usdt-gateway' ); }
	public function get_checkout_label(): string { return __( 'USDT — Ethereum / ERC20', 'direct-usdt-gateway' ); }
}
class DUSDT_BSC_Gateway extends \EDD\Gateways\Gateway {
	protected $id = 'dusdt_bsc';
	public function get_admin_label(): string { return __( 'Binance-Peg BSC-USD — BEP20', 'direct-usdt-gateway' ); }
	public function get_checkout_label(): string { return __( 'Binance-Peg BSC-USD — BEP20', 'direct-usdt-gateway' ); }
}

# Direct USDT Gateway for Easy Digital Downloads

Standalone WordPress plugin for direct USDT checkout and server-side on-chain verification. It requires WordPress and Easy Digital Downloads; it does not require a specific theme or another site-specific plugin.

## Components

- `DUSDT_Settings`: merchant configuration and readiness checks.
- `DUSDT_Address_Pool`: atomic per-order receiving address allocation.
- `DUSDT_Chain_Verifier`: read-only TRON and EVM transaction verification.
- `DUSDT_EDD_Gateway`: Easy Digital Downloads gateway registration, invoice and order flow.
- `DUSDT_Installer`: database schema and uniqueness constraints.

## Supported assets

| Network | Asset | Contract | Decimals | Chain ID |
|---|---|---|---:|---:|
| TRON / TRC20 | Tether USD | TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t | 6 | — |
| Ethereum / ERC20 | Tether USD | 0xdAC17F958D2ee523a2206206994597C13D831ec7 | 6 | 1 |
| BNB Smart Chain / BEP20 | Binance-Peg BSC-USD | 0x55d398326f99059fF775485246999027B3197955 | 18 | 56 |

The BSC asset is Binance-Peg BSC-USD, not a native Tether-issued deployment. EVM chain IDs and token decimals are checked against configured RPC endpoints.

## Payment flow

1. EDD creates a pending payment.
2. The plugin atomically allocates a unique network-specific receiving address.
3. The invoice displays the exact amount, network and address for 30 minutes.
4. The customer submits the transaction hash after sending funds.
5. The server verifies transaction success, token contract, destination, exact amount and confirmations/finality.
6. A database uniqueness constraint claims the transaction hash before EDD is marked complete.
7. Failed, duplicate and late submissions are recorded on the order for manual review.

Assigned addresses are never recycled, including after invoice expiry. The merchant must replenish the pool. A shared wallet address is not used because it cannot reliably distinguish simultaneous orders.

No private keys, seed phrases, wallet connections or signing operations are used.

## Configuration and activation

The merchant dashboard is under **Settings → Direct USDT Gateway**. It checks EDD compatibility, public HTTPS, database tables, USD currency, live mode, Cart/Checkout/Confirmation/Receipt pages and WP-Cron. It also shows network readiness, RPC endpoint counts, available addresses and EDD method activation.

Configure up to three independent HTTPS RPC/API endpoints and a reserve of unused public receiving addresses for every network. Save the settings, then enable the newly available methods under **Downloads → Settings → Payments**.

On low-traffic shared hosting, schedule `wp-cron.php?doing_wp_cron` once per minute from cPanel if WP-Cron does not run reliably. Do not disable WP-Cron without a working replacement.

## Release status

Version 0.4.3 is packaged as a standalone EDD extension. Live end-to-end testing against the target host, EDD installation, wallet workflow and RPC providers remains required before public launch or WordPress.org submission.

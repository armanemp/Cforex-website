=== Direct USDT Gateway for Easy Digital Downloads ===
Contributors: armanemp
Tags: easy-digital-downloads, cryptocurrency, usdt, tron, ethereum
Requires at least: 6.5
Requires PHP: 8.0
Stable tag: 0.4.6
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Self-hosted, non-custodial USDT payment methods for Easy Digital Downloads. Customers pay directly to merchant-managed receiving addresses; the server verifies transfers on-chain before an order is completed.

== Description ==

The plugin adds TRC20, ERC20 and BEP20-style payment methods to Easy Digital Downloads. It does not collect wallet credentials, sign transactions, hold customer funds or forward payments through a hosted payment processor. Each order receives a unique public receiving address. The server verifies the token contract, destination, exact amount, successful transaction status and required finality before completing the order.

== Features ==

* Separate TRON / TRC20, Ethereum / ERC20 and BNB Smart Chain / BEP20 methods.
* Per-order public receiving addresses from merchant-managed address pools.
* Up to three HTTPS RPC or API endpoints per network, with endpoint failover.
* Live mainnet readiness checks for EVM chain IDs, block height, allowlisted token contract code and token precision; TRON provider block checks.
* Each network is enabled only after a recent successful provider check; changing an RPC endpoint or provider key invalidates only that network's check.
* TronGrid mainnet endpoints require a provider API key; other TRON providers may apply their own authentication requirements.
* Server-side token contract, recipient, exact integer amount, execution status and confirmation checks.
* Database uniqueness constraints to prevent transaction reuse across orders.
* Bounded automatic rechecks for submitted transactions awaiting mining, confirmations, TRON solidification or temporary RPC recovery.
* Local QR code and address-copy controls on a protected, non-cacheable payment invoice.
* Authenticated EDD customer binding; pending orders never expose completed-order downloads.
* Order-level records for failed, duplicate, underpaid, overpaid and late submissions.
* Protected administrator recheck for a transaction hash already recorded on an order.
* No private keys, seed phrases, wallet signing, custody or hosted payment processor.

== Supported assets ==

* TRON: Tether USD (TRC20), 6 decimals.
* Ethereum: Tether USD (ERC20), 6 decimals.
* BNB Smart Chain: Binance-Peg BSC-USD (BEP20), 18 decimals. This is not a native Tether-issued deployment.

== Requirements ==

* WordPress 6.5 or later and PHP 8.0 or later.
* Easy Digital Downloads 3.3.9 or later, using its class-based gateway API.
* Public HTTPS domain, USD store currency and published EDD Cart, Checkout, Confirmation and Receipt pages.
* Up to three HTTPS provider endpoints and unused public receiving addresses for each enabled network.

== Installation ==

1. Install and activate Easy Digital Downloads 3.3.9 or later.
2. Upload this ZIP through Plugins > Add New > Upload Plugin, or copy the `direct-usdt-gateway` folder into `wp-content/plugins/`.
3. Activate Direct USDT Gateway for Easy Digital Downloads.
4. Open Settings > Direct USDT Gateway and review the readiness checklist.
5. For each network, enter up to three independent HTTPS RPC/API endpoints and a reserve of unused public receiving addresses, one per line. When using `api.trongrid.io`, enter its production API key in the TRON provider API key field; a TronGrid connection without that key will not pass readiness.
6. For each network, click **Save and test mainnet connection**. A network is not exposed at checkout until its provider, chain and token checks pass.
7. Enable the required networks and save.
8. Open Downloads > Settings > Payments and enable the corresponding payment methods.
9. Confirm the EDD store currency is USD, the four EDD commerce pages are published and EDD test mode is off before accepting transfers.
10. Keep WP-Cron running. On low-traffic shared hosting, configure cPanel cron to request `https://YOUR-DOMAIN/wp-cron.php?doing_wp_cron` once per minute.
11. Recheck provider readiness after changing RPC endpoints, API keys or network configuration.

Create receiving addresses in a wallet you control. Enter public receiving addresses only. Never enter private keys or seed phrases into WordPress.

== Frequently Asked Questions ==

= Does this plugin require a specific theme? =

No. It is a standalone WordPress plugin. Its checkout integration requires Easy Digital Downloads; it does not require a particular theme or another site-specific plugin.

= Does it scan all receiving addresses automatically? =

No. The customer submits the transaction hash after sending funds. The plugin verifies that hash and automatically retries eligible pending verifications for a bounded period. It does not continuously scan all receiving addresses or discover transfers when no hash is submitted.

= Are private keys or seed phrases stored on the server? =

No. The plugin stores public receiving addresses, order identifiers, transaction hashes and verification metadata only.

= Are late transfers automatically credited? =

No. Invoices expire after 30 minutes. Transfers submitted after expiry, or transfers that do not exactly match the invoice, are recorded for manual review and are not automatically credited.

= Is the BNB Smart Chain asset native Tether USDT? =

No. The current BEP20 method verifies Binance-Peg BSC-USD, not a native Tether-issued deployment.

== Privacy ==

The plugin stores the public receiving address assigned to an order, the EDD order identifier, a customer-submitted transaction hash and verification metadata. It does not collect wallet private keys, seed phrases or wallet connection credentials.

== Changelog ==

= 0.4.6 =
* Require a recent successful live mainnet RPC/API check before exposing each network at checkout.
* Verify EVM chain IDs, current block height, token precision and deployed allowlisted contract code.
* Verify a live TRON Solidity-node block response before enabling TRC20 checkout.
* Preserve health status independently per network and invalidate it only when that network's RPC endpoints or provider credentials change.
* Keep saved TRON provider keys out of rendered settings markup and preserve them when the field is left blank.
* Add Persian translations for live provider health status and network checks.

= 0.4.4 =
* Bind new orders to the authenticated EDD customer and reject guest gateway submissions.
* Add a local QR code, address copy control, invoice no-cache headers and BSC asset-origin notice.
* Preserve server-side chain verification, duplicate-hash protection and bounded pending rechecks.
* Improve invoice presentation and accessibility; keep checkout strings compatible with WordPress localization.
* Expose stable invoice text filters so multilingual storefronts can supply their own translations.
* Improve invoice structure, status announcements and transaction-hash form accessibility.

= 0.4.2 =
* Load the bundled Persian catalog directly for the active WordPress admin locale.
* Improve settings typography and clarify the per-network readiness overview.
* Keep database schema versioning separate from plugin release versioning.

= 0.4.1 =
* Remove theme-specific styling and navigation dependencies.
* Improve standalone extension metadata and installation documentation.
* Add standalone-package validation and ZIP build workflow.

= 0.4.0 =
* Add the merchant readiness dashboard, per-network status and gateway configuration interface.
* Require public HTTPS, compatible EDD API, USD store currency and published store pages before a network is ready.

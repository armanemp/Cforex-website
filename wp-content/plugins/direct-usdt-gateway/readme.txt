=== Direct USDT Gateway ===
Contributors: armanemp
Tags: easy-digital-downloads, cryptocurrency, usdt, tron, ethereum, bnb, non-custodial
Requires at least: 6.4
Requires PHP: 8.0
Stable tag: 0.4.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Self-hosted, non-custodial USDT checkout for Easy Digital Downloads.

== Features ==

* Separate TRON/TRC20, Ethereum/ERC20 and BNB Smart Chain/BEP20 checkout methods.
* Per-order receiving addresses from merchant-managed address pools. Assigned addresses are never recycled.
* Server-side verification of token contract, recipient, exact integer amount, successful transaction and chain confirmations.
* Database uniqueness constraints prevent the same transaction hash from completing multiple orders.
* Failed, duplicate and late submissions are recorded on the EDD order for manual review.
* Store managers can recheck a recorded transaction hash from the EDD order details screen; this never bypasses server-side blockchain verification.
* 30-minute invoice window and per-order verification-attempt throttling.
* Automatically rechecks a submitted transaction hash every minute while waiting for mining, TRON solidification, confirmations or temporary RPC recovery; retries stop after two hours or an irreversible verification failure.
* No hosted payment processor, wallet signing, private keys or seed phrases.

== Token identity ==

* TRON: Tether USD TRC20, 6 decimals.
* Ethereum: Tether USD ERC20, 6 decimals.
* BNB Smart Chain: Binance-Peg BSC-USD BEP20, 18 decimals. This is not a native Tether-issued deployment.

== Requirements ==

* WordPress 6.4+, PHP 8.0+ and Easy Digital Downloads 3.3.9+.
* Up to three HTTPS JSON-RPC endpoints for Ethereum and BNB Smart Chain, and up to three HTTPS TRON HTTP API endpoints.
* A pool of unique public receiving addresses for each enabled network.

== Setup ==

1. Open Settings > Direct USDT Gateway.
2. Configure up to three HTTPS RPC endpoints per network, one per line. Add fallback endpoints from independent providers.
3. Paste unused public receiving addresses, one per line.
4. Enable each network and save.
5. Enable the corresponding gateway methods in Downloads > Settings > Payments.
6. Test a complete order on each network before accepting live payments.

Create receiving addresses in a wallet you control. Keep private keys and seed phrases offline. The plugin stores only public receiving addresses.

WordPress scheduled events (WP-Cron) must be allowed to run for automatic rechecks. On low-traffic stores, configure the hosting scheduler to request `https://YOUR-DOMAIN/wp-cron.php?doing_wp_cron` once per minute. Replace `YOUR-DOMAIN` with the store's actual host. Do not disable WP-Cron unless a working system cron has been configured.

== Setup and activation ==

1. Confirm WordPress is served from a public HTTPS domain, install Easy Digital Downloads 3.3.9 or later, and set the EDD store currency to USD. Turn off EDD test mode for live settlement.
2. Activate Direct USDT Gateway from Plugins. Its two database tables are installed automatically.
3. Open Settings > Direct USDT Gateway. Review the Store readiness checklist and fix any blocked prerequisite.
4. For every network you intend to offer, enter up to three independent HTTPS RPC/API endpoints and a reserve of public receiving addresses, one per line. Enable the network and save. Never enter wallet private keys or seed phrases.
5. Open Downloads > Settings > Payments and enable the methods that have become available. On a CFOREX storefront, enable all three supported methods.
6. In CFOREX > Sales & Payments, finish the product record: fixed USD price, exactly one final ZIP file, published product, and published EDD system pages. Resolve the readiness message and then enable storefront sales.
7. Keep WordPress scheduled events running. On low-traffic shared hosting, add a cPanel cron job that runs once per minute:
   wget -q -O - "https://YOUR-DOMAIN/wp-cron.php?doing_wp_cron" >/dev/null 2>&1
8. Before public launch, complete a low-value real payment and on-chain verification on each enabled network.

Each order uses one unique receiving address. Used addresses are permanently assigned and must be replenished; they are not reused after an invoice expires.

== Important limitations ==

The customer still submits the transaction hash after sending funds; the gateway does not continuously scan all receiving addresses or discover incoming transactions without a submitted hash. Store managers can request a fresh on-chain check of a hash already recorded on the order; this is also fully verified and cannot manually approve a payment. After a retryable first verification result, the saved hash is rechecked automatically once per minute for up to two hours. A transaction is credited only after server-side chain verification. Exact amount and order-specific destination must match. Underpayments, overpayments, late payments, unsupported token transfers, invalid hashes and wrong-chain submissions are not automatically credited and require manual review.

This is an early integration build and requires end-to-end testing with the exact EDD version, hosting provider, RPC provider and wallet workflow before production use.

== Privacy ==

The plugin stores public receiving addresses, order identifiers, transaction hashes and verification metadata. It does not collect wallet credentials.

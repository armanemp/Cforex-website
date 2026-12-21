=== Direct USDT Gateway ===
Contributors: armanemp
Tags: easy-digital-downloads, cryptocurrency, usdt, tron, ethereum, bnb, non-custodial
Requires at least: 6.4
Requires PHP: 8.0
Stable tag: 0.3.4
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Self-hosted, non-custodial USDT checkout for Easy Digital Downloads.

== Features ==

* Separate TRON/TRC20, Ethereum/ERC20 and BNB Smart Chain/BEP20 checkout methods.
* Per-order receiving addresses from merchant-managed address pools. Assigned addresses are never recycled.
* Server-side verification of token contract, recipient, exact integer amount, successful transaction and chain confirmations.
* Database uniqueness constraints prevent the same transaction hash from completing multiple orders.
* Failed, duplicate and late submissions are recorded on the EDD order for manual review.
* 30-minute invoice window and per-order verification-attempt throttling.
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

== Important limitations ==

The customer submits the transaction hash after sending funds. A transaction is credited only after server-side chain verification. Exact amount and order-specific destination must match. Underpayments, overpayments, late payments and unsupported token transfers are not automatically credited.

This is an early integration build and requires end-to-end testing with the exact EDD version, hosting provider, RPC provider and wallet workflow before production use.

== Privacy ==

The plugin stores public receiving addresses, order identifiers, transaction hashes and verification metadata. It does not collect wallet credentials.

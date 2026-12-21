=== Direct USDT Gateway ===
Contributors: armanemp
Tags: easy-digital-downloads, cryptocurrency, usdt, tron, ethereum, bnb
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A self-hosted, non-custodial USDT transaction verification engine for WordPress.

== Development status ==

Early development build. NOT a production payment gateway. It does not register checkout methods or mark EDD orders complete. Do not install on a live store to accept payments.

The first milestone contains read-only verification primitives for TRON/TRC-20, Ethereum/ERC-20, and BNB Smart Chain/BEP-20. The common BNB Smart Chain asset is Binance-Peg BSC-USD (18 decimals), not native Tether-issued USDT.

No private keys, seed phrases, signing operations, or custody are involved.

== Planned ==

* Hardened merchant settings and per-network RPC configuration.
* Easy Digital Downloads adapter and asynchronous order verification.
* Transaction replay protection, idempotency, expiry, under/overpayment and manual review.
* WP-Cron/system-cron compatible retry processing.
* Automated fixtures, integration tests and WordPress.org packaging.

Never enter wallet seed phrases or private keys into WordPress.

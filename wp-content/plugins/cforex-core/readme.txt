=== CFOREX Core ===
Contributors: cforex
Tags: easy-digital-downloads, polylang, usdt, nowpayments, rtl
Requires at least: 6.8
Requires PHP: 8.0
Stable tag: 2.7.6
License: GPL-2.0-or-later

CFOREX admin dashboard and verified USDT payment integration for the CFOREX MT5 bundle.

== Features ==

* Persian RTL dark administration dashboard, scoped to the CFOREX page.
* Easy Digital Downloads product helper and Polylang bridge for EDD Downloads.
* Three fixed CFOREX Atlas plans—one month, one year and lifetime—using EDD Variable Pricing with a separate plan ZIP assigned to each option.
* One EDD Download with dynamic Variable Pricing plan cards; names and amounts are read from EDD, and separate plan ZIPs can be assigned to each price option.
* Three USDT gateway choices only: TRON/TRC20, Ethereum/ERC20 and BNB Smart Chain/BEP20.
* NOWPayments hosted invoice creation and signed IPN verification using HMAC-SHA512.
* Queued server-to-server status, order, amount, price-currency and network verification before completing an order.
* Duplicate notification handling; non-finished payments never release protected downloads.
* One-time repair migration restores numbered homepage cards damaged by the previous copy migration's malformed numeric replacement key.

== Dependencies ==

Easy Digital Downloads and Polylang are separate required plugins for the complete store experience. Install them from their official WordPress.org listings.

== Payment setup ==

The gateway is disabled until a published EDD Download ID, NOWPayments API key, IPN secret, explicit enablement and a public HTTPS site are configured. The gateway is hidden while EDD test mode is enabled. NOWPayments cannot send IPN callbacks to a local XAMPP/localhost address. See the repository docs for a complete staging and production checklist.

== Important ==

The plugin does not offer financial advice or guarantee trading results. Partial, late, expired or wrong-network payments require manual review.

* Homepage hero visual selector: switch between the animated illustrative chart and a replaceable Media Library screenshot.

* Existing CFOREX-managed pages are rebuilt once from the English layout baseline; their previous page body and template are backed up in post meta before synchronization.

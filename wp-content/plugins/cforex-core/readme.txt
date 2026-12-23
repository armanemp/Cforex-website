=== CFOREX Core ===
Contributors: cforex
Tags: easy-digital-downloads, polylang, usdt, nowpayments, rtl
Requires at least: 6.8
Requires PHP: 8.0
Stable tag: 2.8.54
License: GPL-2.0-or-later

CFOREX admin dashboard, 21-locale storefront support and verified USDT payment integration for the permanent-access CFOREX MT5 bundle.

== Features ==

* Persian RTL dark administration dashboard, scoped to the CFOREX page.
* Easy Digital Downloads product helper and Polylang bridge for EDD Downloads.
* One CFOREX Atlas EDD Download with one standard fixed price and exactly one unrestricted ZIP containing all four tools.
* No Variable Pricing, subscriptions, recurring renewals or expiry timers.
* The product helper creates an unpublished draft only; it does not invent a price, publish a product or attach an unfinished customer archive.
* All 21 supported languages share the English page structure and receive localized product, cart, purchase and checkout UI copy.
* A standard EDD cart separates Add to Cart from Checkout, provides item removal and enforces one CFOREX product per cart.
* Three USDT gateway choices only: TRON/TRC20, Ethereum/ERC20 and BNB Smart Chain/BEP20.
* NOWPayments hosted invoice creation and signed IPN verification using HMAC-SHA512.
* Queued server-to-server status, order, amount, price-currency and network verification before completing an order.
* Duplicate notification handling; non-finished payments never release protected downloads.
* One-time repair migration restores numbered homepage cards damaged by the previous copy migration's malformed numeric replacement key.

== Dependencies ==

Easy Digital Downloads and Polylang are separate required plugins for the complete store experience. Install them from their official WordPress.org listings.

== Payment setup ==

The gateway is disabled until a published EDD Download has one positive standard price, Variable Pricing disabled, exactly one file assigned to All, the NOWPayments API key and IPN secret, explicit owner enablement, and a public HTTPS site. The product is created as an unpublished draft; no price or archive is created automatically. The gateway is hidden while EDD test mode is enabled. NOWPayments cannot send IPN callbacks to a local XAMPP/localhost address. See the repository docs for a complete staging and production checklist.

== Important ==

The plugin does not offer financial advice or guarantee trading results. Partial, late, expired or wrong-network payments require manual review.

* Homepage hero visual selector: switch between the animated illustrative chart and a replaceable Media Library screenshot.

* Existing CFOREX-managed pages are rebuilt once from the English layout baseline; their previous page body and template are backed up in post meta before synchronization.

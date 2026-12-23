=== CFOREX Core ===
Contributors: cforex
Tags: easy-digital-downloads, polylang, usdt, rtl
Requires at least: 6.8
Requires PHP: 8.0
Stable tag: 2.8.69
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
* Local self-hosted USDT payment invoices for TRON/TRC20, Ethereum/ERC20 and BNB Smart Chain/BEP20.
* Network selection during EDD checkout, a per-order receiving address, locally generated QR code and address-copy control.
* Customers must sign in or create an account before checkout; orders are bound to the authenticated WordPress customer.
* The customer ZIP is uploaded to a private directory outside the web root and delivered only through EDD's signed, authenticated Direct-download handler.
* Public Media Library URLs are not accepted as production download files; EDD is configured for Direct delivery and login is required for downloads.
* Server-side token contract, recipient, exact amount, transaction status and confirmation verification before an EDD order is completed.
* Bounded automatic rechecks for pending chain confirmations and manual review for late, mismatched or unsupported transfers.
* No hosted payment processor, private keys, seed phrases, wallet signing or custody.
* One-time repair migration restores numbered homepage cards damaged by the previous copy migration's malformed numeric replacement key.

== Dependencies ==

Easy Digital Downloads and Polylang are separate required plugins for the complete store experience. Install them from their official WordPress.org listings.

== Payment setup ==

The checkout requires a published EDD product with one positive whole-dollar standard price and one ZIP uploaded through the CFOREX product editor. The ZIP is stored outside the public web root; EDD must use the Direct download method and require login for downloads. Public Media Library URLs are not accepted. The store also requires USD currency, an authenticated customer account, published EDD Cart/Checkout/Confirmation/Receipt pages, configured network RPC endpoints and unused receiving addresses. The product helper creates only a draft; it does not invent a price or publish a product. Live transfers require a public HTTPS domain and EDD test mode disabled. Local preview payments are separate and do not verify or move real funds. See the repository docs for staging and production setup.

== Important ==

The plugin does not offer financial advice or guarantee trading results. Partial, late, expired or wrong-network payments require manual review.

* Homepage hero visual selector: switch between the animated illustrative chart and a replaceable Media Library screenshot.

* Existing CFOREX-managed pages are rebuilt once from the English layout baseline; their previous page body and template are backed up in post meta before synchronization.

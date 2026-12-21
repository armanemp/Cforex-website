# Architecture

## Goals

CFOREX is a focused digital storefront for a single future MT5 bundle. The initial implementation avoids page builders, WooCommerce, membership suites, analytics stacks and redundant plugins.

## Components

| Component | Responsibility |
|---|---|
| `wp-content/themes/cforex` | Front-end design system, responsive block templates, RTL/LTR-aware layout and translated landing page |
| `wp-content/plugins/cforex-core` | Persian dark admin dashboard, setup checks, EDD/Polylang bridge and NOWPayments USDT gateway |
| Easy Digital Downloads | Product record, checkout, customer/order records and protected digital delivery |
| Polylang | Language routes and translated page/product records |
| NOWPayments | Hosted invoice and settlement on the selected USDT network |

## Languages

Polylang is the sole source of truth for configured languages, native names, ordering, URLs, writing direction and translation relationships. Its API links separate WordPress page records; it does not translate page text itself. CFOREX supplies authored localized copy for the 21 supported starter languages, while English remains the canonical layout baseline. Each locale uses the same page-specific Gutenberg block tree, section count and order, template, featured image, menu order, responsive rules and shared typography scale. Page-specific copy for About, FAQ and Risk Disclosure is kept separate; content from the homepage is never substituted for those pages. The explicit “Rebuild all translated pages” operation first verifies that all 11 English source pages exist, every active Polylang locale has copy for every page, and there are no unmanaged page or translation-group conflicts. It stores a full backup of managed translations in a non-autoloaded WordPress option, unlinks old Polylang translation groups while retaining English, permanently deletes only CFOREX-managed non-English pages, creates fresh translated records and links them with pll_save_post_translations(). If preflight checks fail, no pages are deleted. The theme reads each active language's configured direction from Polylang; only dir=rtl or dir=ltr changes between locales. A shared font fallback stack supports different writing systems without changing component dimensions or type sizes.

## Page model

CFOREX manages 11 public-site pages: home, product, about, installation, FAQ, contact, privacy, terms, refund, risk disclosure and imprint. Contact and legal pages remain drafts until their real business and jurisdiction-specific content is reviewed. The product page is the single storefront page: it contains the full product explanation and one fixed-price EDD purchase panel. A second shop/catalogue page and a pricing-tier selector are not generated. Existing managed shop URLs are preserved as legacy records and permanently redirect to the translated product page, so old bookmarks do not break.

## Product model

When the owner is ready to prepare sales, one EDD Download represents the complete CFOREX MT5 bundle. CFOREX Core can create it only as an unpublished draft and prefill an editable suggested standard price of USD 139; no product is inserted automatically on plugin activation. The CFOREX control centre owns routine product editing (title, slug, excerpts, content, fixed USD price, one ZIP, file label, SKU, delivery notes and publication state). It keeps Variable Pricing disabled and attaches exactly one final ZIP file with Price Assignment set to All. The checkout guard reads the price and file through the EDD download model and rejects variable pricing, a missing/zero price, price-option-specific files or multiple files. The product remains a draft until the release archive, legal terms and all launch checks are approved.

### EDD checkout and customer pages

The EDD commerce pages use one canonical structure in every active Polylang language: a dedicated Cart page with EDD's `[download_cart]` shortcode, a separate Checkout page, Confirmation and Receipt pages, a Customer Account page that renders guest login/registration and signed-in order history, and a branded Payment Failed page. The product button adds the single CFOREX Atlas download to the cart; customers can review the item and remove it before proceeding to Checkout. Server-side EDD cart filtering rejects unrelated downloads and a second copy of the product, including a translated product record or an AJAX add-to-cart request. The cart count and link appear in the shared header. The checkout requests only an email address and billing country; an optional username can be supplied for the automatically created customer account. The shared header links to the localized account page. Guests see EDD login and registration forms there; signed-in customers see order history, secure receipt/download links and sign-out. Existing customers can sign in directly from checkout and are returned to the same checkout URL with the cart preserved. EDD's first/last-name fields, password form, card fields, discount entry, item quantities, cart saving and duplicate purchase-total row are removed. The three payment choices remain USDT on TRC20, ERC20 and BEP20. Country is the only billing-address field; tax totals remain available if store tax rules are enabled.

The product page is an information page, not a plan comparison page. It uses the English canonical block structure in all 21 languages, with six translated product sections and one translated purchase panel. The displayed price comes directly from the single EDD Download; labels and status messages come from the 21-locale commerce dictionary. EDD amount sanitization and formatting are configured for zero decimal places, and the CFOREX product editor accepts whole-dollar amounts only. No hard-coded price, monthly/annual/lifetime selector or secondary shop catalogue exists.

The bundle contains three standalone indicators—Market Signals (swing structure, reversal triggers and multi-timeframe SL/TP guides), Smart Zones (FVG, swing/continuation Order Blocks and liquidity-confirmed Breaker Blocks), and Candle Timer (candle-close countdown with an audio alert)—plus one standalone M1 Position Manager Expert Advisor. None depends on another for its calculations or operation. The EA manages existing positions and does not autonomously open trades. The homepage chart is synthetic illustrative data, not a broker feed, historical data or the packaged MT5 engine.

## Perpetual product entitlement

A purchase grants permanent access to the specific release that the customer bought. The website has no subscription, recurring renewal, tier selection, expiry date or timed entitlement check. It does not issue licence keys, perform online MT5 activation or enforce a device-count lock. This is intentionally a simple digital-delivery model, not DRM: possession of a downloaded software file cannot be treated as proof that redistribution is technically prevented.

The future update policy, permitted personal/commercial use, number of authorised users/devices and redistribution rules must be defined in the legal terms before sales. Do not promise free future major-version upgrades until that policy is settled. The private MT5 source and binaries are not stored in this repository; before release, audit all four packaged tools and ensure legacy 30/365-day timer logic is removed from the deliverables. The website repository alone cannot verify or certify external binaries.

## Local USDT payment simulator

CFOREX Core includes a private local gateway configuration that is separate from the live NOWPayments integration. It registers three EDD gateway choices matching the production rails—USDT/TRC20 (TRON), USDT/ERC20 (Ethereum) and USDT/BEP20 (BNB Smart Chain)—only while an administrator's protected preview session is active and only when the local simulator is enabled on a safe environment. During this session EDD is forced into Test Mode and all live gateways are hidden from that administrator's checkout.

The local process creates a disposable EDD product and README-only sample ZIP, places that test product in the standard EDD Cart page, and then creates a pending EDD order under the selected network when the administrator proceeds to Checkout. A protected invoice view displays the order reference, amount, chosen chain and state. A nonce-protected administrator action acts as a local provider callback and changes the pending order to complete through EDD's normal status transition. That transition triggers EDD's standard receipt, customer-history and download-entitlement paths; receipt email delivery is suppressed. The invoice can then be refreshed to display the completed test state and links to the receipt and customer dashboard.

The local simulator never creates a wallet address or QR code, never calculates a settlement quote, never contacts NOWPayments, never handles a blockchain transaction and never modifies live payment settings. Its completed state is a test-only state, not evidence of on-chain payment. The fixture and its orders/files can be removed with the administrator-only cleanup action; it is not part of the public one-product/one-ZIP sales model.

## Payment flow

1. The customer adds CFOREX Atlas to the EDD Cart page, reviews the single line item and can remove it before continuing. The server rejects duplicate copies and all unrelated downloads.
2. After the customer proceeds to Checkout, EDD creates a pending order for the single fixed-price CFOREX Atlas product using the selected CFOREX gateway: TRC20, ERC20 or BSC.
3. CFOREX creates a NOWPayments hosted invoice with the corresponding exact `pay_currency` and the EDD order ID. The success URL is the per-order EDD receipt URL with its receipt hash; the cancellation URL returns to the localized failure page with the EDD payment ID.
4. The customer pays on the provider-hosted invoice page.
5. NOWPayments sends an IPN to `/wp-json/cforex/v1/nowpayments/ipn`.
6. CFOREX verifies the recursively key-sorted JSON using HMAC-SHA512 and the IPN secret, stores the minimal event data and schedules server-side verification.
7. The queued job fetches the canonical payment from NOWPayments and verifies order ID, payment ID, invoice ID, status, token/network, currency and amount.
8. A verified `finished` payment completes the EDD order and unlocks protected downloads. Verified `failed` and `expired` states close the order without downloads; a verified `refunded` state updates the EDD order to refunded. In-progress and partially paid states never grant files. Duplicate callbacks are idempotent; transient API errors are retried by WP-Cron.

`waiting`, `confirming`, `confirmed`, `sending` and `partially_paid` statuses do not release files. Failed and expired states close pending orders; refunds are recorded only after canonical API verification. Manual reconciliation is required for partial/late/wrong-network deposits.

## Security boundaries

- API credentials are stored in WordPress options and never emitted into HTML or JavaScript.
- Webhook route is public by design but rejects requests without a valid HMAC signature.
- Payment status is confirmed server-to-server; a return URL is never proof of payment.
- The gateway remains disabled until credentials, product ID, explicit enablement and public HTTPS are present; it is also hidden while EDD test mode is on to prevent accidental real invoices during test checkout.
- Production should use a real server cron to run WordPress scheduled events reliably, including queued payment verification.
- The checkout exposes exactly the three USDT networks for the same single product; no other coin, price tier or payment rail is registered by this plugin.

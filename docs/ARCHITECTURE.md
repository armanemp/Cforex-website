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

CFOREX manages 11 public-site pages: home, product, about, installation, FAQ, contact, privacy, terms, refund, risk disclosure and imprint. Contact and legal pages remain drafts until their real business and jurisdiction-specific content is reviewed. The product page is the single storefront page and contains the EDD plan selector; a second shop/catalogue page was redundant and is no longer generated. Existing managed shop URLs are preserved as legacy records and permanently redirect to the translated product page, so old bookmarks do not break.

## Product model

One published EDD Download represents the complete CFOREX MT5 bundle. Its ID is stored in the CFOREX settings page. Use EDD Variable Pricing for exactly three ordered options: one month (30 days), one year (365 days), and lifetime. Assign one separate customer ZIP to each price option; the storefront maps option 1 to one month, option 2 to one year, and option 3 to lifetime. The storefront reads amounts from EDD and does not maintain a second price table. Each translated Download must carry the same three options in the same order and its matching plan ZIP.

The bundle contains three standalone indicators—Market Signals (swing structure, reversal triggers and multi-timeframe SL/TP guides), Smart Zones (FVG, swing/continuation Order Blocks and liquidity-confirmed Breaker Blocks), and Candle Timer (candle-close countdown with a final-seconds audio alert)—plus one standalone M1 Position Manager Expert Advisor. None depends on another for its calculations or operation. Market Signals, Smart Zones and Position Manager each have a separate local activation record and independent 30/365-day timer beginning on that tool's first launch. The lifetime build has no expiry for these three tools. Candle Timer remains perpetual in every package. The EA manages existing positions and does not autonomously open trades. The homepage chart is a randomized synthetic XAUUSD OHLC feed with separate market-regime drift and per-candle volatility, pullback and rejection behavior. Its swing overlay now uses three closed candles to confirm a pivot, requires at least eight bars between alternating major swings, and requires a reversal of at least 1.9 ATR or 5.5 XAUUSD units. HH/HL and LH/LL structure is labelled on the chart. Entry markers are restricted to confirmed higher-low setups in a bullish structure or lower-high setups in a bearish structure, followed by a close beyond the prior three-bar range; neutral and counter-trend entries are suppressed. Stops remain fixed beyond the signal swing and targets are based on the prior opposing major swing. This chart remains illustrative only: it is not connected to a broker feed or historical market data and is not the packaged MT5 engine.

## Offline product entitlement

Market Signals, Smart Zones and Position Manager each use an independent local account/server-bound timer without continuous licence-server calls. Their activation records, local files and global-variable keys are separate; activating one does not activate, reset or extend another. Candle Timer contains no expiry subsystem and remains perpetual. This is a soft entitlement check, not tamper-proof DRM: local files, terminal state or the computer clock can be restored or changed. Renewals require a seller-issued updated build or assisted reset after purchase verification; reliable automatic renewal requires an online activation/verification service or a unique signed token.

## Payment flow

1. EDD creates a pending order using one of three CFOREX gateways: TRC20, ERC20 or BSC.
2. CFOREX creates a NOWPayments hosted invoice with the corresponding exact `pay_currency` and the EDD order ID.
3. The customer pays on the provider-hosted invoice page.
4. NOWPayments sends an IPN to `/wp-json/cforex/v1/nowpayments/ipn`.
5. CFOREX verifies the recursively key-sorted JSON using HMAC-SHA512 and the IPN secret, stores the minimal event data and schedules server-side verification.
6. The queued job fetches the canonical payment from NOWPayments and verifies order ID, payment ID, status, token/network, currency and amount.
7. Only a verified `finished` payment completes the EDD order and unlocks protected downloads. Duplicate callbacks are idempotent; transient API errors are retried by WP-Cron.

`waiting`, `confirming`, `confirmed`, partial, failed and expired statuses do not release files. Manual reconciliation is required for partial/late/wrong-network deposits.

## Security boundaries

- API credentials are stored in WordPress options and never emitted into HTML or JavaScript.
- Webhook route is public by design but rejects requests without a valid HMAC signature.
- Payment status is confirmed server-to-server; a return URL is never proof of payment.
- The gateway remains disabled until credentials, product ID, explicit enablement and public HTTPS are present; it is also hidden while EDD test mode is on to prevent accidental real invoices during test checkout.
- Production should use a real server cron to run WordPress scheduled events reliably, including queued payment verification.
- The checkout exposes exactly the three USDT networks; no other coin or payment rail is registered by this plugin.

# Architecture

## Goals

CFOREX is a focused digital storefront for a single future MT5 bundle. The initial implementation avoids page builders, WooCommerce, membership suites, analytics stacks and redundant plugins.

## Components

| Component | Responsibility |
|---|---|
| `wp-content/themes/cforex` | Front-end design system, responsive block templates, bilingual-direction styling and translated landing page |
| `wp-content/plugins/cforex-core` | Persian dark admin dashboard, setup checks, EDD/Polylang bridge and NOWPayments USDT gateway |
| Easy Digital Downloads | Product record, checkout, customer/order records and protected digital delivery |
| Polylang | Language routes and translated page/product records |
| NOWPayments | Hosted invoice and settlement on the selected USDT network |

## Languages

Initial language set: Persian (fa, RTL), English (en, LTR), German (de, LTR). The theme uses logical CSS properties and detects the active Polylang language; it does not hard-code the page direction. Translate the front page and the single EDD download separately in Polylang; the theme supplies localized landing-page copy, and CFOREX Core resolves the translated download and checkout page for the active language when translations exist.

## Product model

One published EDD Download represents the complete CFOREX MT5 bundle. Its ID is stored in the CFOREX settings page. The product record can later contain the final ZIP archive, version, changelog, requirements and supported-platform information. No fabricated indicator list or performance claim is included before the bundle is ready.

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

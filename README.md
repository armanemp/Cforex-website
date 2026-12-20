# CFOREX — CFOREX Atlas MT5 Toolkit

A purpose-built WordPress storefront for one premium MetaTrader 5 software bundle, currently named **CFOREX Atlas**.

## Repository layout

```text
wp-content/
  themes/cforex/         Full Site Editing block theme; page bodies, templates, headers and footers editable (RTL + LTR)
  plugins/cforex-core/   CFOREX dashboard, EDD bridge and USDT gateway

docs/                    Setup, payment and deployment documentation
.github/workflows/       Automated code checks
```

## Product and technology decisions

- **Store:** Easy Digital Downloads (EDD 3.3.9+), designed around one bundle download.
- **Languages:** Polylang is the only language authority for configured locales, URLs, direction and translation relationships. The English pages define the canonical section count, block order and page-template model; every translated page uses that same structure and supplies only localized text. CFOREX does not maintain per-language page designs.
- **Payments:** NOWPayments invoices for USDT on Tron (`usdttrc20`), Ethereum (`usdterc20`) and BNB Smart Chain (`usdtbsc`) only.
- **Theme:** custom WordPress block theme with a dark-only storefront, responsive layouts and logical CSS for RTL/LTR.
- **Admin:** a dedicated Persian RTL dark CFOREX control panel. Other WordPress admin screens remain governed by WordPress and the active admin locale.

The final sales model is one EDD Download with one standard fixed price and exactly one unrestricted ZIP containing all four tools. Variable Pricing, subscriptions, recurring renewals and expiry timers are not part of the product. CFOREX Core creates the product only as an unpublished draft; no price or customer archive is pre-filled or invented. Checkout remains unavailable until the product is deliberately published, its fixed price and single ZIP are verified, all NOWPayments requirements are complete and the owner explicitly enables payments on a public HTTPS site. The webhook verifies the NOWPayments HMAC-SHA512 signature and rechecks the payment through the provider API before completing an EDD order. The hero chart uses synthetic illustrative data and is not a live MT5 feed.

## Project roadmap

The full phased implementation plan, current-state audit, dependencies, acceptance criteria and launch gates are documented in [docs/ROADMAP.fa.md](docs/ROADMAP.fa.md).

## Local development

See [docs/SETUP.md](docs/SETUP.md) for the single-clone workflow and Windows/XAMPP junction setup.

## Operational guidance

- Never commit credentials, private download archives, `.ex5`, `.mq5`, or `.mqh` files.
- Use HTTPS in staging and production. NOWPayments cannot deliver callbacks to `localhost`.
- Do not mark an order complete on a browser redirect. Only a verified provider webhook can release paid downloads.
- The product identity is **CFOREX Atlas**. The final indicator/EA specification, validated compatibility details and deliverable archive must be finalized before public launch; placeholder product copy is not release-ready.

## License

Theme and companion plugin source are released under GPL-2.0-or-later. Third-party plugins retain their own licenses.


## Editing and setup

CFOREX is a native WordPress block theme. Edit page content with Gutenberg under **Pages**, and edit the global header, footer, templates, typography, palette and spacing under **Appearance → Editor**. The theme includes editable block patterns for common storefront sections. No page builder is required.

Activate the bundled **CFOREX Core** plugin from this repository. For the complete store experience, install **Easy Digital Downloads** and **Polylang** from the official WordPress plugin directory. EDD creates the checkout, confirmation, receipt and order-history pages; CFOREX creates the 11 managed marketing, product, support and legal pages. The product page contains one fixed-price purchase panel; no duplicate shop page or pricing-tier selector is generated, and existing managed shop URLs redirect to the product page. Legal/contact pages stay in draft until verified business information and legally reviewed wording are supplied. The 21 supported locales remain configured; English is the layout source and every translated page must retain the same page structure and section order.


## Sales setup
CFOREX Core can create one CFOREX Atlas EDD Download as an unpublished draft. It starts with a zero standard price and no customer file, and it is not publicly purchasable. Before launch, the owner must set one positive fixed price, keep Variable Pricing disabled, and attach exactly one final ZIP file whose Price Assignment is All. The product must remain a draft until the four tools, archive, translations, legal documents and checkout have passed the launch checklist. The checkout, confirmation and purchase-history pages use EDD's standard pages and shortcodes.


## Homepage hero visual

Choose the homepage hero visual under **CFOREX → نمای هرو** in the WordPress dashboard. The owner can switch between the animated illustrative chart and the product screenshot, and replace the screenshot through the WordPress Media Library. The screenshot is the initial recommended mode; the chart remains available as an alternative and uses synthetic illustrative data rather than a live MT5 feed.


## Multilingual layout contract

All 21 supported languages are retained. English is the canonical layout reference for every managed page. Translated pages retain localized titles and text, but their page set, block templates, section count and section order match the English source exactly. Polylang supplies each page's language, translation relationship and document direction; the theme changes direction for RTL/LTR and selects the required script font without changing the shared type scale. Product details, purchase labels, checkout errors and customer-facing status messages must also be present in all 21 locales. On the first administrator request after the layout release, existing CFOREX-managed pages are synchronized once. The previous body and template assignment are saved in `_cforex_core_english_layout_backup_content` and `_cforex_core_english_layout_backup_template` post meta before replacement.

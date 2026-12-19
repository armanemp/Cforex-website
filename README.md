# CFOREX — MT5 Trading Tools

A purpose-built WordPress storefront for one premium MetaTrader 5 tools bundle.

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
- **Languages:** Polylang; starter languages are Persian (`fa`), English (`en`) and German (`de`).
- **Payments:** NOWPayments invoices for USDT on Tron (`usdttrc20`), Ethereum (`usdterc20`) and BNB Smart Chain (`usdtbsc`) only.
- **Theme:** custom WordPress block theme, dark-first premium trading aesthetic, responsive layout and logical CSS for RTL/LTR.
- **Admin:** a dedicated Persian RTL dark CFOREX control panel. Other WordPress admin screens remain governed by WordPress and the active admin locale.

The payment gateway is intentionally disabled until the EDD bundle, NOWPayments API key, IPN secret and a public HTTPS callback endpoint are configured. The webhook verifies the NOWPayments HMAC-SHA512 signature and rechecks the payment through the provider API before completing an EDD order.

## Local development

See [docs/SETUP.md](docs/SETUP.md) for the single-clone workflow and Windows/XAMPP junction setup.

## Operational guidance

- Never commit credentials, private download archives, `.ex5`, `.mq5`, or `.mqh` files.
- Use HTTPS in staging and production. NOWPayments cannot deliver callbacks to `localhost`.
- Do not mark an order complete on a browser redirect. Only a verified provider webhook can release paid downloads.
- The first website iteration uses placeholder bundle information; actual indicator/EA details and deliverable archives will be added after the package is finalized.

## License

Theme and companion plugin source are released under GPL-2.0-or-later. Third-party plugins retain their own licenses.


## Editing and setup

CFOREX is a native WordPress block theme. Edit page content with Gutenberg under **Pages**, and edit the global header, footer, templates, typography, palette and spacing under **Appearance → Editor**. The theme includes editable block patterns for common storefront sections. No page builder is required.

Activate the bundled **CFOREX Core** plugin from this repository. For the complete store experience, install only **Easy Digital Downloads** and **Polylang** from the official WordPress plugin directory. EDD creates the checkout, confirmation, receipt and order-history pages; the CFOREX setup service creates the public marketing, product, support and legal pages. Legal/contact pages stay in draft until verified business information and legally reviewed wording are supplied.

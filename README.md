# CFOREX — MT5 Trading Tools

A purpose-built WordPress storefront for one premium MetaTrader 5 tools bundle.

## Repository layout

```text
wp-content/
  themes/cforex/         Custom responsive block theme (RTL + LTR)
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

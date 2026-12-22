# CFOREX — CFOREX Atlas MT5 Toolkit

A purpose-built WordPress storefront for one premium MetaTrader 5 software bundle, currently named **CFOREX Atlas**.

## Repository layout

- wp-content/themes/cforex/ — Full Site Editing block theme and responsive RTL/LTR design system.
- wp-content/plugins/cforex-core/ — CFOREX administration, site setup, EDD and Polylang integration.
- wp-content/plugins/direct-usdt-gateway/ — standalone direct USDT gateway for EDD; connect this folder to the active XAMPP WordPress `wp-content/plugins/direct-usdt-gateway` directory with a Junction, alongside the CFOREX Core Junction.
- docs/ — setup, payment and deployment documentation.
- .github/workflows/ — automated code checks.

## Product and technology decisions

- **Store:** Easy Digital Downloads 3.3.9+ with one bundle download.
- **Languages:** Polylang controls active languages, URLs, direction and translation relationships. English defines the canonical page structure; translated pages preserve the same blocks and sections.
- **Payments:** direct, non-custodial USDT payments on TRON/TRC20, Ethereum/ERC20 and BNB Smart Chain/BEP20. The BSC asset is Binance-Peg BSC-USD, not a native Tether-issued deployment.
- **Theme:** custom WordPress block theme with a dark storefront and logical CSS for RTL/LTR.
- **Admin:** dedicated Persian RTL CFOREX control panel.

The sales model is one EDD Download with one fixed price and one unrestricted ZIP containing all four tools. Variable pricing, subscriptions, recurring renewals and expiry timers are not part of the product. Checkout remains unavailable until the product, file, legal pages, all three network configurations and explicit payment enablement have been verified.

## Payment safety

Direct USDT Gateway allocates a unique receiving address to each order, verifies transaction receipts server-side and prevents transaction-hash replay. It never stores wallet private keys or seed phrases. Expired, partial, wrong-network and wrong-asset transfers require manual review. The customer return URL is never proof of payment.

BEP20 uses Binance-Peg BSC-USD with 18 decimals; TRC20 and ERC20 use 6 decimals. See docs/PAYMENTS.md for setup and operational constraints.

## Project roadmap

See docs/ROADMAP.fa.md for the phased implementation plan and launch gates.

## Local development

See docs/SETUP.md for Windows/XAMPP setup.

## Operational guidance

- Never commit credentials, private download archives, .ex5, .mq5 or .mqh files.
- Use HTTPS on staging and production.
- Do not mark an order complete without server-side blockchain verification.
- Final indicator/EA specifications and release archives must be validated before launch.

## License

Theme and companion plugin source are GPL-2.0-or-later. Third-party plugins retain their own licenses.

# CFOREX — MT5 Trading Tools

A purpose-built WordPress storefront for a single MetaTrader 5 trading-tools bundle.

The repository is intentionally organized as a single deployable WordPress codebase:
- `wp-content/themes/cforex` — custom responsive, bilingual-direction (RTL/LTR) block theme.
- `wp-content/plugins/cforex-core` — CFOREX administration, store integration and USDT payment gateway.
- `docs` — setup, architecture and deployment notes.

The storefront is designed for Persian, English and German content, Easy Digital Downloads for digital delivery, Polylang for multilingual content, and USDT payments through NOWPayments on Ethereum, BNB Smart Chain and Tron.

> The payment gateway remains disabled until its credentials, HTTPS callback endpoint, EDD product and merchant account are configured and tested. Never commit API keys, IPN secrets, customer data or product binaries to this repository.

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) and [docs/SETUP.md](docs/SETUP.md) for the implementation plan and local installation.

# Setup guide

## Requirements

- WordPress 6.8 or newer (WordPress 7.2 is the current stable release).
- PHP 8.0 or newer (PHP 8.2/8.3 recommended).
- MySQL 8.0+ or a supported MariaDB release, HTTPS on staging/production.
- Easy Digital Downloads (current stable release) and Polylang from their official WordPress.org sources.

## Local clone (one repository)

```powershell
New-Item -ItemType Directory -Force C:\xampp\dev | Out-Null
cd C:\xampp\dev
git clone https://github.com/armanemp/Cforex-website.git
cd Cforex-website
git branch --show-current
```

The last command should print `main`. The complete codebase is in this one folder; do not use sparse checkout and do not clone the theme and plugin separately.

### Connect to an existing XAMPP WordPress site

Run in PowerShell after cloning. Update the paths only if your XAMPP site is installed elsewhere. If either target directory already exists, first inspect it and move it aside; do not delete existing WordPress files blindly.

```powershell
$repo = 'C:\xampp\dev\Cforex-website'
$wp = 'C:\xampp\htdocs\cforex\wp-content'

New-Item -ItemType Junction -Path (Join-Path $wp 'themes\cforex') -Target (Join-Path $repo 'wp-content\themes\cforex')
New-Item -ItemType Junction -Path (Join-Path $wp 'plugins\cforex-core') -Target (Join-Path $repo 'wp-content\plugins\cforex-core')
New-Item -ItemType Junction -Path (Join-Path $wp 'plugins\direct-usdt-gateway') -Target (Join-Path $repo 'wp-content\plugins\direct-usdt-gateway')
```

Activate **CFOREX** under Appearance → Themes and **CFOREX Core** plus **Direct USDT Gateway for Easy Digital Downloads** under Plugins. The third Junction above is required: without it, the gateway source exists in the repository but does not appear in the active WordPress installation's plugin list. Install EDD and Polylang separately from Plugins → Add New. Do not install WooCommerce or a page builder.

## Initial WordPress configuration

CFOREX Core manages the 11 marketing, product, support and legal page types. The repository includes localized starter copy for all 21 recommended languages (`fa`, `en`, `de` plus 18 additional locales). English is the canonical structure; no configured language is removed when pages are rebuilt. After configuring Polylang, use **CFOREX → محتوا → بررسی و ایجاد صفحات ترجمه‌شده** for safe initial creation. To rebuild the managed translations from the English baseline, use **حذف و بازسازی تمام صفحات ترجمه‌شده**. The operation validates the complete active language set and all page copy before changing anything, stores a database backup, and only then rebuilds CFOREX-managed non-English pages. It never removes a language from Polylang or touches manually created pages.

1. Set the WordPress site title and timezone; enable pretty permalinks (Settings → Permalinks → Post name).
2. Install and activate Easy Digital Downloads.
3. Install and activate Polylang. From **CFOREX → زبان‌ها**, add the recommended 21 languages if they are not already configured. Keep the English language slug as `en`; the site's default language may be any supported locale. Polylang remains the source of truth for language configuration, URLs, direction and translation relationships.
4. Confirm the English source pages first. Open **CFOREX → محتوا** and run **حذف و بازسازی تمام صفحات ترجمه‌شده** only after reviewing the preflight summary. CFOREX creates and links the EDD Cart, Checkout, Confirmation, Receipt, Customer Account and Payment Failed pages across active Polylang languages. The account page provides login and registration forms to guests, and order history with secure receipt/download links plus sign-out to signed-in customers. The Profile Editor is not used.
5. The sales model is one CFOREX Atlas product with one ordinary fixed price and one final customer ZIP. The product is not created automatically during plugin activation. When you are ready to prepare it locally, use **CFOREX → فروش و پرداخت → ایجاد پیش‌نویس محصول در EDD**. This creates only an unpublished draft with a zero placeholder price and no customer file; it does not enable checkout or publish the product.
6. Only after the four MT5 tools and final archive are ready, edit the product in **CFOREX → فروش و پرداخت → محصول**. Set one positive whole-dollar standard price and keep **Variable Pricing disabled**. Upload exactly one final ZIP through the **private ZIP upload** field in the CFOREX product editor. The file is moved outside the web document root and saved as the EDD Download file with **Price Assignment = All**. Do not use the WordPress Media Library or paste a public URL for the production ZIP. Do not create monthly, annual or lifetime price options, separate product builds or additional plan files. Existing products whose ZIP was previously stored in Media Library must upload the final ZIP once through this private field; the old public media copy is not automatically deleted in case it is reused elsewhere.
7. The translated CFOREX product pages all use the same English page structure and show the full product explanation followed by one purchase panel. The purchase button adds the product to a dedicated EDD Cart page before checkout. The cart shows the one product, includes an explicit remove action and proceeds to the separate Checkout page. A server-side EDD filter prevents another copy of CFOREX Atlas and blocks unrelated downloads, including AJAX add-to-cart attempts. Guests see only the **Sign in** and **Create account** actions on Checkout; they cannot submit a payment before authenticating. The registration page collects the account details and country. After sign-in, Checkout shows the three USDT network choices only—there is no visible email or country field; EDD uses the authenticated account email. Selecting a network and placing the order creates a pending EDD order and a per-order receiving address. The invoice then shows the exact amount, network, locally generated QR code, wallet address with a copy control, and a transaction-hash form. The customer sends the exact token and amount on the selected network and submits the transaction hash. The gateway verifies the token contract, destination, amount and network confirmations server-side; only a verified transfer completes the EDD order. EDD then releases the signed download to the authenticated customer account. The customer account page supports sign-in and registration, then shows order history, receipts, download links and sign-out. The amount is read from the single EDD product; there is no separate shop page or plan selector.
8. Configure the EDD store currency in Downloads → Settings. Do not enable live payments on a local XAMPP or localhost site.
9. Open **Settings → Direct USDT Gateway**. Configure TRON/TRC20, Ethereum/ERC20 and BNB Smart Chain/BEP20. Add HTTPS RPC/API endpoints, public receiving addresses and required confirmation counts. Never enter private keys or seed phrases. BEP20 currently uses Binance-Peg BSC-USD, not a native Tether-issued token.
10. Activate `dusdt_tron`, `dusdt_ethereum` and `dusdt_bsc` under **Downloads → Settings → Payments**. Keep the store in test mode and do not enable live payments on localhost. A working WP-Cron or cPanel/system cron is required for bounded transaction rechecks.
11. Do not open sales on public hosting yet. First prepare private HTTPS staging, complete legal and product reviews, and run a low-value end-to-end test per network. The customer submits a transaction hash; the gateway verifies the transfer server-side and does not continuously scan all receiving addresses. Keep sales disabled until all three network tests, order completion and protected ZIP delivery are confirmed.



## Daily Git workflow

The only development repository is `C:\xampp\dev\Cforex-website`:

```powershell
cd C:\xampp\dev\Cforex-website
git pull --ff-only origin main
```

When all three components use Junctions, one pull updates the theme, CFOREX Core and Direct USDT Gateway directly. If Direct USDT Gateway was previously installed with the CFOREX copy/install button, use the new **همگام‌سازی نسخهٔ جدید درگاه** button in CFOREX → Setup after pulling; it updates plugin files without touching settings or payment tables. Do not run Git commands inside the WordPress junction directories.


## Editing the complete site

CFOREX is a native WordPress block theme. Page bodies are ordinary Gutenberg blocks and are edited under **Pages → All Pages**. The global header, footer, templates, theme styles, colours, font families and spacing are edited under **Appearance → Editor**. CFOREX block patterns are available in the block inserter under the **CFOREX Sections** category. No page builder is required.

The custom **CFOREX Core** plugin is part of this repository and should be activated under Plugins. It assigns the EDD Cart, Checkout, Confirmation, Receipt, Customer Account and Payment Failed pages and creates their Polylang translations. The customer account provides login and registration forms to guests, and order history with secure receipt/download links plus sign-out to signed-in customers.

Install and activate the external plugins needed for the planned store: **Easy Digital Downloads** and **Polylang**. Direct USDT Gateway is included in this repository and must be visible in the active WordPress plugin list through its Junction; do not install a separate payment processor addon. Keep the WordPress user profile language set to Persian; Polylang controls the public website language separately.

Legal, refund, contact and seller-identification pages are generated as drafts until actual business details and jurisdiction-specific legal text have been completed. Do not publish placeholder legal information. Have the privacy policy, consumer withdrawal/digital-content consent and terms reviewed for the seller's actual jurisdiction before opening sales.


## CFOREX Atlas product and permanent access

The live sales model is deliberately simple:

- One EDD Download represents the complete CFOREX Atlas suite.
- The Download has one positive standard price in USD. EDD Variable Pricing stays disabled. The CFOREX product editor is prefilled with a suggested standard price of **$139**, which remains editable and is stored in the EDD product record.
- Exactly one final ZIP is attached with **Price Assignment = All**. The ZIP contains the three indicators, the Position Manager M1 EA and the installation guide.
- Manage the product title, slug, short and full description, fixed price, ZIP, customer-facing file name, SKU, download instructions and draft/published state from **CFOREX → Payments and Product**. The standard EDD editor is no longer required for routine product changes.
- A customer makes one payment and receives permanent access to the purchased release. There are no subscriptions, recurring renewals, time-limited purchase options or 30/365-day expiry timers.
- The purchase of a release does not by itself promise free access to every future major version. The update policy must be stated in the final terms before sales begin.
- The current launch model does not use a licence key, online activation service or device-count lock. Do not advertise DRM or anti-copy protection; none is implemented in this website repository.

The product editor does not activate payments when it saves. Keep the product as a draft until the final ZIP, terms, support information and the release have passed review. EDD's store currency must be USD; the CFOREX gateway blocks checkout when a different currency is configured.

The public repository intentionally contains no private `.mq5`, `.mqh`, compiled `.ex5` files or customer ZIP archive. The MT5 source and build pipeline are maintained separately. Before creating the one final ZIP, audit all four release builds to ensure that no obsolete monthly/yearly timer or plan-specific activation logic remains. Compile and test each of the four tools once for the single release, verify installation on a clean MetaTrader 5 terminal, and confirm the archive contains no development files or unrelated assets. This website repository can validate the EDD price/file configuration; it cannot certify binaries that are not included here.

### YouTube and brand assets
The CFOREX wordmark and compact icon are supplied as editable SVG assets in the active theme. The header, footer and fallback favicon use the same brand system. Set the actual channel URL under **CFOREX → اطلاعات کسب‌وکار → YouTube**; until then the YouTube icon opens a CFOREX Atlas search on YouTube.


## Homepage hero visual

Open **CFOREX → نمای هرو** to choose either the animated illustrative chart or the product screenshot for the homepage. The screenshot can be replaced at any time from the WordPress Media Library; selecting the chart does not remove the saved image. The recommended initial mode is the product screenshot, because it shows the trading interface rather than a synthetic illustration.

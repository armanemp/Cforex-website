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
```

Activate **CFOREX** under Appearance → Themes and **CFOREX Core** under Plugins. Install EDD and Polylang separately from Plugins → Add New (or their official plugin pages). Do not install WooCommerce or a page builder for this project.

## Initial WordPress configuration

CFOREX Core manages the 11 marketing, product, support and legal page types. The repository includes localized starter copy for the 21 recommended languages (`fa`, `en`, `de` plus 18 additional locales). After configuring Polylang, use **CFOREX → محتوا → بررسی و ایجاد صفحات ترجمه‌شده** for safe initial creation. To replace the existing managed translations with a clean set, use **حذف و بازسازی تمام صفحات ترجمه‌شده**. That operation preserves all 11 English source pages, validates copy and slug conflicts first, backs up the old managed translations in the database, deletes only CFOREX-managed non-English pages, creates fresh localized pages and links each translation group through the Polylang API. It does not remove languages from Polylang or touch manually created pages. EDD creates its own checkout, confirmation, receipt and order-history pages when activated; configure them in EDD rather than creating duplicate pages.

1. Set WordPress site title and timezone; enable pretty permalinks (Settings → Permalinks → Post name).
2. Install and activate Easy Digital Downloads.
3. Install and activate Polylang. From **CFOREX → زبان‌ها**, add the recommended 21 languages if they are not already configured. Keep the English language slug as `en`; the site's default language may be any of the supported locales. Polylang remains the source of truth for language configuration, URLs, direction and translation relationships.
4. After confirming that the English source pages are correct, open **CFOREX → محتوا** and run **حذف و بازسازی تمام صفحات ترجمه‌شده**. This creates a fresh translation set for every configured supported language. The previous managed translations are backed up in the WordPress database before removal. EDD creates its own checkout, confirmation, receipt and order-history pages when activated; configure the EDD checkout page under Downloads → Settings → General (or the EDD setup wizard).
In **CFOREX → فروش و پرداخت**, use **ایجاد محصول و سه پلن در EDD** to create the single CFOREX Atlas Download and its three named price placeholders, or connect an existing published Download. If you create it manually, enable **Variable Pricing** and use exactly this order: `1 month`, `1 year`, `Lifetime` (Persian: `۱ ماهه`, `۱ ساله`, `نامحدود`; German: `1 Monat`, `1 Jahr`, `Unbegrenzt`). Enter your chosen real amounts in EDD; the suggested prices shown in the CFOREX panel are guidance only and are not written into the store automatically.
In the Download Files panel, assign the matching one-month, one-year or lifetime customer ZIP to its own Price Assignment. Do not assign the plan ZIPs to `All`; a shared manual may use `All`. Keep EDD in single-price-option mode. The storefront keeps the purchase buttons inactive until it can verify a separate ZIP assignment for each price option.
Confirm the Download ID in CFOREX → فروش و پرداخت. The single CFOREX product page contains all three plan choices, and each plan button takes the selected EDD price option directly to the configured checkout page. There is no separate duplicate shop page.
8. The EDD store currency is used as the invoice pricing currency; configure it in Downloads → Settings. Do not enable payments on the local XAMPP site.
9. Configure NOWPayments to accept only USDT TRC20, USDT ERC20 and USDT BSC. Add the corresponding receiving wallets to your NOWPayments account. Copy the API key and IPN secret to the CFOREX settings page.
10. Deploy to a public HTTPS staging domain. Set the IPN callback in NOWPayments to the URL displayed in the CFOREX panel: `https://YOUR-DOMAIN/wp-json/cforex/v1/nowpayments/ipn`. Ensure EDD test mode is off, then enable the CFOREX payment switch. The three custom methods are intentionally hidden on localhost and while EDD test mode is active.
11. Once the prerequisites are ready and CFOREX has registered its gateways, open Downloads → Settings → Payments and enable only the three CFOREX USDT methods (TRC20, ERC20 and BSC). Leave every other payment method disabled.
12. Configure a real system cron to invoke `wp-cron.php` regularly (for example every minute), rather than relying only on visitor traffic. The signed IPN is acknowledged quickly and the canonical provider check runs as a queued WordPress event.
13. Run a low-value end-to-end payment on each network, confirm the verified IPN updates the EDD order, and confirm downloads are available only after `finished` status. Keep the gateway disabled until all three tests pass.

## Daily Git workflow

The only development repository is `C:\xampp\dev\Cforex-website`:

```powershell
cd C:\xampp\dev\Cforex-website
git pull --ff-only
```

Theme and plugin junctions point to this repository, so a single pull updates both. Do not run Git commands inside the WordPress junction directories.


## Editing the complete site

CFOREX is a native WordPress block theme. Page bodies are ordinary Gutenberg blocks and are edited under **Pages → All Pages**. The global header, footer, templates, theme styles, colours, font families and spacing are edited under **Appearance → Editor**. CFOREX block patterns are available in the block inserter under the **CFOREX Sections** category. No page builder is required.

The custom **CFOREX Core** plugin is part of this repository and should be activated under Plugins. The EDD plugin separately creates its own checkout, confirmation, receipt and order-history pages when activated; configure these in **Downloads → Settings → General → Pages** instead of duplicating them.

Install and activate only the external plugins needed for the planned store: **Easy Digital Downloads** and **Polylang**. Do not install WooCommerce, a page builder or a separate NOWPayments addon. Keep the WordPress user profile language set to Persian; Polylang controls the public website language separately.

Legal, refund, contact and seller-identification pages are generated as drafts until actual business details and jurisdiction-specific legal text have been completed. Do not publish placeholder legal information. Have the privacy policy, consumer withdrawal/digital-content consent and terms reviewed for the seller's actual jurisdiction before opening sales.


## CFOREX Atlas product and access plans

The storefront can show only price options that actually exist on the configured EDD Download. Before opening sales, verify the three EDD price labels and amounts, and attach one plan-specific customer ZIP to each price option. The monthly and annual offline builds use 30 and 365 days from first activation; lifetime has no local expiry. The offline activation model is a convenience/soft check and cannot securely detect a same-tier renewal without an online verification step or a seller-issued unique activation. Do not describe it as tamper-proof licensing.

The public repository intentionally contains no private `.mq5`, `.mqh` or compiled `.ex5` product files. Keep seller source and customer output archives in controlled private storage.

### Independent MT5 applications and expiry scope

All four MT5 programs are standalone files. They do not use each other’s custom headers, indicator buffers, handles or object names to calculate or execute. Market Signals, Smart Zones and Position Manager each store a separate local activation record with isolated filenames and keys. Their 30-day or 365-day timers start independently on the first launch of the corresponding program. Candle Timer is perpetual in every plan. The lifetime build has no expiry timer in either protected program. Expiry stops future software processing for that program; it must not close open positions or remove broker-side SL/TP orders already registered at the trading server.

The seller build script compiles four EX5 files for each of the three plans using MetaEditor. The three customer ZIPs are generated separately; source `.mq5` files and the Candle Timer WAV resource are not included in customer archives. Run all 12 compiler outputs and demo-account checks before release.


### YouTube and brand assets
The CFOREX wordmark and compact icon are supplied as editable SVG assets in the active theme. The header, footer and fallback favicon use the same brand system. Set the actual channel URL under **CFOREX → اطلاعات کسب‌وکار → YouTube**; until then the YouTube icon opens a CFOREX Atlas search on YouTube.


## Homepage hero visual

Open **CFOREX → نمای هرو** to choose either the animated illustrative chart or the product screenshot for the homepage. The screenshot can be replaced at any time from the WordPress Media Library; selecting the chart does not remove the saved image. The recommended initial mode is the product screenshot, because it shows the trading interface rather than a synthetic illustration.

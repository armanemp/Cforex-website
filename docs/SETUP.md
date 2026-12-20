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

CFOREX Core manages the 11 marketing, product, support and legal page types. The repository includes localized starter copy for all 21 recommended languages (`fa`, `en`, `de` plus 18 additional locales). English is the canonical structure; no configured language is removed when pages are rebuilt. After configuring Polylang, use **CFOREX → محتوا → بررسی و ایجاد صفحات ترجمه‌شده** for safe initial creation. To rebuild the managed translations from the English baseline, use **حذف و بازسازی تمام صفحات ترجمه‌شده**. The operation validates the complete active language set and all page copy before changing anything, stores a database backup, and only then rebuilds CFOREX-managed non-English pages. It never removes a language from Polylang or touches manually created pages.

1. Set the WordPress site title and timezone; enable pretty permalinks (Settings → Permalinks → Post name).
2. Install and activate Easy Digital Downloads.
3. Install and activate Polylang. From **CFOREX → زبان‌ها**, add the recommended 21 languages if they are not already configured. Keep the English language slug as `en`; the site's default language may be any supported locale. Polylang remains the source of truth for language configuration, URLs, direction and translation relationships.
4. Confirm the English source pages first. Open **CFOREX → محتوا** and run **حذف و بازسازی تمام صفحات ترجمه‌شده** only after reviewing the preflight summary. CFOREX ensures separate EDD Checkout, Confirmation, Receipt and Customer Account pages. The account page contains both Profile Editor and Order History blocks; existing manually edited pages are preserved.
5. The sales model is one CFOREX Atlas product with one ordinary fixed price and one final customer ZIP. The product is not created automatically during plugin activation. When you are ready to prepare it locally, use **CFOREX → فروش و پرداخت → ایجاد پیش‌نویس محصول در EDD**. This creates only an unpublished draft with a zero placeholder price and no customer file; it does not enable checkout or publish the product.
6. Only after the four MT5 tools and the final archive are ready, edit the EDD draft. Set one positive amount in the standard product price field, keep **Variable Pricing disabled**, and attach exactly one final ZIP file in **Download Files** with **Price Assignment = All**. Do not create monthly, annual or lifetime price options, separate product builds or additional plan files. The CFOREX checkout guard accepts only a positive fixed price and exactly one unrestricted file.
7. The translated CFOREX product pages all use the same English page structure and show the full product explanation followed by one purchase panel. The amount is read from the single EDD product; the button remains unavailable until the product, file and payment prerequisites are all valid. There is no separate shop page or plan selector.
8. Configure the EDD store currency in Downloads → Settings. Do not enable live payments on a local XAMPP or localhost site.
9. Prepare the NOWPayments account for USDT TRC20, USDT ERC20 and USDT BSC. Add the corresponding receiving wallets. Keep production API credentials and IPN secrets out of Git and do not enable live payments during local development.
10. Do not deploy the site to public hosting yet. First finish the local product build, translations, legal copy, security review and end-to-end checkout checks. Only after those gates pass should a private HTTPS staging environment be prepared. Register its IPN callback using the URL displayed in the CFOREX dashboard: `https://YOUR-DOMAIN/wp-json/cforex/v1/nowpayments/ipn`.
11. On staging, ensure EDD test mode is configured intentionally, then enable only the three CFOREX USDT methods (TRC20, ERC20 and BSC). Configure a reliable system cron for WordPress scheduled events and run one low-value end-to-end test per network. Keep the gateway disabled until IPN verification, order completion and protected file delivery all pass. Production launch is a separate, explicit decision after staging sign-off.

## Local USDT gateway and complete checkout test

Open **CFOREX → فروش و پرداخت → درگاه محلی آزمایشی USDT**. This is a separate local-only gateway with its own enable switch and three independently selectable rails: **USDT / TRC20 (TRON)**, **USDT / ERC20 (Ethereum)** and **USDT / BEP20 (BNB Smart Chain)**. These controls do not reuse, reveal or modify the live NOWPayments API Key, IPN Secret or live-payment enablement. The simulator is available only on Local/Development/Staging or when EDD's saved Test Mode setting is enabled, and only to the logged-in administrator who starts the test.

1. Enable the local simulator and leave all three networks selected. Save the settings.
2. While signed in as the site administrator, open the public CFOREX Atlas product page. Inside the existing price/purchase panel, a clearly marked **LOCAL TEST MODE** section now displays the enabled USDT networks and a **شروع تست پرداخت** button. This entry is visible only to the administrator on a safe local/development/staging site; ordinary visitors never see the local simulator. The same test can also be started from the CFOREX payments control panel.
3. Click the product-page test button. CFOREX creates a private disposable EDD Download with a sample ZIP containing a README only, then opens the normal EDD Checkout page.
4. Select each USDT network in turn and submit Checkout. Each selection is a separate EDD gateway option. EDD creates an order in **Pending** status and the site opens a private local invoice showing the order ID, invoice reference, amount, chosen network and pending status.
4. Return to **CFOREX → فروش و پرداخت**. The pending invoice appears in the local gateway panel. Click **تأیید پرداخت آزمایشی** for that order. This protected administrator action acts as the local provider callback and asks EDD to complete the test order. No customer-facing button can mark an order paid.
5. Refresh the invoice page. It should now show the test-paid state and links to the EDD Receipt and Customer Account. Open the receipt, then the customer order history and download the sample ZIP. Confirm that EDD grants the protected download only after the order is completed.
6. Repeat for TRC20, ERC20 and BEP20, then use **پاک‌سازی سفارش‌ها و فایل‌های آزمایشی**. Cleanup reverses and removes only the marked preview orders, temporary product and sample archive for the current administrator.

This exercises the actual WordPress/EDD checkout, pending-order, status-transition, receipt, customer-history and protected-download code paths, but it does **not** make a real crypto payment, create a blockchain transaction, request a live NOWPayments invoice, calculate a market USDT quote or provide a receiving address. Never send real USDT to a local test invoice. The local simulator's "confirmed" state is explicitly a test state and is not evidence of on-chain settlement. The real NOWPayments gateway remains a separate integration and must stay disabled until a private HTTPS staging test verifies the live provider IPN and all three networks.

## Daily Git workflow

The only development repository is `C:\xampp\dev\Cforex-website`:

```powershell
cd C:\xampp\dev\Cforex-website
git pull --ff-only origin main
```

Theme and plugin junctions point to this repository, so a single pull updates both. Do not run Git commands inside the WordPress junction directories.


## Editing the complete site

CFOREX is a native WordPress block theme. Page bodies are ordinary Gutenberg blocks and are edited under **Pages → All Pages**. The global header, footer, templates, theme styles, colours, font families and spacing are edited under **Appearance → Editor**. CFOREX block patterns are available in the block inserter under the **CFOREX Sections** category. No page builder is required.

The custom **CFOREX Core** plugin is part of this repository and should be activated under Plugins. The EDD plugin separately creates its own checkout, confirmation, receipt and order-history pages when activated; configure these in **Downloads → Settings → General → Pages** instead of duplicating them.

Install and activate only the external plugins needed for the planned store: **Easy Digital Downloads** and **Polylang**. Do not install WooCommerce, a page builder or a separate NOWPayments addon. Keep the WordPress user profile language set to Persian; Polylang controls the public website language separately.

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

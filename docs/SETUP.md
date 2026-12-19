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

The CFOREX Core activation creates an editable starter set of site pages. After configuring Polylang languages, run **CFOREX → صفحه‌های سایت → ایجاد یا تکمیل صفحه‌های ترجمه‌شده** again. Existing page content is not overwritten. EDD creates its own checkout, confirmation, receipt and order-history pages when activated; configure them in EDD rather than creating duplicate pages.

1. Set WordPress site title and timezone; enable pretty permalinks (Settings → Permalinks → Post name).
2. Install and activate Easy Digital Downloads.
3. Install and activate Polylang. Add `fa`, `en`, and `de`. Set Persian as the default only if Persian is intended to be the primary storefront language; otherwise choose the desired public default. Use language codes in URLs.
4. Create translated versions of the home, privacy, terms, support and checkout pages. Assign the EDD checkout page under Downloads → Settings → General (or the EDD setup wizard).
5. Create one **published** EDD Download for the future complete MT5 bundle. Set the store currency to USD initially, add a temporary description, and do not upload the final package until it is ready. Translate the Download in Polylang.
6. Open CFOREX → مرکز مدیریت and enter the EDD Download ID. The EDD store currency is used as the invoice pricing currency; configure it in Downloads → Settings. Do not enable payments on the local XAMPP site.
7. Configure NOWPayments to accept only USDT TRC20, USDT ERC20 and USDT BSC. Add the corresponding receiving wallets to your NOWPayments account. Copy the API key and IPN secret to the CFOREX settings page.
8. Deploy to a public HTTPS staging domain. Set the IPN callback in NOWPayments to the URL displayed in the CFOREX panel: `https://YOUR-DOMAIN/wp-json/cforex/v1/nowpayments/ipn`. Ensure EDD test mode is off, then enable the CFOREX payment switch. The three custom methods are intentionally hidden on localhost and while EDD test mode is active.
9. Once the prerequisites are ready and CFOREX has registered its gateways, open Downloads → Settings → Payments and enable only the three CFOREX USDT methods (TRC20, ERC20 and BSC). Leave every other payment method disabled.
10. Configure a real system cron to invoke `wp-cron.php` regularly (for example every minute), rather than relying only on visitor traffic. The signed IPN is acknowledged quickly and the canonical provider check runs as a queued WordPress event.
11. Run a low-value end-to-end payment on each network, confirm the verified IPN updates the EDD order, and confirm downloads are available only after `finished` status. Keep the gateway disabled until all three tests pass.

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

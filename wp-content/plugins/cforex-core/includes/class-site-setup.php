<?php
/**
 * Creates an editable, multilingual starter site using native WordPress blocks.
 *
 * User-created pages are never overwritten. CFOREX-managed pages receive a
 * one-time English-layout sync, with their previous body/template backed up.
 * Legal pages remain drafts until business and jurisdiction details are verified.
 *
 * @package CFOREX_Core
 */
defined( 'ABSPATH' ) || exit;

class CFOREX_Site_Setup {
	const OPTION_PAGES = 'cforex_core_page_map';
	const OPTION_SETUP_VERSION = 'cforex_core_site_setup_version';
	const OPTION_MIGRATION_REGISTRY = 'cforex_core_migration_registry';

	/** Request-local cache shared by all one-time migrations. */
	private static $migration_registry = null;

	/** Read legacy migration flags once, then use one autoloaded registry on later requests. */
	private static function migration_is_current( $registry_key, $legacy_option, $version ) {
		if ( null === self::$migration_registry ) {
			$registry = get_option( self::OPTION_MIGRATION_REGISTRY, array() );
			self::$migration_registry = is_array( $registry ) ? $registry : array();
		}

		if ( ! array_key_exists( $registry_key, self::$migration_registry ) ) {
			$legacy_value = get_option( $legacy_option, '' );
			self::$migration_registry[ $registry_key ] = is_scalar( $legacy_value ) ? (string) $legacy_value : '';
			update_option( self::OPTION_MIGRATION_REGISTRY, self::$migration_registry, true );
		}

		return isset( self::$migration_registry[ $registry_key ] )
			&& (string) self::$migration_registry[ $registry_key ] === (string) $version;
	}

	/** Keep the legacy flag while updating the shared autoloaded migration registry. */
	private static function mark_migration_current( $registry_key, $legacy_option, $version ) {
		update_option( $legacy_option, $version, false );

		if ( null === self::$migration_registry ) {
			$registry = get_option( self::OPTION_MIGRATION_REGISTRY, array() );
			self::$migration_registry = is_array( $registry ) ? $registry : array();
		}

		self::$migration_registry[ $registry_key ] = (string) $version;
		update_option( self::OPTION_MIGRATION_REGISTRY, self::$migration_registry, true );
	}

	/** Return the full site map: every body is made from regular Gutenberg blocks. */
	private static function definitions() {
		$definitions = array(
			'home' => array(
				'status' => 'publish',
				'slugs' => array( 'fa' => 'home', 'en' => 'home-en', 'de' => 'startseite' ),
				'fa' => array( 'title' => 'خانه', 'eyebrow' => 'CFOREX · مجموعه ابزارهای MT5', 'headline' => 'هوشمندتر معامله کنید؛ بازار را دقیق‌تر بخوانید.', 'intro' => 'با ابزار درست، تحلیل بازار ساده‌تر و شفاف‌تر می‌شود؛ اما تصمیم هوشمندانه به دانش عرضه و تقاضا، تأیید رفتار قیمت و مدیریت ریسک نیاز دارد.', 'sections' => array( array( 'title' => 'ابزار مناسب، در کنار دانش بازار', 'text' => 'CFOREX Atlas ابزارهای تحلیل تکنیکال و مدیریت پوزیشن را برای MetaTrader 5 در یک بسته گرد هم می‌آورد؛ برای بررسی ساختار بازار، رفتار قیمت و شرایط نمودار.' ), array( 'title' => 'سه اندیکاتور تخصصی', 'text' => 'Market Signals برای سوینگ‌های اصلی، سیگنال‌های برگشت و راهنماهای چندتایم‌فریمی؛ Smart Zones برای FVG، Order Block و Breaker Block؛ و Candle Timer برای شمارش معکوس کندل و هشدار صوتی.' ), array( 'title' => 'اکسپرت مدیریت پوزیشن M1', 'text' => 'اکسپرت Position Manager M1 برای مدیریت پوزیشن‌های موجود و تنظیم راهنماهای حد ضرر و حد سود؛ این اکسپرت به‌صورت خودکار معامله جدید باز نمی‌کند.' ), array( 'title' => 'خرید و تحویل دیجیتال', 'text' => 'فرایند خرید یکپارچه و دسترسی به فایل‌های بسته پس از تأیید موفق پرداخت.' ) ), 'cta' => 'مشاهده بسته کامل', 'risk' => 'معامله‌گری در بازارهای مالی با ریسک قابل‌توجه همراه است. ابزارهای CFOREX سود یا نتیجه معاملاتی را تضمین نمی‌کنند و جایگزین تصمیم‌گیری مستقل و مدیریت ریسک نیستند.' ),
				'en' => array( 'title' => 'Home', 'eyebrow' => 'CFOREX · MT5 TOOLKIT', 'headline' => 'Trade smarter. Read the market with clarity.', 'intro' => 'The right tools make market analysis easier to navigate and clearer; better decisions still require supply-and-demand knowledge, price confirmation and risk management.', 'sections' => array( array( 'title' => 'The right tools, backed by market knowledge', 'text' => 'CFOREX Atlas brings technical-analysis indicators and position management together for MetaTrader 5, supporting a clearer review of market structure, price behaviour and chart conditions.' ), array( 'title' => 'Three specialist indicators', 'text' => 'Market Signals for swing structure, reversal triggers and multi-timeframe trade guides; Smart Zones for FVG, Order Blocks and Breaker Blocks; and Candle Timer for candle-close countdown with an audio alert.' ), array( 'title' => 'M1 Position Manager EA', 'text' => 'The Position Manager M1 helps manage existing positions and their stop-loss/take-profit levels. It does not autonomously open new trades.' ), array( 'title' => 'Secure digital delivery', 'text' => 'A unified purchase experience with access to the bundle files after successful payment verification.' ) ), 'cta' => 'Explore the complete bundle', 'risk' => 'Trading financial markets involves substantial risk. CFOREX tools do not guarantee profits or trading outcomes and do not replace independent judgment or risk management.' ),
				'de' => array( 'title' => 'Startseite', 'eyebrow' => 'CFOREX · MT5-TOOLKIT', 'headline' => 'Smarter handeln. Märkte klarer lesen.', 'intro' => 'Die richtigen Werkzeuge machen Marktanalysen einfacher und klarer; fundierte Entscheidungen erfordern weiterhin Wissen über Angebot und Nachfrage, bestätigte Preisreaktionen und Risikomanagement.', 'sections' => array( array( 'title' => 'Die richtigen Werkzeuge mit fundiertem Marktwissen', 'text' => 'CFOREX Atlas vereint technische Indikatoren und Positionsmanagement für MetaTrader 5 und unterstützt eine klarere Einschätzung von Marktstruktur, Preisverhalten und Chartsituationen.' ), array( 'title' => 'Drei spezialisierte Indikatoren', 'text' => 'Market Signals für Swing-Struktur, Umkehrsignale und Multi-Timeframe-Handelsguides; Smart Zones für FVG, Order Blocks und Breaker Blocks; sowie Candle Timer mit Kerzen-Countdown und Audioalarm.' ), array( 'title' => 'M1-Positionsmanagement-EA', 'text' => 'Der Position Manager M1 unterstützt die Verwaltung bestehender Positionen sowie ihrer Stop-Loss- und Take-Profit-Level. Er eröffnet keine neuen Trades autonom.' ), array( 'title' => 'Sichere digitale Bereitstellung', 'text' => 'Ein einheitlicher Kaufprozess und Zugriff auf die Bundle-Dateien nach erfolgreicher Zahlungsprüfung.' ) ), 'cta' => 'Komplettes Bundle entdecken', 'risk' => 'Der Handel an Finanzmärkten ist mit erheblichen Risiken verbunden. CFOREX-Tools garantieren weder Gewinne noch Handelsergebnisse und ersetzen keine unabhängige Entscheidung oder Risikosteuerung.' ),
			),
			'product' => array(
				'status' => 'publish',
				'slugs' => array( 'fa' => 'product', 'en' => 'product-en', 'de' => 'produkt' ),
				'fa' => array(
					'title' => 'CFOREX Atlas برای MetaTrader 5',
					'eyebrow' => 'معرفی کامل محصول',
					'headline' => 'چهار ابزار مستقل؛ یک مجموعه کامل برای MetaTrader 5.',
					'intro' => 'CFOREX Atlas مجموعه‌ای از سه اندیکاتور تخصصی و یک اکسپرت مدیریت پوزیشن است. هر ابزار مستقل نصب و اجرا می‌شود و برای محاسبات یا عملکرد به ابزار دیگری وابسته نیست.',
					'sections' => array(
						array( 'title' => 'Market Signals — ساختار بازار و سیگنال‌های برگشت', 'text' => 'ساختار سوینگ‌های اصلی، موقعیت‌های احتمالی برگشت قیمت و راهنماهای چندتایم‌فریمی SL/TP را روی نمودار نمایش می‌دهد تا بررسی شرایط بازار منظم‌تر انجام شود.' ),
						array( 'title' => 'Smart Zones و Candle Timer — نواحی قیمت و زمان کندل', 'text' => 'Smart Zones محدوده‌های FVG، Order Block و Breaker Block را برای بررسی نواحی مهم عرضه و تقاضا مشخص می‌کند. Candle Timer زمان باقی‌مانده تا بسته‌شدن کندل را نمایش می‌دهد و در صورت فعال‌بودن تنظیمات، هشدار صوتی ارائه می‌کند.' ),
						array( 'title' => 'Position Manager M1 — مدیریت پوزیشن', 'text' => 'برای مدیریت پوزیشن‌های موجود و کنترل سطوح Stop Loss و Take Profit طراحی شده است؛ این اکسپرت به‌صورت خودکار معامله جدیدی باز نمی‌کند.' ),
						array( 'title' => 'سازگاری و استقلال ابزارها', 'text' => 'هر چهار ابزار برای MetaTrader 5 ساخته شده‌اند و به‌صورت جداگانه روی نمودار یا محیط مربوط به خود اجرا می‌شوند. برای نصب و استفاده، راهنمای همراه بسته را دنبال کنید.' ),
						array( 'title' => 'خرید یک‌باره و دسترسی دائمی', 'text' => 'بسته فقط با یک پرداخت خریداری می‌شود. دسترسی به نسخه خریداری‌شده دائمی است و اشتراک، تمدید دوره‌ای یا تایمر انقضا ندارد. به‌روزرسانی‌های آینده و دامنه مجوز تابع شرایطی هستند که هنگام انتشار نهایی محصول به‌روشنی اعلام می‌شوند.' ),
						array( 'title' => 'تحویل فایل و شروع کار', 'text' => 'پس از تأیید پرداخت، یک فایل ZIP شامل هر چهار ابزار و راهنمای نصب در حساب مشتری قرار می‌گیرد. فایل را دریافت و استخراج کنید و مراحل نصب را طبق راهنما انجام دهید.' )
					),
					'cta' => 'قیمت و خرید بسته کامل',
					'risk' => 'ابزارهای CFOREX صرفاً نرم‌افزار تحلیلی و مدیریتی هستند؛ سود، نرخ برد یا نتیجه معاملاتی مشخصی را تضمین نمی‌کنند. پیش از استفاده در حساب واقعی، همه قابلیت‌ها را در حساب آزمایشی بررسی کنید.'
				),
				'en' => array(
					'title' => 'CFOREX Atlas — MT5 Suite',
					'eyebrow' => 'COMPLETE PRODUCT OVERVIEW',
					'headline' => 'Four independent tools. One complete MetaTrader 5 suite.',
					'intro' => 'CFOREX Atlas brings together three specialist indicators and one position-management Expert Advisor. Every tool installs and runs independently; none relies on another CFOREX tool for its calculations or operation.',
					'sections' => array(
						array( 'title' => 'Market Signals — Market structure and reversals', 'text' => 'Highlights major swing structure, potential reversal conditions and multi-timeframe trade guides to make chart review more organised.' ),
						array( 'title' => 'Smart Zones and Candle Timer — Price areas and candle timing', 'text' => 'Smart Zones marks Fair Value Gaps, Order Blocks and Breaker Blocks to help review relevant supply-and-demand areas. Candle Timer displays the remaining time until the current candle closes and can provide an audio alert when enabled.' ),
						array( 'title' => 'Position Manager M1 — Position management', 'text' => 'Helps manage existing positions and their Stop Loss and Take Profit levels. The Expert Advisor does not autonomously open new trades.' ),
						array( 'title' => 'Platform compatibility and independence', 'text' => 'All four tools are built for MetaTrader 5 and run separately in their respective chart or terminal context. Follow the included guide for installation and setup.' ),
						array( 'title' => 'One-time purchase and permanent access', 'text' => 'The complete suite is sold for one payment. Access to the purchased release is permanent, with no subscription, recurring renewal or expiry timer. Future updates and the scope of the licence will be stated clearly in the final product terms.' ),
						array( 'title' => 'Digital delivery and getting started', 'text' => 'After payment is verified, one ZIP file containing all four tools and the installation guide is made available in your customer account. Download and extract it, then follow the guide to install the tools.' )
					),
					'cta' => 'View price and buy the complete bundle',
					'risk' => 'CFOREX tools are analytical and management software only. They do not guarantee profits, a win rate or any trading outcome. Test all features in a demo account before live use.'
				),
				'de' => array(
					'title' => 'CFOREX Atlas — MT5-Toolkit',
					'eyebrow' => 'VOLLSTÄNDIGE PRODUKTÜBERSICHT',
					'headline' => 'Vier unabhängige Tools. Ein komplettes MetaTrader-5-Toolkit.',
					'intro' => 'CFOREX Atlas vereint drei spezialisierte Indikatoren und einen Expert Advisor für das Positionsmanagement. Jedes Tool wird unabhängig installiert und ausgeführt; keines ist für Berechnungen oder Betrieb von einem anderen CFOREX-Tool abhängig.',
					'sections' => array(
						array( 'title' => 'Market Signals — Marktstruktur und Umkehrsignale', 'text' => 'Zeigt wichtige Swing-Strukturen, mögliche Umkehrsituationen und Multi-Timeframe-Handelsguides für eine übersichtlichere Chartanalyse.' ),
						array( 'title' => 'Smart Zones und Candle Timer — Preiszonen und Kerzenzeit', 'text' => 'Smart Zones markiert Fair Value Gaps, Order Blocks und Breaker Blocks, um wichtige Angebots- und Nachfragebereiche im Chart zu prüfen. Candle Timer zeigt die verbleibende Zeit bis zum Kerzenschluss an und kann bei entsprechender Einstellung einen Audioalarm ausgeben.' ),
						array( 'title' => 'Position Manager M1 — Positionsverwaltung', 'text' => 'Unterstützt die Verwaltung bestehender Positionen und ihrer Stop-Loss- und Take-Profit-Level. Der Expert Advisor eröffnet nicht selbstständig neue Trades.' ),
						array( 'title' => 'Plattformkompatibilität und Unabhängigkeit', 'text' => 'Alle vier Tools wurden für MetaTrader 5 entwickelt und laufen getrennt im jeweiligen Chart- oder Terminalkontext. Die Installations- und Einrichtungsanleitung ist enthalten.' ),
						array( 'title' => 'Einmaliger Kauf und dauerhafter Zugriff', 'text' => 'Das komplette Toolkit wird mit einer einmaligen Zahlung erworben. Der Zugriff auf die gekaufte Version ist dauerhaft; es gibt weder Abonnement noch regelmäßige Verlängerung oder Ablauf-Timer. Künftige Updates und der Lizenzumfang werden in den endgültigen Produktbedingungen klar angegeben.' ),
						array( 'title' => 'Digitale Bereitstellung und Einstieg', 'text' => 'Nach bestätigter Zahlung steht eine ZIP-Datei mit allen vier Tools und der Installationsanleitung im Kundenkonto bereit. Laden Sie sie herunter, entpacken Sie sie und folgen Sie der Anleitung.' )
					),
					'cta' => 'Preis ansehen und komplettes Paket kaufen',
					'risk' => 'CFOREX-Tools sind ausschließlich Analyse- und Verwaltungssoftware. Sie garantieren weder Gewinne noch eine Trefferquote oder ein bestimmtes Handelsergebnis. Testen Sie alle Funktionen vor dem Live-Einsatz auf einem Demokonto.'
				),
			),

			'about' => array(
				'status' => 'publish',
				'slugs' => array( 'fa' => 'about', 'en' => 'about-en', 'de' => 'ueber-cforex' ),
				'fa' => array( 'title' => 'درباره CFOREX', 'eyebrow' => 'درباره برند', 'headline' => 'تحلیل هوشمندتر؛ تصمیم‌گیری آگاهانه‌تر', 'intro' => 'CFOREX ابزارهای MetaTrader 5 را برای پشتیبانی از خوانش ساختار بازار، نواحی عرضه و تقاضا و مدیریت سنجیده پوزیشن ارائه می‌کند؛ تصمیم نهایی همچنان به دانش و مدیریت ریسک معامله‌گر وابسته است.', 'sections' => array( array( 'title' => 'رویکرد ما', 'text' => 'ارائه ابزارهای کاربردی، مستندات روشن، اطلاعات دقیق محصول و تجربه خرید و تحویل دیجیتال قابل‌اعتماد، محورهای اصلی تجربه CFOREX هستند.' ), array( 'title' => 'شفافیت در محصول', 'text' => 'قابلیت‌ها، الزامات فنی و شرایط استفاده باید در صفحه محصول و مستندات همراه آن به‌روشنی بیان شوند.' ), array( 'title' => 'مسئولیت معامله‌گر', 'text' => 'تصمیم‌گیری معاملاتی و مدیریت ریسک بر عهده کاربر است. نرم‌افزار به‌تنهایی نمی‌تواند نتیجه معامله را تضمین کند.' ) ), 'cta' => 'مشاهده محصول', 'risk' => 'CFOREX ارائه‌دهنده نرم‌افزار است و خدمات مشاوره سرمایه‌گذاری ارائه نمی‌دهد.' ),
				'en' => array( 'title' => 'About CFOREX', 'eyebrow' => 'ABOUT THE BRAND', 'headline' => 'Tools for smarter market decisions', 'intro' => 'CFOREX develops MetaTrader 5 tools that support market-structure analysis, supply-and-demand context and considered position management. Final decisions still depend on the trader’s knowledge and risk controls.', 'sections' => array( array( 'title' => 'Our approach', 'text' => 'Practical tools, clear documentation, accurate product information and a dependable digital purchase and delivery experience shape the CFOREX product experience.' ), array( 'title' => 'Product transparency', 'text' => 'Features, technical requirements and usage terms should be clearly stated on the product page and in the accompanying documentation.' ), array( 'title' => 'Trader responsibility', 'text' => 'Trading decisions and risk management remain the responsibility of the user. Software alone cannot guarantee a trading outcome.' ) ), 'cta' => 'Explore the product', 'risk' => 'CFOREX provides software, not investment advisory services.' ),
				'de' => array( 'title' => 'Über CFOREX', 'eyebrow' => 'DIE MARKE', 'headline' => 'Werkzeuge für intelligentere Marktentscheidungen', 'intro' => 'CFOREX entwickelt MetaTrader-5-Tools zur Analyse der Marktstruktur, von Angebots- und Nachfragezonen sowie für ein bewusstes Positionsmanagement. Die Entscheidung bleibt von Wissen und Risikosteuerung der Trader abhängig.', 'sections' => array( array( 'title' => 'Unser Ansatz', 'text' => 'Praktische Werkzeuge, klare Dokumentation, genaue Produktinformationen und ein zuverlässiger digitaler Kauf- und Bereitstellungsprozess prägen das CFOREX-Angebot.' ), array( 'title' => 'Transparente Produktinformationen', 'text' => 'Funktionen, technische Anforderungen und Nutzungsbedingungen werden auf der Produktseite und in der zugehörigen Dokumentation klar beschrieben.' ), array( 'title' => 'Verantwortung der Trader', 'text' => 'Handelsentscheidungen und Risikomanagement liegen beim Nutzer. Software allein kann kein Handelsergebnis garantieren.' ) ), 'cta' => 'Produkt entdecken', 'risk' => 'CFOREX stellt Software bereit und bietet keine Anlageberatung.' ),
			),
			'installation' => array(
				'status' => 'publish',
				'slugs' => array( 'fa' => 'installation-guide', 'en' => 'installation-guide-en', 'de' => 'installation' ),
				'fa' => array( 'title' => 'راهنمای نصب و راه‌اندازی', 'eyebrow' => 'راهنمای محصول', 'headline' => 'شروع کار با ابزارهای CFOREX در MetaTrader 5', 'intro' => 'برای نصب صحیح، فایل راهنمای همراه بسته را مطالعه کنید و مراحل زیر را به‌ترتیب انجام دهید.', 'sections' => array( array( 'title' => '۱. دریافت و استخراج فایل‌ها', 'text' => 'پس از خرید، فایل بسته را از حساب کاربری دریافت و در یک پوشه محلی استخراج کنید. فایل راهنما و ساختار پوشه‌ها را پیش از جابه‌جایی بررسی کنید.' ), array( 'title' => '۲. انتقال فایل‌ها به مسیر مناسب', 'text' => 'در MetaTrader 5 از منوی File گزینه Open Data Folder را انتخاب کنید. فایل‌های هر ابزار را طبق راهنمای محصول در پوشه Indicators یا Experts در مسیر MQL5 قرار دهید.' ), array( 'title' => '۳. بارگذاری مجدد ترمینال', 'text' => 'پس از کپی فایل‌ها، ترمینال را مجدداً راه‌اندازی کنید یا در پنجره Navigator روی Refresh بزنید. سپس ابزار موردنظر را روی نمودار اجرا کنید.' ), array( 'title' => '۴. بررسی تنظیمات و هشدارها', 'text' => 'پیش از استفاده، ورودی‌ها، مجوزهای لازم و توضیحات هر ابزار را بررسی کنید. ابتدا عملکرد را در حساب آزمایشی ارزیابی کنید.' ) ), 'cta' => 'مشاهده بسته کامل', 'risk' => 'هرگز فایل‌های ناشناس را اجرا نکنید و پیش از استفاده در حساب واقعی، ابزارها را در محیط آزمایشی بررسی کنید.' ),
				'en' => array( 'title' => 'Installation Guide', 'eyebrow' => 'PRODUCT DOCUMENTATION', 'headline' => 'Getting started with CFOREX on MetaTrader 5', 'intro' => 'For a correct setup, review the documentation included with your bundle and follow the steps below.', 'sections' => array( array( 'title' => '1. Download and extract', 'text' => 'After purchase, download the bundle from your customer account and extract it to a local folder. Review the included instructions and folder structure before copying files.' ), array( 'title' => '2. Place files in the correct folders', 'text' => 'In MetaTrader 5, select File → Open Data Folder. Place each tool in the appropriate Indicators or Experts directory under MQL5, following the product documentation.' ), array( 'title' => '3. Refresh the terminal', 'text' => 'After copying the files, restart the terminal or refresh the Navigator window. Then attach the relevant tool to a chart as described in the documentation.' ), array( 'title' => '4. Review settings and permissions', 'text' => 'Before use, review the input settings, required permissions and tool-specific notes. Evaluate the software in a demo environment first.' ) ), 'cta' => 'Explore the complete bundle', 'risk' => 'Do not run files from untrusted sources. Test tools in a demo environment before considering use on a live account.' ),
				'de' => array( 'title' => 'Installationsanleitung', 'eyebrow' => 'PRODUKTDOKUMENTATION', 'headline' => 'CFOREX mit MetaTrader 5 einrichten', 'intro' => 'Lesen Sie für eine korrekte Einrichtung die Dokumentation im Bundle und führen Sie die folgenden Schritte aus.', 'sections' => array( array( 'title' => '1. Herunterladen und entpacken', 'text' => 'Laden Sie das Bundle nach dem Kauf aus Ihrem Kundenkonto herunter und entpacken Sie es in einen lokalen Ordner. Prüfen Sie zunächst die Anleitung und Ordnerstruktur.' ), array( 'title' => '2. Dateien richtig ablegen', 'text' => 'Wählen Sie in MetaTrader 5 Datei → Datenordner öffnen. Legen Sie die Dateien gemäß Produktdokumentation im passenden Ordner Indicators oder Experts unter MQL5 ab.' ), array( 'title' => '3. Terminal aktualisieren', 'text' => 'Starten Sie das Terminal nach dem Kopieren neu oder aktualisieren Sie das Navigator-Fenster. Fügen Sie anschließend das gewünschte Tool wie dokumentiert einem Chart hinzu.' ), array( 'title' => '4. Einstellungen und Berechtigungen prüfen', 'text' => 'Prüfen Sie vor der Nutzung Eingaben, erforderliche Berechtigungen und produktspezifische Hinweise. Testen Sie die Software zunächst in einer Demo-Umgebung.' ) ), 'cta' => 'Komplettes Bundle ansehen', 'risk' => 'Führen Sie keine Dateien aus nicht vertrauenswürdigen Quellen aus. Testen Sie die Tools vor einem Einsatz auf einem Live-Konto in einer Demo-Umgebung.' ),
			),
			'faq' => array(
				'status' => 'publish',
				'slugs' => array( 'fa' => 'faq', 'en' => 'faq-en', 'de' => 'faq-de' ),
				'fa' => array( 'title' => 'سؤالات متداول', 'eyebrow' => 'پاسخ پرسش‌ها', 'headline' => 'پیش از خرید و استفاده بدانید', 'intro' => 'پاسخ پرسش‌های مهم درباره محتویات بسته، سازگاری با MetaTrader 5، نصب و دریافت محصول.', 'sections' => array( array( 'title' => 'بسته CFOREX شامل چیست؟', 'text' => 'سه اندیکاتور Market Signals، Smart Zones و Candle Timer، به‌همراه اکسپرت Position Manager M1 برای MetaTrader 5.' ), array( 'title' => 'برای استفاده به چه پلتفرمی نیاز دارم؟', 'text' => 'ابزارها برای MetaTrader 5 طراحی شده‌اند. لطفاً نسخه ترمینال و الزامات فنی اعلام‌شده در صفحه محصول را بررسی کنید.' ), array( 'title' => 'پس از خرید چگونه فایل‌ها را دریافت می‌کنم؟', 'text' => 'پس از تأیید پرداخت، دسترسی دانلود در حساب کاربری و رسید سفارش فراهم می‌شود.' ), array( 'title' => 'آیا سود معاملات تضمین می‌شود؟', 'text' => 'خیر. ابزارهای نرم‌افزاری هیچ نتیجه معاملاتی یا سودی را تضمین نمی‌کنند. معامله‌گری با ریسک همراه است.' ) ), 'cta' => 'مشاهده بسته کامل', 'risk' => 'در صورت نیاز به راهنمایی فنی، شماره سفارش و نسخه MetaTrader 5 خود را آماده داشته باشید.' ),
				'en' => array( 'title' => 'Frequently Asked Questions', 'eyebrow' => 'HELP & INFORMATION', 'headline' => 'Before you buy or get started', 'intro' => 'Clear answers about what is included, MetaTrader 5 compatibility, installation and product delivery.', 'sections' => array( array( 'title' => 'What is included in the CFOREX bundle?', 'text' => 'The bundle includes the Market Signals, Smart Zones and Candle Timer indicators, plus the Position Manager M1 EA for MetaTrader 5.' ), array( 'title' => 'Which platform do I need?', 'text' => 'The tools are designed for MetaTrader 5. Review the terminal version and technical requirements stated on the product page.' ), array( 'title' => 'How do I receive the files after purchase?', 'text' => 'After payment is verified, download access is made available in your customer account and order receipt.' ), array( 'title' => 'Are trading profits guaranteed?', 'text' => 'No. Software tools cannot guarantee trading results or profits. Trading involves risk.' ) ), 'cta' => 'Explore the complete bundle', 'risk' => 'For technical assistance, have your order number and MetaTrader 5 terminal version available.' ),
				'de' => array( 'title' => 'Häufig gestellte Fragen', 'eyebrow' => 'HILFE & INFORMATIONEN', 'headline' => 'Wichtige Informationen vor Kauf und Nutzung', 'intro' => 'Antworten zu Lieferumfang, MetaTrader-5-Kompatibilität, Installation und digitaler Bereitstellung.', 'sections' => array( array( 'title' => 'Was ist im CFOREX-Bundle enthalten?', 'text' => 'Das Paket enthält die Indikatoren Market Signals, Smart Zones und Candle Timer sowie den Position Manager M1 EA für MetaTrader 5.' ), array( 'title' => 'Welche Plattform benötige ich?', 'text' => 'Die Tools sind für MetaTrader 5 konzipiert. Prüfen Sie die Terminal-Version und die technischen Anforderungen auf der Produktseite.' ), array( 'title' => 'Wie erhalte ich die Dateien nach dem Kauf?', 'text' => 'Nach erfolgreicher Zahlungsprüfung wird der Download in Ihrem Kundenkonto und in der Bestellbestätigung bereitgestellt.' ), array( 'title' => 'Sind Handelsgewinne garantiert?', 'text' => 'Nein. Softwarewerkzeuge können weder Handelsergebnisse noch Gewinne garantieren. Trading ist mit Risiken verbunden.' ) ), 'cta' => 'Komplettes Bundle ansehen', 'risk' => 'Halten Sie für technische Unterstützung Ihre Bestellnummer und die Version Ihres MetaTrader-5-Terminals bereit.' ),
			),
			'contact' => array(
				'status' => 'draft',
				'slugs' => array( 'fa' => 'contact', 'en' => 'contact-en', 'de' => 'kontakt' ),
				'fa' => array( 'title' => 'تماس با CFOREX', 'eyebrow' => 'پشتیبانی مشتریان', 'headline' => 'در کنار شما هستیم', 'intro' => 'برای پرسش‌های مربوط به محصول، نصب، سفارش یا دانلود، با تیم پشتیبانی CFOREX در ارتباط باشید.', 'sections' => array( array( 'title' => 'پشتیبانی محصول و نصب', 'text' => 'برای دریافت راهنمایی، شماره سفارش، نسخه MetaTrader 5 و شرح روشن مشکل را ارسال کنید. هرگز رمز عبور، کلید خصوصی یا عبارت بازیابی کیف پول را ارسال نکنید.' ), array( 'title' => 'اطلاعات تماس رسمی', 'text' => '[cforex_support_email]' ) ), 'cta' => 'مشاهده راهنمای نصب', 'risk' => 'اطلاعات تماس کسب‌وکار باید پیش از انتشار این صفحه تکمیل شود.' ),
				'en' => array( 'title' => 'Contact CFOREX', 'eyebrow' => 'CUSTOMER SUPPORT', 'headline' => 'How can we help?', 'intro' => 'For questions about the product, installation, orders or downloads, contact the CFOREX support team.', 'sections' => array( array( 'title' => 'Product and installation support', 'text' => 'Please include your order number, MetaTrader 5 version and a clear description of the issue. Never send passwords, private keys or wallet recovery phrases.' ), array( 'title' => 'Official contact details', 'text' => '[cforex_support_email]' ) ), 'cta' => 'Read the installation guide', 'risk' => 'Official business contact details must be completed before this page is published.' ),
				'de' => array( 'title' => 'CFOREX kontaktieren', 'eyebrow' => 'KUNDENSUPPORT', 'headline' => 'Wie können wir helfen?', 'intro' => 'Bei Fragen zum Produkt, zur Installation, zu Bestellungen oder Downloads wenden Sie sich bitte an den CFOREX-Support.', 'sections' => array( array( 'title' => 'Produkt- und Installationssupport', 'text' => 'Bitte geben Sie Ihre Bestellnummer, die MetaTrader-5-Version und eine klare Beschreibung des Problems an. Senden Sie niemals Passwörter, private Schlüssel oder Wallet-Wiederherstellungsphrasen.' ), array( 'title' => 'Offizielle Kontaktdaten', 'text' => '[cforex_support_email]' ) ), 'cta' => 'Installationsanleitung lesen', 'risk' => 'Die offiziellen Unternehmens-Kontaktdaten müssen vor Veröffentlichung ergänzt werden.' ),
			),
			'privacy-policy' => array(
				'status' => 'draft',
				'slugs' => array( 'fa' => 'privacy-policy', 'en' => 'privacy-policy-en', 'de' => 'datenschutz' ),
				'legal' => true,
				'fa' => array( 'title' => 'سیاست حفظ حریم خصوصی', 'eyebrow' => 'اطلاعات حقوقی', 'headline' => 'حریم خصوصی و حفاظت از داده‌ها', 'intro' => 'این سند نحوه جمع‌آوری، استفاده، نگهداری و حفاظت از اطلاعات کاربران در وب‌سایت CFOREX را توضیح می‌دهد.', 'sections' => array( array( 'title' => 'مسئول پردازش داده‌ها', 'text' => 'نام حقوقی کسب‌وکار، نشانی پستی و اطلاعات تماس مسئول حریم خصوصی باید پیش از انتشار این سند در این بخش تکمیل شود.' ), array( 'title' => 'اطلاعاتی که ممکن است پردازش شوند', 'text' => 'اطلاعات حساب و سفارش، ایمیل، سوابق تراکنش، اطلاعات فنی مرورگر و داده‌های ضروری امنیتی و ثبت خطا ممکن است برای ارائه خدمات فروشگاه پردازش شوند.' ), array( 'title' => 'پردازش پرداخت', 'text' => 'پرداخت رمزارزی از طریق ارائه‌دهنده پرداخت شخص ثالث انجام می‌شود. اطلاعات لازم برای ایجاد و بررسی سفارش و وضعیت پرداخت با ارائه‌دهنده مربوط تبادل می‌شود.' ), array( 'title' => 'حقوق کاربران و تماس', 'text' => 'روش درخواست دسترسی، اصلاح، حذف یا محدودسازی پردازش اطلاعات و مرجع رسیدگی به درخواست‌ها باید متناسب با حوزه قضایی کسب‌وکار در این بخش تکمیل شود.' ) ), 'cta' => 'تماس درباره حریم خصوصی', 'risk' => 'این متن پیش‌نویس ساختاری است و باید با روش‌های واقعی پردازش داده و الزامات قانونی محل فعالیت کسب‌وکار تطبیق داده شود.' ),
				'en' => array( 'title' => 'Privacy Policy', 'eyebrow' => 'LEGAL INFORMATION', 'headline' => 'Privacy and data protection', 'intro' => 'This document explains how information may be collected, used, stored and protected when you use the CFOREX website.', 'sections' => array( array( 'title' => 'Data controller', 'text' => 'The legal business name, postal address and privacy contact details must be completed here before this policy is published.' ), array( 'title' => 'Information that may be processed', 'text' => 'Account and order information, email address, transaction records, technical browser information and essential security or diagnostic data may be processed to operate the store.' ), array( 'title' => 'Payment processing', 'text' => 'Cryptocurrency payments are handled through a third-party payment provider. Information needed to create and verify an order or payment status may be exchanged with that provider.' ), array( 'title' => 'Your rights and contact', 'text' => 'The process for requesting access, correction, erasure or restriction of personal data and the competent supervisory authority must be completed according to the business jurisdiction.' ) ), 'cta' => 'Privacy enquiries', 'risk' => 'This is a structural draft. It must be aligned with the actual data practices and legal requirements of the business jurisdiction before publication.' ),
				'de' => array( 'title' => 'Datenschutzerklärung', 'eyebrow' => 'RECHTLICHE INFORMATIONEN', 'headline' => 'Datenschutz und Schutz personenbezogener Daten', 'intro' => 'Dieses Dokument erläutert, wie Informationen bei der Nutzung der CFOREX-Website erhoben, verwendet, gespeichert und geschützt werden können.', 'sections' => array( array( 'title' => 'Verantwortlicher', 'text' => 'Der rechtliche Unternehmensname, die Postanschrift und die Kontaktdaten für Datenschutzanfragen müssen vor Veröffentlichung ergänzt werden.' ), array( 'title' => 'Möglicherweise verarbeitete Informationen', 'text' => 'Konto- und Bestellinformationen, E-Mail-Adresse, Transaktionsdaten, technische Browserdaten sowie notwendige Sicherheits- und Diagnosedaten können für den Betrieb des Shops verarbeitet werden.' ), array( 'title' => 'Zahlungsabwicklung', 'text' => 'Kryptowährungszahlungen werden über einen Drittanbieter abgewickelt. Erforderliche Informationen zur Erstellung und Prüfung einer Bestellung oder des Zahlungsstatus können mit diesem Anbieter ausgetauscht werden.' ), array( 'title' => 'Ihre Rechte und Kontakt', 'text' => 'Das Verfahren für Auskunft, Berichtigung, Löschung oder Einschränkung der Datenverarbeitung und die zuständige Aufsichtsbehörde müssen entsprechend der Unternehmensjurisdiktion ergänzt werden.' ) ), 'cta' => 'Datenschutzanfragen', 'risk' => 'Dies ist ein struktureller Entwurf. Vor Veröffentlichung muss er an die tatsächlichen Datenverarbeitungspraktiken und die geltenden gesetzlichen Anforderungen angepasst werden.' ),
			),
			'terms' => array(
				'status' => 'draft',
				'slugs' => array( 'fa' => 'terms', 'en' => 'terms-en', 'de' => 'agb' ),
				'legal' => true,
				'fa' => array( 'title' => 'شرایط و ضوابط استفاده', 'eyebrow' => 'اطلاعات حقوقی', 'headline' => 'شرایط خرید و استفاده از محصولات CFOREX', 'intro' => 'این شرایط، قواعد استفاده از وب‌سایت و خرید محصولات نرم‌افزاری دیجیتال CFOREX را مشخص می‌کند.', 'sections' => array( array( 'title' => 'اطلاعات فروشنده', 'text' => 'نام حقوقی، نشانی ثبت‌شده، اطلاعات تماس و شماره‌های ثبتی یا مالیاتی فروشنده باید پیش از انتشار تکمیل شوند.' ), array( 'title' => 'محصول و حق استفاده', 'text' => 'CFOREX Atlas با یک پرداخت خریداری می‌شود. دسترسی به نسخه خریداری‌شده دائمی است و تاریخ انقضا، اشتراک یا تمدید دوره‌ای ندارد. دامنه استفاده، حقوق مالکیت فکری، شرایط به‌روزرسانی و محدودیت‌های احتمالی باید پیش از انتشار مطابق قوانین لازم‌الاجرا بازبینی و تکمیل شوند.' ), array( 'title' => 'سفارش و پرداخت', 'text' => 'ثبت سفارش پس از انتخاب محصول و تکمیل اطلاعات لازم انجام می‌شود. پرداخت تنها زمانی تکمیل‌شده محسوب می‌شود که ارائه‌دهنده پرداخت آن را تأیید کند.' ), array( 'title' => 'محدودیت مسئولیت', 'text' => 'هیچ ابزار نرم‌افزاری نتیجه معامله یا سود مشخصی را تضمین نمی‌کند. محدودیت‌های مسئولیت باید مطابق قوانین آمره حوزه قضایی فروشنده تنظیم شوند.' ) ), 'cta' => 'تماس با پشتیبانی', 'risk' => 'این پیش‌نویس باید پیش از انتشار با مدل فروش نهایی محصول و قوانین محل ثبت و فروش کسب‌وکار بازبینی حقوقی شود.' ),
				'en' => array( 'title' => 'Terms and Conditions', 'eyebrow' => 'LEGAL INFORMATION', 'headline' => 'Terms for purchasing and using CFOREX products', 'intro' => 'These terms set out the rules for using the CFOREX website and purchasing its digital software products.', 'sections' => array( array( 'title' => 'Seller information', 'text' => 'The seller’s legal name, registered address, contact details and applicable registration or tax numbers must be completed before publication.' ), array( 'title' => 'Product and right of use', 'text' => 'CFOREX Atlas is sold as a one-time purchase. Access to the purchased release is permanent and has no expiry date, subscription or recurring renewal. The scope of use, intellectual-property rights, update policy and any applicable restrictions must be completed and legally reviewed before publication.' ), array( 'title' => 'Orders and payment', 'text' => 'An order is placed after product selection and completion of the required details. A payment is considered complete only after confirmation by the payment provider.' ), array( 'title' => 'Liability', 'text' => 'No software tool guarantees a trading outcome or a specific profit. Liability provisions must be drafted subject to mandatory law in the seller’s jurisdiction.' ) ), 'cta' => 'Contact support', 'risk' => 'This draft must be aligned with the final one-time sales model and reviewed under the laws of the business location and sales jurisdictions.' ),
				'de' => array( 'title' => 'Allgemeine Geschäftsbedingungen', 'eyebrow' => 'RECHTLICHE INFORMATIONEN', 'headline' => 'Bedingungen für Kauf und Nutzung von CFOREX-Produkten', 'intro' => 'Diese Bedingungen regeln die Nutzung der CFOREX-Website und den Erwerb digitaler CFOREX-Softwareprodukte.', 'sections' => array( array( 'title' => 'Angaben zum Verkäufer', 'text' => 'Der rechtliche Unternehmensname, die Geschäftsanschrift, Kontaktdaten sowie erforderliche Register- oder Steuerangaben müssen vor Veröffentlichung ergänzt werden.' ), array( 'title' => 'Produkt und Nutzungsrecht', 'text' => 'CFOREX Atlas wird als einmaliger Kauf angeboten. Der Zugriff auf die gekaufte Version ist dauerhaft und hat weder Ablaufdatum noch Abonnement oder regelmäßige Verlängerung. Nutzungsumfang, Rechte an geistigem Eigentum, Aktualisierungsregeln und mögliche Einschränkungen müssen vor Veröffentlichung ergänzt und rechtlich geprüft werden.' ), array( 'title' => 'Bestellung und Zahlung', 'text' => 'Eine Bestellung erfolgt nach Produktauswahl und Eingabe der erforderlichen Angaben. Eine Zahlung gilt erst nach Bestätigung durch den Zahlungsanbieter als abgeschlossen.' ), array( 'title' => 'Haftung', 'text' => 'Kein Softwarewerkzeug garantiert ein Handelsergebnis oder einen bestimmten Gewinn. Haftungsregelungen müssen zwingendes Recht der Verkäuferjurisdiktion berücksichtigen.' ) ), 'cta' => 'Support kontaktieren', 'risk' => 'Dieser Entwurf muss an das Modell des einmaligen Kaufs angepasst und nach dem Recht des Unternehmenssitzes sowie der Absatzmärkte geprüft werden.' ),
			),

			'refund-policy' => array(
				'status' => 'draft',
				'slugs' => array( 'fa' => 'refund-policy', 'en' => 'refunds-en', 'de' => 'widerruf' ),
				'legal' => true,
				'fa' => array( 'title' => 'سیاست بازپرداخت و انصراف', 'eyebrow' => 'اطلاعات حقوقی', 'headline' => 'شرایط انصراف و بازپرداخت خرید دیجیتال', 'intro' => 'این صفحه باید شرایط انصراف، بازپرداخت، پرداخت ناقص و مشکلات تحویل محصولات دیجیتال CFOREX را به‌روشنی توضیح دهد.', 'sections' => array( array( 'title' => 'درخواست بررسی سفارش', 'text' => 'برای پیگیری پرداخت ناموفق، پرداخت تکراری، مبلغ اشتباه یا عدم دسترسی به فایل‌ها، شماره سفارش و شناسه تراکنش را از طریق راه ارتباطی رسمی ارسال کنید.' ), array( 'title' => 'محتوای دیجیتال و حق انصراف', 'text' => 'حقوق قانونی مصرف‌کننده درباره محتوای دیجیتال به کشور محل اقامت مشتری و شرایط قرارداد بستگی دارد. هرگونه درخواست برای شروع ارائه محتوا پیش از پایان مهلت قانونی و تأیید آگاهانه آثار آن باید در فرایند پرداخت به‌صورت معتبر اخذ و ثبت شود.' ), array( 'title' => 'پرداخت رمزارزی', 'text' => 'در صورت پرداخت با شبکه یا دارایی اشتباه، پرداخت ناقص یا تأخیر شبکه، سفارش ممکن است نیازمند بررسی دستی باشد. بازپرداخت رمزارزی ممکن است تحت تأثیر کارمزد شبکه و محدودیت ارائه‌دهنده پرداخت قرار گیرد.' ) ), 'cta' => 'درخواست پشتیبانی سفارش', 'risk' => 'این سند پیش‌نویس است. پیش از فروش به مصرف‌کنندگان اروپایی یا سایر حوزه‌ها باید توسط مشاور حقوقی آشنا با قوانین فروش محتوای دیجیتال بررسی شود.' ),
				'en' => array( 'title' => 'Refund and Withdrawal Policy', 'eyebrow' => 'LEGAL INFORMATION', 'headline' => 'Digital-content cancellation and refunds', 'intro' => 'This page explains how cancellation, refunds, partial payments and digital-delivery issues for CFOREX products are handled.', 'sections' => array( array( 'title' => 'Order review requests', 'text' => 'For failed or duplicate payments, incorrect amounts or missing download access, contact support with your order reference and transaction identifier.' ), array( 'title' => 'Digital content and withdrawal rights', 'text' => 'Consumer rights for digital content depend on the customer’s country of residence and the contract. Any request to begin supplying digital content before the statutory withdrawal period ends, together with acknowledgement of the legal consequences, must be validly obtained and recorded in the checkout process.' ), array( 'title' => 'Cryptocurrency payments', 'text' => 'Incorrect-network transfers, partial payments or network delays may require manual review. Cryptocurrency refunds may be subject to network fees and payment-provider limitations.' ) ), 'cta' => 'Request order support', 'risk' => 'This is a draft. Before selling to consumers in Europe or other jurisdictions, it must be reviewed by a legal professional familiar with digital-content sales law.' ),
				'de' => array( 'title' => 'Widerrufs- und Erstattungsrichtlinie', 'eyebrow' => 'RECHTLICHE INFORMATIONEN', 'headline' => 'Widerruf und Erstattung bei digitalen Inhalten', 'intro' => 'Diese Seite erläutert den Umgang mit Widerruf, Erstattungen, Teilzahlungen und Problemen bei der digitalen Bereitstellung von CFOREX-Produkten.', 'sections' => array( array( 'title' => 'Anfragen zu Bestellungen', 'text' => 'Bei fehlgeschlagenen oder doppelten Zahlungen, falschen Beträgen oder fehlendem Downloadzugriff wenden Sie sich bitte mit Bestellreferenz und Transaktionskennung an den Support.' ), array( 'title' => 'Digitale Inhalte und Widerrufsrecht', 'text' => 'Verbraucherrechte bei digitalen Inhalten hängen vom Wohnsitz des Kunden und vom Vertrag ab. Eine Aufforderung zum Beginn der Bereitstellung vor Ablauf der gesetzlichen Widerrufsfrist sowie die Bestätigung der rechtlichen Folgen müssen im Checkout wirksam eingeholt und dokumentiert werden.' ), array( 'title' => 'Kryptowährungszahlungen', 'text' => 'Überweisungen über ein falsches Netzwerk, Teilzahlungen oder Netzwerkverzögerungen können eine manuelle Prüfung erfordern. Rückerstattungen in Kryptowährungen können Netzwerkgebühren und Beschränkungen des Zahlungsanbieters unterliegen.' ) ), 'cta' => 'Bestell-Support anfordern', 'risk' => 'Dies ist ein Entwurf. Vor dem Verkauf an Verbraucher in Europa oder anderen Rechtsordnungen ist eine Prüfung durch einen auf digitale Inhalte spezialisierten Rechtsberater erforderlich.' ),
			),
			'risk-disclosure' => array(
				'status' => 'publish',
				'slugs' => array( 'fa' => 'risk-disclosure', 'en' => 'risk-disclosure-en', 'de' => 'risikohinweis' ),
				'legal' => true,
				'fa' => array( 'title' => 'بیانیه ریسک معاملات', 'eyebrow' => 'ریسک و مسئولیت', 'headline' => 'معامله‌گری با ریسک همراه است', 'intro' => 'ابزارهای CFOREX برای کمک به تحلیل تکنیکال و مدیریت پوزیشن طراحی شده‌اند و تضمینی برای سود یا نتیجه مشخص ایجاد نمی‌کنند.', 'sections' => array( array( 'title' => 'ریسک بازار', 'text' => 'معاملات فارکس، CFD و سایر ابزارهای مالی می‌توانند با زیان قابل‌توجه همراه باشند. اهرم مالی می‌تواند سود و زیان را به‌سرعت افزایش دهد.' ), array( 'title' => 'ماهیت ابزار نرم‌افزاری', 'text' => 'اندیکاتورها و اکسپرت‌ها ابزارهای نرم‌افزاری هستند. آن‌ها مشاوره سرمایه‌گذاری، توصیه خرید یا فروش، مدیریت حساب یا تضمین عملکرد ارائه نمی‌کنند.' ), array( 'title' => 'آزمون و مدیریت ریسک', 'text' => 'پیش از استفاده در حساب واقعی، عملکرد و تنظیمات را در حساب آزمایشی بررسی کنید و همواره از مدیریت ریسک متناسب با شرایط خود استفاده نمایید.' ) ), 'cta' => 'مطالعه شرایط استفاده', 'risk' => 'مسئولیت تصمیم‌های معاملاتی بر عهده معامله‌گر است.' ),
				'en' => array( 'title' => 'Trading Risk Disclosure', 'eyebrow' => 'RISK & RESPONSIBILITY', 'headline' => 'Trading involves risk', 'intro' => 'CFOREX tools support technical analysis and position management. They do not guarantee profits or any particular outcome.', 'sections' => array( array( 'title' => 'Market risk', 'text' => 'Trading forex, CFDs and other financial instruments can result in substantial losses. Leverage can magnify both gains and losses rapidly.' ), array( 'title' => 'Software tools only', 'text' => 'Indicators and Expert Advisors are software tools. They do not provide investment advice, buy or sell recommendations, account management or guaranteed performance.' ), array( 'title' => 'Testing and risk management', 'text' => 'Evaluate settings and behaviour in a demo account before live use, and always apply risk controls appropriate to your own circumstances.' ) ), 'cta' => 'Read the terms', 'risk' => 'Trading decisions remain the responsibility of the trader.' ),
				'de' => array( 'title' => 'Risikohinweis zum Handel', 'eyebrow' => 'RISIKO & VERANTWORTUNG', 'headline' => 'Trading ist mit Risiken verbunden', 'intro' => 'CFOREX-Tools unterstützen die technische Analyse und das Positionsmanagement. Sie garantieren weder Gewinne noch bestimmte Ergebnisse.', 'sections' => array( array( 'title' => 'Marktrisiko', 'text' => 'Der Handel mit Forex, CFDs und anderen Finanzinstrumenten kann zu erheblichen Verlusten führen. Hebel können Gewinne und Verluste schnell verstärken.' ), array( 'title' => 'Nur Softwarewerkzeuge', 'text' => 'Indikatoren und Expert Advisors sind Softwarewerkzeuge. Sie bieten keine Anlageberatung, Kauf- oder Verkaufsempfehlungen, Kontoverwaltung oder garantierte Performance.' ), array( 'title' => 'Testen und Risikomanagement', 'text' => 'Prüfen Sie Einstellungen und Verhalten vor einem Live-Einsatz auf einem Demokonto und verwenden Sie stets ein Ihrem Risikoprofil entsprechendes Risikomanagement.' ) ), 'cta' => 'AGB lesen', 'risk' => 'Handelsentscheidungen liegen in der Verantwortung des Traders.' ),
			),
			'imprint' => array(
				'status' => 'draft',
				'slugs' => array( 'fa' => 'legal-notice', 'en' => 'legal-notice-en', 'de' => 'impressum' ),
				'legal' => true,
				'fa' => array( 'title' => 'اطلاعات حقوقی و مشخصات فروشنده', 'eyebrow' => 'اطلاعات حقوقی', 'headline' => 'مشخصات رسمی ارائه‌دهنده وب‌سایت', 'intro' => 'اطلاعات هویتی و تماس قانونی کسب‌وکار باید مطابق حوزه قضایی ثبت و فعالیت در این صفحه درج شود.', 'sections' => array( array( 'title' => 'مشخصات کسب‌وکار', 'text' => 'نام حقوقی یا نام صاحب کسب‌وکار، نوع شخصیت حقوقی، نشانی ثبت‌شده و کشور محل ثبت را وارد کنید.' ), array( 'title' => 'راه‌های تماس', 'text' => 'نشانی ایمیل رسمی، شماره تماس و اطلاعات لازم برای ارتباط حقوقی یا پشتیبانی را وارد کنید.' ), array( 'title' => 'اطلاعات ثبت و مالیات', 'text' => 'شماره ثبت، شماره مالیاتی یا VAT ID و اطلاعات نماینده قانونی را در صورت الزام قانونی درج کنید.' ) ), 'cta' => 'تماس', 'risk' => 'این صفحه تا زمان تکمیل اطلاعات واقعی کسب‌وکار نباید منتشر شود.' ),
				'en' => array( 'title' => 'Legal Notice', 'eyebrow' => 'LEGAL INFORMATION', 'headline' => 'Official website and seller information', 'intro' => 'The business identity and legally required contact information must be entered here according to the jurisdiction in which the business is registered and operates.', 'sections' => array( array( 'title' => 'Business identity', 'text' => 'Enter the legal business or owner name, legal form, registered address and country of registration.' ), array( 'title' => 'Contact information', 'text' => 'Enter the official email address, telephone number and any contact details required for legal notices or customer support.' ), array( 'title' => 'Registration and tax details', 'text' => 'Add the company registration number, tax or VAT identification number and legal representative details where required.' ) ), 'cta' => 'Contact', 'risk' => 'Do not publish this page until the actual business information has been completed.' ),
				'de' => array( 'title' => 'Impressum', 'eyebrow' => 'RECHTLICHE INFORMATIONEN', 'headline' => 'Anbieterkennzeichnung', 'intro' => 'Die Unternehmensidentität und gesetzlich erforderlichen Kontaktdaten müssen entsprechend dem Staat ergänzt werden, in dem das Unternehmen registriert ist und tätig wird.', 'sections' => array( array( 'title' => 'Unternehmensangaben', 'text' => 'Tragen Sie den rechtlichen Unternehmens- oder Inhabernamen, die Rechtsform, die Geschäftsanschrift und das Registrierungsland ein.' ), array( 'title' => 'Kontakt', 'text' => 'Ergänzen Sie die offizielle E-Mail-Adresse, Telefonnummer und alle für rechtliche Mitteilungen oder den Kundensupport erforderlichen Kontaktdaten.' ), array( 'title' => 'Register- und Steuerangaben', 'text' => 'Fügen Sie, soweit gesetzlich erforderlich, Handelsregisternummer, Steuer- oder Umsatzsteuer-ID sowie Angaben zur vertretungsberechtigten Person hinzu.' ) ), 'cta' => 'Kontakt', 'risk' => 'Diese Seite darf erst veröffentlicht werden, wenn die tatsächlichen Unternehmensangaben ergänzt wurden.' ),
			),
		);

		$extra_home_translations = json_decode( '{"es":{"title":"Inicio","eyebrow":"CFOREX · HERRAMIENTAS MT5","headline":"Opera con más criterio. Lee el mercado con claridad.","intro":"Las herramientas adecuadas facilitan el análisis del mercado, pero las decisiones sólidas siguen requiriendo conocimiento de oferta y demanda, confirmación del precio y una gestión responsable del riesgo.","sections":[{"title":"Herramientas respaldadas por conocimiento del mercado","text":"CFOREX Atlas reúne indicadores de análisis técnico y una herramienta de gestión de posiciones para MetaTrader 5, con el fin de ayudar a estudiar la estructura del mercado y el comportamiento del precio."},{"title":"Tres indicadores especializados","text":"Market Signals analiza swings principales, señales de reversión y referencias multitemporales; Smart Zones identifica zonas FVG, Order Blocks y Breaker Blocks; Candle Timer muestra la cuenta atrás de la vela y ofrece una alerta sonora."},{"title":"EA Position Manager M1","text":"Position Manager M1 ayuda a gestionar posiciones ya abiertas y sus niveles de stop-loss y take-profit. No abre operaciones nuevas de forma autónoma."},{"title":"Compra y entrega digital","text":"El proceso de compra es sencillo. Los archivos del paquete estarán disponibles en la cuenta del cliente después de verificar correctamente el pago."}],"cta":"Descubrir el paquete completo","risk":"Operar en los mercados financieros implica un riesgo considerable. Las herramientas de CFOREX no garantizan beneficios ni resultados y no sustituyen el criterio independiente ni la gestión del riesgo."},"fr":{"title":"Accueil","eyebrow":"CFOREX · OUTILS MT5","headline":"Analysez le marché avec plus de clarté. Décidez avec méthode.","intro":"Les bons outils facilitent l’analyse du marché, mais une décision réfléchie repose toujours sur la connaissance de l’offre et de la demande, la confirmation du prix et une gestion rigoureuse du risque.","sections":[{"title":"Des outils associés à une vraie connaissance du marché","text":"CFOREX Atlas réunit des indicateurs d’analyse technique et un outil de gestion des positions pour MetaTrader 5, afin de faciliter l’étude de la structure du marché et du comportement des prix."},{"title":"Trois indicateurs spécialisés","text":"Market Signals analyse les swings majeurs, les signaux de retournement et les repères multi-unités de temps ; Smart Zones repère les zones FVG, Order Blocks et Breaker Blocks ; Candle Timer affiche le compte à rebours de la bougie avec une alerte sonore."},{"title":"Expert Advisor Position Manager M1","text":"Position Manager M1 aide à gérer les positions déjà ouvertes ainsi que leurs niveaux de stop-loss et de take-profit. Il n’ouvre pas automatiquement de nouvelles transactions."},{"title":"Achat et livraison numériques","text":"Le parcours d’achat est simple. Les fichiers du pack sont accessibles dans le compte client après confirmation du paiement."}],"cta":"Découvrir le pack complet","risk":"Le trading sur les marchés financiers comporte des risques importants. Les outils CFOREX ne garantissent ni bénéfices ni résultats et ne remplacent pas le jugement personnel ni la gestion du risque."},"pt":{"title":"Início","eyebrow":"CFOREX · FERRAMENTAS MT5","headline":"Negocie com mais critério. Leia o mercado com clareza.","intro":"As ferramentas certas tornam a análise de mercado mais clara, mas boas decisões ainda dependem do conhecimento de oferta e demanda, da confirmação do preço e de uma gestão responsável de risco.","sections":[{"title":"Ferramentas apoiadas pelo conhecimento do mercado","text":"O CFOREX Atlas reúne indicadores de análise técnica e uma ferramenta de gerenciamento de posições para MetaTrader 5, ajudando a observar a estrutura do mercado e o comportamento dos preços."},{"title":"Três indicadores especializados","text":"Market Signals analisa swings importantes, sinais de reversão e referências em múltiplos períodos; Smart Zones identifica zonas FVG, Order Blocks e Breaker Blocks; Candle Timer exibe a contagem regressiva do candle e oferece alerta sonoro."},{"title":"EA Position Manager M1","text":"O Position Manager M1 ajuda a gerenciar posições já abertas e seus níveis de stop-loss e take-profit. Ele não abre novas operações de forma autônoma."},{"title":"Compra e entrega digital","text":"O processo de compra é simples. Os arquivos do pacote ficam disponíveis na conta do cliente após a confirmação do pagamento."}],"cta":"Conheça o pacote completo","risk":"Negociar nos mercados financeiros envolve riscos significativos. As ferramentas CFOREX não garantem lucros nem resultados e não substituem o julgamento independente ou a gestão de risco."},"ar":{"title":"الرئيسية","eyebrow":"CFOREX · أدوات MT5","headline":"تداول بوعي أكبر، واقرأ السوق بوضوح.","intro":"تساعد الأدوات المناسبة على توضيح تحليل السوق، لكن القرارات السليمة تظل معتمدة على فهم العرض والطلب، وتأكيد حركة السعر، وإدارة المخاطر بانضباط.","sections":[{"title":"أدوات تدعمها معرفة السوق","text":"تجمع CFOREX Atlas مؤشرات للتحليل الفني وأداة لإدارة المراكز في MetaTrader 5 للمساعدة على دراسة هيكل السوق وسلوك السعر."},{"title":"ثلاثة مؤشرات متخصصة","text":"يحلل Market Signals القمم والقيعان الرئيسية وإشارات الانعكاس ومراجع الأطر الزمنية المتعددة؛ ويحدد Smart Zones مناطق FVG وOrder Blocks وBreaker Blocks؛ ويعرض Candle Timer العد التنازلي للشمعة مع تنبيه صوتي."},{"title":"المستشار Position Manager M1","text":"يساعد Position Manager M1 على إدارة المراكز المفتوحة بالفعل ومستويات وقف الخسارة وجني الأرباح. ولا يفتح صفقات جديدة بصورة مستقلة."},{"title":"شراء وتسليم رقمي","text":"عملية الشراء واضحة، وتصبح ملفات الحزمة متاحة في حساب العميل بعد تأكيد الدفع بنجاح."}],"cta":"استكشف الحزمة كاملة","risk":"ينطوي التداول في الأسواق المالية على مخاطر كبيرة. لا تضمن أدوات CFOREX الأرباح أو نتائج التداول، ولا تحل محل الحكم المستقل أو إدارة المخاطر."},"ru":{"title":"Главная","eyebrow":"CFOREX · ИНСТРУМЕНТЫ MT5","headline":"Принимайте более взвешенные решения. Читайте рынок яснее.","intro":"Правильные инструменты делают анализ рынка понятнее, однако обоснованные решения по-прежнему требуют знания спроса и предложения, подтверждения движением цены и дисциплинированного управления рисками.","sections":[{"title":"Инструменты на основе понимания рынка","text":"CFOREX Atlas объединяет индикаторы технического анализа и инструмент управления позициями для MetaTrader 5, помогая изучать структуру рынка и поведение цены."},{"title":"Три специализированных индикатора","text":"Market Signals анализирует основные свинги, сигналы разворота и ориентиры нескольких таймфреймов; Smart Zones отмечает зоны FVG, Order Blocks и Breaker Blocks; Candle Timer показывает обратный отсчёт свечи и подаёт звуковое уведомление."},{"title":"Советник Position Manager M1","text":"Position Manager M1 помогает управлять уже открытыми позициями, а также уровнями Stop Loss и Take Profit. Он не открывает новые сделки самостоятельно."},{"title":"Покупка и цифровая доставка","text":"Процесс покупки прост. Файлы пакета становятся доступны в личном кабинете после подтверждения оплаты."}],"cta":"Посмотреть полный комплект","risk":"Торговля на финансовых рынках сопряжена со значительным риском. Инструменты CFOREX не гарантируют прибыль или результат и не заменяют самостоятельную оценку и управление рисками."},"zh":{"title":"首页","eyebrow":"CFOREX · MT5 工具套件","headline":"更理性地交易，更清晰地读懂市场。","intro":"合适的工具可以让市场分析更加清晰，但可靠的决策仍需要理解供需关系、等待价格确认，并严格管理风险。","sections":[{"title":"以市场知识为基础的工具","text":"CFOREX Atlas 将技术分析指标与 MetaTrader 5 持仓管理工具整合在一起，帮助用户观察市场结构和价格行为。"},{"title":"三款专业指标","text":"Market Signals 用于分析主要摆动高低点、反转信号和多周期参考；Smart Zones 标示 FVG、Order Block 与 Breaker Block 区域；Candle Timer 显示 K 线倒计时并提供声音提醒。"},{"title":"Position Manager M1 智能交易系统","text":"Position Manager M1 用于辅助管理已经开立的持仓及其止损和止盈水平，不会自主开立新订单。"},{"title":"在线购买与数字交付","text":"购买流程清晰简便。付款确认成功后，产品文件可在客户账户中获取。"}],"cta":"查看完整工具套件","risk":"金融市场交易存在重大风险。CFOREX 工具不保证盈利或任何交易结果，也不能替代独立判断和风险管理。"},"ja":{"title":"ホーム","eyebrow":"CFOREX · MT5 ツール","headline":"より慎重に取引し、市場をより明確に読み解く。","intro":"適切なツールは市場分析を分かりやすくしますが、適切な判断には需給の理解、価格の確認、規律あるリスク管理が欠かせません。","sections":[{"title":"市場知識を支えるツール","text":"CFOREX Atlas は、MetaTrader 5 向けのテクニカル分析インジケーターとポジション管理ツールをまとめ、市場構造と価格の動きを確認しやすくします。"},{"title":"3つの専門インジケーター","text":"Market Signals は主要スイング、反転シグナル、複数時間足の参考情報を分析します。Smart Zones は FVG、Order Block、Breaker Block のゾーンを表示し、Candle Timer はローソク足の残り時間を音で通知します。"},{"title":"Position Manager M1 EA","text":"Position Manager M1 は、すでに保有しているポジションと損切り・利確レベルの管理を支援します。新規取引を自動的に開始することはありません。"},{"title":"購入とデジタル提供","text":"購入手続きは分かりやすく設計されています。支払いの確認後、製品ファイルをお客様のアカウントから取得できます。"}],"cta":"製品パッケージを見る","risk":"金融市場での取引には大きなリスクが伴います。CFOREX のツールは利益や取引結果を保証せず、独立した判断やリスク管理に代わるものではありません。"},"tr":{"title":"Ana Sayfa","eyebrow":"CFOREX · MT5 ARAÇLARI","headline":"Daha bilinçli işlem yapın. Piyasayı daha net okuyun.","intro":"Doğru araçlar piyasa analizini daha anlaşılır hâle getirir; ancak sağlıklı kararlar için arz ve talep bilgisi, fiyat teyidi ve disiplinli risk yönetimi hâlâ gereklidir.","sections":[{"title":"Piyasa bilgisiyle desteklenen araçlar","text":"CFOREX Atlas, MetaTrader 5 için teknik analiz göstergelerini ve pozisyon yönetimi aracını bir araya getirerek piyasa yapısını ve fiyat davranışını incelemeyi kolaylaştırır."},{"title":"Üç uzman gösterge","text":"Market Signals ana swing noktalarını, dönüş sinyallerini ve çoklu zaman dilimi referanslarını inceler; Smart Zones FVG, Order Block ve Breaker Block bölgelerini belirler; Candle Timer mum kapanışına kalan süreyi gösterir ve sesli uyarı verir."},{"title":"Position Manager M1 EA","text":"Position Manager M1, mevcut açık pozisyonların ve stop-loss/take-profit seviyelerinin yönetilmesine yardımcı olur. Kendi başına yeni işlem açmaz."},{"title":"Satın alma ve dijital teslimat","text":"Satın alma süreci kolaydır. Ödeme doğrulandıktan sonra paket dosyalarına müşteri hesabınızdan erişebilirsiniz."}],"cta":"Paketi inceleyin","risk":"Finansal piyasalarda işlem yapmak önemli riskler içerir. CFOREX araçları kâr veya belirli bir işlem sonucu garanti etmez; bağımsız değerlendirmenin ve risk yönetiminin yerini alamaz."},"it":{"title":"Home","eyebrow":"CFOREX · STRUMENTI MT5","headline":"Opera con maggiore consapevolezza. Leggi il mercato con chiarezza.","intro":"Gli strumenti giusti rendono l’analisi di mercato più chiara, ma le decisioni solide richiedono comunque conoscenza di domanda e offerta, conferme del prezzo e una gestione disciplinata del rischio.","sections":[{"title":"Strumenti affiancati dalla conoscenza del mercato","text":"CFOREX Atlas riunisce indicatori di analisi tecnica e uno strumento di gestione delle posizioni per MetaTrader 5, per facilitare lo studio della struttura del mercato e del comportamento dei prezzi."},{"title":"Tre indicatori specializzati","text":"Market Signals analizza gli swing principali, i segnali di inversione e i riferimenti multi-timeframe; Smart Zones individua zone FVG, Order Block e Breaker Block; Candle Timer mostra il conto alla rovescia della candela con un avviso sonoro."},{"title":"EA Position Manager M1","text":"Position Manager M1 aiuta a gestire le posizioni già aperte e i relativi livelli di stop-loss e take-profit. Non apre autonomamente nuove operazioni."},{"title":"Acquisto e consegna digitale","text":"Il processo di acquisto è semplice. I file del pacchetto diventano disponibili nell’account cliente dopo la conferma del pagamento."}],"cta":"Scopri il pacchetto completo","risk":"Il trading sui mercati finanziari comporta rischi significativi. Gli strumenti CFOREX non garantiscono profitti né risultati e non sostituiscono il giudizio indipendente o la gestione del rischio."},"hi":{"title":"मुखपृष्ठ","eyebrow":"CFOREX · MT5 टूलकिट","headline":"अधिक सोच-समझकर ट्रेड करें। बाज़ार को स्पष्टता से समझें।","intro":"सही टूल बाज़ार विश्लेषण को अधिक स्पष्ट बनाते हैं, लेकिन अच्छे निर्णयों के लिए सप्लाई और डिमांड की समझ, मूल्य की पुष्टि और अनुशासित जोखिम प्रबंधन आवश्यक हैं।","sections":[{"title":"बाज़ार की समझ के साथ उपयोगी टूल","text":"CFOREX Atlas में MetaTrader 5 के लिए तकनीकी विश्लेषण इंडिकेटर और पोज़िशन प्रबंधन टूल शामिल हैं, जो बाज़ार संरचना और मूल्य व्यवहार को समझने में सहायता करते हैं।"},{"title":"तीन विशेषज्ञ इंडिकेटर","text":"Market Signals प्रमुख स्विंग, रिवर्सल संकेत और मल्टी-टाइमफ्रेम संदर्भ का विश्लेषण करता है; Smart Zones FVG, Order Block और Breaker Block क्षेत्रों को दिखाता है; Candle Timer कैंडल का शेष समय और ध्वनि अलर्ट देता है।"},{"title":"Position Manager M1 EA","text":"Position Manager M1 पहले से खुली पोज़िशन और उनके स्टॉप-लॉस तथा टेक-प्रॉफिट स्तरों को प्रबंधित करने में मदद करता है। यह अपने आप नए ट्रेड नहीं खोलता।"},{"title":"खरीद और डिजिटल डिलीवरी","text":"खरीद प्रक्रिया सरल है। भुगतान की सफल पुष्टि के बाद पैकेज की फ़ाइलें ग्राहक खाते में उपलब्ध हो जाती हैं।"}],"cta":"पूरा पैकेज देखें","risk":"वित्तीय बाज़ारों में ट्रेडिंग में महत्वपूर्ण जोखिम होता है। CFOREX टूल लाभ या किसी विशेष परिणाम की गारंटी नहीं देते और स्वतंत्र निर्णय या जोखिम प्रबंधन का विकल्प नहीं हैं।"},"id":{"title":"Beranda","eyebrow":"CFOREX · PERANGKAT MT5","headline":"Bertransaksi dengan lebih bijak. Pahami pasar dengan lebih jelas.","intro":"Perangkat yang tepat membantu memperjelas analisis pasar, tetapi keputusan yang baik tetap membutuhkan pemahaman penawaran dan permintaan, konfirmasi harga, serta pengelolaan risiko yang disiplin.","sections":[{"title":"Perangkat yang didukung pemahaman pasar","text":"CFOREX Atlas menggabungkan indikator analisis teknikal dan alat pengelolaan posisi untuk MetaTrader 5 guna membantu meninjau struktur pasar dan perilaku harga."},{"title":"Tiga indikator khusus","text":"Market Signals menganalisis swing utama, sinyal pembalikan, dan referensi multi-timeframe; Smart Zones menandai zona FVG, Order Block, dan Breaker Block; Candle Timer menampilkan hitung mundur candle dengan peringatan suara."},{"title":"EA Position Manager M1","text":"Position Manager M1 membantu mengelola posisi yang sudah terbuka beserta level stop-loss dan take-profit. EA ini tidak membuka transaksi baru secara otomatis."},{"title":"Pembelian dan pengiriman digital","text":"Proses pembelian dirancang sederhana. File paket tersedia di akun pelanggan setelah pembayaran berhasil diverifikasi."}],"cta":"Jelajahi paket lengkap","risk":"Trading di pasar keuangan memiliki risiko yang signifikan. Perangkat CFOREX tidak menjamin keuntungan atau hasil trading dan tidak menggantikan penilaian mandiri maupun manajemen risiko."},"nl":{"title":"Startpagina","eyebrow":"CFOREX · MT5-TOOLS","headline":"Handel bewuster. Lees de markt met meer duidelijkheid.","intro":"De juiste tools maken marktanalyse overzichtelijker, maar goede beslissingen blijven afhankelijk van kennis van vraag en aanbod, prijsbevestiging en gedisciplineerd risicobeheer.","sections":[{"title":"Tools met inzicht in de markt als basis","text":"CFOREX Atlas combineert technische analyse-indicatoren met een hulpmiddel voor positiebeheer in MetaTrader 5, zodat marktstructuur en prijsgedrag beter kunnen worden onderzocht."},{"title":"Drie gespecialiseerde indicatoren","text":"Market Signals analyseert belangrijke swings, omkeersignalen en referenties van meerdere tijdframes; Smart Zones markeert FVG-, Order Block- en Breaker Block-zones; Candle Timer toont de aftelling van de candle en geeft een geluidsmelding."},{"title":"Position Manager M1 EA","text":"Position Manager M1 helpt bestaande posities en hun stop-loss- en take-profitniveaus te beheren. De EA opent niet zelfstandig nieuwe transacties."},{"title":"Aankoop en digitale levering","text":"Het aankoopproces is eenvoudig. De pakketbestanden zijn beschikbaar in het klantaccount nadat de betaling is bevestigd."}],"cta":"Ontdek het complete pakket","risk":"Handelen op financiële markten brengt aanzienlijke risico’s met zich mee. CFOREX-tools garanderen geen winst of handelsresultaten en vervangen geen zelfstandig oordeel of risicobeheer."},"pl":{"title":"Strona główna","eyebrow":"CFOREX · NARZĘDZIA MT5","headline":"Handluj bardziej świadomie. Czytaj rynek z większą jasnością.","intro":"Odpowiednie narzędzia ułatwiają analizę rynku, ale trafne decyzje nadal wymagają znajomości podaży i popytu, potwierdzenia ceny oraz zdyscyplinowanego zarządzania ryzykiem.","sections":[{"title":"Narzędzia oparte na wiedzy o rynku","text":"CFOREX Atlas łączy wskaźniki analizy technicznej z narzędziem do zarządzania pozycjami w MetaTrader 5, ułatwiając ocenę struktury rynku i zachowania ceny."},{"title":"Trzy specjalistyczne wskaźniki","text":"Market Signals analizuje główne swingi, sygnały odwrócenia i odniesienia z wielu interwałów; Smart Zones oznacza strefy FVG, Order Block i Breaker Block; Candle Timer pokazuje odliczanie świecy i wysyła alert dźwiękowy."},{"title":"EA Position Manager M1","text":"Position Manager M1 pomaga zarządzać już otwartymi pozycjami oraz poziomami stop-loss i take-profit. Nie otwiera samodzielnie nowych transakcji."},{"title":"Zakup i dostawa cyfrowa","text":"Proces zakupu jest prosty. Pliki pakietu są dostępne na koncie klienta po pomyślnym potwierdzeniu płatności."}],"cta":"Poznaj cały pakiet","risk":"Handel na rynkach finansowych wiąże się ze znacznym ryzykiem. Narzędzia CFOREX nie gwarantują zysków ani wyników i nie zastępują samodzielnej oceny ani zarządzania ryzykiem."},"ko":{"title":"홈","eyebrow":"CFOREX · MT5 도구","headline":"더 신중하게 거래하고 시장을 더 명확하게 읽으세요.","intro":"적절한 도구는 시장 분석을 더 명확하게 도와주지만, 좋은 의사결정에는 수요와 공급에 대한 이해, 가격 확인, 체계적인 위험 관리가 여전히 필요합니다.","sections":[{"title":"시장 지식을 뒷받침하는 도구","text":"CFOREX Atlas는 MetaTrader 5용 기술 분석 지표와 포지션 관리 도구를 함께 제공하여 시장 구조와 가격 움직임을 살펴보는 데 도움을 줍니다."},{"title":"세 가지 전문 지표","text":"Market Signals는 주요 스윙, 반전 신호 및 멀티 타임프레임 참고 정보를 분석합니다. Smart Zones는 FVG, Order Block, Breaker Block 영역을 표시하고, Candle Timer는 캔들 마감 카운트다운과 소리 알림을 제공합니다."},{"title":"Position Manager M1 EA","text":"Position Manager M1은 이미 열린 포지션과 손절 및 이익실현 수준을 관리하도록 돕습니다. 새로운 거래를 자동으로 열지 않습니다."},{"title":"구매 및 디지털 제공","text":"구매 절차는 간단합니다. 결제가 확인되면 고객 계정에서 패키지 파일을 이용할 수 있습니다."}],"cta":"전체 패키지 확인하기","risk":"금융 시장 거래에는 상당한 위험이 따릅니다. CFOREX 도구는 수익이나 특정 거래 결과를 보장하지 않으며 독립적인 판단과 위험 관리를 대신하지 않습니다."},"vi":{"title":"Trang chủ","eyebrow":"CFOREX · BỘ CÔNG CỤ MT5","headline":"Giao dịch có cân nhắc hơn. Đọc thị trường rõ ràng hơn.","intro":"Công cụ phù hợp giúp việc phân tích thị trường rõ ràng hơn, nhưng quyết định tốt vẫn cần kiến thức về cung cầu, xác nhận từ giá và quản lý rủi ro có kỷ luật.","sections":[{"title":"Công cụ dựa trên hiểu biết thị trường","text":"CFOREX Atlas kết hợp các chỉ báo phân tích kỹ thuật và công cụ quản lý vị thế dành cho MetaTrader 5, hỗ trợ quan sát cấu trúc thị trường và diễn biến giá."},{"title":"Ba chỉ báo chuyên dụng","text":"Market Signals phân tích các swing chính, tín hiệu đảo chiều và tham chiếu đa khung thời gian; Smart Zones đánh dấu vùng FVG, Order Block và Breaker Block; Candle Timer hiển thị thời gian còn lại của nến kèm cảnh báo âm thanh."},{"title":"EA Position Manager M1","text":"Position Manager M1 hỗ trợ quản lý các vị thế đã mở cùng mức cắt lỗ và chốt lời. Công cụ không tự động mở giao dịch mới."},{"title":"Mua hàng và bàn giao kỹ thuật số","text":"Quy trình mua được thiết kế đơn giản. Tệp sản phẩm sẽ có trong tài khoản khách hàng sau khi thanh toán được xác nhận."}],"cta":"Khám phá trọn bộ công cụ","risk":"Giao dịch trên thị trường tài chính tiềm ẩn rủi ro đáng kể. Công cụ CFOREX không bảo đảm lợi nhuận hay kết quả giao dịch và không thay thế đánh giá độc lập hoặc quản lý rủi ro."},"th":{"title":"หน้าแรก","eyebrow":"CFOREX · เครื่องมือ MT5","headline":"เทรดอย่างรอบคอบยิ่งขึ้น และอ่านตลาดได้ชัดเจนขึ้น","intro":"เครื่องมือที่เหมาะสมช่วยให้การวิเคราะห์ตลาดชัดเจนขึ้น แต่การตัดสินใจที่ดีต้องอาศัยความเข้าใจเรื่องอุปสงค์และอุปทาน การยืนยันจากราคา และการบริหารความเสี่ยงอย่างมีวินัย","sections":[{"title":"เครื่องมือที่ทำงานควบคู่กับความรู้ตลาด","text":"CFOREX Atlas รวมอินดิเคเตอร์วิเคราะห์ทางเทคนิคและเครื่องมือจัดการสถานะสำหรับ MetaTrader 5 เพื่อช่วยตรวจสอบโครงสร้างตลาดและพฤติกรรมราคา"},{"title":"อินดิเคเตอร์เฉพาะทางสามรายการ","text":"Market Signals วิเคราะห์สวิงหลัก สัญญาณกลับตัว และข้อมูลอ้างอิงหลายกรอบเวลา; Smart Zones ระบุโซน FVG, Order Block และ Breaker Block; Candle Timer แสดงเวลานับถอยหลังของแท่งเทียนพร้อมแจ้งเตือนด้วยเสียง"},{"title":"EA Position Manager M1","text":"Position Manager M1 ช่วยจัดการสถานะที่เปิดอยู่แล้ว รวมถึงระดับ Stop-Loss และ Take-Profit โดยจะไม่เปิดคำสั่งซื้อขายใหม่ด้วยตนเอง"},{"title":"การซื้อและการส่งมอบดิจิทัล","text":"ขั้นตอนการซื้อไม่ซับซ้อน ไฟล์ของแพ็กเกจจะพร้อมใช้งานในบัญชีลูกค้าหลังจากยืนยันการชำระเงินสำเร็จ"}],"cta":"ดูชุดเครื่องมือทั้งหมด","risk":"การซื้อขายในตลาดการเงินมีความเสี่ยงสูง เครื่องมือ CFOREX ไม่รับประกันกำไรหรือผลการซื้อขาย และไม่สามารถทดแทนการใช้วิจารณญาณหรือการบริหารความเสี่ยงของคุณได้"},"ms":{"title":"Laman Utama","eyebrow":"CFOREX · ALAT MT5","headline":"Berdagang dengan lebih bijak. Fahami pasaran dengan lebih jelas.","intro":"Alat yang sesuai menjadikan analisis pasaran lebih jelas, namun keputusan yang baik tetap memerlukan pemahaman tentang penawaran dan permintaan, pengesahan harga serta pengurusan risiko yang berdisiplin.","sections":[{"title":"Alat yang disokong pengetahuan pasaran","text":"CFOREX Atlas menghimpunkan penunjuk analisis teknikal dan alat pengurusan posisi untuk MetaTrader 5 bagi membantu menilai struktur pasaran dan gelagat harga."},{"title":"Tiga penunjuk khusus","text":"Market Signals menganalisis swing utama, isyarat pembalikan dan rujukan berbilang rangka masa; Smart Zones menandakan zon FVG, Order Block dan Breaker Block; Candle Timer memaparkan kiraan detik lilin berserta amaran bunyi."},{"title":"EA Position Manager M1","text":"Position Manager M1 membantu mengurus posisi yang telah dibuka serta paras stop-loss dan take-profit. Ia tidak membuka dagangan baharu secara automatik."},{"title":"Pembelian dan penghantaran digital","text":"Proses pembelian adalah mudah. Fail pakej tersedia dalam akaun pelanggan selepas pembayaran berjaya disahkan."}],"cta":"Terokai pakej lengkap","risk":"Dagangan dalam pasaran kewangan melibatkan risiko yang ketara. Alat CFOREX tidak menjamin keuntungan atau hasil dagangan dan tidak menggantikan pertimbangan sendiri atau pengurusan risiko."},"uk":{"title":"Головна","eyebrow":"CFOREX · ІНСТРУМЕНТИ MT5","headline":"Торгуйте обдуманіше. Читайте ринок зрозуміліше.","intro":"Правильні інструменти роблять аналіз ринку наочнішим, але виважені рішення все одно потребують знання попиту й пропозиції, підтвердження ціною та дисциплінованого управління ризиками.","sections":[{"title":"Інструменти, що спираються на знання ринку","text":"CFOREX Atlas поєднує індикатори технічного аналізу та інструмент керування позиціями для MetaTrader 5, допомагаючи оцінювати структуру ринку й поведінку ціни."},{"title":"Три спеціалізовані індикатори","text":"Market Signals аналізує основні свінги, сигнали розвороту та орієнтири кількох таймфреймів; Smart Zones позначає зони FVG, Order Block і Breaker Block; Candle Timer показує зворотний відлік свічки та подає звукове сповіщення."},{"title":"Радник Position Manager M1","text":"Position Manager M1 допомагає керувати вже відкритими позиціями та рівнями Stop Loss і Take Profit. Він не відкриває нові угоди самостійно."},{"title":"Покупка та цифрова доставка","text":"Процес покупки простий. Файли пакета стають доступними в обліковому записі клієнта після підтвердження оплати."}],"cta":"Переглянути повний комплект","risk":"Торгівля на фінансових ринках пов’язана зі значним ризиком. Інструменти CFOREX не гарантують прибутку чи результатів і не замінюють самостійного судження або управління ризиками."}}', true );
		$home_slugs = array(
			'es' => 'inicio', 'fr' => 'accueil', 'pt' => 'inicio-pt', 'ar' => 'الرئيسية',
			'ru' => 'glavnaya', 'zh' => 'shouye', 'ja' => 'home-ja', 'tr' => 'anasayfa',
			'it' => 'inizio', 'hi' => 'mukhya-prishth', 'id' => 'beranda', 'nl' => 'startpagina',
			'pl' => 'strona-glowna', 'ko' => 'home-ko', 'vi' => 'trang-chu', 'th' => 'naerk',
			'ms' => 'laman-utama', 'uk' => 'holovna',
		);
		$localized_page_copies = require __DIR__ . '/data/multilingual-page-copy.php';
		$localized_product_copies = require __DIR__ . '/data/multilingual-product-copy.php';
		foreach ( (array) $extra_home_translations as $language => $copy ) {
			$definitions['home'][ $language ] = $copy;
			if ( isset( $home_slugs[ $language ] ) ) {
				$definitions['home']['slugs'][ $language ] = $home_slugs[ $language ];
			}
		}
		$page_labels = json_decode( '{"es":["Tienda CFOREX","Acerca de CFOREX","Preguntas frecuentes","Aviso de riesgos","TIENDA OFICIAL","INFORMACIÓN DEL PRODUCTO","GESTIÓN RESPONSABLE DEL RIESGO"],"fr":["Boutique CFOREX","À propos de CFOREX","Questions fréquentes","Avertissement sur les risques","BOUTIQUE OFFICIELLE","INFORMATIONS PRODUIT","GESTION RESPONSABLE DES RISQUES"],"pt":["Loja CFOREX","Sobre a CFOREX","Perguntas frequentes","Aviso de riscos","LOJA OFICIAL","INFORMAÇÕES DO PRODUTO","GESTÃO RESPONSÁVEL DE RISCO"],"ar":["متجر CFOREX","حول CFOREX","الأسئلة الشائعة","إفصاح المخاطر","المتجر الرسمي","معلومات المنتج","إدارة المخاطر بمسؤولية"],"ru":["Магазин CFOREX","О CFOREX","Часто задаваемые вопросы","Раскрытие информации о рисках","ОФИЦИАЛЬНЫЙ МАГАЗИН","ИНФОРМАЦИЯ О ПРОДУКТЕ","ОТВЕТСТВЕННОЕ УПРАВЛЕНИЕ РИСКАМИ"],"zh":["CFOREX 商店","关于 CFOREX","常见问题","风险提示","官方商店","产品信息","负责任的风险管理"],"ja":["CFOREX ストア","CFOREX について","よくある質問","取引リスクの開示","公式ストア","製品情報","責任あるリスク管理"],"tr":["CFOREX Mağazası","CFOREX Hakkında","Sık Sorulan Sorular","Risk Bildirimi","RESMÎ MAĞAZA","ÜRÜN BİLGİLERİ","SORUMLU RİSK YÖNETİMİ"],"it":["Negozio CFOREX","Informazioni su CFOREX","Domande frequenti","Informativa sui rischi","NEGOZIO UFFICIALE","INFORMAZIONI SUL PRODOTTO","GESTIONE RESPONSABILE DEL RISCHIO"],"hi":["CFOREX स्टोर","CFOREX के बारे में","अक्सर पूछे जाने वाले प्रश्न","जोखिम प्रकटीकरण","आधिकारिक स्टोर","उत्पाद जानकारी","जिम्मेदार जोखिम प्रबंधन"],"id":["Toko CFOREX","Tentang CFOREX","Pertanyaan Umum","Pernyataan Risiko","TOKO RESMI","INFORMASI PRODUK","PENGELOLAAN RISIKO YANG BERTANGGUNG JAWAB"],"nl":["CFOREX-winkel","Over CFOREX","Veelgestelde vragen","Risicowaarschuwing","OFFICIËLE WINKEL","PRODUCTINFORMATIE","VERANTWOORD RISICOBEHEER"],"pl":["Sklep CFOREX","O CFOREX","Częste pytania","Informacja o ryzyku","OFICJALNY SKLEP","INFORMACJE O PRODUKCIE","ODPOWIEDZIALNE ZARZĄDZANIE RYZYKIEM"],"ko":["CFOREX 스토어","CFOREX 소개","자주 묻는 질문","거래 위험 고지","공식 스토어","제품 정보","책임 있는 위험 관리"],"vi":["Cửa hàng CFOREX","Giới thiệu CFOREX","Câu hỏi thường gặp","Công bố rủi ro","CỬA HÀNG CHÍNH THỨC","THÔNG TIN SẢN PHẨM","QUẢN LÝ RỦI RO CÓ TRÁCH NHIỆM"],"th":["ร้านค้า CFOREX","เกี่ยวกับ CFOREX","คำถามที่พบบ่อย","การเปิดเผยความเสี่ยง","ร้านค้าอย่างเป็นทางการ","ข้อมูลผลิตภัณฑ์","การบริหารความเสี่ยงอย่างรับผิดชอบ"],"ms":["Kedai CFOREX","Tentang CFOREX","Soalan Lazim","Pendedahan Risiko","KEDAI RASMI","MAKLUMAT PRODUK","PENGURUSAN RISIKO YANG BERTANGGUNGJAWAB"],"uk":["Магазин CFOREX","Про CFOREX","Поширені запитання","Розкриття ризиків","ОФІЦІЙНИЙ МАГАЗИН","ІНФОРМАЦІЯ ПРО ПРОДУКТ","ВІДПОВІДАЛЬНЕ УПРАВЛІННЯ РИЗИКАМИ"]}', true );
		foreach ( (array) $extra_home_translations as $language => $home_copy ) {
			$labels = isset( $page_labels[ $language ] ) ? $page_labels[ $language ] : $page_labels['es'];
			if ( isset( $localized_product_copies[ $language ] ) ) {
				$definitions['product'][ $language ] = self::localized_page_copy( $labels[0], $localized_product_copies[ $language ] );
			}
			$installation = json_decode( '{"es":["Guía de instalación","DOCUMENTACIÓN DEL PRODUCTO","Cómo empezar a usar CFOREX en MetaTrader 5","Siga la documentación incluida en el paquete y complete estos pasos para configurar cada herramienta.","1. Descargar y extraer","Descargue el paquete desde su cuenta y extraiga el archivo en una carpeta local. Revise las instrucciones y la estructura de carpetas antes de copiar los archivos.","2. Copiar los archivos a las carpetas correctas","En MetaTrader 5, seleccione Archivo → Abrir carpeta de datos. Siga la guía y copie los indicadores en MQL5/Indicators y el Expert Advisor en MQL5/Experts.","3. Actualizar el terminal","Reinicie MetaTrader 5 o actualice la ventana Navegador. Después, añada cada herramienta al gráfico correspondiente según sus instrucciones.","4. Revisar la configuración y probar","Revise los parámetros de entrada, los permisos y las notas de cada herramienta. Pruebe primero en una cuenta demo antes de considerar su uso en una cuenta real."],"fr":["Guide d’installation","DOCUMENTATION DU PRODUIT","Bien démarrer avec CFOREX sur MetaTrader 5","Consultez la documentation fournie avec le pack et suivez les étapes ci-dessous pour configurer chaque outil.","1. Télécharger et extraire","Téléchargez le pack depuis votre compte client et extrayez l’archive dans un dossier local. Lisez les instructions et vérifiez l’arborescence avant de copier les fichiers.","2. Copier les fichiers dans les bons dossiers","Dans MetaTrader 5, choisissez Fichier → Ouvrir le dossier des données. Suivez le guide et copiez les indicateurs dans MQL5/Indicators et l’Expert Advisor dans MQL5/Experts.","3. Actualiser le terminal","Redémarrez MetaTrader 5 ou actualisez la fenêtre Navigateur. Ajoutez ensuite chaque outil au graphique approprié conformément à sa documentation.","4. Vérifier les réglages et tester","Vérifiez les paramètres, les autorisations et les remarques propres à chaque outil. Effectuez d’abord des tests sur un compte démo avant toute utilisation sur un compte réel."],"pt":["Guia de instalação","DOCUMENTAÇÃO DO PRODUTO","Comece a usar o CFOREX no MetaTrader 5","Consulte a documentação incluída no pacote e siga as etapas abaixo para configurar cada ferramenta.","1. Baixar e extrair","Baixe o pacote na sua conta e extraia o arquivo para uma pasta local. Leia as instruções e confira a estrutura das pastas antes de copiar os arquivos.","2. Copiar os arquivos para as pastas corretas","No MetaTrader 5, selecione Arquivo → Abrir pasta de dados. Siga o guia e copie os indicadores para MQL5/Indicators e o Expert Advisor para MQL5/Experts.","3. Atualizar o terminal","Reinicie o MetaTrader 5 ou atualize a janela Navegador. Em seguida, adicione cada ferramenta ao gráfico correspondente conforme a documentação.","4. Verificar configurações e testar","Confira os parâmetros, as permissões e as observações de cada ferramenta. Faça testes primeiro em uma conta demo antes de considerar o uso em uma conta real."],"ar":["دليل التثبيت","وثائق المنتج","بدء استخدام CFOREX على MetaTrader 5","راجع الوثائق المرفقة بالحزمة واتبع الخطوات التالية لإعداد كل أداة.","١. تنزيل الملفات واستخراجها","نزّل الحزمة من حسابك واستخرج الأرشيف إلى مجلد محلي. راجع التعليمات وبنية المجلدات قبل نسخ الملفات.","٢. نسخ الملفات إلى المجلدات الصحيحة","في MetaTrader 5 اختر File ثم Open Data Folder. اتبع الدليل وانسخ المؤشرات إلى MQL5/Indicators والمستشار الخبير إلى MQL5/Experts.","٣. تحديث المنصة","أعد تشغيل MetaTrader 5 أو حدّث نافذة Navigator. بعد ذلك أضف كل أداة إلى الرسم البياني المناسب وفقًا لوثائقها.","٤. مراجعة الإعدادات والاختبار","راجع المدخلات والأذونات والملاحظات الخاصة بكل أداة. اختبرها أولًا في حساب تجريبي قبل التفكير في استخدامها على حساب حقيقي."],"ru":["Руководство по установке","ДОКУМЕНТАЦИЯ ПРОДУКТА","Начало работы с CFOREX в MetaTrader 5","Ознакомьтесь с документацией в комплекте и выполните следующие шаги для настройки каждого инструмента.","1. Скачать и распаковать","Скачайте комплект из личного кабинета и распакуйте архив в локальную папку. Перед копированием файлов изучите инструкцию и структуру каталогов.","2. Скопировать файлы в нужные папки","В MetaTrader 5 выберите Файл → Открыть каталог данных. Следуя инструкции, поместите индикаторы в MQL5/Indicators, а советник — в MQL5/Experts.","3. Обновить терминал","Перезапустите MetaTrader 5 или обновите окно Навигатор. Затем добавьте каждый инструмент на соответствующий график согласно документации.","4. Проверить настройки и протестировать","Проверьте входные параметры, разрешения и примечания к каждому инструменту. Сначала протестируйте его на демо-счёте, прежде чем использовать на реальном счёте."],"zh":["安装指南","产品文档","开始在 MetaTrader 5 中使用 CFOREX","请先阅读套装随附的文档，并按照以下步骤配置每项工具。","1. 下载并解压文件","从客户账户下载工具套装，并将压缩文件解压到本地文件夹。复制文件前，请先阅读说明并检查文件夹结构。","2. 将文件复制到正确目录","在 MetaTrader 5 中选择“文件 → 打开数据文件夹”。按照指南，将指标复制到 MQL5/Indicators，将 EA 复制到 MQL5/Experts。","3. 刷新交易终端","重新启动 MetaTrader 5，或刷新导航器窗口。然后按照文档说明，将每项工具添加到相应图表。","4. 检查设置并进行测试","检查输入参数、所需权限和各工具的注意事项。在考虑用于真实账户之前，请先在模拟账户中测试。"],"ja":["インストールガイド","製品ドキュメント","MetaTrader 5 で CFOREX を使い始める","パッケージに同梱されているドキュメントを確認し、各ツールを次の手順で設定してください。","1. ダウンロードと展開","お客様のアカウントからパッケージをダウンロードし、ローカルフォルダーに展開します。ファイルをコピーする前に説明書とフォルダー構成を確認してください。","2. ファイルを適切なフォルダーへコピー","MetaTrader 5 の「ファイル → データフォルダーを開く」を選択します。ガイドに従い、インジケーターを MQL5/Indicators、EA を MQL5/Experts にコピーします。","3. ターミナルを更新","MetaTrader 5 を再起動するか、ナビゲーターウィンドウを更新します。その後、説明書に従って各ツールを対応するチャートに追加してください。","4. 設定の確認とテスト","入力パラメーター、必要な権限、各ツールの注意事項を確認します。実口座での利用を検討する前に、まずデモ口座でテストしてください。"],"tr":["Kurulum Rehberi","ÜRÜN BELGELERİ","MetaTrader 5 üzerinde CFOREX kullanmaya başlayın","Paketle birlikte verilen belgeleri inceleyin ve her aracı kurmak için aşağıdaki adımları izleyin.","1. İndirme ve arşivden çıkarma","Paketi müşteri hesabınızdan indirin ve arşivi yerel bir klasöre çıkarın. Dosyaları kopyalamadan önce talimatları ve klasör yapısını inceleyin.","2. Dosyaları doğru klasörlere kopyalama","MetaTrader 5 içinde Dosya → Veri Klasörünü Aç seçeneğini kullanın. Kılavuza göre göstergeleri MQL5/Indicators, Expert Advisor dosyasını MQL5/Experts klasörüne kopyalayın.","3. Terminali yenileme","MetaTrader 5\'i yeniden başlatın veya Gezgin penceresini yenileyin. Ardından her aracı belgelerde belirtildiği gibi ilgili grafiğe ekleyin.","4. Ayarları kontrol etme ve test","Giriş parametrelerini, izinleri ve her araca ait notları inceleyin. Gerçek hesapta kullanmayı düşünmeden önce demo hesapta test yapın."],"it":["Guida all’installazione","DOCUMENTAZIONE DEL PRODOTTO","Iniziare a usare CFOREX su MetaTrader 5","Consulta la documentazione inclusa nel pacchetto e segui i passaggi seguenti per configurare ogni strumento.","1. Scaricare ed estrarre","Scarica il pacchetto dal tuo account cliente ed estrai l’archivio in una cartella locale. Prima di copiare i file, controlla le istruzioni e la struttura delle cartelle.","2. Copiare i file nelle cartelle corrette","In MetaTrader 5 seleziona File → Apri cartella dati. Segui la guida e copia gli indicatori in MQL5/Indicators e l’Expert Advisor in MQL5/Experts.","3. Aggiornare il terminale","Riavvia MetaTrader 5 oppure aggiorna la finestra Navigator. Poi aggiungi ogni strumento al grafico corrispondente secondo la documentazione.","4. Controllare le impostazioni e testare","Verifica i parametri, le autorizzazioni e le note di ogni strumento. Esegui prima i test su un conto demo, prima di valutare l’uso su un conto reale."],"hi":["इंस्टॉलेशन गाइड","उत्पाद दस्तावेज़","MetaTrader 5 पर CFOREX का उपयोग शुरू करें","पैकेज के साथ दिए गए दस्तावेज़ पढ़ें और प्रत्येक टूल को सेट करने के लिए नीचे दिए गए चरणों का पालन करें।","1. डाउनलोड और एक्सट्रैक्ट करें","अपने ग्राहक खाते से पैकेज डाउनलोड करें और फ़ाइलों को स्थानीय फ़ोल्डर में एक्सट्रैक्ट करें। कॉपी करने से पहले निर्देश और फ़ोल्डर संरचना देखें।","2. फ़ाइलों को सही फ़ोल्डर में रखें","MetaTrader 5 में File → Open Data Folder चुनें। निर्देशों के अनुसार इंडिकेटर को MQL5/Indicators और Expert Advisor को MQL5/Experts में कॉपी करें।","3. टर्मिनल को रीफ़्रेश करें","MetaTrader 5 को रीस्टार्ट करें या Navigator विंडो को रीफ़्रेश करें। फिर निर्देशों के अनुसार प्रत्येक टूल को संबंधित चार्ट पर जोड़ें।","4. सेटिंग जाँचें और परीक्षण करें","इनपुट, अनुमतियाँ और प्रत्येक टूल के नोट्स जाँचें। लाइव खाते पर उपयोग करने से पहले डेमो खाते में परीक्षण करें।"],"id":["Panduan Instalasi","DOKUMENTASI PRODUK","Mulai menggunakan CFOREX di MetaTrader 5","Baca dokumentasi yang disertakan dalam paket dan ikuti langkah berikut untuk menyiapkan setiap perangkat.","1. Unduh dan ekstrak","Unduh paket dari akun pelanggan Anda dan ekstrak arsip ke folder lokal. Periksa petunjuk dan struktur folder sebelum menyalin file.","2. Salin file ke folder yang sesuai","Di MetaTrader 5, pilih File → Open Data Folder. Ikuti panduan untuk menyalin indikator ke MQL5/Indicators dan Expert Advisor ke MQL5/Experts.","3. Segarkan terminal","Mulai ulang MetaTrader 5 atau segarkan jendela Navigator. Selanjutnya, tambahkan setiap perangkat ke grafik yang sesuai berdasarkan dokumentasi.","4. Periksa pengaturan dan uji","Periksa parameter masukan, izin, dan catatan khusus setiap perangkat. Uji terlebih dahulu di akun demo sebelum mempertimbangkan penggunaan di akun live."],"nl":["Installatiehandleiding","PRODUCTDOCUMENTATIE","Aan de slag met CFOREX in MetaTrader 5","Lees de documentatie in het pakket en volg de onderstaande stappen om elk hulpmiddel correct in te stellen.","1. Downloaden en uitpakken","Download het pakket via uw klantaccount en pak het archief uit in een lokale map. Controleer de instructies en mappenstructuur voordat u bestanden kopieert.","2. Bestanden naar de juiste mappen kopiëren","Kies in MetaTrader 5 Bestand → Gegevensmap openen. Volg de handleiding en plaats indicatoren in MQL5/Indicators en de Expert Advisor in MQL5/Experts.","3. De terminal vernieuwen","Start MetaTrader 5 opnieuw of vernieuw het Navigator-venster. Voeg daarna elk hulpmiddel volgens de documentatie toe aan de juiste grafiek.","4. Instellingen controleren en testen","Controleer invoerinstellingen, machtigingen en opmerkingen per hulpmiddel. Test eerst op een demorekening voordat u gebruik op een live rekening overweegt."],"pl":["Instrukcja instalacji","DOKUMENTACJA PRODUKTU","Rozpocznij korzystanie z CFOREX w MetaTrader 5","Zapoznaj się z dokumentacją dołączoną do pakietu i wykonaj poniższe kroki, aby skonfigurować każde narzędzie.","1. Pobranie i rozpakowanie","Pobierz pakiet z konta klienta i rozpakuj archiwum do lokalnego folderu. Przed skopiowaniem plików sprawdź instrukcję i strukturę folderów.","2. Skopiowanie plików do właściwych folderów","W MetaTrader 5 wybierz Plik → Otwórz folder danych. Zgodnie z instrukcją skopiuj wskaźniki do MQL5/Indicators, a Expert Advisor do MQL5/Experts.","3. Odświeżenie terminala","Uruchom ponownie MetaTrader 5 lub odśwież okno Nawigator. Następnie dodaj każde narzędzie do odpowiedniego wykresu zgodnie z dokumentacją.","4. Sprawdzenie ustawień i testy","Sprawdź parametry wejściowe, uprawnienia i uwagi dotyczące każdego narzędzia. Przed użyciem na rachunku rzeczywistym przetestuj je na rachunku demonstracyjnym."],"ko":["설치 안내","제품 문서","MetaTrader 5에서 CFOREX 시작하기","패키지에 포함된 문서를 확인하고 각 도구를 설정하기 위해 아래 단계를 따르세요.","1. 다운로드 및 압축 해제","고객 계정에서 패키지를 다운로드하고 로컬 폴더에 압축을 풉니다. 파일을 복사하기 전에 안내 문서와 폴더 구조를 확인하세요.","2. 파일을 올바른 폴더에 복사","MetaTrader 5에서 파일 → 데이터 폴더 열기를 선택합니다. 가이드에 따라 지표는 MQL5/Indicators에, Expert Advisor는 MQL5/Experts에 복사하세요.","3. 터미널 새로고침","MetaTrader 5를 다시 시작하거나 네비게이터 창을 새로고침합니다. 그런 다음 문서에 따라 각 도구를 해당 차트에 추가하세요.","4. 설정 확인 및 테스트","입력값, 권한 및 각 도구의 참고 사항을 확인하세요. 실제 계정에서 사용하기 전에 데모 계정에서 먼저 테스트하세요."],"vi":["Hướng dẫn cài đặt","TÀI LIỆU SẢN PHẨM","Bắt đầu sử dụng CFOREX trên MetaTrader 5","Hãy đọc tài liệu đi kèm gói sản phẩm và thực hiện các bước dưới đây để thiết lập từng công cụ.","1. Tải xuống và giải nén","Tải gói sản phẩm từ tài khoản khách hàng và giải nén vào một thư mục trên máy. Đọc hướng dẫn và kiểm tra cấu trúc thư mục trước khi sao chép tệp.","2. Sao chép tệp vào đúng thư mục","Trong MetaTrader 5, chọn File → Open Data Folder. Làm theo hướng dẫn, sao chép chỉ báo vào MQL5/Indicators và Expert Advisor vào MQL5/Experts.","3. Làm mới thiết bị đầu cuối","Khởi động lại MetaTrader 5 hoặc làm mới cửa sổ Navigator. Sau đó thêm từng công cụ vào biểu đồ phù hợp theo tài liệu.","4. Kiểm tra cài đặt và thử nghiệm","Kiểm tra tham số đầu vào, quyền cần thiết và ghi chú của từng công cụ. Hãy thử nghiệm trên tài khoản demo trước khi cân nhắc sử dụng tài khoản thật."],"th":["คู่มือการติดตั้ง","เอกสารผลิตภัณฑ์","เริ่มต้นใช้งาน CFOREX บน MetaTrader 5","อ่านเอกสารที่ให้มาพร้อมแพ็กเกจและทำตามขั้นตอนต่อไปนี้เพื่อตั้งค่าเครื่องมือแต่ละรายการ","1. ดาวน์โหลดและแตกไฟล์","ดาวน์โหลดแพ็กเกจจากบัญชีลูกค้าและแตกไฟล์ไปยังโฟลเดอร์ในเครื่อง อ่านคำแนะนำและตรวจสอบโครงสร้างโฟลเดอร์ก่อนคัดลอกไฟล์","2. คัดลอกไฟล์ไปยังโฟลเดอร์ที่ถูกต้อง","ใน MetaTrader 5 เลือก File → Open Data Folder ทำตามคู่มือและคัดลอกอินดิเคเตอร์ไปยัง MQL5/Indicators และ Expert Advisor ไปยัง MQL5/Experts","3. รีเฟรชเทอร์มินัล","เริ่ม MetaTrader 5 ใหม่หรือรีเฟรชหน้าต่าง Navigator จากนั้นเพิ่มเครื่องมือแต่ละรายการลงในกราฟที่เกี่ยวข้องตามเอกสาร","4. ตรวจสอบการตั้งค่าและทดสอบ","ตรวจสอบพารามิเตอร์ สิทธิ์การใช้งาน และหมายเหตุของแต่ละเครื่องมือ ทดสอบในบัญชีทดลองก่อนพิจารณาใช้กับบัญชีจริง"],"ms":["Panduan Pemasangan","DOKUMENTASI PRODUK","Mulakan penggunaan CFOREX pada MetaTrader 5","Baca dokumentasi yang disertakan dalam pakej dan ikuti langkah berikut untuk menyediakan setiap alat.","1. Muat turun dan ekstrak","Muat turun pakej daripada akaun pelanggan anda dan ekstrak arkib ke folder setempat. Semak arahan dan struktur folder sebelum menyalin fail.","2. Salin fail ke folder yang betul","Dalam MetaTrader 5, pilih File → Open Data Folder. Ikuti panduan untuk menyalin penunjuk ke MQL5/Indicators dan Expert Advisor ke MQL5/Experts.","3. Segarkan terminal","Mulakan semula MetaTrader 5 atau segarkan tetingkap Navigator. Kemudian tambahkan setiap alat pada carta yang berkaitan mengikut dokumentasi.","4. Semak tetapan dan uji","Semak parameter input, kebenaran dan nota khusus bagi setiap alat. Uji dahulu pada akaun demo sebelum mempertimbangkan penggunaan akaun langsung."],"uk":["Посібник зі встановлення","ДОКУМЕНТАЦІЯ ПРОДУКТУ","Початок роботи з CFOREX у MetaTrader 5","Ознайомтеся з документацією в комплекті та виконайте наведені кроки для налаштування кожного інструмента.","1. Завантаження та розпакування","Завантажте комплект з облікового запису клієнта та розпакуйте архів у локальну папку. Перед копіюванням файлів перегляньте інструкції та структуру папок.","2. Копіювання файлів у відповідні папки","У MetaTrader 5 виберіть Файл → Відкрити теку даних. За інструкцією скопіюйте індикатори до MQL5/Indicators, а радник — до MQL5/Experts.","3. Оновлення термінала","Перезапустіть MetaTrader 5 або оновіть вікно Навігатор. Потім додайте кожен інструмент до відповідного графіка згідно з документацією.","4. Перевірка налаштувань і тестування","Перевірте вхідні параметри, дозволи та примітки до кожного інструмента. Спершу протестуйте його на деморахунку, перш ніж використовувати на реальному рахунку."]}', true );
			if ( isset( $installation[ $language ] ) ) {
				$step = $installation[ $language ];
				$definitions['installation'][ $language ] = array(
					'title' => $step[0], 'eyebrow' => $step[1], 'headline' => $step[2], 'intro' => $step[3],
					'sections' => array(
						array( 'title' => $step[4], 'text' => $step[5] ),
						array( 'title' => $step[6], 'text' => $step[7] ),
						array( 'title' => $step[8], 'text' => $step[9] ),
						array( 'title' => $step[10], 'text' => $step[11] ),
					),
					'cta' => $home_copy['cta'],
					'risk' => $home_copy['risk'],
				);
			}

			if ( isset( $localized_page_copies[ $language ]['about'] ) ) {
				$definitions['about'][ $language ] = self::localized_page_copy( $labels[1], $localized_page_copies[ $language ]['about'] );
			}
			if ( isset( $localized_page_copies[ $language ]['faq'] ) ) {
				$definitions['faq'][ $language ] = self::localized_page_copy( $labels[2], $localized_page_copies[ $language ]['faq'] );
			}
			if ( isset( $localized_page_copies[ $language ]['risk'] ) ) {
				$definitions['risk-disclosure'][ $language ] = self::localized_page_copy( $labels[3], $localized_page_copies[ $language ]['risk'] );
			}
			$draft_locale_pages = json_decode( '{"es":{"contact":["Contacto CFOREX","ATENCIÓN AL CLIENTE","¿Cómo podemos ayudarle?","Para consultas sobre productos, instalación, pedidos o descargas, póngase en contacto con el equipo de soporte de CFOREX.","Soporte de producto e instalación","Incluya el número de pedido, la versión de MetaTrader 5 y una descripción clara del problema. Nunca envíe contraseñas, claves privadas ni frases de recuperación de monederos.","Contacto oficial","[cforex_support_email]","Consultar la guía de instalación","Complete los datos de contacto reales de la empresa antes de publicar esta página."],"privacy":["Política de privacidad","INFORMACIÓN LEGAL","Privacidad y protección de datos","Este documento explica cómo puede recopilarse, utilizarse, almacenarse y protegerse la información al utilizar el sitio web de CFOREX.","Responsable del tratamiento","Antes de publicar, deben añadirse el nombre legal de la empresa, la dirección postal y los datos de contacto del responsable de privacidad.","Información que puede tratarse","Pueden tratarse datos de cuenta y pedidos, correo electrónico, registros de transacciones y datos técnicos, de seguridad y diagnóstico necesarios para operar la tienda.","Proveedores de pago y servicios","Los pagos y determinados servicios se gestionan mediante proveedores externos. Solo deben compartirse los datos necesarios para crear, verificar y atender el pedido.","Derechos y solicitudes","El procedimiento para acceder, corregir o eliminar datos, limitar su tratamiento y contactar con la autoridad competente debe completarse según la jurisdicción aplicable.","Consultas sobre privacidad","Este borrador debe adaptarse a las prácticas reales de tratamiento de datos y revisarse conforme a la legislación aplicable antes de publicarse."],"terms":["Términos y condiciones","INFORMACIÓN LEGAL","Condiciones de compra y uso de CFOREX","Estas condiciones describen las reglas de uso del sitio web de CFOREX y la compra de sus productos digitales.","Datos del vendedor","Antes de publicar, deben completarse el nombre legal del vendedor, la dirección registrada, los datos de contacto y los números de registro o fiscales aplicables.","Producto y licencia","CFOREX Atlas incluye herramientas independientes para MetaTrader 5. La duración, el alcance de la licencia, los límites de uso y las actualizaciones deben coincidir con el plan mostrado durante la compra y la documentación vigente del producto.","Pedidos y pagos","Un pedido se tramita después de seleccionar el producto y facilitar los datos requeridos. El pago solo se considera confirmado cuando el proveedor de pagos lo verifica; la entrega digital se habilita tras esa confirmación.","Responsabilidad y riesgo","Ninguna herramienta garantiza beneficios ni resultados de trading. Las condiciones de responsabilidad deben ajustarse a las normas imperativas de la jurisdicción del vendedor y del consumidor.","Contactar con soporte","Este borrador requiere revisión jurídica y verificación frente a la licencia, los planes y las condiciones comerciales definitivas antes de publicarse."],"refund":["Política de reembolso y desistimiento","INFORMACIÓN LEGAL","Cancelaciones y reembolsos de contenido digital","Esta página describe cómo se revisan las solicitudes de cancelación, los reembolsos, los pagos parciales y los problemas de entrega digital.","Revisión del pedido","Para pagos fallidos o duplicados, importes incorrectos o falta de acceso a la descarga, facilite al soporte la referencia del pedido y el identificador de la transacción.","Contenido digital y derecho de desistimiento","Los derechos sobre contenido digital dependen del país del consumidor y del contrato. Cuando la ley lo exija, el consentimiento para iniciar el suministro inmediato y el reconocimiento de sus consecuencias deben registrarse correctamente en el proceso de compra.","Pagos con criptomonedas","Las transferencias por una red incorrecta, los pagos parciales o los retrasos de la red pueden requerir una revisión manual. Los reembolsos pueden verse afectados por comisiones de red y restricciones del proveedor.","Solicitar ayuda con un pedido","Este borrador debe ser revisado por un profesional jurídico antes de vender contenido digital a consumidores en las jurisdicciones correspondientes."],"imprint":["Aviso legal","INFORMACIÓN LEGAL","Identificación oficial del titular del sitio web","Esta página debe identificar al vendedor y mostrar los datos exigidos por la legislación del lugar donde está establecido y opera.","Identidad empresarial","Introduzca la denominación legal o el nombre del titular, la forma jurídica, la dirección registrada y el país de establecimiento.","Datos de contacto","Añada el correo electrónico oficial, el teléfono y los datos necesarios para notificaciones legales y atención al cliente.","Registro e información fiscal","Incluya los números de registro mercantil, identificación fiscal o IVA y los datos del representante legal cuando corresponda.","Contactar","No publique esta página hasta completar y verificar los datos reales del vendedor."]},"fr":{"contact":["Contacter CFOREX","ASSISTANCE CLIENT","Comment pouvons-nous vous aider ?","Pour toute question concernant le produit, l’installation, les commandes ou les téléchargements, contactez l’assistance CFOREX.","Assistance produit et installation","Indiquez le numéro de commande, la version de MetaTrader 5 et une description précise du problème. N’envoyez jamais de mot de passe, de clé privée ni de phrase de récupération de portefeuille.","Coordonnées officielles","[cforex_support_email]","Consulter le guide d’installation","Les véritables coordonnées de l’entreprise doivent être renseignées avant la publication de cette page."],"privacy":["Politique de confidentialité","INFORMATIONS JURIDIQUES","Confidentialité et protection des données","Ce document explique comment les informations peuvent être collectées, utilisées, conservées et protégées lors de l’utilisation du site CFOREX.","Responsable du traitement","Avant publication, le nom légal de l’entreprise, l’adresse postale et les coordonnées du responsable de la confidentialité doivent être ajoutés.","Informations susceptibles d’être traitées","Les données de compte et de commande, l’adresse e-mail, les relevés de transaction ainsi que les données techniques, de sécurité et de diagnostic nécessaires au fonctionnement de la boutique peuvent être traités.","Prestataires de paiement et de services","Les paiements et certains services sont gérés par des prestataires tiers. Seules les données nécessaires à la création, à la vérification et au traitement de la commande doivent leur être transmises.","Droits et demandes","Les modalités d’accès, de rectification ou d’effacement des données, de limitation du traitement et de contact avec l’autorité compétente doivent être complétées selon le droit applicable.","Questions sur la confidentialité","Ce projet doit être adapté aux pratiques réelles de traitement des données et vérifié au regard de la législation applicable avant publication."],"terms":["Conditions générales","INFORMATIONS JURIDIQUES","Conditions d’achat et d’utilisation de CFOREX","Ces conditions définissent les règles d’utilisation du site CFOREX et d’achat de ses produits logiciels numériques.","Informations sur le vendeur","Avant publication, le nom légal du vendeur, son adresse enregistrée, ses coordonnées et les numéros d’immatriculation ou fiscaux applicables doivent être renseignés.","Produit et licence","CFOREX Atlas regroupe des outils indépendants pour MetaTrader 5. La durée, le périmètre de la licence, les limites d’utilisation et les mises à jour doivent correspondre à l’offre présentée lors de l’achat et à la documentation actuelle du produit.","Commandes et paiement","Une commande est créée après le choix du produit et la saisie des informations requises. Le paiement n’est confirmé qu’après vérification par le prestataire ; la livraison numérique est activée après cette confirmation.","Responsabilité et risques","Aucun outil ne garantit de bénéfice ni de résultat de trading. Les clauses de responsabilité doivent respecter les règles impératives applicables au vendeur et au consommateur.","Contacter l’assistance","Ce projet doit faire l’objet d’une vérification juridique et être comparé à la licence, aux offres et aux conditions commerciales définitives avant publication."],"refund":["Politique de remboursement et de rétractation","INFORMATIONS JURIDIQUES","Annulation et remboursement de contenus numériques","Cette page explique le traitement des demandes d’annulation, des remboursements, des paiements partiels et des problèmes de livraison numérique.","Examen d’une commande","En cas de paiement échoué ou dupliqué, de montant incorrect ou d’absence d’accès au téléchargement, transmettez au support la référence de commande et l’identifiant de transaction.","Contenu numérique et droit de rétractation","Les droits relatifs au contenu numérique dépendent du pays de résidence du consommateur et du contrat. Lorsque la loi l’exige, le consentement à la fourniture immédiate et la reconnaissance de ses conséquences doivent être correctement enregistrés lors du paiement.","Paiements en cryptomonnaie","Un transfert sur un mauvais réseau, un paiement partiel ou un retard du réseau peut nécessiter un examen manuel. Les remboursements peuvent être soumis aux frais du réseau et aux limites du prestataire de paiement.","Demander de l’aide sur une commande","Ce projet doit être vérifié par un professionnel du droit avant toute vente de contenu numérique aux consommateurs dans les juridictions concernées."],"imprint":["Mentions légales","INFORMATIONS JURIDIQUES","Identification officielle de l’éditeur du site","Cette page doit identifier le vendeur et présenter les informations exigées par la législation du lieu où il est établi et exerce son activité.","Identité de l’entreprise","Indiquez la dénomination légale ou le nom du propriétaire, la forme juridique, l’adresse enregistrée et le pays d’établissement.","Coordonnées","Ajoutez l’adresse e-mail officielle, le numéro de téléphone et les coordonnées nécessaires aux notifications légales et au service client.","Registre et fiscalité","Ajoutez les numéros d’immatriculation, d’identification fiscale ou de TVA ainsi que les informations sur le représentant légal lorsque cela est requis.","Contacter","Ne publiez pas cette page avant d’avoir complété et vérifié les véritables informations du vendeur."]},"pt":{"contact":["Contato CFOREX","SUPORTE AO CLIENTE","Como podemos ajudar?","Para dúvidas sobre produtos, instalação, pedidos ou downloads, entre em contato com a equipe de suporte da CFOREX.","Suporte ao produto e à instalação","Informe o número do pedido, a versão do MetaTrader 5 e uma descrição clara do problema. Nunca envie senhas, chaves privadas ou frases de recuperação de carteiras.","Contato oficial","[cforex_support_email]","Consultar o guia de instalação","Os dados reais de contato da empresa devem ser preenchidos antes da publicação desta página."],"privacy":["Política de Privacidade","INFORMAÇÕES LEGAIS","Privacidade e proteção de dados","Este documento explica como as informações podem ser coletadas, usadas, armazenadas e protegidas durante o uso do site CFOREX.","Controlador dos dados","Antes da publicação, devem ser adicionados o nome legal da empresa, o endereço postal e os dados de contato do responsável pela privacidade.","Informações que podem ser tratadas","Dados de conta e pedidos, e-mail, registros de transações e dados técnicos, de segurança e diagnóstico necessários para operar a loja podem ser tratados.","Provedores de pagamento e serviços","Pagamentos e alguns serviços são processados por fornecedores terceirizados. Somente os dados necessários para criar, verificar e atender o pedido devem ser compartilhados.","Direitos e solicitações","O procedimento para acessar, corrigir ou excluir dados, limitar o tratamento e contatar a autoridade competente deve ser completado conforme a legislação aplicável.","Dúvidas sobre privacidade","Este rascunho deve ser ajustado às práticas reais de tratamento de dados e revisado conforme a legislação aplicável antes da publicação."],"terms":["Termos e Condições","INFORMAÇÕES LEGAIS","Condições de compra e uso da CFOREX","Estas condições descrevem as regras para usar o site CFOREX e comprar seus produtos digitais.","Informações do vendedor","Antes da publicação, informe o nome legal do vendedor, endereço registrado, dados de contato e números de registro ou fiscais aplicáveis.","Produto e licença","O CFOREX Atlas reúne ferramentas independentes para MetaTrader 5. A duração, o escopo da licença, os limites de uso e as atualizações devem corresponder ao plano exibido na compra e à documentação atual do produto.","Pedidos e pagamentos","O pedido é criado após a escolha do produto e o preenchimento dos dados necessários. O pagamento só é confirmado após a validação pelo provedor; a entrega digital é liberada depois dessa confirmação.","Responsabilidade e riscos","Nenhuma ferramenta garante lucro ou resultado de negociação. As regras de responsabilidade devem respeitar as normas obrigatórias aplicáveis ao vendedor e ao consumidor.","Falar com o suporte","Este rascunho requer revisão jurídica e conferência com a licença, os planos e as condições comerciais finais antes da publicação."],"refund":["Política de Reembolso e Desistência","INFORMAÇÕES LEGAIS","Cancelamentos e reembolsos de conteúdo digital","Esta página descreve o tratamento de pedidos de cancelamento, reembolso, pagamentos parciais e problemas de entrega digital.","Análise do pedido","Em caso de pagamento não concluído ou duplicado, valor incorreto ou falta de acesso ao download, envie ao suporte a referência do pedido e o identificador da transação.","Conteúdo digital e direito de desistência","Os direitos relativos a conteúdo digital dependem do país do consumidor e do contrato. Quando exigido por lei, o consentimento para início imediato do fornecimento e o reconhecimento de suas consequências devem ser registrados corretamente no checkout.","Pagamentos em criptomoedas","Transferências pela rede errada, pagamentos parciais ou atrasos da rede podem exigir análise manual. Reembolsos podem estar sujeitos a taxas da rede e limitações do provedor de pagamento.","Solicitar suporte sobre um pedido","Este rascunho deve ser revisado por um profissional jurídico antes da venda de conteúdo digital a consumidores nas jurisdições relevantes."],"imprint":["Aviso Legal","INFORMAÇÕES LEGAIS","Identificação oficial do responsável pelo site","Esta página deve identificar o vendedor e apresentar os dados exigidos pela legislação do local onde ele está estabelecido e opera.","Identidade empresarial","Informe o nome legal ou nome do titular, a forma jurídica, o endereço registrado e o país de estabelecimento.","Dados de contato","Adicione o e-mail oficial, telefone e os dados necessários para notificações legais e atendimento ao cliente.","Registro e informações fiscais","Inclua números de registro, identificação fiscal ou IVA e os dados do representante legal quando aplicável.","Contato","Não publique esta página antes de preencher e verificar os dados reais do vendedor."]},"ar":{"contact":["اتصل بـ CFOREX","دعم العملاء","كيف يمكننا مساعدتك؟","للاستفسارات المتعلقة بالمنتج أو التثبيت أو الطلبات أو التنزيلات، يرجى التواصل مع فريق دعم CFOREX.","دعم المنتج والتثبيت","يرجى ذكر رقم الطلب وإصدار MetaTrader 5 ووصف واضح للمشكلة. لا ترسل كلمات المرور أو المفاتيح الخاصة أو عبارات استرداد المحافظ مطلقًا.","بيانات الاتصال الرسمية","[cforex_support_email]","راجع دليل التثبيت","يجب إدخال بيانات الاتصال الحقيقية للشركة قبل نشر هذه الصفحة."],"privacy":["سياسة الخصوصية","معلومات قانونية","الخصوصية وحماية البيانات","توضح هذه الوثيقة كيفية جمع المعلومات واستخدامها وتخزينها وحمايتها عند استخدام موقع CFOREX.","مسؤول معالجة البيانات","قبل النشر، يجب إضافة الاسم القانوني للشركة والعنوان البريدي وبيانات الاتصال بمسؤول الخصوصية.","المعلومات التي قد تتم معالجتها","قد تتم معالجة بيانات الحساب والطلبات والبريد الإلكتروني وسجلات المعاملات والبيانات التقنية وبيانات الأمان والتشخيص اللازمة لتشغيل المتجر.","مزودو الدفع والخدمات","تُعالج المدفوعات وبعض الخدمات عبر مزودين خارجيين. ولا ينبغي مشاركة سوى البيانات اللازمة لإنشاء الطلب والتحقق منه وخدمته.","حقوق المستخدم والطلبات","يجب استكمال إجراءات الوصول إلى البيانات أو تصحيحها أو حذفها أو تقييد معالجتها وبيانات جهة الرقابة المختصة وفق القانون المعمول به.","استفسارات الخصوصية","هذه مسودة يجب مواءمتها مع ممارسات معالجة البيانات الفعلية ومراجعتها وفق التشريعات المعمول بها قبل النشر."],"terms":["الشروط والأحكام","معلومات قانونية","شروط شراء منتجات CFOREX واستخدامها","توضح هذه الشروط قواعد استخدام موقع CFOREX وشراء منتجاته البرمجية الرقمية.","بيانات البائع","قبل النشر، يجب إدخال الاسم القانوني للبائع والعنوان المسجل وبيانات الاتصال وأرقام التسجيل أو الضرائب المطلوبة.","المنتج والترخيص","تضم CFOREX Atlas أدوات مستقلة لمنصة MetaTrader 5. يجب أن تتوافق مدة الاستخدام ونطاق الترخيص وحدود الاستخدام والتحديثات مع الخطة المعروضة أثناء الشراء ووثائق المنتج الحالية.","الطلبات والدفع","يُنشأ الطلب بعد اختيار المنتج وإدخال البيانات المطلوبة. ولا يُعد الدفع مؤكداً إلا بعد تحقّق مزود الدفع، ويُتاح التسليم الرقمي بعد ذلك.","المسؤولية والمخاطر","لا تضمن أي أداة أرباحاً أو نتائج تداول محددة. ويجب صياغة أحكام المسؤولية بما يتوافق مع القواعد القانونية الإلزامية المطبقة على البائع والمستهلك.","التواصل مع الدعم","تتطلب هذه المسودة مراجعة قانونية ومطابقة مع الترخيص والخطط والشروط التجارية النهائية قبل النشر."],"refund":["سياسة الاسترداد والعدول","معلومات قانونية","إلغاء وعمليات استرداد المحتوى الرقمي","توضح هذه الصفحة كيفية مراجعة طلبات الإلغاء والاسترداد والمدفوعات الجزئية ومشكلات تسليم المنتجات الرقمية.","مراجعة الطلب","في حالات فشل الدفع أو تكراره أو اختلاف المبلغ أو عدم الوصول إلى التنزيل، أرسل رقم الطلب ومعرّف المعاملة إلى الدعم.","المحتوى الرقمي وحق العدول","تعتمد حقوق المستهلك المتعلقة بالمحتوى الرقمي على بلد الإقامة والعقد. وعندما يفرض القانون ذلك، يجب تسجيل الموافقة على بدء التوريد فوراً والإقرار بآثاره ضمن عملية الدفع.","مدفوعات العملات الرقمية","قد تتطلب التحويلات عبر شبكة خاطئة أو المدفوعات الجزئية أو تأخر الشبكة مراجعة يدوية. وقد تخضع عمليات الاسترداد لرسوم الشبكة وقيود مزود الدفع.","طلب المساعدة بشأن طلب","يجب أن يراجع مختص قانوني هذه المسودة قبل بيع المحتوى الرقمي للمستهلكين في البلدان المعنية."],"imprint":["بيان قانوني","معلومات قانونية","التعريف الرسمي بمالك الموقع","يجب أن تحدد هذه الصفحة هوية البائع وتعرض البيانات التي يفرضها قانون البلد الذي يعمل منه.","هوية النشاط التجاري","أدخل الاسم القانوني أو اسم المالك والشكل القانوني والعنوان المسجل وبلد التأسيس.","بيانات الاتصال","أضف البريد الإلكتروني الرسمي ورقم الهاتف وبيانات التواصل اللازمة للإشعارات القانونية وخدمة العملاء.","السجل والبيانات الضريبية","أضف أرقام السجل التجاري أو الرقم الضريبي أو رقم VAT وبيانات الممثل القانوني عند الاقتضاء.","اتصل بنا","لا تنشر هذه الصفحة قبل استكمال بيانات البائع الحقيقية والتحقق منها."]},"ru":{"contact":["Связаться с CFOREX","ПОДДЕРЖКА КЛИЕНТОВ","Чем мы можем помочь?","По вопросам продукта, установки, заказов или загрузок обратитесь в службу поддержки CFOREX.","Поддержка продукта и установки","Укажите номер заказа, версию MetaTrader 5 и понятное описание проблемы. Никогда не отправляйте пароли, закрытые ключи или фразы восстановления кошелька.","Официальные контакты","[cforex_support_email]","Открыть руководство по установке","Перед публикацией этой страницы необходимо указать реальные контактные данные компании."],"privacy":["Политика конфиденциальности","ЮРИДИЧЕСКАЯ ИНФОРМАЦИЯ","Конфиденциальность и защита данных","В документе объясняется, как информация может собираться, использоваться, храниться и защищаться при работе с сайтом CFOREX.","Оператор персональных данных","До публикации необходимо указать юридическое наименование компании, почтовый адрес и контакты ответственного за конфиденциальность.","Какие сведения могут обрабатываться","Могут обрабатываться данные аккаунта и заказов, электронная почта, записи о транзакциях, а также технические, защитные и диагностические данные, необходимые для работы магазина.","Платёжные и сервисные провайдеры","Платежи и отдельные услуги обрабатываются сторонними провайдерами. Передаваться должны только сведения, необходимые для создания, проверки и выполнения заказа.","Права пользователей и обращения","Порядок доступа, исправления и удаления данных, ограничения обработки и обращения в надзорный орган необходимо дополнить с учётом применимого законодательства.","Вопросы о конфиденциальности","Этот проект необходимо привести в соответствие с фактической обработкой данных и проверить по применимому законодательству до публикации."],"terms":["Условия использования","ЮРИДИЧЕСКАЯ ИНФОРМАЦИЯ","Условия покупки и использования продуктов CFOREX","Условия устанавливают правила использования сайта CFOREX и покупки цифровых программных продуктов.","Сведения о продавце","До публикации необходимо указать юридическое наименование продавца, зарегистрированный адрес, контакты и применимые регистрационные или налоговые номера.","Продукт и лицензия","CFOREX Atlas объединяет независимые инструменты для MetaTrader 5. Срок действия, объём лицензии, ограничения использования и обновления должны соответствовать плану, показанному при покупке, и актуальной документации продукта.","Заказы и оплата","Заказ оформляется после выбора продукта и ввода необходимых данных. Оплата считается подтверждённой только после проверки платёжным провайдером; цифровая доставка открывается после такого подтверждения.","Ответственность и риски","Ни один инструмент не гарантирует прибыль или торговый результат. Условия ответственности должны учитывать обязательные нормы, применимые к продавцу и потребителю.","Связаться с поддержкой","Перед публикацией проект необходимо проверить юридически и сверить с окончательной лицензией, тарифами и коммерческими условиями."],"refund":["Политика возврата и отказа","ЮРИДИЧЕСКАЯ ИНФОРМАЦИЯ","Отмена покупки и возврат цифрового контента","На странице описан порядок рассмотрения отмен, возвратов, частичных платежей и проблем с цифровой доставкой.","Проверка заказа","При неуспешном или повторном платеже, неверной сумме или отсутствии доступа к загрузке сообщите поддержке номер заказа и идентификатор транзакции.","Цифровой контент и право на отказ","Права потребителей в отношении цифрового контента зависят от страны проживания и договора. Когда этого требует закон, согласие на немедленное предоставление и подтверждение понимания последствий должны фиксироваться при оформлении заказа.","Платежи в криптовалюте","Перевод по неверной сети, неполная оплата или задержка сети могут потребовать ручной проверки. Возврат может зависеть от сетевых комиссий и ограничений платёжного провайдера.","Запросить помощь по заказу","До продажи цифрового контента потребителям в соответствующих юрисдикциях этот проект должен проверить юрист."],"imprint":["Юридическая информация","ЮРИДИЧЕСКАЯ ИНФОРМАЦИЯ","Официальные сведения о владельце сайта","На странице должны быть указаны продавец и сведения, предусмотренные законом страны его регистрации и деятельности.","Сведения о компании","Укажите юридическое наименование или имя владельца, организационно-правовую форму, зарегистрированный адрес и страну регистрации.","Контактные данные","Добавьте официальный адрес электронной почты, телефон и данные для юридических уведомлений и поддержки клиентов.","Регистрационные и налоговые сведения","При необходимости укажите регистрационный номер, налоговый номер или VAT ID и сведения о законном представителе.","Контакты","Не публикуйте страницу, пока реальные сведения о продавце не будут внесены и проверены."]},"zh":{"contact":["联系 CFOREX","客户支持","我们可以如何帮助您？","如有关于产品、安装、订单或下载的问题，请联系 CFOREX 客户支持团队。","产品与安装支持","请提供订单号、MetaTrader 5 版本以及清晰的问题说明。切勿发送密码、私钥或钱包恢复助记词。","官方联系方式","[cforex_support_email]","查看安装指南","发布此页面前，必须填写企业真实的联系信息。"],"privacy":["隐私政策","法律信息","隐私与数据保护","本文说明您使用 CFOREX 网站时，相关信息可能如何被收集、使用、保存和保护。","数据控制者","发布前必须填写企业法定名称、邮寄地址以及隐私事务负责人的联系方式。","可能处理的信息","为运营商店，可能会处理账户和订单信息、电子邮件、交易记录，以及必要的技术、安全和诊断数据。","支付与服务提供方","支付及部分服务由第三方提供商处理。仅应共享创建、核验和处理订单所必需的信息。","用户权利与请求","有关访问、更正、删除或限制处理个人数据的程序，以及主管监管机构的信息，必须依据适用法律补充。","隐私咨询","本草案必须根据实际数据处理方式进行调整，并在发布前按照适用法律审查。"],"terms":["条款与条件","法律信息","CFOREX 产品购买与使用条款","本条款说明使用 CFOREX 网站及购买其数字软件产品时适用的规则。","卖方信息","发布前必须填写卖方法定名称、注册地址、联系方式以及适用的注册或税务编号。","产品与许可","CFOREX Atlas 提供适用于 MetaTrader 5 的独立工具。使用期限、许可范围、使用限制和更新规则必须与购买时展示的方案及当前产品文档一致。","订单与付款","选择产品并提供所需信息后即可创建订单。只有在支付服务商完成核验后，付款才视为确认；确认后才会开放数字交付。","责任与风险","任何工具都不保证盈利或特定交易结果。责任条款必须符合对卖方和消费者适用的强制性法律规定。","联系支持","本草案在发布前必须经过法律审查，并与最终软件许可、方案和商业条款核对。"],"refund":["退款与撤销政策","法律信息","数字内容的取消与退款","本页说明如何处理取消申请、退款、部分付款以及数字产品交付问题。","订单审核","如遇付款失败或重复、金额错误或无法下载，请向支持团队提供订单编号和交易标识。","数字内容与撤销权","数字内容消费者权利取决于消费者所在国家及合同。法律要求时，必须在结账流程中有效记录立即开始提供内容的同意及其法律后果确认。","加密货币付款","错误网络转账、部分付款或网络延迟可能需要人工核查。退款可能受到网络手续费和支付服务商限制影响。","申请订单支持","向相关司法辖区的消费者销售数字内容前，本草案必须由法律专业人士审查。"],"imprint":["法律声明","法律信息","网站运营方的官方身份信息","本页应列明卖方身份以及其注册和经营所在地法律要求的信息。","企业身份","填写法定企业名称或经营者姓名、法律形式、注册地址和注册国家。","联系方式","填写官方电子邮箱、电话号码以及法律通知和客户支持所需的联系信息。","注册与税务信息","在适用情况下，填写企业登记号、税号或增值税号以及法定代表人信息。","联系","在真实卖方信息填写并核实之前，请勿发布此页面。"]},"ja":{"contact":["CFOREX へのお問い合わせ","カスタマーサポート","どのようなご用件でしょうか？","製品、インストール、注文、ダウンロードに関するお問い合わせは CFOREX サポートまでご連絡ください。","製品・インストールのサポート","注文番号、MetaTrader 5 のバージョン、問題の詳しい説明をお知らせください。パスワード、秘密鍵、ウォレットのリカバリーフレーズは絶対に送信しないでください。","公式連絡先","[cforex_support_email]","インストールガイドを見る","このページを公開する前に、事業者の実際の連絡先を入力してください。"],"privacy":["プライバシーポリシー","法的情報","プライバシーとデータ保護","本書では、CFOREX サイトの利用時に情報がどのように収集、利用、保存、保護される可能性があるかを説明します。","データ管理者","公開前に、事業者の正式名称、郵送先住所、プライバシー担当者の連絡先を記載する必要があります。","取り扱う可能性のある情報","ストアの運営に必要なアカウント・注文情報、メールアドレス、取引記録、技術情報、安全対策情報、診断データを取り扱う場合があります。","決済・サービス提供事業者","決済や一部サービスは外部事業者が処理します。注文の作成、確認、対応に必要な情報のみを共有してください。","利用者の権利と請求","個人データへのアクセス、訂正、削除、処理制限の手続きおよび管轄監督機関について、適用法に従って補足する必要があります。","プライバシーに関するお問い合わせ","この草案は実際のデータ処理方法に合わせ、公開前に適用法に照らして確認してください。"],"terms":["利用規約","法的情報","CFOREX 製品の購入・利用条件","本規約は、CFOREX ウェブサイトの利用およびデジタルソフトウェア製品の購入条件を定めます。","販売者情報","公開前に、販売者の正式名称、登記住所、連絡先、該当する登録番号または税務番号を記載してください。","製品とライセンス","CFOREX Atlas は MetaTrader 5 向けの独立したツールを提供します。利用期間、ライセンス範囲、利用制限、更新条件は購入時のプラン表示および最新の製品資料と一致させる必要があります。","注文と支払い","製品を選択し必要事項を入力すると注文が作成されます。決済事業者による確認後に支払いが確定し、その後デジタル提供が有効になります。","責任とリスク","いかなるツールも利益や特定の取引結果を保証しません。責任に関する条項は、販売者と消費者に適用される強行法規に従って定める必要があります。","サポートに連絡","公開前に、最終的なソフトウェアライセンス、プラン、商取引条件との照合および法的確認が必要です。"],"refund":["返金・解約ポリシー","法的情報","デジタルコンテンツのキャンセルと返金","このページでは、キャンセル、返金、一部支払い、デジタル提供に関する問題の取り扱いを説明します。","注文内容の確認","支払いの失敗や重複、金額の誤り、ダウンロード不可の場合は、注文番号と取引 ID をサポートにお知らせください。","デジタルコンテンツと撤回権","デジタルコンテンツに関する消費者の権利は、居住国と契約によって異なります。法律で求められる場合、即時提供への同意とその法的影響の確認を購入手続きで適切に記録する必要があります。","暗号資産での支払い","誤ったネットワークへの送金、部分的な支払い、ネットワーク遅延は手動確認が必要になる場合があります。返金はネットワーク手数料や決済事業者の制限の影響を受けることがあります。","注文について問い合わせる","該当する地域の消費者にデジタルコンテンツを販売する前に、法律専門家による確認が必要です。"],"imprint":["法的表示","法的情報","ウェブサイト運営者の正式情報","このページには、販売者および事業の登録・運営地の法律で求められる情報を掲載してください。","事業者情報","正式な事業者名または所有者名、法人形態、登記住所、登録国を記載してください。","連絡先","公式メールアドレス、電話番号、法的通知および顧客サポートに必要な連絡先を記載してください。","登録・税務情報","該当する場合、会社登録番号、税番号または VAT ID、法定代理人の情報を記載してください。","お問い合わせ","実際の販売者情報を入力し確認するまで、このページを公開しないでください。"]},"tr":{"contact":["CFOREX İletişim","MÜŞTERİ DESTEĞİ","Size nasıl yardımcı olabiliriz?","Ürün, kurulum, sipariş veya indirme sorularınız için CFOREX destek ekibiyle iletişime geçin.","Ürün ve kurulum desteği","Sipariş numaranızı, MetaTrader 5 sürümünüzü ve sorunun açık bir açıklamasını ekleyin. Parola, özel anahtar veya cüzdan kurtarma kelimelerini asla göndermeyin.","Resmî iletişim","[cforex_support_email]","Kurulum kılavuzunu inceleyin","Bu sayfa yayımlanmadan önce işletmenin gerçek iletişim bilgileri girilmelidir."],"privacy":["Gizlilik Politikası","YASAL BİLGİLER","Gizlilik ve veri koruma","Bu belge, CFOREX web sitesi kullanılırken bilgilerin nasıl toplanabileceğini, kullanılabileceğini, saklanabileceğini ve korunabileceğini açıklar.","Veri sorumlusu","Yayımlanmadan önce işletmenin yasal adı, posta adresi ve gizlilik sorumlusunun iletişim bilgileri eklenmelidir.","İşlenebilecek bilgiler","Mağazanın işletilmesi için hesap ve sipariş bilgileri, e-posta, işlem kayıtları ve gerekli teknik, güvenlik ve tanılama verileri işlenebilir.","Ödeme ve hizmet sağlayıcıları","Ödemeler ve bazı hizmetler üçüncü taraf sağlayıcılar aracılığıyla yürütülür. Yalnızca siparişin oluşturulması, doğrulanması ve yerine getirilmesi için gerekli bilgiler paylaşılmalıdır.","Kullanıcı hakları ve talepler","Verilere erişme, düzeltme, silme veya işlemeyi sınırlandırma yöntemleri ile yetkili denetim makamı, geçerli mevzuata göre tamamlanmalıdır.","Gizlilik soruları","Bu taslak gerçek veri işleme uygulamalarına uyarlanmalı ve yayımlanmadan önce geçerli mevzuata göre incelenmelidir."],"terms":["Şartlar ve Koşullar","YASAL BİLGİLER","CFOREX ürünlerinin satın alma ve kullanım şartları","Bu şartlar, CFOREX web sitesinin kullanımını ve dijital yazılım ürünlerinin satın alınmasını düzenler.","Satıcı bilgileri","Yayımlanmadan önce satıcının yasal adı, kayıtlı adresi, iletişim bilgileri ve gerekli tescil veya vergi numaraları tamamlanmalıdır.","Ürün ve lisans","CFOREX Atlas, MetaTrader 5 için bağımsız araçlar sunar. Kullanım süresi, lisans kapsamı, kullanım sınırları ve güncellemeler satın alma sırasında gösterilen planla ve güncel ürün belgeleriyle eşleşmelidir.","Sipariş ve ödeme","Ürün seçilip gerekli bilgiler girildikten sonra sipariş oluşturulur. Ödeme, ödeme sağlayıcısı tarafından doğrulandığında tamamlanır; dijital teslimat bu doğrulamadan sonra açılır.","Sorumluluk ve risk","Hiçbir araç kâr veya belirli bir işlem sonucu garanti etmez. Sorumluluk hükümleri satıcıya ve tüketiciye uygulanan emredici mevzuata uygun hazırlanmalıdır.","Destek ile iletişim","Bu taslak yayımlanmadan önce nihai yazılım lisansı, planlar ve ticari koşullarla karşılaştırılmalı ve hukuken incelenmelidir."],"refund":["İade ve Cayma Politikası","YASAL BİLGİLER","Dijital içeriklerde iptal ve iade","Bu sayfa iptal ve iade taleplerinin, kısmi ödemelerin ve dijital teslimat sorunlarının nasıl incelendiğini açıklar.","Sipariş incelemesi","Başarısız veya yinelenen ödeme, hatalı tutar ya da indirme erişimi sorunu için destek ekibine sipariş referansını ve işlem kimliğini iletin.","Dijital içerik ve cayma hakkı","Dijital içeriklere ilişkin tüketici hakları ülkeye ve sözleşmeye göre değişir. Mevzuat gerektiriyorsa, içeriğin hemen sunulmasına yönelik onay ve bunun sonuçlarının kabulü ödeme sırasında usulüne uygun kaydedilmelidir.","Kripto para ödemeleri","Yanlış ağ üzerinden yapılan transferler, eksik ödemeler veya ağ gecikmeleri manuel inceleme gerektirebilir. İadeler ağ ücretlerinden ve ödeme sağlayıcısının kısıtlamalarından etkilenebilir.","Sipariş desteği isteyin","İlgili ülkelerde tüketicilere dijital içerik satılmadan önce bu taslak bir hukuk uzmanı tarafından incelenmelidir."],"imprint":["Yasal Bildirim","YASAL BİLGİLER","Web sitesi işletmecisinin resmî kimliği","Bu sayfada satıcı ve işletmenin kayıtlı olduğu ve faaliyet gösterdiği yerde mevzuatın gerektirdiği bilgiler yer almalıdır.","İşletme kimliği","Yasal işletme veya sahip adını, tüzel kişilik türünü, kayıtlı adresi ve kuruluş ülkesini yazın.","İletişim bilgileri","Resmî e-posta adresini, telefon numarasını ve yasal bildirimler ile müşteri desteği için gerekli bilgileri ekleyin.","Tescil ve vergi bilgileri","Gerektiğinde ticaret sicil numarasını, vergi veya KDV numarasını ve yasal temsilci bilgilerini ekleyin.","İletişim","Satıcıya ait gerçek bilgiler tamamlanıp doğrulanmadan bu sayfayı yayımlamayın."]},"it":{"contact":["Contatta CFOREX","ASSISTENZA CLIENTI","Come possiamo aiutarti?","Per domande su prodotti, installazione, ordini o download, contatta il team di supporto CFOREX.","Assistenza prodotto e installazione","Indica il numero d’ordine, la versione di MetaTrader 5 e una descrizione chiara del problema. Non inviare mai password, chiavi private o frasi di recupero del wallet.","Contatti ufficiali","[cforex_support_email]","Consulta la guida all’installazione","Prima di pubblicare questa pagina è necessario inserire i recapiti reali dell’azienda."],"privacy":["Informativa sulla privacy","INFORMAZIONI LEGALI","Privacy e protezione dei dati","Questo documento spiega come le informazioni possono essere raccolte, utilizzate, conservate e protette quando si utilizza il sito CFOREX.","Titolare del trattamento","Prima della pubblicazione devono essere inseriti la ragione sociale, l’indirizzo postale e i recapiti del responsabile della privacy.","Informazioni che possono essere trattate","Possono essere trattati dati di account e ordini, indirizzo e-mail, registri delle transazioni e dati tecnici, di sicurezza e diagnostici necessari per gestire il negozio.","Fornitori di pagamento e servizi","Pagamenti e alcuni servizi sono gestiti da fornitori terzi. Devono essere condivisi solo i dati necessari a creare, verificare e gestire l’ordine.","Diritti e richieste","Le procedure per accedere, correggere o cancellare i dati, limitarne il trattamento e contattare l’autorità competente devono essere completate secondo la legge applicabile.","Richieste sulla privacy","Questa bozza deve essere adeguata alle pratiche effettive di trattamento dei dati e verificata secondo la normativa applicabile prima della pubblicazione."],"terms":["Termini e condizioni","INFORMAZIONI LEGALI","Condizioni di acquisto e utilizzo dei prodotti CFOREX","Queste condizioni disciplinano l’utilizzo del sito CFOREX e l’acquisto dei suoi prodotti software digitali.","Informazioni sul venditore","Prima della pubblicazione devono essere indicati la ragione sociale del venditore, l’indirizzo registrato, i recapiti e gli eventuali numeri di registrazione o fiscali.","Prodotto e licenza","CFOREX Atlas offre strumenti indipendenti per MetaTrader 5. Durata, ambito della licenza, limiti d’uso e aggiornamenti devono corrispondere al piano mostrato al momento dell’acquisto e alla documentazione aggiornata del prodotto.","Ordini e pagamenti","L’ordine viene creato dopo la scelta del prodotto e l’inserimento dei dati richiesti. Il pagamento è confermato solo dopo la verifica del fornitore; la consegna digitale viene attivata successivamente.","Responsabilità e rischi","Nessuno strumento garantisce profitti o risultati di trading. Le clausole di responsabilità devono rispettare le norme inderogabili applicabili al venditore e al consumatore.","Contatta il supporto","Questa bozza richiede una revisione legale e una verifica rispetto alla licenza, ai piani e alle condizioni commerciali definitive prima della pubblicazione."],"refund":["Politica di rimborso e recesso","INFORMAZIONI LEGALI","Annullamenti e rimborsi di contenuti digitali","Questa pagina descrive la gestione delle richieste di annullamento, dei rimborsi, dei pagamenti parziali e dei problemi di consegna digitale.","Verifica dell’ordine","In caso di pagamento non riuscito o duplicato, importo errato o mancato accesso al download, comunica al supporto il riferimento dell’ordine e l’identificativo della transazione.","Contenuti digitali e diritto di recesso","I diritti relativi ai contenuti digitali dipendono dal Paese del consumatore e dal contratto. Quando richiesto dalla legge, il consenso alla fornitura immediata e la presa d’atto delle conseguenze devono essere registrati correttamente al checkout.","Pagamenti in criptovaluta","Trasferimenti sulla rete errata, pagamenti parziali o ritardi della rete possono richiedere una verifica manuale. I rimborsi possono essere soggetti a commissioni di rete e limitazioni del fornitore.","Richiedi assistenza per un ordine","Questa bozza deve essere esaminata da un professionista legale prima della vendita di contenuti digitali ai consumatori nelle giurisdizioni interessate."],"imprint":["Note legali","INFORMAZIONI LEGALI","Identificazione ufficiale del gestore del sito","Questa pagina deve identificare il venditore e riportare le informazioni richieste dalla legge del luogo in cui è registrato e opera.","Identità aziendale","Inserisci la ragione sociale o il nome del titolare, la forma giuridica, l’indirizzo registrato e il Paese di stabilimento.","Contatti","Aggiungi l’indirizzo e-mail ufficiale, il numero di telefono e i recapiti necessari per comunicazioni legali e assistenza clienti.","Registrazione e dati fiscali","Quando richiesto, inserisci il numero di registrazione, il codice fiscale o la partita IVA e i dati del rappresentante legale.","Contatta","Non pubblicare questa pagina finché i dati reali del venditore non sono stati completati e verificati."]},"hi":{"contact":["CFOREX से संपर्क करें","ग्राहक सहायता","हम आपकी कैसे मदद कर सकते हैं?","उत्पाद, इंस्टॉलेशन, ऑर्डर या डाउनलोड से जुड़े प्रश्नों के लिए CFOREX सहायता टीम से संपर्क करें।","उत्पाद और इंस्टॉलेशन सहायता","अपना ऑर्डर नंबर, MetaTrader 5 संस्करण और समस्या का स्पष्ट विवरण दें। पासवर्ड, निजी कुंजी या वॉलेट रिकवरी वाक्यांश कभी न भेजें।","आधिकारिक संपर्क","[cforex_support_email]","इंस्टॉलेशन गाइड देखें","इस पृष्ठ को प्रकाशित करने से पहले व्यवसाय की वास्तविक संपर्क जानकारी भरें।"],"privacy":["गोपनीयता नीति","कानूनी जानकारी","गोपनीयता और डेटा सुरक्षा","यह दस्तावेज़ बताता है कि CFOREX वेबसाइट का उपयोग करते समय जानकारी कैसे एकत्र, उपयोग, संग्रहीत और सुरक्षित की जा सकती है।","डेटा नियंत्रक","प्रकाशन से पहले व्यवसाय का कानूनी नाम, डाक पता और गोपनीयता अधिकारी का संपर्क विवरण भरना आवश्यक है।","संभावित रूप से संसाधित जानकारी","स्टोर चलाने के लिए खाते और ऑर्डर की जानकारी, ईमेल, लेन-देन रिकॉर्ड तथा आवश्यक तकनीकी, सुरक्षा और निदान डेटा संसाधित हो सकते हैं।","भुगतान और सेवा प्रदाता","भुगतान और कुछ सेवाएँ तृतीय-पक्ष प्रदाताओं द्वारा संचालित होती हैं। केवल ऑर्डर बनाने, सत्यापित करने और पूरा करने के लिए आवश्यक जानकारी साझा करें।","उपयोगकर्ता अधिकार और अनुरोध","डेटा तक पहुँचने, उसे सुधारने या हटाने, प्रोसेसिंग सीमित करने और सक्षम नियामक प्राधिकरण से संपर्क करने की प्रक्रिया लागू कानून के अनुसार पूरी करें।","गोपनीयता संबंधी प्रश्न","प्रकाशित करने से पहले इस मसौदे को वास्तविक डेटा प्रक्रियाओं के अनुसार बदलें और लागू कानून के तहत इसकी समीक्षा कराएँ।"],"terms":["नियम और शर्तें","कानूनी जानकारी","CFOREX उत्पादों की खरीद और उपयोग की शर्तें","ये शर्तें CFOREX वेबसाइट के उपयोग और उसके डिजिटल सॉफ़्टवेयर उत्पादों की खरीद के नियम बताती हैं।","विक्रेता की जानकारी","प्रकाशन से पहले विक्रेता का कानूनी नाम, पंजीकृत पता, संपर्क विवरण और लागू पंजीकरण या कर नंबर भरें।","उत्पाद और लाइसेंस","CFOREX Atlas में MetaTrader 5 के लिए स्वतंत्र टूल शामिल हैं। अवधि, लाइसेंस का दायरा, उपयोग सीमाएँ और अपडेट खरीद के समय दिखाए गए प्लान तथा वर्तमान उत्पाद दस्तावेज़ से मेल खाने चाहिए।","ऑर्डर और भुगतान","उत्पाद चुनने और आवश्यक जानकारी देने के बाद ऑर्डर बनाया जाता है। भुगतान प्रदाता द्वारा सत्यापित होने के बाद ही भुगतान की पुष्टि होती है; उसके बाद डिजिटल डिलीवरी उपलब्ध होती है।","जिम्मेदारी और जोखिम","कोई भी टूल लाभ या किसी विशेष ट्रेडिंग परिणाम की गारंटी नहीं देता। जिम्मेदारी की शर्तें विक्रेता और उपभोक्ता पर लागू अनिवार्य कानून के अनुसार होनी चाहिए।","सहायता से संपर्क करें","प्रकाशन से पहले इस मसौदे की कानूनी समीक्षा और अंतिम लाइसेंस, योजनाओं तथा व्यावसायिक शर्तों से तुलना आवश्यक है।"],"refund":["रिफंड और वापसी नीति","कानूनी जानकारी","डिजिटल सामग्री के रद्दीकरण और रिफंड","यह पृष्ठ रद्दीकरण, रिफंड, आंशिक भुगतान और डिजिटल डिलीवरी संबंधी समस्याओं की समीक्षा की प्रक्रिया बताता है।","ऑर्डर की जाँच","असफल या दोहरे भुगतान, गलत राशि या डाउनलोड उपलब्ध न होने पर सहायता टीम को ऑर्डर संदर्भ और लेन-देन पहचान भेजें।","डिजिटल सामग्री और वापसी का अधिकार","डिजिटल सामग्री के उपभोक्ता अधिकार देश और अनुबंध पर निर्भर करते हैं। जहाँ कानून आवश्यक करे, तुरंत सामग्री उपलब्ध कराने की सहमति और उसके परिणामों की स्वीकृति चेकआउट में दर्ज होनी चाहिए।","क्रिप्टोकरेंसी भुगतान","गलत नेटवर्क पर ट्रांसफर, आंशिक भुगतान या नेटवर्क देरी के लिए मैन्युअल जाँच की आवश्यकता हो सकती है। रिफंड नेटवर्क शुल्क और भुगतान प्रदाता की सीमाओं से प्रभावित हो सकते हैं।","ऑर्डर सहायता का अनुरोध करें","संबंधित क्षेत्रों के उपभोक्ताओं को डिजिटल सामग्री बेचने से पहले इस मसौदे की कानूनी विशेषज्ञ द्वारा समीक्षा कराएँ।"],"imprint":["कानूनी सूचना","कानूनी जानकारी","वेबसाइट संचालक की आधिकारिक पहचान","इस पृष्ठ पर विक्रेता और उसके पंजीकरण तथा संचालन के स्थान के कानून द्वारा आवश्यक जानकारी दी जानी चाहिए।","व्यवसाय की पहचान","कानूनी व्यवसाय या मालिक का नाम, कानूनी स्वरूप, पंजीकृत पता और स्थापना का देश दर्ज करें।","संपर्क विवरण","आधिकारिक ईमेल, फोन नंबर और कानूनी सूचनाओं तथा ग्राहक सहायता के लिए आवश्यक संपर्क विवरण जोड़ें।","पंजीकरण और कर विवरण","जहाँ लागू हो, कंपनी पंजीकरण नंबर, कर या VAT ID तथा कानूनी प्रतिनिधि का विवरण जोड़ें।","संपर्क करें","विक्रेता की वास्तविक जानकारी पूरी और सत्यापित होने तक इस पृष्ठ को प्रकाशित न करें।"]},"id":{"contact":["Hubungi CFOREX","DUKUNGAN PELANGGAN","Bagaimana kami dapat membantu?","Untuk pertanyaan tentang produk, instalasi, pesanan, atau unduhan, hubungi tim dukungan CFOREX.","Dukungan produk dan instalasi","Sertakan nomor pesanan, versi MetaTrader 5, dan uraian masalah yang jelas. Jangan pernah mengirim kata sandi, kunci pribadi, atau frasa pemulihan dompet.","Kontak resmi","[cforex_support_email]","Lihat panduan instalasi","Informasi kontak bisnis yang sebenarnya harus diisi sebelum halaman ini diterbitkan."],"privacy":["Kebijakan Privasi","INFORMASI HUKUM","Privasi dan perlindungan data","Dokumen ini menjelaskan bagaimana informasi dapat dikumpulkan, digunakan, disimpan, dan dilindungi saat menggunakan situs CFOREX.","Pengendali data","Sebelum diterbitkan, nama hukum bisnis, alamat pos, dan kontak penanggung jawab privasi harus dilengkapi.","Informasi yang mungkin diproses","Informasi akun dan pesanan, email, catatan transaksi, serta data teknis, keamanan, dan diagnostik yang diperlukan untuk menjalankan toko dapat diproses.","Penyedia pembayaran dan layanan","Pembayaran dan layanan tertentu ditangani penyedia pihak ketiga. Hanya informasi yang diperlukan untuk membuat, memverifikasi, dan memenuhi pesanan yang boleh dibagikan.","Hak dan permintaan pengguna","Prosedur untuk mengakses, memperbaiki, atau menghapus data, membatasi pemrosesan, dan menghubungi otoritas pengawas harus dilengkapi sesuai hukum yang berlaku.","Pertanyaan privasi","Draf ini harus disesuaikan dengan praktik pemrosesan data yang sebenarnya dan ditinjau menurut hukum yang berlaku sebelum diterbitkan."],"terms":["Syarat dan Ketentuan","INFORMASI HUKUM","Ketentuan pembelian dan penggunaan produk CFOREX","Ketentuan ini menjelaskan aturan penggunaan situs CFOREX dan pembelian produk perangkat lunak digitalnya.","Informasi penjual","Sebelum diterbitkan, nama hukum penjual, alamat terdaftar, informasi kontak, serta nomor registrasi atau pajak yang berlaku harus dilengkapi.","Produk dan lisensi","CFOREX Atlas menyediakan perangkat independen untuk MetaTrader 5. Durasi, cakupan lisensi, batas penggunaan, dan pembaruan harus sesuai dengan paket yang ditampilkan saat pembelian serta dokumentasi produk terbaru.","Pesanan dan pembayaran","Pesanan dibuat setelah produk dipilih dan informasi yang diperlukan diberikan. Pembayaran dikonfirmasi hanya setelah diverifikasi penyedia pembayaran; pengiriman digital dibuka setelah konfirmasi tersebut.","Tanggung jawab dan risiko","Tidak ada perangkat yang menjamin keuntungan atau hasil trading tertentu. Ketentuan tanggung jawab harus mengikuti hukum wajib yang berlaku bagi penjual dan konsumen.","Hubungi dukungan","Draf ini perlu ditinjau secara hukum dan dicocokkan dengan lisensi perangkat lunak, paket, dan ketentuan komersial final sebelum diterbitkan."],"refund":["Kebijakan Pengembalian dan Pembatalan","INFORMASI HUKUM","Pembatalan dan pengembalian konten digital","Halaman ini menjelaskan penanganan permintaan pembatalan, pengembalian dana, pembayaran sebagian, dan masalah pengiriman digital.","Pemeriksaan pesanan","Untuk pembayaran gagal atau ganda, jumlah yang salah, atau akses unduhan yang tidak tersedia, kirim referensi pesanan dan ID transaksi ke dukungan.","Konten digital dan hak pembatalan","Hak konsumen atas konten digital bergantung pada negara tempat tinggal dan kontrak. Jika diwajibkan hukum, persetujuan untuk memulai penyediaan segera dan pengakuan atas konsekuensinya harus dicatat dalam proses checkout.","Pembayaran mata uang kripto","Transfer melalui jaringan yang salah, pembayaran sebagian, atau keterlambatan jaringan mungkin memerlukan pemeriksaan manual. Pengembalian dana dapat dipengaruhi biaya jaringan dan batasan penyedia pembayaran.","Minta bantuan pesanan","Draf ini harus ditinjau oleh profesional hukum sebelum konten digital dijual kepada konsumen di yurisdiksi terkait."],"imprint":["Pemberitahuan Hukum","INFORMASI HUKUM","Identitas resmi pengelola situs","Halaman ini harus mengidentifikasi penjual dan menampilkan informasi yang diwajibkan hukum di tempat bisnis terdaftar dan beroperasi.","Identitas bisnis","Masukkan nama hukum bisnis atau pemilik, bentuk badan hukum, alamat terdaftar, dan negara pendirian.","Informasi kontak","Tambahkan email resmi, nomor telepon, serta informasi untuk pemberitahuan hukum dan dukungan pelanggan.","Registrasi dan pajak","Jika diwajibkan, cantumkan nomor registrasi perusahaan, nomor pajak atau VAT ID, serta informasi perwakilan hukum.","Kontak","Jangan terbitkan halaman ini sebelum informasi penjual yang sebenarnya dilengkapi dan diverifikasi."]},"nl":{"contact":["Contact opnemen met CFOREX","KLANTENSERVICE","Hoe kunnen we u helpen?","Neem bij vragen over producten, installatie, bestellingen of downloads contact op met het CFOREX-supportteam.","Product- en installatieondersteuning","Vermeld uw bestelnummer, de versie van MetaTrader 5 en een duidelijke omschrijving van het probleem. Deel nooit wachtwoorden, privésleutels of herstelzinnen van wallets.","Officiële contactgegevens","[cforex_support_email]","Installatiehandleiding bekijken","De echte contactgegevens van het bedrijf moeten worden ingevuld voordat deze pagina wordt gepubliceerd."],"privacy":["Privacyverklaring","JURIDISCHE INFORMATIE","Privacy en gegevensbescherming","Dit document legt uit hoe informatie kan worden verzameld, gebruikt, opgeslagen en beschermd wanneer u de CFOREX-website gebruikt.","Verwerkingsverantwoordelijke","Vul vóór publicatie de wettelijke bedrijfsnaam, het postadres en de contactgegevens van de privacyverantwoordelijke in.","Gegevens die kunnen worden verwerkt","Account- en bestelgegevens, e-mail, transactiegegevens en noodzakelijke technische, beveiligings- en diagnosegegevens kunnen worden verwerkt om de winkel te beheren.","Betalings- en dienstverleners","Betalingen en bepaalde diensten worden door externe dienstverleners verwerkt. Deel alleen gegevens die nodig zijn om de bestelling aan te maken, te controleren en uit te voeren.","Rechten en verzoeken","De procedures voor inzage, correctie, verwijdering of beperking van gegevens en de bevoegde toezichthouder moeten volgens het toepasselijke recht worden ingevuld.","Privacyvragen","Dit concept moet worden aangepast aan de werkelijke gegevensverwerking en vóór publicatie aan de toepasselijke wetgeving worden getoetst."],"terms":["Algemene voorwaarden","JURIDISCHE INFORMATIE","Voorwaarden voor aankoop en gebruik van CFOREX-producten","Deze voorwaarden beschrijven het gebruik van de CFOREX-website en de aankoop van digitale softwareproducten.","Gegevens van de verkoper","Vul vóór publicatie de wettelijke naam, het geregistreerde adres, de contactgegevens en toepasselijke registratie- of belastingnummers van de verkoper in.","Product en licentie","CFOREX Atlas biedt zelfstandige tools voor MetaTrader 5. Looptijd, licentieomvang, gebruiksbeperkingen en updates moeten overeenkomen met het plan dat tijdens de aankoop wordt getoond en met de actuele productdocumentatie.","Bestellingen en betaling","Een bestelling wordt aangemaakt nadat een product is gekozen en de vereiste gegevens zijn ingevuld. De betaling is pas bevestigd na controle door de betalingsprovider; daarna wordt de digitale levering beschikbaar.","Aansprakelijkheid en risico","Geen enkele tool garandeert winst of een bepaald handelsresultaat. Aansprakelijkheidsbepalingen moeten voldoen aan dwingend recht dat op verkoper en consument van toepassing is.","Contact opnemen met support","Dit concept moet vóór publicatie juridisch worden beoordeeld en worden vergeleken met de definitieve licentie, plannen en commerciële voorwaarden."],"refund":["Retour- en herroepingsbeleid","JURIDISCHE INFORMATIE","Annulering en terugbetaling van digitale inhoud","Deze pagina beschrijft de behandeling van annuleringsverzoeken, terugbetalingen, gedeeltelijke betalingen en problemen met digitale levering.","Bestelling controleren","Bij mislukte of dubbele betalingen, onjuiste bedragen of ontbrekende downloadtoegang geeft u support de bestelreferentie en transactie-ID.","Digitale inhoud en herroepingsrecht","Consumentenrechten voor digitale inhoud hangen af van het land van de klant en de overeenkomst. Waar de wet dit vereist, moeten toestemming voor onmiddellijke levering en erkenning van de gevolgen daarvan tijdens het afrekenen worden vastgelegd.","Betalingen met cryptovaluta","Overboekingen via een verkeerd netwerk, gedeeltelijke betalingen of netwerkvertragingen kunnen handmatige controle vereisen. Terugbetalingen kunnen worden beïnvloed door netwerkkosten en beperkingen van de betalingsprovider.","Hulp bij een bestelling aanvragen","Laat dit concept juridisch beoordelen voordat digitale inhoud aan consumenten in de betreffende rechtsgebieden wordt verkocht."],"imprint":["Colofon","JURIDISCHE INFORMATIE","Officiële identificatie van de websitebeheerder","Deze pagina moet de verkoper identificeren en de wettelijk vereiste gegevens tonen voor de plaats waar het bedrijf is gevestigd en actief is.","Bedrijfsidentiteit","Vermeld de wettelijke bedrijfs- of eigenaarsnaam, rechtsvorm, geregistreerd adres en vestigingsland.","Contactgegevens","Voeg het officiële e-mailadres, telefoonnummer en de gegevens voor juridische kennisgevingen en klantenservice toe.","Registratie en belasting","Vermeld waar vereist het registratienummer, belasting- of btw-nummer en de gegevens van de wettelijke vertegenwoordiger.","Contact","Publiceer deze pagina pas nadat de werkelijke gegevens van de verkoper zijn ingevuld en gecontroleerd."]},"pl":{"contact":["Kontakt z CFOREX","OBSŁUGA KLIENTA","Jak możemy pomóc?","W sprawach dotyczących produktu, instalacji, zamówień lub pobierania plików skontaktuj się z pomocą techniczną CFOREX.","Pomoc dotycząca produktu i instalacji","Podaj numer zamówienia, wersję MetaTrader 5 i jasny opis problemu. Nigdy nie wysyłaj haseł, kluczy prywatnych ani fraz odzyskiwania portfela.","Oficjalne dane kontaktowe","[cforex_support_email]","Otwórz instrukcję instalacji","Przed opublikowaniem tej strony należy uzupełnić rzeczywiste dane kontaktowe firmy."],"privacy":["Polityka prywatności","INFORMACJE PRAWNE","Prywatność i ochrona danych","Ten dokument wyjaśnia, w jaki sposób informacje mogą być zbierane, wykorzystywane, przechowywane i chronione podczas korzystania z witryny CFOREX.","Administrator danych","Przed publikacją należy podać nazwę prawną firmy, adres pocztowy i dane kontaktowe osoby odpowiedzialnej za prywatność.","Informacje, które mogą być przetwarzane","W celu prowadzenia sklepu mogą być przetwarzane dane konta i zamówień, adres e-mail, rejestry transakcji oraz niezbędne dane techniczne, bezpieczeństwa i diagnostyczne.","Operatorzy płatności i usług","Płatności i niektóre usługi obsługują zewnętrzni dostawcy. Należy udostępniać wyłącznie dane niezbędne do utworzenia, weryfikacji i realizacji zamówienia.","Prawa użytkownika i żądania","Procedury dostępu do danych, ich poprawiania, usuwania lub ograniczania przetwarzania oraz dane właściwego organu nadzorczego należy uzupełnić zgodnie z obowiązującym prawem.","Pytania dotyczące prywatności","Ten projekt należy dostosować do faktycznych praktyk przetwarzania danych i sprawdzić pod kątem obowiązujących przepisów przed publikacją."],"terms":["Regulamin","INFORMACJE PRAWNE","Warunki zakupu i korzystania z produktów CFOREX","Niniejsze warunki określają zasady korzystania z witryny CFOREX oraz zakupu jej cyfrowych produktów programowych.","Dane sprzedawcy","Przed publikacją należy uzupełnić nazwę prawną sprzedawcy, zarejestrowany adres, dane kontaktowe oraz właściwe numery rejestracyjne lub podatkowe.","Produkt i licencja","CFOREX Atlas udostępnia niezależne narzędzia dla MetaTrader 5. Okres, zakres licencji, ograniczenia użytkowania i aktualizacje muszą odpowiadać planowi przedstawionemu podczas zakupu oraz aktualnej dokumentacji produktu.","Zamówienia i płatności","Zamówienie jest tworzone po wyborze produktu i podaniu wymaganych danych. Płatność jest potwierdzana dopiero po weryfikacji przez operatora płatności; po tym potwierdzeniu udostępniana jest dostawa cyfrowa.","Odpowiedzialność i ryzyko","Żadne narzędzie nie gwarantuje zysku ani określonego wyniku handlowego. Postanowienia dotyczące odpowiedzialności muszą uwzględniać bezwzględnie obowiązujące przepisy właściwe dla sprzedawcy i konsumenta.","Kontakt z pomocą","Przed publikacją projekt wymaga przeglądu prawnego oraz porównania z ostateczną licencją, planami i warunkami handlowymi."],"refund":["Polityka zwrotów i odstąpienia","INFORMACJE PRAWNE","Anulowanie i zwroty treści cyfrowych","Strona opisuje obsługę wniosków o anulowanie, zwrotów, płatności częściowych oraz problemów z dostawą cyfrową.","Weryfikacja zamówienia","W przypadku nieudanej lub podwójnej płatności, błędnej kwoty albo braku dostępu do pobierania przekaż pomocy numer zamówienia i identyfikator transakcji.","Treści cyfrowe i prawo odstąpienia","Prawa konsumenta dotyczące treści cyfrowych zależą od kraju zamieszkania i umowy. Gdy wymaga tego prawo, zgoda na natychmiastowe dostarczenie oraz potwierdzenie zrozumienia skutków muszą zostać prawidłowo zapisane w procesie płatności.","Płatności kryptowalutowe","Przelewy w niewłaściwej sieci, płatności częściowe lub opóźnienia sieci mogą wymagać ręcznej weryfikacji. Zwroty mogą podlegać opłatom sieciowym i ograniczeniom operatora płatności.","Poproś o pomoc dotyczącą zamówienia","Przed sprzedażą treści cyfrowych konsumentom w odpowiednich jurysdykcjach projekt powinien zostać sprawdzony przez prawnika."],"imprint":["Informacje prawne","INFORMACJE PRAWNE","Oficjalne dane podmiotu prowadzącego witrynę","Na stronie należy wskazać sprzedawcę i informacje wymagane przez prawo miejsca jego rejestracji i prowadzenia działalności.","Dane firmy","Podaj nazwę prawną firmy lub właściciela, formę prawną, zarejestrowany adres i kraj siedziby.","Dane kontaktowe","Dodaj oficjalny adres e-mail, numer telefonu oraz dane potrzebne do doręczeń prawnych i obsługi klienta.","Rejestracja i podatki","W stosownych przypadkach podaj numer rejestrowy firmy, numer podatkowy lub VAT oraz dane przedstawiciela prawnego.","Kontakt","Nie publikuj tej strony, dopóki rzeczywiste dane sprzedawcy nie zostaną uzupełnione i zweryfikowane."]},"ko":{"contact":["CFOREX 문의","고객 지원","무엇을 도와드릴까요?","제품, 설치, 주문 또는 다운로드에 관한 문의는 CFOREX 지원팀에 연락해 주세요.","제품 및 설치 지원","주문 번호, MetaTrader 5 버전, 문제에 대한 명확한 설명을 포함해 주세요. 비밀번호, 개인 키 또는 지갑 복구 문구는 절대 보내지 마세요.","공식 연락처","[cforex_support_email]","설치 안내 보기","이 페이지를 게시하기 전에 실제 사업자 연락처를 입력해야 합니다."],"privacy":["개인정보 처리방침","법률 정보","개인정보 보호 및 데이터 보안","이 문서는 CFOREX 웹사이트 이용 시 정보가 어떻게 수집, 사용, 저장 및 보호될 수 있는지 설명합니다.","개인정보 처리자","게시 전에 사업자의 법적 명칭, 우편 주소 및 개인정보 담당자의 연락처를 입력해야 합니다.","처리될 수 있는 정보","스토어 운영을 위해 계정 및 주문 정보, 이메일, 거래 기록과 필요한 기술·보안·진단 데이터가 처리될 수 있습니다.","결제 및 서비스 제공업체","결제와 일부 서비스는 외부 제공업체가 처리합니다. 주문 생성, 확인 및 이행에 필요한 정보만 공유해야 합니다.","이용자 권리 및 요청","데이터 열람, 정정, 삭제 또는 처리 제한 절차와 관할 감독기관 정보는 적용 법률에 따라 보완해야 합니다.","개인정보 문의","이 초안은 실제 데이터 처리 방식에 맞게 수정하고 게시 전에 적용 법률에 따라 검토해야 합니다."],"terms":["이용약관","법률 정보","CFOREX 제품 구매 및 이용 조건","본 약관은 CFOREX 웹사이트 이용과 디지털 소프트웨어 제품 구매에 관한 규칙을 설명합니다.","판매자 정보","게시 전에 판매자의 법적 명칭, 등록 주소, 연락처 및 해당 등록·세금 번호를 입력해야 합니다.","제품 및 라이선스","CFOREX Atlas는 MetaTrader 5용 독립 도구를 제공합니다. 이용 기간, 라이선스 범위, 이용 제한 및 업데이트 조건은 구매 시 표시된 플랜과 최신 제품 문서에 일치해야 합니다.","주문 및 결제","제품을 선택하고 필요한 정보를 입력하면 주문이 생성됩니다. 결제 제공업체가 확인한 후 결제가 확정되며, 이후 디지털 파일이 제공됩니다.","책임 및 위험","어떤 도구도 수익이나 특정 거래 결과를 보장하지 않습니다. 책임 조항은 판매자와 소비자에게 적용되는 강행 법규를 따라야 합니다.","지원팀 문의","게시 전에 최종 소프트웨어 라이선스, 플랜 및 상업 조건과 대조하고 법률 검토를 받아야 합니다."],"refund":["환불 및 철회 정책","법률 정보","디지털 콘텐츠 취소 및 환불","이 페이지는 취소 및 환불 요청, 부분 결제, 디지털 전달 문제의 처리 절차를 설명합니다.","주문 검토","결제 실패 또는 중복, 잘못된 금액, 다운로드 접근 문제의 경우 주문 번호와 거래 ID를 지원팀에 보내 주세요.","디지털 콘텐츠와 철회권","디지털 콘텐츠에 관한 소비자 권리는 거주 국가와 계약에 따라 다릅니다. 법률이 요구하는 경우 즉시 제공에 대한 동의와 그 결과에 대한 확인을 결제 과정에 적절히 기록해야 합니다.","암호화폐 결제","잘못된 네트워크 송금, 부분 결제 또는 네트워크 지연은 수동 검토가 필요할 수 있습니다. 환불에는 네트워크 수수료와 결제 제공업체의 제한이 적용될 수 있습니다.","주문 지원 요청","관련 관할 지역의 소비자에게 디지털 콘텐츠를 판매하기 전에 법률 전문가의 검토를 받아야 합니다."],"imprint":["법적 고지","법률 정보","웹사이트 운영자의 공식 정보","이 페이지에는 판매자와 사업 등록 및 운영 지역의 법률에서 요구하는 정보가 표시되어야 합니다.","사업자 정보","법적 사업자명 또는 소유자 이름, 법적 형태, 등록 주소 및 설립 국가를 입력하세요.","연락처","공식 이메일, 전화번호, 법적 통지 및 고객 지원에 필요한 연락처를 추가하세요.","등록 및 세금 정보","해당되는 경우 회사 등록 번호, 세금 번호 또는 VAT ID와 법적 대리인 정보를 입력하세요.","문의","실제 판매자 정보를 입력하고 확인하기 전에는 이 페이지를 게시하지 마세요."]},"vi":{"contact":["Liên hệ CFOREX","HỖ TRỢ KHÁCH HÀNG","Chúng tôi có thể giúp gì cho bạn?","Nếu có câu hỏi về sản phẩm, cài đặt, đơn hàng hoặc tải xuống, vui lòng liên hệ đội ngũ hỗ trợ CFOREX.","Hỗ trợ sản phẩm và cài đặt","Hãy cung cấp mã đơn hàng, phiên bản MetaTrader 5 và mô tả rõ vấn đề. Không bao giờ gửi mật khẩu, khóa riêng tư hoặc cụm từ khôi phục ví.","Thông tin liên hệ chính thức","[cforex_support_email]","Xem hướng dẫn cài đặt","Cần điền thông tin liên hệ thực tế của doanh nghiệp trước khi xuất bản trang này."],"privacy":["Chính sách quyền riêng tư","THÔNG TIN PHÁP LÝ","Quyền riêng tư và bảo vệ dữ liệu","Tài liệu này giải thích cách thông tin có thể được thu thập, sử dụng, lưu trữ và bảo vệ khi bạn sử dụng trang web CFOREX.","Đơn vị kiểm soát dữ liệu","Trước khi xuất bản, cần bổ sung tên pháp lý của doanh nghiệp, địa chỉ bưu chính và thông tin liên hệ của người phụ trách quyền riêng tư.","Thông tin có thể được xử lý","Thông tin tài khoản và đơn hàng, email, hồ sơ giao dịch cùng dữ liệu kỹ thuật, bảo mật và chẩn đoán cần thiết để vận hành cửa hàng có thể được xử lý.","Nhà cung cấp thanh toán và dịch vụ","Thanh toán và một số dịch vụ được xử lý bởi nhà cung cấp bên thứ ba. Chỉ chia sẻ dữ liệu cần thiết để tạo, xác minh và thực hiện đơn hàng.","Quyền của người dùng và yêu cầu","Quy trình truy cập, chỉnh sửa, xóa hoặc hạn chế xử lý dữ liệu và thông tin cơ quan giám sát có thẩm quyền phải được hoàn thiện theo luật áp dụng.","Yêu cầu về quyền riêng tư","Bản dự thảo này phải được điều chỉnh theo cách xử lý dữ liệu thực tế và rà soát theo luật áp dụng trước khi xuất bản."],"terms":["Điều khoản và điều kiện","THÔNG TIN PHÁP LÝ","Điều kiện mua và sử dụng sản phẩm CFOREX","Các điều kiện này quy định việc sử dụng trang web CFOREX và mua các sản phẩm phần mềm kỹ thuật số.","Thông tin người bán","Trước khi xuất bản, cần điền tên pháp lý, địa chỉ đăng ký, thông tin liên hệ và số đăng ký hoặc thuế áp dụng của người bán.","Sản phẩm và giấy phép","CFOREX Atlas cung cấp các công cụ độc lập cho MetaTrader 5. Thời hạn, phạm vi giấy phép, giới hạn sử dụng và cập nhật phải phù hợp với gói hiển thị khi mua và tài liệu sản phẩm hiện hành.","Đơn hàng và thanh toán","Đơn hàng được tạo sau khi chọn sản phẩm và cung cấp thông tin cần thiết. Thanh toán chỉ được xác nhận sau khi nhà cung cấp thanh toán kiểm tra; giao hàng kỹ thuật số được mở sau xác nhận đó.","Trách nhiệm và rủi ro","Không công cụ nào bảo đảm lợi nhuận hoặc kết quả giao dịch cụ thể. Điều khoản trách nhiệm phải tuân theo các quy định bắt buộc áp dụng cho người bán và người tiêu dùng.","Liên hệ hỗ trợ","Bản dự thảo cần được rà soát pháp lý và đối chiếu với giấy phép phần mềm, các gói và điều kiện thương mại cuối cùng trước khi xuất bản."],"refund":["Chính sách hoàn tiền và rút lại","THÔNG TIN PHÁP LÝ","Hủy và hoàn tiền nội dung kỹ thuật số","Trang này mô tả cách xử lý yêu cầu hủy, hoàn tiền, thanh toán một phần và sự cố giao hàng kỹ thuật số.","Kiểm tra đơn hàng","Đối với thanh toán thất bại hoặc trùng lặp, số tiền sai hoặc không thể tải xuống, hãy gửi mã đơn hàng và mã giao dịch cho bộ phận hỗ trợ.","Nội dung kỹ thuật số và quyền rút lại","Quyền của người tiêu dùng đối với nội dung kỹ thuật số phụ thuộc vào quốc gia cư trú và hợp đồng. Khi luật yêu cầu, sự đồng ý cung cấp ngay và xác nhận về hệ quả phải được ghi nhận đúng trong quy trình thanh toán.","Thanh toán bằng tiền mã hóa","Chuyển tiền sai mạng, thanh toán một phần hoặc chậm trễ mạng có thể cần kiểm tra thủ công. Việc hoàn tiền có thể chịu phí mạng và giới hạn của nhà cung cấp thanh toán.","Yêu cầu hỗ trợ đơn hàng","Bản dự thảo cần được chuyên gia pháp lý xem xét trước khi bán nội dung kỹ thuật số cho người tiêu dùng tại các khu vực liên quan."],"imprint":["Thông tin pháp lý","THÔNG TIN PHÁP LÝ","Thông tin chính thức về đơn vị vận hành trang web","Trang này phải xác định người bán và hiển thị các thông tin mà luật nơi doanh nghiệp đăng ký và hoạt động yêu cầu.","Thông tin doanh nghiệp","Nhập tên pháp lý của doanh nghiệp hoặc chủ sở hữu, loại hình pháp lý, địa chỉ đăng ký và quốc gia thành lập.","Thông tin liên hệ","Thêm email chính thức, số điện thoại và thông tin cần thiết cho thông báo pháp lý và hỗ trợ khách hàng.","Đăng ký và thuế","Khi áp dụng, hãy thêm số đăng ký doanh nghiệp, mã số thuế hoặc VAT ID và thông tin người đại diện hợp pháp.","Liên hệ","Không xuất bản trang này trước khi thông tin thực tế của người bán được điền đầy đủ và xác minh."]},"th":{"contact":["ติดต่อ CFOREX","ฝ่ายสนับสนุนลูกค้า","เราจะช่วยคุณได้อย่างไร?","หากมีคำถามเกี่ยวกับผลิตภัณฑ์ การติดตั้ง คำสั่งซื้อ หรือการดาวน์โหลด โปรดติดต่อทีมสนับสนุน CFOREX","การสนับสนุนผลิตภัณฑ์และการติดตั้ง","โปรดแจ้งหมายเลขคำสั่งซื้อ เวอร์ชัน MetaTrader 5 และอธิบายปัญหาให้ชัดเจน ห้ามส่งรหัสผ่าน คีย์ส่วนตัว หรือวลีสำหรับกู้คืนกระเป๋าเงินเด็ดขาด","ข้อมูลติดต่ออย่างเป็นทางการ","[cforex_support_email]","ดูคู่มือการติดตั้ง","ต้องกรอกข้อมูลติดต่อจริงของธุรกิจก่อนเผยแพร่หน้านี้"],"privacy":["นโยบายความเป็นส่วนตัว","ข้อมูลทางกฎหมาย","ความเป็นส่วนตัวและการคุ้มครองข้อมูล","เอกสารนี้อธิบายวิธีที่ข้อมูลอาจถูกเก็บรวบรวม ใช้งาน จัดเก็บ และปกป้องเมื่อใช้เว็บไซต์ CFOREX","ผู้ควบคุมข้อมูล","ก่อนเผยแพร่ ต้องเพิ่มชื่อนิติบุคคล ที่อยู่ไปรษณีย์ และข้อมูลติดต่อของผู้รับผิดชอบด้านความเป็นส่วนตัว","ข้อมูลที่อาจมีการประมวลผล","อาจมีการประมวลผลข้อมูลบัญชีและคำสั่งซื้อ อีเมล บันทึกธุรกรรม และข้อมูลทางเทคนิค ความปลอดภัย และการวินิจฉัยที่จำเป็นต่อการดำเนินร้านค้า","ผู้ให้บริการชำระเงินและบริการ","การชำระเงินและบริการบางส่วนดำเนินการโดยผู้ให้บริการภายนอก ควรแบ่งปันเฉพาะข้อมูลที่จำเป็นต่อการสร้าง ตรวจสอบ และดำเนินการตามคำสั่งซื้อ","สิทธิและคำขอของผู้ใช้","ต้องเติมขั้นตอนการเข้าถึง แก้ไข ลบ หรือจำกัดการประมวลผลข้อมูล รวมถึงหน่วยงานกำกับดูแลที่เกี่ยวข้องตามกฎหมายที่ใช้บังคับ","คำถามด้านความเป็นส่วนตัว","ต้องปรับร่างนี้ให้ตรงกับวิธีประมวลผลข้อมูลจริงและตรวจสอบตามกฎหมายที่เกี่ยวข้องก่อนเผยแพร่"],"terms":["ข้อกำหนดและเงื่อนไข","ข้อมูลทางกฎหมาย","เงื่อนไขการซื้อและใช้ผลิตภัณฑ์ CFOREX","เงื่อนไขนี้กำหนดหลักเกณฑ์การใช้เว็บไซต์ CFOREX และการซื้อผลิตภัณฑ์ซอฟต์แวร์ดิจิทัล","ข้อมูลผู้ขาย","ก่อนเผยแพร่ ต้องกรอกชื่อตามกฎหมาย ที่อยู่จดทะเบียน ข้อมูลติดต่อ และเลขทะเบียนหรือเลขภาษีที่เกี่ยวข้องของผู้ขาย","ผลิตภัณฑ์และใบอนุญาต","CFOREX Atlas ให้บริการเครื่องมือแยกอิสระสำหรับ MetaTrader 5 ระยะเวลา ขอบเขตใบอนุญาต ข้อจำกัดการใช้งาน และการอัปเดตต้องตรงกับแพ็กเกจที่แสดงในขั้นตอนซื้อและเอกสารผลิตภัณฑ์ฉบับปัจจุบัน","คำสั่งซื้อและการชำระเงิน","คำสั่งซื้อจะถูกสร้างหลังเลือกผลิตภัณฑ์และกรอกข้อมูลที่จำเป็น การชำระเงินจะได้รับการยืนยันเมื่อผู้ให้บริการตรวจสอบแล้ว และจึงเปิดให้ดาวน์โหลดแบบดิจิทัล","ความรับผิดและความเสี่ยง","ไม่มีเครื่องมือใดรับประกันกำไรหรือผลการซื้อขายที่เฉพาะเจาะจง เงื่อนไขความรับผิดต้องเป็นไปตามกฎหมายบังคับที่ใช้กับผู้ขายและผู้บริโภค","ติดต่อฝ่ายสนับสนุน","ร่างนี้ต้องผ่านการตรวจสอบทางกฎหมายและเปรียบเทียบกับใบอนุญาต แพ็กเกจ และเงื่อนไขทางการค้าฉบับสุดท้ายก่อนเผยแพร่"],"refund":["นโยบายคืนเงินและการยกเลิก","ข้อมูลทางกฎหมาย","การยกเลิกและคืนเงินสำหรับเนื้อหาดิจิทัล","หน้านี้อธิบายวิธีพิจารณาคำขอยกเลิก การคืนเงิน การชำระเงินบางส่วน และปัญหาการส่งมอบดิจิทัล","ตรวจสอบคำสั่งซื้อ","หากชำระเงินไม่สำเร็จหรือซ้ำซ้อน จำนวนเงินไม่ถูกต้อง หรือดาวน์โหลดไม่ได้ โปรดส่งเลขอ้างอิงคำสั่งซื้อและรหัสธุรกรรมให้ฝ่ายสนับสนุน","เนื้อหาดิจิทัลและสิทธิในการยกเลิก","สิทธิผู้บริโภคเกี่ยวกับเนื้อหาดิจิทัลขึ้นอยู่กับประเทศที่พำนักและสัญญา หากกฎหมายกำหนด ต้องบันทึกความยินยอมให้เริ่มส่งมอบทันทีและการรับทราบผลทางกฎหมายในขั้นตอนชำระเงิน","การชำระเงินด้วยคริปโทเคอร์เรนซี","การโอนผ่านเครือข่ายผิด การชำระเงินบางส่วน หรือความล่าช้าของเครือข่ายอาจต้องตรวจสอบด้วยตนเอง การคืนเงินอาจได้รับผลจากค่าธรรมเนียมเครือข่ายและข้อจำกัดของผู้ให้บริการ","ขอความช่วยเหลือเกี่ยวกับคำสั่งซื้อ","ควรให้ผู้เชี่ยวชาญด้านกฎหมายตรวจสอบร่างนี้ก่อนจำหน่ายเนื้อหาดิจิทัลแก่ผู้บริโภคในเขตอำนาจที่เกี่ยวข้อง"],"imprint":["ประกาศทางกฎหมาย","ข้อมูลทางกฎหมาย","ข้อมูลอย่างเป็นทางการของผู้ดำเนินเว็บไซต์","หน้านี้ต้องระบุผู้ขายและแสดงข้อมูลที่กฎหมายของสถานที่จดทะเบียนและดำเนินธุรกิจกำหนด","ข้อมูลธุรกิจ","กรอกชื่อนิติบุคคลหรือเจ้าของ รูปแบบนิติบุคคล ที่อยู่จดทะเบียน และประเทศที่จัดตั้ง","ข้อมูลติดต่อ","เพิ่มอีเมลทางการ หมายเลขโทรศัพท์ และข้อมูลที่จำเป็นสำหรับการแจ้งทางกฎหมายและการสนับสนุนลูกค้า","ข้อมูลทะเบียนและภาษี","เมื่อจำเป็น ให้เพิ่มเลขทะเบียนบริษัท เลขภาษีหรือ VAT ID และข้อมูลผู้แทนโดยชอบด้วยกฎหมาย","ติดต่อ","ห้ามเผยแพร่หน้านี้จนกว่าจะกรอกและตรวจสอบข้อมูลผู้ขายจริงครบถ้วน"]},"ms":{"contact":["Hubungi CFOREX","SOKONGAN PELANGGAN","Bagaimanakah kami boleh membantu?","Untuk pertanyaan tentang produk, pemasangan, pesanan atau muat turun, hubungi pasukan sokongan CFOREX.","Sokongan produk dan pemasangan","Sertakan nombor pesanan, versi MetaTrader 5 dan penerangan masalah yang jelas. Jangan sekali-kali menghantar kata laluan, kunci peribadi atau frasa pemulihan dompet.","Maklumat hubungan rasmi","[cforex_support_email]","Lihat panduan pemasangan","Maklumat hubungan perniagaan yang sebenar mesti dilengkapkan sebelum halaman ini diterbitkan."],"privacy":["Dasar Privasi","MAKLUMAT UNDANG-UNDANG","Privasi dan perlindungan data","Dokumen ini menerangkan cara maklumat boleh dikumpul, digunakan, disimpan dan dilindungi apabila menggunakan laman CFOREX.","Pengawal data","Sebelum diterbitkan, nama sah perniagaan, alamat surat-menyurat dan maklumat hubungan pegawai privasi mesti dilengkapkan.","Maklumat yang mungkin diproses","Maklumat akaun dan pesanan, e-mel, rekod transaksi serta data teknikal, keselamatan dan diagnostik yang diperlukan untuk mengendalikan kedai boleh diproses.","Penyedia pembayaran dan perkhidmatan","Pembayaran dan perkhidmatan tertentu dikendalikan penyedia pihak ketiga. Hanya maklumat yang diperlukan untuk membuat, mengesahkan dan memenuhi pesanan patut dikongsi.","Hak dan permintaan pengguna","Prosedur untuk mengakses, membetulkan, memadam atau mengehadkan pemprosesan data serta maklumat pihak berkuasa penyeliaan mesti dilengkapkan mengikut undang-undang terpakai.","Pertanyaan privasi","Draf ini mesti disesuaikan dengan amalan pemprosesan data sebenar dan disemak menurut undang-undang terpakai sebelum diterbitkan."],"terms":["Terma dan Syarat","MAKLUMAT UNDANG-UNDANG","Syarat pembelian dan penggunaan produk CFOREX","Syarat ini menerangkan peraturan penggunaan laman CFOREX dan pembelian produk perisian digitalnya.","Maklumat penjual","Sebelum diterbitkan, nama sah penjual, alamat berdaftar, maklumat hubungan dan nombor pendaftaran atau cukai yang berkaitan mesti dilengkapkan.","Produk dan lesen","CFOREX Atlas menyediakan alat kendiri untuk MetaTrader 5. Tempoh, skop lesen, had penggunaan dan kemas kini mesti sepadan dengan pelan yang dipaparkan semasa pembelian serta dokumentasi produk terkini.","Pesanan dan pembayaran","Pesanan dibuat selepas produk dipilih dan maklumat yang diperlukan diberikan. Pembayaran hanya disahkan selepas penyedia pembayaran membuat pengesahan; penghantaran digital dibuka selepas itu.","Liabiliti dan risiko","Tiada alat menjamin keuntungan atau hasil dagangan tertentu. Peruntukan liabiliti mesti mematuhi undang-undang mandatori yang terpakai kepada penjual dan pengguna.","Hubungi sokongan","Draf ini perlu disemak dari segi undang-undang dan dibandingkan dengan lesen, pelan dan syarat komersial akhir sebelum diterbitkan."],"refund":["Dasar Bayaran Balik dan Pembatalan","MAKLUMAT UNDANG-UNDANG","Pembatalan dan bayaran balik kandungan digital","Halaman ini menerangkan cara permintaan pembatalan, bayaran balik, pembayaran separa dan masalah penghantaran digital dikendalikan.","Semakan pesanan","Bagi pembayaran gagal atau berganda, amaun salah atau akses muat turun tiada, berikan rujukan pesanan dan ID transaksi kepada sokongan.","Kandungan digital dan hak pembatalan","Hak pengguna terhadap kandungan digital bergantung pada negara kediaman dan kontrak. Apabila diwajibkan undang-undang, persetujuan untuk bekalan segera dan pengakuan tentang akibatnya mesti direkodkan semasa pembayaran.","Pembayaran mata wang kripto","Pemindahan melalui rangkaian yang salah, pembayaran separa atau kelewatan rangkaian mungkin memerlukan semakan manual. Bayaran balik mungkin tertakluk pada fi rangkaian dan had penyedia pembayaran.","Minta bantuan pesanan","Draf ini mesti disemak oleh profesional undang-undang sebelum kandungan digital dijual kepada pengguna dalam bidang kuasa berkaitan."],"imprint":["Notis Undang-undang","MAKLUMAT UNDANG-UNDANG","Pengenalan rasmi pengendali laman web","Halaman ini mesti mengenal pasti penjual dan memaparkan maklumat yang diwajibkan undang-undang di tempat perniagaan didaftarkan dan beroperasi.","Identiti perniagaan","Masukkan nama sah perniagaan atau pemilik, bentuk undang-undang, alamat berdaftar dan negara penubuhan.","Maklumat hubungan","Tambahkan e-mel rasmi, nombor telefon dan maklumat yang diperlukan untuk notis undang-undang serta sokongan pelanggan.","Pendaftaran dan cukai","Jika berkenaan, masukkan nombor pendaftaran syarikat, nombor cukai atau VAT ID serta maklumat wakil sah.","Hubungi","Jangan terbitkan halaman ini sehingga maklumat sebenar penjual dilengkapkan dan disahkan."]},"uk":{"contact":["Зв’язатися з CFOREX","ПІДТРИМКА КЛІЄНТІВ","Чим можемо допомогти?","Із запитаннями щодо продукту, встановлення, замовлень або завантажень звертайтеся до служби підтримки CFOREX.","Підтримка продукту та встановлення","Укажіть номер замовлення, версію MetaTrader 5 і чіткий опис проблеми. Ніколи не надсилайте паролі, приватні ключі чи фрази відновлення гаманця.","Офіційні контакти","[cforex_support_email]","Переглянути посібник зі встановлення","Перед публікацією цієї сторінки потрібно вказати справжні контактні дані компанії."],"privacy":["Політика конфіденційності","ЮРИДИЧНА ІНФОРМАЦІЯ","Конфіденційність і захист даних","У документі пояснюється, як інформація може збиратися, використовуватися, зберігатися та захищатися під час використання сайту CFOREX.","Володілець даних","До публікації потрібно вказати юридичну назву компанії, поштову адресу та контакти відповідального за конфіденційність.","Інформація, що може оброблятися","Для роботи магазину можуть оброблятися дані облікового запису й замовлень, електронна пошта, записи транзакцій, а також необхідні технічні, безпекові та діагностичні дані.","Платіжні та сервісні провайдери","Платежі та окремі послуги обробляють сторонні провайдери. Передавати слід лише дані, необхідні для створення, перевірки та виконання замовлення.","Права користувачів і запити","Процедури доступу до даних, їх виправлення, видалення або обмеження обробки та відомості про компетентний наглядовий орган потрібно доповнити згідно із застосовним законом.","Питання конфіденційності","Цей проєкт потрібно узгодити з фактичними практиками обробки даних і перевірити відповідно до застосовного законодавства до публікації."],"terms":["Умови використання","ЮРИДИЧНА ІНФОРМАЦІЯ","Умови придбання та використання продуктів CFOREX","Ці умови визначають правила користування сайтом CFOREX і придбання його цифрових програмних продуктів.","Відомості про продавця","До публікації потрібно вказати юридичну назву продавця, зареєстровану адресу, контакти та відповідні реєстраційні або податкові номери.","Продукт і ліцензія","CFOREX Atlas пропонує незалежні інструменти для MetaTrader 5. Строк дії, обсяг ліцензії, обмеження використання й оновлення мають відповідати плану, показаному під час придбання, та актуальній документації продукту.","Замовлення й оплата","Замовлення створюється після вибору продукту та надання необхідних даних. Оплата підтверджується лише після перевірки платіжним провайдером; після цього відкривається цифрова доставка.","Відповідальність і ризики","Жоден інструмент не гарантує прибутку або певного торгового результату. Положення про відповідальність мають відповідати обов’язковим нормам, застосовним до продавця та споживача.","Звернутися до підтримки","До публікації цей проєкт потрібно перевірити юридично та звірити з остаточною ліцензією, планами й комерційними умовами."],"refund":["Політика повернення та відмови","ЮРИДИЧНА ІНФОРМАЦІЯ","Скасування та повернення цифрового контенту","На сторінці описано розгляд запитів на скасування, повернення, часткових платежів і проблем із цифровою доставкою.","Перевірка замовлення","У разі невдалого або повторного платежу, неправильної суми чи відсутності доступу до завантаження надішліть підтримці номер замовлення та ідентифікатор транзакції.","Цифровий контент і право на відмову","Права споживача щодо цифрового контенту залежать від країни проживання та договору. Коли цього вимагає закон, згоду на негайне надання та підтвердження розуміння наслідків потрібно належно зафіксувати під час оплати.","Платежі криптовалютою","Переказ через неправильну мережу, часткова оплата або затримка мережі можуть потребувати ручної перевірки. На повернення можуть впливати мережеві комісії та обмеження платіжного провайдера.","Запитати допомогу щодо замовлення","Перед продажем цифрового контенту споживачам у відповідних юрисдикціях цей проєкт має перевірити юрист."],"imprint":["Юридична інформація","ЮРИДИЧНА ІНФОРМАЦІЯ","Офіційні відомості про власника сайту","На сторінці потрібно вказати продавця та відомості, яких вимагає законодавство місця його реєстрації й діяльності.","Дані про компанію","Укажіть юридичну назву компанії або власника, організаційно-правову форму, зареєстровану адресу та країну реєстрації.","Контактні дані","Додайте офіційну електронну пошту, номер телефону та дані для юридичних повідомлень і підтримки клієнтів.","Реєстраційні та податкові дані","За потреби вкажіть реєстраційний номер компанії, податковий номер або VAT ID і дані законного представника.","Контакти","Не публікуйте цю сторінку, доки справжні відомості про продавця не буде заповнено й перевірено."]}}', true );
			if ( isset( $draft_locale_pages[ $language ] ) ) {
				$draft = $draft_locale_pages[ $language ];
				$definitions['contact'][ $language ] = array(
					'title' => $draft['contact'][0], 'eyebrow' => $draft['contact'][1], 'headline' => $draft['contact'][2], 'intro' => $draft['contact'][3],
					'sections' => array(
						array( 'title' => $draft['contact'][4], 'text' => $draft['contact'][5] ),
						array( 'title' => $draft['contact'][6], 'text' => $draft['contact'][7] ),
					),
					'cta' => $draft['contact'][8], 'risk' => $draft['contact'][9],
				);
				$definitions['privacy-policy'][ $language ] = array(
					'title' => $draft['privacy'][0], 'eyebrow' => $draft['privacy'][1], 'headline' => $draft['privacy'][2], 'intro' => $draft['privacy'][3],
					'sections' => array(
						array( 'title' => $draft['privacy'][4], 'text' => $draft['privacy'][5] ),
						array( 'title' => $draft['privacy'][6], 'text' => $draft['privacy'][7] ),
						array( 'title' => $draft['privacy'][8], 'text' => $draft['privacy'][9] ),
						array( 'title' => $draft['privacy'][10], 'text' => $draft['privacy'][11] ),
					),
					'cta' => $draft['privacy'][12], 'risk' => $draft['privacy'][13],
				);
				$definitions['terms'][ $language ] = array(
					'title' => $draft['terms'][0], 'eyebrow' => $draft['terms'][1], 'headline' => $draft['terms'][2], 'intro' => $draft['terms'][3],
					'sections' => array(
						array( 'title' => $draft['terms'][4], 'text' => $draft['terms'][5] ),
						array( 'title' => $draft['terms'][6], 'text' => $draft['terms'][7] ),
						array( 'title' => $draft['terms'][8], 'text' => $draft['terms'][9] ),
						array( 'title' => $draft['terms'][10], 'text' => $draft['terms'][11] ),
					),
					'cta' => $draft['terms'][12], 'risk' => $draft['terms'][13],
				);
				$definitions['refund-policy'][ $language ] = array(
					'title' => $draft['refund'][0], 'eyebrow' => $draft['refund'][1], 'headline' => $draft['refund'][2], 'intro' => $draft['refund'][3],
					'sections' => array(
						array( 'title' => $draft['refund'][4], 'text' => $draft['refund'][5] ),
						array( 'title' => $draft['refund'][6], 'text' => $draft['refund'][7] ),
						array( 'title' => $draft['refund'][8], 'text' => $draft['refund'][9] ),
					),
					'cta' => $draft['refund'][10], 'risk' => $draft['refund'][11],
				);
				$definitions['imprint'][ $language ] = array(
					'title' => $draft['imprint'][0], 'eyebrow' => $draft['imprint'][1], 'headline' => $draft['imprint'][2], 'intro' => $draft['imprint'][3],
					'sections' => array(
						array( 'title' => $draft['imprint'][4], 'text' => $draft['imprint'][5] ),
						array( 'title' => $draft['imprint'][6], 'text' => $draft['imprint'][7] ),
						array( 'title' => $draft['imprint'][8], 'text' => $draft['imprint'][9] ),
					),
					'cta' => $draft['imprint'][10], 'risk' => $draft['imprint'][11],
				);
			}

		}
		$lifetime_terms_copy = array(
			'es' => 'CFOREX Atlas se adquiere con un único pago. El acceso a la versión comprada es permanente y no requiere suscripción ni renovación periódica. El alcance de uso, los derechos de propiedad intelectual y la política de actualizaciones deben completarse y revisarse legalmente antes de publicar.',
			'fr' => 'CFOREX Atlas est acquis en un seul paiement. L’accès à la version achetée est permanent et ne nécessite ni abonnement ni renouvellement périodique. Le périmètre d’utilisation, les droits de propriété intellectuelle et la politique de mises à jour doivent être précisés et vérifiés juridiquement avant publication.',
			'pt' => 'O CFOREX Atlas é adquirido com um único pagamento. O acesso à versão comprada é permanente e não exige assinatura nem renovação periódica. O âmbito de utilização, os direitos de propriedade intelectual e a política de atualizações devem ser definidos e revistos juridicamente antes da publicação.',
			'ar' => 'يُشترى CFOREX Atlas بدفعة واحدة. الوصول إلى الإصدار الذي تم شراؤه دائم ولا يتطلب اشتراكًا أو تجديدًا دوريًا. يجب استكمال نطاق الاستخدام وحقوق الملكية الفكرية وسياسة التحديثات ومراجعتها قانونيًا قبل النشر.',
			'ru' => 'CFOREX Atlas приобретается одним платежом. Доступ к купленной версии является постоянным и не требует подписки или периодического продления. Объём использования, права интеллектуальной собственности и политика обновлений должны быть уточнены и проверены юристом до публикации.',
			'zh' => 'CFOREX Atlas 采用一次性付款方式购买。已购版本可永久访问，无需订阅或定期续费。使用范围、知识产权和更新政策应在发布前明确并经过法律审查。',
			'ja' => 'CFOREX Atlas は一度のお支払いで購入できます。購入したバージョンへのアクセスは永続的で、サブスクリプションや定期更新は不要です。利用範囲、知的財産権、更新方針は公開前に明確化し、法的確認を行う必要があります。',
			'tr' => 'CFOREX Atlas tek seferlik ödeme ile satın alınır. Satın alınan sürüme erişim kalıcıdır; abonelik veya dönemsel yenileme gerekmez. Kullanım kapsamı, fikrî mülkiyet hakları ve güncelleme politikası yayımlanmadan önce tamamlanmalı ve hukuken incelenmelidir.',
			'it' => 'CFOREX Atlas si acquista con un unico pagamento. L’accesso alla versione acquistata è permanente e non richiede abbonamenti o rinnovi periodici. L’ambito d’uso, i diritti di proprietà intellettuale e la politica degli aggiornamenti devono essere definiti e verificati legalmente prima della pubblicazione.',
			'hi' => 'CFOREX Atlas का भुगतान केवल एक बार किया जाता है। खरीदे गए संस्करण तक पहुँच स्थायी है और किसी सदस्यता या नियमित नवीनीकरण की आवश्यकता नहीं है। उपयोग का दायरा, बौद्धिक संपदा अधिकार और अपडेट नीति प्रकाशन से पहले स्पष्ट करके कानूनी रूप से जाँची जानी चाहिए।',
			'id' => 'CFOREX Atlas dibeli dengan satu kali pembayaran. Akses ke versi yang dibeli bersifat permanen dan tidak memerlukan langganan atau perpanjangan berkala. Cakupan penggunaan, hak kekayaan intelektual, dan kebijakan pembaruan harus diperjelas serta ditinjau secara hukum sebelum diterbitkan.',
			'nl' => 'CFOREX Atlas wordt met één eenmalige betaling aangeschaft. Toegang tot de gekochte versie is permanent en vereist geen abonnement of periodieke verlenging. De gebruiksomvang, intellectuele-eigendomsrechten en het updatebeleid moeten vóór publicatie worden vastgelegd en juridisch worden beoordeeld.',
			'pl' => 'CFOREX Atlas jest kupowany za jednorazową opłatą. Dostęp do zakupionej wersji jest stały i nie wymaga subskrypcji ani okresowego odnawiania. Zakres użytkowania, prawa własności intelektualnej i zasady aktualizacji należy określić oraz poddać weryfikacji prawnej przed publikacją.',
			'ko' => 'CFOREX Atlas는 일회성 결제로 구매합니다. 구매한 버전에 대한 이용 권한은 영구적이며 구독이나 정기 갱신이 필요하지 않습니다. 사용 범위, 지식재산권 및 업데이트 정책은 공개 전에 명확히 정하고 법률 검토를 받아야 합니다.',
			'vi' => 'CFOREX Atlas được mua bằng một khoản thanh toán duy nhất. Quyền truy cập vào phiên bản đã mua là lâu dài, không cần đăng ký hay gia hạn định kỳ. Phạm vi sử dụng, quyền sở hữu trí tuệ và chính sách cập nhật phải được xác định và rà soát pháp lý trước khi công bố.',
			'th' => 'CFOREX Atlas ซื้อด้วยการชำระเงินครั้งเดียว การเข้าถึงเวอร์ชันที่ซื้อเป็นแบบถาวรและไม่ต้องสมัครสมาชิกหรือต่ออายุเป็นระยะ ต้องกำหนดขอบเขตการใช้งาน สิทธิในทรัพย์สินทางปัญญา และนโยบายการอัปเดต พร้อมตรวจสอบทางกฎหมายก่อนเผยแพร่',
			'ms' => 'CFOREX Atlas dibeli dengan satu bayaran sahaja. Akses kepada versi yang dibeli adalah kekal dan tidak memerlukan langganan atau pembaharuan berkala. Skop penggunaan, hak harta intelek dan dasar kemas kini perlu diperincikan serta disemak dari segi undang-undang sebelum diterbitkan.',
			'uk' => 'CFOREX Atlas купується одним платежем. Доступ до придбаної версії є постійним і не потребує підписки чи періодичного поновлення. Обсяг використання, права інтелектуальної власності та політику оновлень потрібно визначити й перевірити юридично до публікації.'
		);
		foreach ( $lifetime_terms_copy as $language => $licence_text ) {
			if ( isset( $definitions['terms'][ $language ]['sections'][1] ) ) {
				$definitions['terms'][ $language ]['sections'][1]['text'] = $licence_text;
			}
		}

		return $definitions;
	
	}

	/** Convert a translated page tuple into the canonical page data shape. */
	private static function localized_page_copy( $title, $translation ) {
		$sections = array();
		foreach ( isset( $translation[3] ) && is_array( $translation[3] ) ? $translation[3] : array() as $section ) {
			$sections[] = array(
				'title' => isset( $section[0] ) ? (string) $section[0] : '',
				'text'  => isset( $section[1] ) ? (string) $section[1] : '',
			);
		}

		return array(
			'title'    => (string) $title,
			'eyebrow'  => isset( $translation[0] ) ? (string) $translation[0] : '',
			'headline' => isset( $translation[1] ) ? (string) $translation[1] : '',
			'intro'    => isset( $translation[2] ) ? (string) $translation[2] : '',
			'sections' => $sections,
			'cta'      => isset( $translation[4] ) ? (string) $translation[4] : '',
			'risk'     => isset( $translation[5] ) ? (string) $translation[5] : '',
		);
	}

	/** Escape a string into a regular Gutenberg heading block. */
	private static function heading( $text, $level = 2, $class = '' ) {
		$level = min( 6, max( 1, absint( $level ) ) );
		$class_attr = $class ? ' class="' . esc_attr( $class ) . '"' : '';
		return '<!-- wp:heading {"level":' . $level . ( $class ? ',"className":"' . esc_attr( $class ) . '"' : '' ) . '} --><h' . $level . ' class="wp-block-heading' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">' . esc_html( $text ) . '</h' . $level . '><!-- /wp:heading -->';
	}

	/** Escape a string into a regular Gutenberg paragraph block. */
	private static function paragraph( $text, $class = '' ) {
		if ( '[cforex_support_email]' === $text ) {
			return '<!-- wp:shortcode -->' . $text . '<!-- /wp:shortcode -->';
		}
		$class_attr = $class ? ' class="' . esc_attr( $class ) . '"' : '';
		return '<!-- wp:paragraph' . ( $class ? ' {"className":"' . esc_attr( $class ) . '"}' : '' ) . ' --><p' . $class_attr . '>' . esc_html( $text ) . '</p><!-- /wp:paragraph -->';
	}

	/** Return a safe external SVG image for a homepage feature or process card. */
	private static function visual_icon_markup( $name ) {
		$icons = array( 'monitor', 'chart', 'layers', 'shield-check', 'timer', 'activity', 'sliders', 'brain', 'target' );
		$name = in_array( $name, $icons, true ) ? $name : 'activity';
		$icon_url = get_theme_file_uri( 'assets/icons/cf-' . $name . '.svg' );

		// Use an image element rather than inline SVG so WordPress content sanitizers
		// cannot strip the icon markup while saving translated homepage content.
		return '<img class="cf-icon-svg" src="' . esc_url( $icon_url ) . '" width="24" height="24" alt="" aria-hidden="true" decoding="async">';
	}

	/** Keep the icon image inside an editable native paragraph block. */
	private static function visual_icon_paragraph( $class, $icon ) {
		$class = sanitize_html_class( $class );
		return '<!-- wp:paragraph {"className":"' . esc_attr( $class ) . '"} --><p class="' . esc_attr( $class ) . '">' . self::visual_icon_markup( $icon ) . '</p><!-- /wp:paragraph -->';
	}

	/** Build a complete homepage from native, individually editable Gutenberg blocks. */
	private static function home_content( $copy, $language ) {
		$ui = array(
			'fa' => array(
				'features_eye' => 'CFOREX · ابزارهای MT5', 'features_title' => 'ابزارهایی برای تصمیم‌گیری هوشمندتر',
				'feature_1' => 'خوانش ساختار بازار', 'feature_1_text' => 'برای بررسی روند، سوینگ‌ها و شرایط بازگشت قیمت در نمودار.',
				'feature_2' => 'مدیریت پوزیشن', 'feature_2_text' => 'اکسپرتی برای مدیریت پوزیشن‌های باز؛ نه اجرای خودکار معاملات.',
				'feature_3' => 'تحلیل همراه با دانش', 'feature_3_text' => 'ابزارها زمانی ارزشمندند که کنار دانش عرضه و تقاضا و مدیریت ریسک به کار گرفته شوند.',
				'faq_eye' => 'پرسش‌های متداول', 'faq_title' => 'پیش از خرید بدانید',
				'q1' => 'در بسته CFOREX چه چیزهایی وجود دارد؟', 'a1' => 'سه اندیکاتور Market Signals، Smart Zones و Candle Timer، به‌همراه اکسپرت Position Manager M1 برای MetaTrader 5 ارائه می‌شوند.',
				'q2' => 'برای استفاده به چه پلتفرمی نیاز دارم؟', 'a2' => 'ابزارها برای MetaTrader 5 طراحی شده‌اند. نسخه ترمینال و الزامات فنی را در مستندات محصول بررسی کنید.',
				'q3' => 'پس از خرید چگونه فایل‌ها را دریافت می‌کنم؟', 'a3' => 'پس از تأیید پرداخت، لینک دانلود در حساب کاربری و رسید سفارش در دسترس قرار می‌گیرد.',
				'q4' => 'آیا ابزارها نرخ موفقیت مشخصی را تضمین می‌کنند؟', 'a4' => 'خیر. هیچ درصد برد یا سودی تضمین نمی‌شود؛ نتیجه به شرایط بازار، دانش معامله‌گر، اجرای روش و مدیریت ریسک وابسته است.',
			'cta_title' => 'آشنایی با ابزارهای MT5', 'cta_text' => 'اندیکاتورهای تخصصی و اکسپرت مدیریت پوزیشن برای MetaTrader 5.',
			'cta_button' => 'مشاهده بسته کامل', 'button_features' => 'آشنایی با ویژگی‌ها', 'hero_note' => 'MetaTrader 5 · اندیکاتورهای تخصصی · اکسپرت مدیریت پوزیشن', 'hero_tag_1' => 'اندیکاتورهای تخصصی', 'hero_tag_2' => 'مدیریت پوزیشن', 'hero_tag_3' => 'MetaTrader 5',
			'visual_kicker' => 'MT5 WORKSPACE', 'visual_title' => 'تحلیل و مدیریت، کنار هم', 'metric_title_1' => 'اندیکاتورها', 'metric_title_2' => 'اکسپرت مدیریت پوزیشن', 'metric_1' => 'تحلیل تکنیکال', 'metric_2' => 'مدیریت پوزیشن', 'value_1' => 'متاتریدر ۵', 'value_2' => 'اندیکاتورها', 'value_3' => 'اکسپرت مدیریت پوزیشن', 'visual_foot' => 'مجموعه هماهنگ ابزارها برای MetaTrader 5',
		),
			'en' => array(
				'features_eye' => 'CFOREX · MT5 TOOLKIT', 'features_title' => 'Tools for smarter market decisions',
				'feature_1' => 'Market structure', 'feature_1_text' => 'Tools to review trend context, swing points and potential reversal conditions.',
				'feature_2' => 'Position management', 'feature_2_text' => 'An EA for managing open positions — not automated trade execution.',
				'feature_3' => 'Knowledge-led decisions', 'feature_3_text' => 'Tools are most useful alongside supply-and-demand knowledge and risk management.',
				'faq_eye' => 'FREQUENTLY ASKED QUESTIONS', 'faq_title' => 'Good to know before you buy',
				'q1' => 'What is included in the CFOREX bundle?', 'a1' => 'The bundle includes Market Signals, Smart Zones and Candle Timer, plus the Position Manager M1 EA for MetaTrader 5.',
				'q2' => 'Which platform do I need?', 'a2' => 'The tools are designed for MetaTrader 5. Check the terminal version and technical requirements in the product documentation.',
				'q3' => 'How do I receive the files after purchase?', 'a3' => 'After payment is verified, your download link is available in your customer account and order receipt.',
			'q4' => 'Do these tools guarantee a particular win rate?', 'a4' => 'No. We do not guarantee a fixed win rate or profit. Outcomes depend on market conditions, the trader’s knowledge, execution and risk management.',
			'cta_title' => 'Explore the MT5 toolkit', 'cta_text' => 'Specialist indicators and a position management EA for MetaTrader 5.',
			'cta_button' => 'Explore the complete bundle', 'button_features' => 'Explore the features', 'hero_note' => 'MetaTrader 5 · Indicator suite · Position Manager EA', 'hero_tag_1' => 'INDICATOR SUITE', 'hero_tag_2' => 'POSITION MANAGEMENT', 'hero_tag_3' => 'METATRADER 5',
			'visual_kicker' => 'MT5 WORKSPACE', 'visual_title' => 'Analysis and control in one workspace', 'metric_title_1' => 'Indicators', 'metric_title_2' => 'POSITION MANAGER EA', 'metric_1' => 'TECHNICAL ANALYSIS', 'metric_2' => 'POSITION MANAGEMENT', 'value_1' => 'MetaTrader 5', 'value_2' => 'Indicators', 'value_3' => 'Position Manager EA', 'visual_foot' => 'A coordinated collection of tools for MetaTrader 5',
		),
			'de' => array(
				'features_eye' => 'CFOREX · MT5-TOOLKIT', 'features_title' => 'Werkzeuge für intelligentere Marktentscheidungen',
				'feature_1' => 'Marktstruktur', 'feature_1_text' => 'Werkzeuge zur Einschätzung von Trendkontext, Swing-Punkten und möglichen Umkehrsituationen.',
				'feature_2' => 'Positionsmanagement', 'feature_2_text' => 'Ein EA zur Verwaltung offener Positionen — kein automatisches Handelssystem.',
				'feature_3' => 'Wissenbasierte Entscheidungen', 'feature_3_text' => 'Werkzeuge entfalten ihren Nutzen im Zusammenspiel mit Wissen über Angebot und Nachfrage sowie Risikomanagement.',
				'faq_eye' => 'HÄUFIGE FRAGEN', 'faq_title' => 'Wichtige Informationen vor dem Kauf',
				'q1' => 'Was ist im CFOREX-Bundle enthalten?', 'a1' => 'Das Paket enthält Market Signals, Smart Zones und Candle Timer sowie den Position Manager M1 für MetaTrader 5.',
				'q2' => 'Welche Plattform benötige ich?', 'a2' => 'Die Tools sind für MetaTrader 5 konzipiert. Prüfen Sie Terminal-Version und technische Anforderungen in der Produktdokumentation.',
				'q3' => 'Wie erhalte ich die Dateien nach dem Kauf?', 'a3' => 'Nach erfolgreicher Zahlungsprüfung steht Ihr Download-Link im Kundenkonto und in der Bestellbestätigung bereit.',
			'q4' => 'Garantieren diese Werkzeuge eine bestimmte Trefferquote?', 'a4' => 'Nein. Wir garantieren weder eine feste Trefferquote noch Gewinne. Ergebnisse hängen von Marktbedingungen, Wissen, Ausführung und Risikomanagement ab.',
			'cta_title' => 'Entdecken Sie das MT5-Toolkit', 'cta_text' => 'Spezialisierte Indikatoren und ein Positionsmanagement-EA für MetaTrader 5.',
			'cta_button' => 'Komplettes Bundle entdecken', 'button_features' => 'Funktionen entdecken', 'hero_note' => 'MetaTrader 5 · Indikatorenpaket · Positionsmanagement-EA', 'hero_tag_1' => 'INDIKATORENPAKET', 'hero_tag_2' => 'POSITIONSMANAGEMENT', 'hero_tag_3' => 'METATRADER 5',
			'visual_kicker' => 'MT5 WORKSPACE', 'visual_title' => 'Analyse und Kontrolle in einem Workspace', 'metric_title_1' => 'Indikatoren', 'metric_title_2' => 'Positionsmanagement-EA', 'metric_1' => 'TECHNISCHE ANALYSE', 'metric_2' => 'POSITIONSMANAGEMENT', 'value_1' => 'MetaTrader 5', 'value_2' => 'Indikatoren', 'value_3' => 'Positionsmanagement-EA', 'visual_foot' => 'Ein abgestimmtes Toolkit für MetaTrader 5',
		),
		);
		$sections = isset( $copy['sections'] ) ? $copy['sections'] : array();
		$blocks = array();
		$u = isset( $ui[ $language ] ) ? $ui[ $language ] : array();

		if ( ! isset( $ui[ $language ] ) ) {
			$localized_ui = json_decode( '{"es":["PREGUNTAS FRECUENTES","Respuestas antes de comprar","¿Qué incluye el paquete CFOREX?","¿Qué plataforma necesito?","¿Cómo recibo los archivos después de comprar?","¿Se garantizan los beneficios o resultados?","Ver características","Análisis y gestión en un solo espacio","Los instrumentos están diseñados para MetaTrader 5. Consulte la documentación del producto para conocer la versión compatible y los requisitos técnicos."],"fr":["QUESTIONS FRÉQUENTES","À savoir avant l’achat","Que comprend le pack CFOREX ?","De quelle plateforme ai-je besoin ?","Comment recevoir les fichiers après l’achat ?","Les bénéfices ou les résultats sont-ils garantis ?","Voir les fonctionnalités","Analyse et gestion dans un même espace","Les outils sont conçus pour MetaTrader 5. Consultez la documentation du produit pour connaître la version compatible et les exigences techniques."],"pt":["PERGUNTAS FREQUENTES","Saiba antes de comprar","O que está incluído no pacote CFOREX?","De qual plataforma preciso?","Como recebo os arquivos após a compra?","Os lucros ou resultados são garantidos?","Ver recursos","Análise e gestão em um só espaço","As ferramentas foram desenvolvidas para MetaTrader 5. Consulte a documentação do produto para verificar a versão compatível e os requisitos técnicos."],"ar":["الأسئلة الشائعة","معلومات مهمة قبل الشراء","ماذا تتضمن حزمة CFOREX؟","ما المنصة التي أحتاج إليها؟","كيف أحصل على الملفات بعد الشراء؟","هل الأرباح أو النتائج مضمونة؟","عرض الميزات","التحليل والإدارة في مساحة واحدة","تم تصميم الأدوات للعمل على MetaTrader 5. راجع وثائق المنتج لمعرفة الإصدار المتوافق والمتطلبات الفنية."],"ru":["ЧАСТЫЕ ВОПРОСЫ","Что важно знать перед покупкой","Что входит в пакет CFOREX?","Какая платформа мне нужна?","Как получить файлы после покупки?","Гарантируются ли прибыль или результаты?","Посмотреть возможности","Анализ и управление в одном пространстве","Инструменты разработаны для MetaTrader 5. Совместимую версию и технические требования смотрите в документации продукта."],"zh":["常见问题","购买前请了解","CFOREX 套装包含哪些内容？","需要使用哪个平台？","购买后如何获取文件？","是否保证盈利或交易结果？","查看功能","在同一空间中分析与管理","这些工具专为 MetaTrader 5 设计。请参阅产品文档，确认兼容版本和技术要求。"],"ja":["よくある質問","購入前にご確認ください","CFOREX パッケージには何が含まれますか？","必要なプラットフォームは何ですか？","購入後、ファイルはどのように受け取れますか？","利益や取引結果は保証されますか？","機能を見る","分析と管理をひとつの場所で","各ツールは MetaTrader 5 向けに設計されています。対応バージョンと技術要件は製品ドキュメントをご確認ください。"],"tr":["SIK SORULAN SORULAR","Satın almadan önce bilin","CFOREX paketi neleri içerir?","Hangi platforma ihtiyacım var?","Satın aldıktan sonra dosyaları nasıl alırım?","Kâr veya işlem sonucu garanti edilir mi?","Özellikleri inceleyin","Analiz ve yönetim tek çalışma alanında","Araçlar MetaTrader 5 için tasarlanmıştır. Uyumlu sürüm ve teknik gereksinimler için ürün belgelerini inceleyin."],"it":["DOMANDE FREQUENTI","Da sapere prima dell’acquisto","Che cosa include il pacchetto CFOREX?","Quale piattaforma serve?","Come ricevo i file dopo l’acquisto?","Profitti o risultati sono garantiti?","Scopri le funzionalità","Analisi e gestione in un unico spazio","Gli strumenti sono progettati per MetaTrader 5. Consulta la documentazione del prodotto per la versione compatibile e i requisiti tecnici."],"hi":["अक्सर पूछे जाने वाले प्रश्न","खरीदने से पहले जानें","CFOREX पैकेज में क्या शामिल है?","मुझे किस प्लेटफ़ॉर्म की आवश्यकता है?","खरीद के बाद फ़ाइलें कैसे प्राप्त होंगी?","क्या लाभ या परिणाम की गारंटी है?","विशेषताएँ देखें","एक ही कार्यक्षेत्र में विश्लेषण और प्रबंधन","ये टूल MetaTrader 5 के लिए बनाए गए हैं। संगत संस्करण और तकनीकी आवश्यकताओं के लिए उत्पाद दस्तावेज़ देखें।"],"id":["PERTANYAAN UMUM","Ketahui sebelum membeli","Apa saja isi paket CFOREX?","Platform apa yang saya perlukan?","Bagaimana cara menerima file setelah pembelian?","Apakah keuntungan atau hasil dijamin?","Lihat fitur","Analisis dan pengelolaan dalam satu ruang kerja","Perangkat ini dirancang untuk MetaTrader 5. Periksa dokumentasi produk untuk versi yang kompatibel dan persyaratan teknis."],"nl":["VEELGESTELDE VRAGEN","Goed om te weten vóór aankoop","Wat zit er in het CFOREX-pakket?","Welk platform heb ik nodig?","Hoe ontvang ik de bestanden na aankoop?","Worden winst of resultaten gegarandeerd?","Bekijk functies","Analyse en beheer in één werkruimte","De tools zijn ontworpen voor MetaTrader 5. Raadpleeg de productdocumentatie voor de compatibele versie en technische vereisten."],"pl":["CZĘSTE PYTANIA","Warto wiedzieć przed zakupem","Co zawiera pakiet CFOREX?","Jakiej platformy potrzebuję?","Jak otrzymam pliki po zakupie?","Czy zysk lub wyniki są gwarantowane?","Poznaj funkcje","Analiza i zarządzanie w jednym miejscu","Narzędzia są przeznaczone do MetaTrader 5. W dokumentacji produktu sprawdź zgodną wersję i wymagania techniczne."],"ko":["자주 묻는 질문","구매 전에 확인하세요","CFOREX 패키지에는 무엇이 포함되어 있나요?","어떤 플랫폼이 필요한가요?","구매 후 파일은 어떻게 받나요?","수익이나 거래 결과가 보장되나요?","기능 살펴보기","하나의 작업 공간에서 분석과 관리","이 도구는 MetaTrader 5용으로 설계되었습니다. 호환 버전과 기술 요구 사항은 제품 문서를 확인하세요."],"vi":["CÂU HỎI THƯỜNG GẶP","Thông tin cần biết trước khi mua","Gói CFOREX bao gồm những gì?","Tôi cần nền tảng nào?","Làm thế nào để nhận tệp sau khi mua?","Lợi nhuận hoặc kết quả có được bảo đảm không?","Xem tính năng","Phân tích và quản lý trong cùng một không gian","Các công cụ được thiết kế cho MetaTrader 5. Vui lòng xem tài liệu sản phẩm để biết phiên bản tương thích và yêu cầu kỹ thuật."],"th":["คำถามที่พบบ่อย","สิ่งที่ควรรู้ก่อนซื้อ","แพ็กเกจ CFOREX มีอะไรบ้าง?","ต้องใช้แพลตฟอร์มใด?","จะรับไฟล์หลังซื้อได้อย่างไร?","มีการรับประกันกำไรหรือผลลัพธ์หรือไม่?","ดูคุณสมบัติ","วิเคราะห์และจัดการได้ในพื้นที่เดียว","เครื่องมือเหล่านี้ออกแบบมาสำหรับ MetaTrader 5 โปรดตรวจสอบเวอร์ชันที่รองรับและข้อกำหนดทางเทคนิคในเอกสารผลิตภัณฑ์"],"ms":["SOALAN LAZIM","Perkara penting sebelum membeli","Apakah yang terkandung dalam pakej CFOREX?","Platform apakah yang diperlukan?","Bagaimanakah saya menerima fail selepas pembelian?","Adakah keuntungan atau hasil dijamin?","Lihat ciri-ciri","Analisis dan pengurusan dalam satu ruang kerja","Alat ini direka untuk MetaTrader 5. Rujuk dokumentasi produk untuk versi yang serasi dan keperluan teknikal."],"uk":["ПОШИРЕНІ ЗАПИТАННЯ","Що варто знати перед покупкою","Що входить до пакета CFOREX?","Яка платформа потрібна?","Як отримати файли після покупки?","Чи гарантуються прибуток або результати?","Переглянути функції","Аналіз і керування в одному робочому просторі","Інструменти розроблені для MetaTrader 5. Сумісну версію та технічні вимоги перевіряйте в документації продукту."]}', true );
			$default_labels = array(
				'FREQUENTLY ASKED QUESTIONS',
				'Good to know before you buy',
				'What is included in the CFOREX bundle?',
				'Which platform do I need?',
				'How do I receive the files after purchase?',
				'Do these tools guarantee profits or trading results?',
				'Explore the features',
				'Analysis and management in one workspace',
				'The tools are designed for MetaTrader 5. Review the product documentation for the supported version and technical requirements.',
			);
			$labels = isset( $localized_ui[ $language ] ) ? $localized_ui[ $language ] : $default_labels;
			$section_one = isset( $sections[0] ) ? $sections[0] : array( 'title' => $copy['eyebrow'], 'text' => $copy['intro'] );
			$section_two = isset( $sections[1] ) ? $sections[1] : $section_one;
			$section_three = isset( $sections[2] ) ? $sections[2] : $section_two;
			$section_four = isset( $sections[3] ) ? $sections[3] : $section_three;
			$u = array(
				'features_eye' => $copy['eyebrow'], 'features_title' => $section_one['title'],
				'feature_1' => $section_one['title'], 'feature_1_text' => $section_one['text'],
				'feature_2' => $section_two['title'], 'feature_2_text' => $section_two['text'],
				'feature_3' => $section_three['title'], 'feature_3_text' => $section_three['text'],
				'faq_eye' => $labels[0], 'faq_title' => $labels[1],
				'q1' => $labels[2], 'a1' => $section_two['text'],
				'q2' => $labels[3], 'a2' => $labels[8],
				'q3' => $labels[4], 'a3' => $section_four['text'],
				'q4' => $labels[5], 'a4' => $copy['risk'],
				'cta_title' => $copy['cta'], 'cta_text' => $copy['intro'],
				'cta_button' => $copy['cta'], 'button_features' => $labels[6],
				'hero_note' => $copy['eyebrow'], 'hero_tag_1' => $section_two['title'],
				'hero_tag_2' => $section_three['title'], 'hero_tag_3' => 'MetaTrader 5',
				'visual_kicker' => $copy['eyebrow'], 'visual_title' => $labels[7],
				'metric_title_1' => $section_two['title'], 'metric_title_2' => $section_three['title'],
				'metric_1' => $section_one['title'], 'metric_2' => $section_three['title'],
				'value_1' => 'MetaTrader 5', 'value_2' => $section_two['title'],
				'value_3' => $section_three['title'], 'visual_foot' => $copy['intro'],
				'faq_intro' => $copy['intro'],
			);
		}

		$blocks[] = '<!-- wp:group {"align":"full","className":"cf-hero","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull cf-hero">';
		$blocks[] = '<!-- wp:columns {"verticalAlignment":"center","className":"cf-hero-grid"} --><div class="wp-block-columns are-vertically-aligned-center cf-hero-grid"><!-- wp:column {"verticalAlignment":"center","width":"42%"} --><div class="wp-block-column is-vertically-aligned-center" style="flex-basis:42%">';
		$blocks[] = self::paragraph( $copy['eyebrow'], 'cf-eyebrow' );
		$blocks[] = self::heading( $copy['headline'], 1, 'cf-display-title' );
		$blocks[] = self::paragraph( $copy['intro'], 'cf-lead' );
		$blocks[] = '<!-- wp:buttons {"className":"cf-hero-actions"} --><div class="wp-block-buttons cf-hero-actions"><!-- wp:button {"className":"cf-button-primary"} --><div class="wp-block-button cf-button-primary"><a class="wp-block-button__link wp-element-button" href="#bundle">' . esc_html( $u['cta_button'] ) . '<span class="cf-button-arrow" aria-hidden="true">↗</span></a></div><!-- /wp:button --><!-- wp:button {"className":"is-style-outline cf-button-outline"} --><div class="wp-block-button is-style-outline cf-button-outline"><a class="wp-block-button__link wp-element-button" href="#features">' . esc_html( $u['button_features'] ) . '</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
		$blocks[] = '<!-- wp:group {"className":"cf-hero-tags","layout":{"type":"flex","flexWrap":"wrap"}} --><div class="wp-block-group cf-hero-tags">' . self::paragraph( $u['hero_tag_1'], 'cf-hero-tag' ) . self::paragraph( $u['hero_tag_2'], 'cf-hero-tag' ) . self::paragraph( $u['hero_tag_3'], 'cf-hero-tag' ) . '</div><!-- /wp:group -->' . self::paragraph( $u['hero_note'], 'cf-hero-note' ) . '</div><!-- /wp:column -->';
		$blocks[] = '<!-- wp:column {"verticalAlignment":"center","width":"58%"} --><div class="wp-block-column is-vertically-aligned-center" style="flex-basis:58%"><!-- wp:group {"className":"cf-visual-panel cf-chart-panel","layout":{"type":"constrained"}} --><div class="wp-block-group cf-visual-panel cf-chart-panel"><!-- wp:shortcode -->[cforex_hero_chart]<!-- /wp:shortcode --></div><!-- /wp:group --></div><!-- /wp:column --></div><!-- /wp:columns --></div><!-- /wp:group -->';
$blocks[] = '<!-- wp:group {"align":"wide","className":"cf-value-strip","layout":{"type":"constrained"}} --><div class="wp-block-group alignwide cf-value-strip"><!-- wp:columns --><div class="wp-block-columns">';
		$value_labels = array( $u['value_1'], $u['value_2'], $u['value_3'] );
		$value_icons = array( 'monitor', 'chart', 'layers' );
		foreach ( $value_labels as $index => $value_label ) {
			$blocks[] = '<!-- wp:column --><div class="wp-block-column">' . self::visual_icon_paragraph( 'cf-value-number', $value_icons[ $index ] ) . self::heading( $value_label, 4 ) . '</div><!-- /wp:column -->';
		}
		$blocks[] = '</div><!-- /wp:columns --></div><!-- /wp:group -->';

		$blocks[] = '<!-- wp:group {"align":"wide","className":"cf-section cf-product-overview","layout":{"type":"constrained"}} --><div id="bundle" class="wp-block-group alignwide cf-section cf-product-overview"><!-- wp:group {"className":"cf-section-heading","layout":{"type":"constrained"}} --><div class="wp-block-group cf-section-heading">' . self::paragraph( 'fa' === $language ? 'CFOREX Atlas برای MetaTrader 5' : ( 'de' === $language ? 'CFOREX ATLAS · MT5-TOOLKIT' : ( 'en' === $language ? 'CFOREX ATLAS · MT5 TOOLKIT' : $copy['eyebrow'] ) ), 'cf-eyebrow' ) . self::heading( 'fa' === $language ? 'تحلیل و مدیریت پوزیشن برای MetaTrader 5' : ( 'de' === $language ? 'CFOREX Atlas für MetaTrader 5' : ( 'en' === $language ? 'CFOREX Atlas for MetaTrader 5' : $copy['sections'][0]['title'] ) ), 2 ) . self::paragraph( $sections[0]['text'], 'cf-lead' ) . '</div><!-- /wp:group --><!-- wp:columns {"className":"cf-card-grid"} --><div class="wp-block-columns cf-card-grid">';
		$overview_icons = array( 1 => 'chart', 2 => 'layers', 3 => 'timer' );
		for ( $index = 1; $index <= 3; $index++ ) {
			if ( empty( $sections[ $index ] ) ) {
				continue;
			}
			$blocks[] = '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"cf-card","layout":{"type":"constrained"}} --><div class="wp-block-group cf-card">' . self::visual_icon_paragraph( 'cf-card-index', $overview_icons[ $index ] ) . self::heading( $sections[ $index ]['title'], 3 ) . self::paragraph( $sections[ $index ]['text'] ) . '</div><!-- /wp:group --></div><!-- /wp:column -->';
		}
		$blocks[] = '</div><!-- /wp:columns --></div><!-- /wp:group -->';

		$blocks[] = '<!-- wp:group {"align":"full","className":"cf-section cf-feature-section","layout":{"type":"constrained"}} --><div id="features" class="wp-block-group alignfull cf-section cf-feature-section"><!-- wp:group {"align":"wide","className":"cf-section-heading","layout":{"type":"constrained"}} --><div class="wp-block-group alignwide cf-section-heading">' . self::paragraph( $u['features_eye'], 'cf-eyebrow' ) . self::heading( $u['features_title'], 2 ) . '</div><!-- /wp:group --><!-- wp:columns {"align":"wide","className":"cf-feature-grid"} --><div class="wp-block-columns alignwide cf-feature-grid">';
		$feature_icons = array( 1 => 'activity', 2 => 'sliders', 3 => 'brain' );
		for ( $index = 1; $index <= 3; $index++ ) {
			$blocks[] = '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"cf-feature-item","layout":{"type":"constrained"}} --><div class="wp-block-group cf-feature-item">' . self::visual_icon_paragraph( 'cf-feature-symbol', $feature_icons[ $index ] ) . self::heading( $u[ 'feature_' . $index ], 3 ) . self::paragraph( $u[ 'feature_' . $index . '_text' ] ) . '</div><!-- /wp:group --></div><!-- /wp:column -->';
		}
		$blocks[] = '</div><!-- /wp:columns --></div><!-- /wp:group -->';

		$blocks[] = self::smart_method_section( $language, $copy );
		$blocks[] = '<!-- wp:group {"align":"wide","className":"cf-section cf-faq-section","layout":{"type":"constrained"}} --><div id="faq" class="wp-block-group alignwide cf-section cf-faq-section"><!-- wp:columns --><div class="wp-block-columns"><!-- wp:column {"width":"34%"} --><div class="wp-block-column" style="flex-basis:34%">' . self::paragraph( $u['faq_eye'], 'cf-eyebrow' ) . self::heading( $u['faq_title'], 2 ) . self::paragraph( isset( $u['faq_intro'] ) ? $u['faq_intro'] : ( 'fa' === $language ? 'پاسخ کوتاه به پرسش‌های پیش از خرید و استفاده از محصول.' : ( 'de' === $language ? 'Klare Antworten vor dem Kauf und zur Nutzung des Produkts.' : 'Clear answers before purchase and while getting started.' ) ) ) . '</div><!-- /wp:column --><!-- wp:column {"width":"66%"} --><div class="wp-block-column" style="flex-basis:66%">';
		for ( $index = 1; $index <= 4; $index++ ) {
			$blocks[] = '<!-- wp:details --><details class="wp-block-details"><summary>' . esc_html( $u[ 'q' . $index ] ) . '</summary>' . self::paragraph( $u[ 'a' . $index ] ) . '</details><!-- /wp:details -->';
		}
		$blocks[] = '</div><!-- /wp:column --></div><!-- /wp:columns --></div><!-- /wp:group -->';

		$blocks[] = '<!-- wp:group {"align":"wide","className":"cf-cta-panel","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} --><div class="wp-block-group alignwide cf-cta-panel"><!-- wp:group {"layout":{"type":"constrained"}} --><div class="wp-block-group">' . self::paragraph( 'CFOREX · METATRADER 5', 'cf-eyebrow' ) . self::heading( $u['cta_title'], 2 ) . self::paragraph( $u['cta_text'] ) . '</div><!-- /wp:group --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#bundle">' . esc_html( $u['cta_button'] ) . '</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:group -->';
		$blocks[] = '<!-- wp:group {"align":"wide","className":"cf-legal-callout","layout":{"type":"constrained"}} --><div class="wp-block-group alignwide cf-legal-callout">' . self::paragraph( $copy['risk'] ) . '</div><!-- /wp:group -->';
		return implode( "\n", $blocks );
	}

	/** Build an editable supply/demand learning section in the visitor's language. */
	private static function smart_method_section( $language, $home_copy = array() ) {
		$localized_method_copies = require __DIR__ . '/data/multilingual-method-copy.php';
		$copy = array(
			'fa' => array(
				'eyebrow' => 'رویکرد هوشمندانه به بازار',
				'title' => 'دانش بازار، ابزار درست و تصمیم هوشمندانه',
				'lead' => 'ابزار مناسب می‌تواند تحلیل را شفاف‌تر و فرایند معامله‌گری را قابل‌مدیریت‌تر کند؛ اما کیفیت تصمیم به شناخت عرضه و تقاضا، صبر برای واکنش قیمت و مدیریت ریسک وابسته است.',
				'cards' => array(
					array( 'title' => 'شناخت عرضه و تقاضا', 'text' => 'ناحیه‌های مهم را در بستر ساختار بازار بررسی کنید؛ یک سطح به‌تنهایی دلیل ورود نیست.' ),
					array( 'title' => 'بررسی واکنش قیمت', 'text' => 'به نحوه برخورد، ردشدن یا تثبیت قیمت در اطراف ناحیه توجه کنید.' ),
					array( 'title' => 'تأیید بازگشت', 'text' => 'پس از شکل‌گیری سوینگ، منتظر نشانه برگشت و تأیید کندلی بمانید؛ سقف و کف را حدس نزنید.' ),
					array( 'title' => 'مدیریت ریسک', 'text' => 'حد ضرر، هدف و مقدار ریسک را از قبل مشخص کنید و به برنامه معاملاتی پایبند بمانید.' ),
				),
				'footnote' => 'ابزارها قرار نیست به‌جای شما تصمیم بگیرند؛ قرار است داده‌ها را روشن‌تر کنند تا دانش و قضاوت شما بهتر به کار گرفته شود.',
			),
			'en' => array(
				'eyebrow' => 'A SMARTER APPROACH TO THE MARKET',
				'title' => 'Smarter decisions start with market knowledge',
				'lead' => 'The right tools can make analysis clearer and the workflow easier to manage. Sound decisions still depend on supply-and-demand knowledge, waiting for price confirmation and disciplined risk control.',
				'cards' => array(
					array( 'title' => 'Understand supply and demand', 'text' => 'Read important zones in the context of market structure; a level alone is not an entry signal.' ),
					array( 'title' => 'Study the price reaction', 'text' => 'Observe how price approaches, rejects or accepts an area before making a decision.' ),
					array( 'title' => 'Wait for reversal confirmation', 'text' => 'Let a swing form and look for a confirming candle or structure shift instead of guessing tops and bottoms.' ),
					array( 'title' => 'Define risk first', 'text' => 'Plan the stop, target and amount at risk in advance, then follow the plan consistently.' ),
				),
				'footnote' => 'Tools do not make decisions for you. They help make market information clearer so your knowledge and judgement can be applied more effectively.',
			),
			'de' => array(
				'eyebrow' => 'EIN INTELLIGENTERER MARKTANSATZ',
				'title' => 'Fundiertes Marktwissen führt zu besseren Entscheidungen',
				'lead' => 'Die richtigen Werkzeuge machen Analysen klarer und den Ablauf leichter steuerbar. Gute Entscheidungen erfordern weiterhin Wissen über Angebot und Nachfrage, bestätigte Preisreaktionen und konsequentes Risikomanagement.',
				'cards' => array(
					array( 'title' => 'Angebot und Nachfrage verstehen', 'text' => 'Bewerten Sie wichtige Zonen im Kontext der Marktstruktur; ein Kursniveau allein ist kein Einstiegssignal.' ),
					array( 'title' => 'Preisreaktionen beobachten', 'text' => 'Achten Sie darauf, wie der Kurs eine Zone erreicht, zurückweist oder akzeptiert.' ),
					array( 'title' => 'Umkehr bestätigen lassen', 'text' => 'Warten Sie auf einen bestätigten Swing und eine passende Kerze oder Strukturänderung, statt Hochs und Tiefs zu erraten.' ),
					array( 'title' => 'Risiko zuerst festlegen', 'text' => 'Definieren Sie Stop, Ziel und Risikobetrag im Voraus und halten Sie sich an Ihren Handelsplan.' ),
				),
				'footnote' => 'Werkzeuge treffen keine Entscheidungen für Sie. Sie machen Marktdaten übersichtlicher, damit Sie Ihr Wissen und Urteilsvermögen gezielter einsetzen können.',
			),
		);
		if ( isset( $localized_method_copies[ $language ] ) ) {
			$translation = $localized_method_copies[ $language ];
			$cards = array();
			foreach ( (array) $translation[3] as $card ) {
				$cards[] = array(
					'title' => isset( $card[0] ) ? (string) $card[0] : '',
					'text'  => isset( $card[1] ) ? (string) $card[1] : '',
				);
			}
			$copy[ $language ] = array(
				'eyebrow'  => isset( $translation[0] ) ? (string) $translation[0] : '',
				'title'    => isset( $translation[1] ) ? (string) $translation[1] : '',
				'lead'     => isset( $translation[2] ) ? (string) $translation[2] : '',
				'cards'    => $cards,
				'footnote' => isset( $translation[4] ) ? (string) $translation[4] : '',
			);
		}
		$u = isset( $copy[ $language ] ) ? $copy[ $language ] : $copy['en'];
		$markup  = '<!-- wp:group {"anchor":"smart-method","align":"wide","className":"cf-section cf-method-section","layout":{"type":"constrained"}} --><div id="smart-method" class="wp-block-group alignwide cf-section cf-method-section">';
		$markup .= '<!-- wp:group {"className":"cf-section-heading","layout":{"type":"constrained"}} --><div class="wp-block-group cf-section-heading">';
		$markup .= self::paragraph( $u['eyebrow'], 'cf-eyebrow' ) . self::heading( $u['title'], 2 ) . self::paragraph( $u['lead'], 'cf-lead' );
		$markup .= '</div><!-- /wp:group --><!-- wp:columns {"className":"cf-method-grid"} --><div class="wp-block-columns cf-method-grid">';
		$method_icons = array( 'layers', 'activity', 'target', 'shield-check' );
		foreach ( $u['cards'] as $index => $card ) {
			$markup .= '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"cf-method-card","layout":{"type":"constrained"}} --><div class="wp-block-group cf-method-card">';
			$markup .= self::visual_icon_paragraph( 'cf-method-number', isset( $method_icons[ $index ] ) ? $method_icons[ $index ] : 'shield-check' );
			$markup .= self::heading( $card['title'], 3 ) . self::paragraph( $card['text'] );
			$markup .= '</div><!-- /wp:group --></div><!-- /wp:column -->';
		}
		$markup .= '</div><!-- /wp:columns -->' . self::paragraph( $u['footnote'], 'cf-method-footnote' ) . '</div><!-- /wp:group -->';
		return $markup;
	}

	/**
	 * Replace legacy numeric markers with the shared SVG icon system on every
	 * managed homepage translation. Only these known presentation blocks change.
	 */
	public static function migrate_home_visual_icons() {
		$version = '1.0.1';
		if ( self::migration_is_current( 'home_visual_icons', 'cforex_core_home_visual_icons_version', $version ) ) {
			return;
		}

		$home_ids = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => array( 'publish', 'draft', 'private', 'future' ),
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'suppress_filters' => true,
				'meta_query'       => array(
					'relation' => 'AND',
					array( 'key' => '_cforex_core_managed', 'value' => '1' ),
					array( 'key' => '_cforex_core_page_key', 'value' => 'home' ),
				),
			)
		);
		if ( empty( $home_ids ) ) {
			return;
		}

		$icon_map = array(
			'cf-value-number'   => array( 'monitor', 'chart', 'layers' ),
			'cf-card-index'     => array( 'chart', 'layers', 'timer' ),
			'cf-feature-symbol' => array( 'activity', 'sliders', 'brain' ),
			'cf-method-number'  => array( 'layers', 'activity', 'target', 'shield-check' ),
		);
		$pattern = '/<!-- wp:paragraph \{"className":"(cf-value-number|cf-card-index|cf-feature-symbol|cf-method-number)"\} --><p class="\\1">(?:([0-9]{2})|<svg\b[^>]*>.*?<\/svg>)?<\/p><!-- \\/wp:paragraph -->/s';
		$all_updated = true;

		foreach ( $home_ids as $home_id ) {
			$content = (string) get_post_field( 'post_content', $home_id );
			if ( '' === $content ) {
				continue;
			}

			$icon_sequences = array();
			$updated_content = preg_replace_callback(
				$pattern,
				static function ( $matches ) use ( $icon_map, &$icon_sequences ) {
					$class = $matches[1];
					if ( ! empty( $matches[2] ) ) {
						$index = max( 0, absint( $matches[2] ) - 1 );
						$icon_sequences[ $class ] = max( isset( $icon_sequences[ $class ] ) ? $icon_sequences[ $class ] : 0, $index + 1 );
					} else {
						$index = isset( $icon_sequences[ $class ] ) ? $icon_sequences[ $class ] : 0;
						$icon_sequences[ $class ] = $index + 1;
					}
					$icons = $icon_map[ $class ];
					$icon = isset( $icons[ $index ] ) ? $icons[ $index ] : $icons[0];
					$icon_markup = self::visual_icon_markup( $icon );
					return '<!-- wp:paragraph {"className":"' . esc_attr( $class ) . '"} --><p class="' . esc_attr( $class ) . '">' . $icon_markup . '</p><!-- /wp:paragraph -->';
				},
				$content
			);

			if ( null === $updated_content ) {
				$all_updated = false;
				continue;
			}
			if ( $updated_content !== $content ) {
				$result = wp_update_post(
					array(
						'ID'           => absint( $home_id ),
						'post_content' => $updated_content,
					),
				true
				);
				if ( is_wp_error( $result ) ) {
					$all_updated = false;
				}
			}
		}

		if ( $all_updated ) {
			self::mark_migration_current( 'home_visual_icons', 'cforex_core_home_visual_icons_version', $version );
		}
	}

	/** One-time, page-safe copy and education-section migration for managed sales pages. */
	public static function migrate_smart_trading_content() {
		$version = '2.4.7';
		if ( self::migration_is_current( 'smart_trading_content', 'cforex_core_smart_trading_content_version', $version ) ) return;
		$map = self::get_page_map();
		if ( ! is_array( $map ) || empty( $map ) || ! function_exists( 'parse_blocks' ) || ! function_exists( 'serialize_blocks' ) ) return;

		$home = array(
			'جریان معاملاتی خود را منظم‌تر کنید' => 'جریان معاملاتی خود را هوشمندتر کنید',
			'جریان معاملاتی خود را منظم تر کنید' => 'جریان معاملاتی خود را هوشمندتر کنید',
			'تحلیل بازار. مدیریت پوزیشن.' => 'هوشمندتر معامله کنید؛ بازار را دقیق‌تر بخوانید.',
			'مجموعه اندیکاتورهای تخصصی و اکسپرت مدیریت پوزیشن برای MetaTrader 5.' => 'با ابزار درست، تحلیل بازار ساده‌تر و شفاف‌تر می‌شود؛ اما تصمیم هوشمندانه به دانش عرضه و تقاضا، تأیید رفتار قیمت و مدیریت ریسک نیاز دارد.',
			'یک مجموعه کامل برای MT5' => 'ابزار مناسب، در کنار دانش بازار',
			'مجموعه‌ای هماهنگ از ابزارهای تحلیل تکنیکال و مدیریت پوزیشن برای یک جریان کاری منظم‌تر در MetaTrader 5.' => 'CFOREX Atlas ابزارهای تحلیل تکنیکال و مدیریت پوزیشن را برای MetaTrader 5 در یک بسته گرد هم می‌آورد؛ برای بررسی ساختار بازار، رفتار قیمت و شرایط نمودار.',
			'همه ابزارهای اصلی، در یک مجموعه' => 'ابزارهایی برای تصمیم‌گیری هوشمندتر',
			'برای بررسی ساختار بازار، روند و شرایط نمودار.' => 'برای بررسی روند، سوینگ‌ها و شرایط بازگشت قیمت در نمودار.',
			'آیا سود معاملات تضمین می‌شود؟' => 'آیا ابزارها نرخ موفقیت مشخصی را تضمین می‌کنند؟',
			'خیر. معامله‌گری با ریسک همراه است و هیچ ابزار نرم‌افزاری سود یا نتیجه معاملاتی را تضمین نمی‌کند.' => 'خیر. هیچ درصد برد یا سودی تضمین نمی‌شود؛ نتیجه به شرایط بازار، دانش معامله‌گر، اجرای روش و مدیریت ریسک وابسته است.',
			'Market insight. Position control.' => 'Trade smarter. Read the market with clarity.',
			'Clarity for analysis. Control for position management.' => 'Trade smarter. Read the market with clarity.',
			'تحلیل دقیق‌تر؛ مدیریت منظم‌تر پوزیشن.' => 'هوشمندتر معامله کنید؛ بازار را دقیق‌تر بخوانید.',
			'Mehr Klarheit in der Analyse. Mehr Struktur im Positionsmanagement.' => 'Smarter handeln. Märkte klarer lesen.',
			'A focused indicator suite and a position management EA for MetaTrader 5.' => 'The right tools make market analysis easier to navigate and clearer; better decisions still require supply-and-demand knowledge, price confirmation and risk management.',
			'One complete MT5 toolkit' => 'The right tools, backed by market knowledge',
			'A coordinated suite of technical-analysis indicators and a dedicated position management Expert Advisor, built for a more structured MetaTrader 5 workflow.' => 'CFOREX Atlas brings technical-analysis indicators and position management together for MetaTrader 5, supporting a clearer review of market structure, price behaviour and chart conditions.',
			'A focused toolkit for MetaTrader 5' => 'Tools for smarter market decisions',
			'Technical analysis' => 'Market structure',
			'Tools to review market structure, trend and chart conditions.' => 'Tools to review trend context, swing points and potential reversal conditions.',
			'One digital bundle' => 'Knowledge-led decisions',
			'Indicators, position management and documentation in one product.' => 'Tools are most useful alongside supply-and-demand knowledge and risk management.',
			'Are trading profits guaranteed?' => 'Do these tools guarantee a particular win rate?',
			'No. Trading involves risk, and no software tool can guarantee profits or trading outcomes.' => 'No. We do not guarantee a fixed win rate or profit. Outcomes depend on market conditions, the trader’s knowledge, execution and risk management.',
			'Marktanalyse. Positionsmanagement.' => 'Smarter handeln. Märkte klarer lesen.',
			'Indikatoren und ein EA für das Positionsmanagement in MetaTrader 5.' => 'Die richtigen Werkzeuge machen Marktanalysen einfacher und klarer; fundierte Entscheidungen erfordern weiterhin Wissen über Angebot und Nachfrage, bestätigte Preisreaktionen und Risikomanagement.',
			'Ein vollständiges MT5-Toolkit' => 'Die richtigen Werkzeuge mit fundiertem Marktwissen',
			'Ein abgestimmtes Indikatorenpaket und ein dedizierter Expert Advisor für das Positionsmanagement – für einen strukturierten MetaTrader-5-Workflow.' => 'CFOREX Atlas vereint technische Indikatoren und Positionsmanagement für MetaTrader 5 und unterstützt eine klarere Einschätzung von Marktstruktur, Preisverhalten und Chartsituationen.',
			'Ein fokussiertes Toolkit für MetaTrader 5' => 'Werkzeuge für intelligentere Marktentscheidungen',
			'Technische Analyse' => 'Marktstruktur',
			'Werkzeuge für Marktstruktur, Trend und Chartbedingungen.' => 'Werkzeuge zur Einschätzung von Trendkontext, Swing-Punkten und möglichen Umkehrsituationen.',
			'Ein digitales Paket' => 'Wissenbasierte Entscheidungen',
			'Indikatoren, Positionsmanagement und Dokumentation in einem Produkt.' => 'Werkzeuge entfalten ihren Nutzen im Zusammenspiel mit Wissen über Angebot und Nachfrage sowie Risikomanagement.',
			'Sind Handelsgewinne garantiert?' => 'Garantieren diese Werkzeuge eine bestimmte Trefferquote?',
			'Nein. Trading ist mit Risiken verbunden, und kein Softwarewerkzeug kann Gewinne oder Handelsergebnisse garantieren.' => 'Nein. Wir garantieren weder eine feste Trefferquote noch Gewinne. Ergebnisse hängen von Marktbedingungen, Wissen, Ausführung und Risikomanagement ab.'
		);
		$about = array(
			'جریان معاملاتی خود را منظم‌تر کنید' => 'جریان معاملاتی خود را هوشمندتر کنید',
			'جریان معاملاتی خود را منظم تر کنید' => 'جریان معاملاتی خود را هوشمندتر کنید',
			'ابزارهایی برای جریان کاری منظم‌تر در معامله‌گری' => 'تحلیل هوشمندتر؛ تصمیم‌گیری آگاهانه‌تر',
			'CFOREX بر توسعه و ارائه ابزارهای نرم‌افزاری برای تحلیل تکنیکال و مدیریت پوزیشن در بستر MetaTrader 5 تمرکز دارد.' => 'CFOREX ابزارهای MetaTrader 5 را برای پشتیبانی از خوانش ساختار بازار، نواحی عرضه و تقاضا و مدیریت سنجیده پوزیشن ارائه می‌کند؛ تصمیم نهایی همچنان به دانش و مدیریت ریسک معامله‌گر وابسته است.',
			'ارائه ابزارهای کاربردی، مستندات روشن، اطلاعات دقیق محصول و تجربه خرید و تحویل دیجیتال قابل‌اعتماد، محورهای اصلی تجربه CFOREX هستند.' => 'رویکرد ما ترکیب ابزارهای روشن و کاربردی با دانش بازار است: شناخت عرضه و تقاضا، مشاهده واکنش قیمت، انتظار برای تأیید و سپس مدیریت سنجیده پوزیشن.',
			'Tools for a more structured trading workflow' => 'Tools for smarter market decisions',
			'Clarity for analysis. Control for position management.' => 'Tools for smarter market decisions',
			'Mehr Klarheit in der Analyse. Mehr Struktur im Positionsmanagement.' => 'Werkzeuge für intelligentere Marktentscheidungen',
			'CFOREX focuses on software tools for technical analysis and position management within the MetaTrader 5 environment.' => 'CFOREX develops MetaTrader 5 tools that support market-structure analysis, supply-and-demand context and considered position management. Final decisions still depend on the trader’s knowledge and risk controls.',
			'Practical tools, clear documentation, accurate product information and a dependable digital purchase and delivery experience shape the CFOREX product experience.' => 'Our approach combines practical tools with market knowledge: understanding supply and demand, observing price reactions, waiting for confirmation and managing positions with care.',
			'Werkzeuge für einen strukturierten Trading-Workflow' => 'Werkzeuge für intelligentere Marktentscheidungen',
			'CFOREX konzentriert sich auf Softwarewerkzeuge für technische Analyse und Positionsmanagement innerhalb von MetaTrader 5.' => 'CFOREX entwickelt MetaTrader-5-Tools zur Analyse der Marktstruktur, von Angebots- und Nachfragezonen sowie für ein bewusstes Positionsmanagement. Die Entscheidung bleibt von Wissen und Risikosteuerung der Trader abhängig.',
			'Praktische Werkzeuge, klare Dokumentation, genaue Produktinformationen und ein zuverlässiger digitaler Kauf- und Bereitstellungsprozess prägen das CFOREX-Angebot.' => 'Unser Ansatz verbindet praktische Werkzeuge mit Marktwissen: Angebot und Nachfrage verstehen, Preisreaktionen beobachten, Bestätigung abwarten und Positionen bewusst steuern.'
		);
		$product = array(
			'جریان معاملاتی خود را منظم‌تر کنید' => 'جریان معاملاتی خود را هوشمندتر کنید',
			'جریان معاملاتی خود را منظم تر کنید' => 'جریان معاملاتی خود را هوشمندتر کنید',
			'تحلیل تکنیکال. مدیریت پوزیشن.' => 'تحلیل هوشمندانه‌تر. مدیریت سنجیده‌تر پوزیشن.',
			'یک بسته دیجیتال شامل اندیکاتورهای تخصصی و اکسپرت مدیریت پوزیشن برای MetaTrader 5.' => 'ابزارهای درست می‌توانند تحلیل را ساده‌تر و شفاف‌تر کنند؛ CFOREX Atlas اندیکاتورهای تخصصی و اکسپرت مدیریت پوزیشن را برای MetaTrader 5 کنار هم قرار می‌دهد.',
			'Technical analysis. Position management.' => 'Smarter market analysis. Considered position management.',
			'One digital package with specialist indicators and a dedicated position management EA for MetaTrader 5.' => 'The right tools can make analysis clearer and more efficient. CFOREX Atlas brings specialist indicators and a dedicated position-management EA together for MetaTrader 5.',
			'Technische Analyse. Positionsmanagement.' => 'Intelligentere Marktanalyse. Bewusstes Positionsmanagement.',
			'Ein digitales Paket mit spezialisierten Indikatoren und einem EA für das Positionsmanagement in MetaTrader 5.' => 'Die richtigen Werkzeuge können Analysen klarer und effizienter machen. CFOREX Atlas vereint spezialisierte Indikatoren und einen EA für das Positionsmanagement in MetaTrader 5.'
		);

		$needs_retry = false;
		foreach ( $map as $language => $pages ) {
			if ( ! is_array( $pages ) ) continue;
			foreach ( array( 'home', 'about', 'product' ) as $key ) {
				if ( empty( $pages[ $key ] ) ) continue;
				$post = get_post( absint( $pages[ $key ] ) );
				if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || ! get_post_meta( $post->ID, '_cforex_core_managed', true ) ) continue;
				$replace = 'home' === $key ? $home : ( 'about' === $key ? $about : $product );
				$content = strtr( $post->post_content, $replace );
				if ( 'home' === $key ) {
					$blocks = parse_blocks( $content );
					$method = parse_blocks( self::smart_method_section( $language ) );
					$updated_blocks = array();
					$method_replaced = false;

					// Refresh an existing section as well as inserting it on older pages.
					// This keeps previously generated Polylang pages in sync with authored copy.
					foreach ( $blocks as $block ) {
						$class = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
						if ( false !== strpos( $class, 'cf-method-section' ) ) {
							if ( ! $method_replaced ) {
								$updated_blocks = array_merge( $updated_blocks, $method );
								$method_replaced = true;
							}
							continue;
						}
						$updated_blocks[] = $block;
					}

					if ( ! $method_replaced ) {
						$faq = null;
						$cta = null;
						foreach ( $updated_blocks as $index => $block ) {
							$class = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
							if ( false !== strpos( $class, 'cf-faq-section' ) ) { $faq = $index; break; }
							if ( null === $cta && false !== strpos( $class, 'cf-cta-panel' ) ) $cta = $index;
						}
						$insert = null !== $faq ? $faq : ( null !== $cta ? $cta : count( $updated_blocks ) );
						array_splice( $updated_blocks, $insert, 0, $method );
					}

					$updated_content = serialize_blocks( $updated_blocks );
					if ( $updated_content !== $content ) {
						$content = $updated_content;
					}
				}
				if ( $content !== $post->post_content ) {
					$result = wp_update_post( array( 'ID' => $post->ID, 'post_content' => $content ), true );
					if ( is_wp_error( $result ) ) $needs_retry = true;
				}
			}
		}
		if ( ! $needs_retry ) self::mark_migration_current( 'smart_trading_content', 'cforex_core_smart_trading_content_version', $version );
	}

	/**
	 * Match every translation to the English page's section count and order.
	 * Localized text is retained; English text is used only when a translation
	 * field is genuinely missing, so every language receives the same block tree.
	 */
	private static function normalize_copy_to_english_structure( $key, $copy, $definitions ) {
		$english_copy = isset( $definitions[ $key ]['en'] ) && is_array( $definitions[ $key ]['en'] )
			? $definitions[ $key ]['en']
			: array();
		if ( empty( $english_copy ) ) {
			return $copy;
		}

		// Localize content field-by-field, but never borrow copy from another page.
		foreach ( array( 'title', 'eyebrow', 'headline', 'intro', 'cta', 'risk' ) as $field ) {
			$value = isset( $copy[ $field ] ) ? trim( (string) $copy[ $field ] ) : '';
			if ( '' === $value && isset( $english_copy[ $field ] ) ) {
				$copy[ $field ] = $english_copy[ $field ];
			}
		}

		$localized_sections = isset( $copy['sections'] ) && is_array( $copy['sections'] ) ? $copy['sections'] : array();
		$english_sections = isset( $english_copy['sections'] ) && is_array( $english_copy['sections'] )
			? $english_copy['sections']
			: array();
		$normalized_sections = array();
		foreach ( $english_sections as $index => $english_section ) {
			$localized_section = isset( $localized_sections[ $index ] ) && is_array( $localized_sections[ $index ] )
				? $localized_sections[ $index ]
				: array();
			$title = isset( $localized_section['title'] ) ? trim( (string) $localized_section['title'] ) : '';
			$text = isset( $localized_section['text'] ) ? trim( (string) $localized_section['text'] ) : '';
			$normalized_sections[] = array(
				'title' => '' !== $title ? $title : (string) $english_section['title'],
				'text'  => '' !== $text ? $text : (string) $english_section['text'],
			);
		}

		$copy['sections'] = $normalized_sections;
		return $copy;
	}

	/** Resolve the single canonical page template assigned to each page type. */
	private static function page_template_for_key( $key, $definition ) {
		if ( ! empty( $definition['legal'] ) ) {
			return 'page-legal';
		}
		return 'home' === $key ? 'page-wide' : 'page';
	}

	/** Build every language from the English block structure and translated strings. */
	private static function build_content( $key, $copy, $language, $map, $definitions = null ) {
		$definitions = is_array( $definitions ) ? $definitions : self::definitions();
		$copy = self::normalize_copy_to_english_structure( $key, $copy, $definitions );
		if ( 'home' === $key ) {
			return self::home_content( $copy, $language );
		}
		$blocks = array();
		$blocks[] = '<!-- wp:group {"align":"wide","className":"cf-page-sections","layout":{"type":"constrained"}} --><div class="wp-block-group alignwide cf-page-sections">';
		foreach ( $copy['sections'] as $section ) {
			$blocks[] = '<!-- wp:group {"className":"cf-content-section","layout":{"type":"constrained"}} --><div class="wp-block-group cf-content-section">' . self::heading( $section['title'], 2 ) . self::paragraph( $section['text'] ) . '</div><!-- /wp:group -->';
		}
		$blocks[] = '</div><!-- /wp:group -->';
		if ( 'product' === $key ) {
			$blocks[] = '<!-- wp:group {"className":"cf-product-buy-panel","layout":{"type":"constrained"}} --><div class="wp-block-group cf-product-buy-panel">' . self::heading( $copy['cta'], 3 ) . '<!-- wp:shortcode -->[cforex_product_purchase]<!-- /wp:shortcode --></div><!-- /wp:group -->';
		} elseif ( 'contact' !== $key && ! in_array( $key, array( 'privacy-policy', 'terms', 'refund-policy', 'risk-disclosure', 'imprint' ), true ) ) {
			$target_key = 'product';
			$target_id = ! empty( $map[ $language ][ $target_key ] ) ? absint( $map[ $language ][ $target_key ] ) : 0;
			$target_url = $target_id ? get_permalink( $target_id ) : home_url( '/' );
			$blocks[] = '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $target_url ) . '">' . esc_html( $copy['cta'] ) . '</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
		}
		if ( ! empty( $copy['risk'] ) ) {
			$blocks[] = '<!-- wp:group {"className":"cf-legal-callout","layout":{"type":"constrained"}} --><div class="wp-block-group cf-legal-callout">' . self::paragraph( $copy['risk'] ) . '</div><!-- /wp:group -->';
		}
		return implode( "\n", $blocks );
	}

	/**
	 * Update only known legacy product wording on CFOREX-managed pages.
	 * User-authored text and unrelated page content remain untouched.
	 */
	public static function migrate_position_manager_copy() {
		$version = '2.1.1';
		if ( self::migration_is_current( 'position_manager_copy', 'cforex_core_position_copy_version', $version ) ) {
			return;
		}

		$map = self::get_page_map();
		if ( empty( $map ) || ! is_array( $map ) ) {
			return;
		}

		$replacements = array(
			'CFOREX بر توسعه و ارائه ابزارهای نرم‌افزاری برای تحلیل تکنیکال و اجرای معاملات در بستر MetaTrader 5 تمرکز دارد.' => 'CFOREX بر توسعه و ارائه ابزارهای نرم‌افزاری برای تحلیل تکنیکال و مدیریت پوزیشن در بستر MetaTrader 5 تمرکز دارد.',
			'CFOREX konzentriert sich auf Softwarewerkzeuge für technische Analyse und Handelsausführung innerhalb von MetaTrader 5.' => 'CFOREX konzentriert sich auf Softwarewerkzeuge für technische Analyse und Positionsmanagement innerhalb von MetaTrader 5.',
			'The CFOREX indicator suite and one Expert Advisor for MetaTrader 5 are supplied together as one complete digital product.' => 'The CFOREX indicator suite and one position management Expert Advisor for MetaTrader 5 are supplied together as one complete digital product.',
			'Das CFOREX-Indikatorenpaket und ein Expert Advisor für MetaTrader 5 werden gemeinsam als ein vollständiges digitales Produkt bereitgestellt.' => 'Das CFOREX-Indikatorenpaket und ein Positionsmanagement-Expert-Advisor für MetaTrader 5 werden gemeinsam als ein vollständiges digitales Produkt bereitgestellt.',
			'One digital package containing the CFOREX indicator suite and a dedicated Expert Advisor, built for the MetaTrader 5 platform.' => 'One digital package containing the CFOREX indicator suite and a dedicated position management Expert Advisor, built for MetaTrader 5.',
			'Ein digitales Paket mit dem CFOREX-Indikatorenpaket und einem dedizierten Expert Advisor für die MetaTrader-5-Plattform.' => 'Ein digitales Paket mit dem CFOREX-Indikatorenpaket und einem dedizierten Positionsmanagement-Expert-Advisor für MetaTrader 5.',
			'The CFOREX indicator suite and one Expert Advisor are offered together as a single digital product.' => 'The CFOREX indicator suite and one position management Expert Advisor are offered together as a single digital product.',
			'Das CFOREX-Indikatorenpaket und ein Expert Advisor werden gemeinsam als ein digitales Produkt angeboten.' => 'Das CFOREX-Indikatorenpaket und ein Positionsmanagement-Expert-Advisor werden gemeinsam als ein digitales Produkt angeboten.',
			'CFOREX konzentriert sich auf Softwarewerkzeuge für technische Analyse und Positionsmanagement innerhalb von MetaTrader 5.' => 'CFOREX konzentriert sich auf Softwarewerkzeuge für technische Analyse und Positionsmanagement innerhalb von MetaTrader 5.',
			'تحلیل منسجم‌تر، معامله هدفمندتر.' => 'تحلیل دقیق‌تر؛ مدیریت منظم‌تر پوزیشن.',
			'A more structured way to trade.' => 'Clarity for analysis. Control for position management.',
			'Strukturierter am Markt handeln.' => 'Mehr Klarheit in der Analyse. Mehr Struktur im Positionsmanagement.',
			'CFOREX focuses on software tools for technical analysis and trade execution within the MetaTrader 5 environment.' => 'CFOREX focuses on software tools for technical analysis and position management within the MetaTrader 5 environment.',
			'CFOREX tools are designed to assist with analysis and trade execution. They do not guarantee profits or any particular outcome.' => 'CFOREX tools support technical analysis and position management. They do not guarantee profits or any particular outcome.',
			'ابزارهای CFOREX برای کمک به تحلیل و اجرای معاملات طراحی شده‌اند و تضمینی برای سود یا نتیجه مشخص ایجاد نمی‌کنند.' => 'ابزارهای CFOREX برای کمک به تحلیل تکنیکال و مدیریت پوزیشن طراحی شده‌اند و تضمینی برای سود یا نتیجه مشخص ایجاد نمی‌کنند.',
			'CFOREX-Tools unterstützen Analyse und Handelsausführung. Sie garantieren weder Gewinne noch bestimmte Ergebnisse.' => 'CFOREX-Tools unterstützen die technische Analyse und das Positionsmanagement. Sie garantieren weder Gewinne noch bestimmte Ergebnisse.',
			'معامله خودکار' => 'مدیریت پوزیشن',
			'اکسپرت معاملاتی' => 'اکسپرت مدیریت پوزیشن',
			'ابزارهای تحلیل و معامله خودکار، در کنار هم' => 'تحلیل و مدیریت پوزیشن برای MetaTrader 5',
			'ابزارهای تحلیل تکنیکال و معامله خودکار در قالب یک محصول هماهنگ؛ برای ایجاد یک جریان کاری منظم‌تر در متاتریدر ۵.' => 'مجموعه‌ای هماهنگ از ابزارهای تحلیل تکنیکال و مدیریت پوزیشن برای یک جریان کاری منظم‌تر در MetaTrader 5.',
			'یک اکسپرت اختصاصی برای تکمیل مجموعه ابزارها و فراهم‌کردن قابلیت معامله خودکار در همان پلتفرم.' => 'یک اکسپرت اختصاصی برای مدیریت پوزیشن‌های معاملاتی در MetaTrader 5 که در کنار مجموعه اندیکاتورها ارائه می‌شود.',
			'مجموعه‌ای یکپارچه برای متاتریدر ۵ که ابزارهای تحلیل نمودار و یک اکسپرت معاملاتی را در قالب یک بسته کامل گرد هم می‌آورد.' => 'بسته‌ای یکپارچه برای MetaTrader 5، شامل مجموعه اندیکاتورهای تخصصی و اکسپرت اختصاصی مدیریت پوزیشن.',
			'Bring chart analysis and execution into one MT5 workflow with a coordinated suite of trading indicators and a dedicated Expert Advisor.' => 'Bring market analysis and position management into one MT5 workflow with a coordinated indicator suite and a dedicated position management Expert Advisor.',
			'Technical-analysis tools and automated trading in one coordinated product, designed for a more structured MetaTrader 5 workflow.' => 'A coordinated suite of technical-analysis indicators and a dedicated position management Expert Advisor, built for a more structured MetaTrader 5 workflow.',
			'A dedicated Expert Advisor that complements the toolset and provides automated trading functionality within the same platform.' => 'A dedicated Expert Advisor designed to help manage trading positions within MetaTrader 5, complementing the indicator suite.',
			'Analysis tools and automation, brought together.' => 'CFOREX Atlas for MetaTrader 5',
			'Analysis and execution in one environment' => 'Market analysis and position management in one workspace',
			'AUTOMATED TRADING' => 'POSITION MANAGEMENT',
			'Trade automation' => 'Position management',
			'Strukturierter am Markt handeln.' => 'Mehr Klarheit in der Analyse. Mehr Struktur im Positionsmanagement.',
			'Verbinden Sie Chartanalyse und Handelsausführung in einem MT5-Workflow – mit einem abgestimmten Indikatorenpaket und einem Expert Advisor.' => 'Verbinden Sie Marktanalyse und Positionsmanagement in einem MT5-Workflow – mit einem abgestimmten Indikatorenpaket und einem dedizierten Positionsmanagement-Expert-Advisor.',
			'Werkzeuge für technische Analyse und automatisierten Handel in einem abgestimmten Produkt – für einen strukturierten MetaTrader-5-Workflow.' => 'Ein abgestimmtes Indikatorenpaket und ein dedizierter Expert Advisor für das Positionsmanagement – für einen strukturierten MetaTrader-5-Workflow.',
			'Ein dedizierter Expert Advisor ergänzt das Toolkit und ermöglicht automatisierte Handelsfunktionen innerhalb derselben Plattform.' => 'Ein dedizierter Expert Advisor zur Verwaltung von Handelspositionen innerhalb derselben MetaTrader-5-Umgebung.',
			'Analyse und Automatisierung in einem Paket.' => 'CFOREX Atlas für MetaTrader 5',
			'AUTOMATISIERTER HANDEL' => 'POSITIONSMANAGEMENT',
		);
		uksort( $replacements, function( $first, $second ) {
			return strlen( $second ) <=> strlen( $first );
		} );

		$page_ids = array();
		foreach ( $map as $language_pages ) {
			if ( ! is_array( $language_pages ) ) {
				continue;
			}
			foreach ( $language_pages as $page_id ) {
				$page_id = absint( $page_id );
				if ( $page_id ) {
					$page_ids[ $page_id ] = $page_id;
				}
			}
		}

		foreach ( $page_ids as $page_id ) {
			$post = get_post( $page_id );
			if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
				continue;
			}
			if ( ! get_post_meta( $page_id, '_cforex_core_managed', true ) ) {
				continue;
			}

			$updated_content = str_replace(
				array_keys( $replacements ),
				array_values( $replacements ),
				$post->post_content
			);

			if ( $updated_content !== $post->post_content ) {
				wp_update_post(
					array(
						'ID'           => $page_id,
						'post_content' => $updated_content,
					)
				);
			}
			update_post_meta( $page_id, '_cforex_core_position_copy_version', $version );
		}

		self::mark_migration_current( 'position_manager_copy', 'cforex_core_position_copy_version', $version );
	}

	/**
	 * Recursively remove one specific CFOREX marketing block while keeping Gutenberg's
	 * innerContent placeholders in sync. Only pages marked as CFOREX-managed are touched.
	 */
	private static function filter_marketing_block_tree( $block, $mode, &$removed, $network_questions ) {
		$class_name = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
		$serialized = serialize_blocks( array( $block ) );
		$remove_block = 'home' === $mode && false !== strpos( $class_name, 'cf-payment-section' );

		if ( 'faq' === $mode && false !== strpos( $class_name, 'cf-content-section' ) ) {
			foreach ( $network_questions as $question ) {
				if ( false !== strpos( $serialized, $question ) ) {
					$remove_block = true;
					break;
				}
			}
		}
		if ( $remove_block ) {
			$removed++;
			return null;
		}

		$children = isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ? $block['innerBlocks'] : array();
		if ( ! empty( $children ) ) {
			$old_content = isset( $block['innerContent'] ) && is_array( $block['innerContent'] ) ? $block['innerContent'] : array();
			$new_children = array();
			$new_content = array();
			$child_index = 0;

			if ( empty( $old_content ) ) {
				foreach ( $children as $child ) {
					$filtered_child = self::filter_marketing_block_tree( $child, $mode, $removed, $network_questions );
					if ( null !== $filtered_child ) {
						$new_children[] = $filtered_child;
					}
				}
			} else {
				foreach ( $old_content as $chunk ) {
					if ( null !== $chunk ) {
						$new_content[] = $chunk;
						continue;
					}
					if ( isset( $children[ $child_index ] ) ) {
						$filtered_child = self::filter_marketing_block_tree( $children[ $child_index ], $mode, $removed, $network_questions );
						if ( null !== $filtered_child ) {
							$new_children[] = $filtered_child;
							$new_content[] = null;
						}
					}
					$child_index++;
				}
				// Preserve any child that did not have a placeholder in malformed legacy markup.
				while ( isset( $children[ $child_index ] ) ) {
					$filtered_child = self::filter_marketing_block_tree( $children[ $child_index ], $mode, $removed, $network_questions );
					if ( null !== $filtered_child ) {
						$new_children[] = $filtered_child;
					}
					$child_index++;
				}
				$block['innerContent'] = $new_content;
			}
			$block['innerBlocks'] = $new_children;
		}
		return $block;
	}

	/**
	 * Remove the unnecessary payment-network explainer from managed sales pages.
	 * The checkout itself retains payment instructions where they are actually needed.
	 */
	public static function migrate_marketing_layout() {
		$version = '2.2.3';
		if ( self::migration_is_current( 'marketing_layout', 'cforex_core_marketing_layout_version', $version ) ) {
			return;
		}
		$map = self::get_page_map();
		if ( ! is_array( $map ) || empty( $map ) || ! function_exists( 'parse_blocks' ) || ! function_exists( 'serialize_blocks' ) ) {
			return;
		}
		$network_questions = array(
			'چه شبکه‌هایی برای پرداخت تتر پشتیبانی می‌شوند؟',
			'Which USDT networks are supported?',
			'Welche USDT-Netzwerke werden unterstützt?',
		);
		$removed_home = 0;
		$removed_faq  = 0;

		foreach ( $map as $language_pages ) {
			if ( ! is_array( $language_pages ) ) {
				continue;
			}
			foreach ( array( 'home', 'faq', 'shop' ) as $key ) {
				if ( empty( $language_pages[ $key ] ) ) {
					continue;
				}
				$page_id = absint( $language_pages[ $key ] );
				$post = get_post( $page_id );
				if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || ! get_post_meta( $page_id, '_cforex_core_managed', true ) ) {
					continue;
				}
				if ( 'shop' === $key ) {
					$updated_content = preg_replace(
						'~(<div class="wp-block-group cf-product-buy-panel">.*?<!-- wp:shortcode -->)\\[cforex_support_email\\](<!-- /wp:shortcode -->)~s',
						'$1[cforex_product_catalog]$2',
						$post->post_content,
						-1,
						$replaced
					);
					if ( $replaced && $updated_content ) {
						wp_update_post(
							array(
								'ID'           => $page_id,
								'post_content' => $updated_content,
							)
						);
					}
					continue;
				}
				$removed = 0;
				$filtered = array();
				foreach ( parse_blocks( $post->post_content ) as $block ) {
					$filtered_block = self::filter_marketing_block_tree( $block, $key, $removed, $network_questions );
					if ( null !== $filtered_block ) {
						$filtered[] = $filtered_block;
					}
				}
				if ( $removed ) {
					wp_update_post(
						array(
							'ID'           => $page_id,
							'post_content' => serialize_blocks( $filtered ),
						)
					);
					if ( 'home' === $key ) {
						$removed_home += $removed;
					} else {
						$removed_faq += $removed;
					}
				}
			}
		}
		self::mark_migration_current( 'marketing_layout', 'cforex_core_marketing_layout_version', $version );
		update_option(
			'cforex_core_marketing_layout_migration',
			array( 'home_sections_removed' => $removed_home, 'faq_sections_removed' => $removed_faq ),
			false
		);
	}



	/**
	 * Replace the known legacy hero visual markup without relying on Gutenberg's
	 * parsed block tree. Older seeded pages can contain nested raw HTML inside a
	 * Group block, which makes the visual child inconsistent across WP versions.
	 */
	private static function replace_legacy_hero_visual_markup( $content ) {
		if (
			! is_string( $content ) ||
			false !== strpos( $content, '[cforex_hero_chart]' ) ||
			false === strpos( $content, 'cf-visual-panel' )
		) {
			return $content;
		}

		$pattern = '/<div[^>]*class="[^"]*cf-visual-panel[^"]*"[^>]*>/i';
		if ( ! preg_match( $pattern, $content, $opening, PREG_OFFSET_CAPTURE ) ) {
			return $content;
		}

		$opening_tag    = $opening[0][0];
		$opening_offset = $opening[0][1];
		$depth          = 0;
		$visual_end     = false;
		if ( preg_match_all( '/<\/?div[^>]*>/i', $content, $div_tags, PREG_OFFSET_CAPTURE, $opening_offset ) ) {
			foreach ( $div_tags[0] as $tag_match ) {
				$tag = $tag_match[0];
				if ( 0 === stripos( $tag, '</div' ) ) {
					$depth--;
					if ( 0 === $depth ) {
						$visual_end = $tag_match[1] + strlen( $tag );
						break;
					}
				} else {
					$depth++;
				}
			}
		}
		if ( false === $visual_end ) {
			return $content;
		}

		$prefix       = substr( $content, 0, $opening_offset );
		$block_start  = strrpos( $prefix, '<!-- wp:group' );
		$block_open_end = false === $block_start ? false : strpos( $content, '-->', $block_start );
		if ( false === $block_open_end || $block_open_end >= $opening_offset ) {
			return $content;
		}
		$block_comment = substr( $content, $block_start, $block_open_end + 3 - $block_start );
		if ( false === strpos( $block_comment, 'cf-visual-panel' ) ) {
			return $content;
		}

		$close_comment = strpos( $content, '<!-- /wp:group -->', $visual_end );
		if ( false === $close_comment ) {
			return $content;
		}
		$block_end = $close_comment + strlen( '<!-- /wp:group -->' );
		$replacement = '<!-- wp:group {"className":"cf-visual-panel cf-chart-panel","layout":{"type":"constrained"}} --><div class="wp-block-group cf-visual-panel cf-chart-panel"><!-- wp:shortcode -->[cforex_hero_chart]<!-- /wp:shortcode --></div><!-- /wp:group -->';

		return substr( $content, 0, $block_start ) . $replacement . substr( $content, $block_end );
	}

	/**
	 * Replace the original decorative hero orbit with the animated chart on managed home pages.
	 * Only the known theme-generated visual block is replaced; page copy and user-authored blocks stay intact.
	 */
	private static function replace_legacy_hero_visual_block( $block, &$replaced ) {
		$class_name = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
		if (
			! $replaced &&
			isset( $block['blockName'] ) &&
			'core/group' === $block['blockName'] &&
			false !== strpos( $class_name, 'cf-visual-panel' )
		) {
			$serialized = serialize_blocks( array( $block ) );
			if ( false !== strpos( $serialized, 'cf-visual-orbit' ) && false !== strpos( $serialized, 'cf-visual-module' ) ) {
				$replaced = true;
				return array(
					'blockName'    => 'core/group',
					'attrs'        => array(
						'className' => 'cf-visual-panel cf-chart-panel',
						'layout'    => array( 'type' => 'constrained' ),
					),
					'innerBlocks'  => array(
						array(
							'blockName'    => 'core/shortcode',
							'attrs'        => array(),
							'innerBlocks'  => array(),
							'innerHTML'    => '[cforex_hero_chart]',
							'innerContent' => array( '[cforex_hero_chart]' ),
						),
					),
					'innerHTML'    => '<div class="wp-block-group cf-visual-panel cf-chart-panel">',
					'innerContent' => array(
						'<div class="wp-block-group cf-visual-panel cf-chart-panel">',
						null,
						'</div>',
					),
				);
			}
		}

		if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
			foreach ( $block['innerBlocks'] as $index => $child ) {
				$block['innerBlocks'][ $index ] = self::replace_legacy_hero_visual_block( $child, $replaced );
			}
		}
		return $block;
	}

	/** One-time, page-safe migration for the CFOREX Atlas animated hero chart. */
	public static function migrate_hero_chart() {
		$version = '2.4.3';
		if ( self::migration_is_current( 'hero_chart', 'cforex_core_hero_chart_version', $version ) ) {
			return;
		}
		if ( ! function_exists( 'parse_blocks' ) || ! function_exists( 'serialize_blocks' ) ) {
			return;
		}

		$page_ids = array();
		$map      = self::get_page_map();
		if ( is_array( $map ) ) {
			foreach ( $map as $language_pages ) {
				if ( is_array( $language_pages ) && ! empty( $language_pages['home'] ) ) {
					$page_id = absint( $language_pages['home'] );
					if ( $page_id ) {
						$page_ids[ $page_id ] = $page_id;
					}
				}
			}
		}
		$front_page_id = absint( get_option( 'page_on_front' ) );
		if ( $front_page_id ) {
			$page_ids[ $front_page_id ] = $front_page_id;
		}
		if ( empty( $page_ids ) ) {
			return;
		}

		$checked  = 0;
		$migrated = 0;
		$failed   = false;
		$pending  = array();

		foreach ( array_values( $page_ids ) as $page_id ) {
			$post = get_post( $page_id );
			if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
				$pending[] = $page_id;
				continue;
			}
			$checked++;

			if ( false !== strpos( $post->post_content, '[cforex_hero_chart]' ) ) {
				update_post_meta( $page_id, '_cforex_core_hero_chart_version', $version );
				continue;
			}

			$updated_content = self::replace_legacy_hero_visual_markup( $post->post_content );
			if ( $updated_content === $post->post_content ) {
				$blocks   = parse_blocks( $post->post_content );
				$replaced = false;
				foreach ( $blocks as $index => $block ) {
					$blocks[ $index ] = self::replace_legacy_hero_visual_block( $block, $replaced );
				}
				if ( $replaced ) {
					$updated_content = serialize_blocks( $blocks );
				}
			}

			if ( false === strpos( $updated_content, '[cforex_hero_chart]' ) ) {
				$pending[] = $page_id;
				continue;
			}

			$result = wp_update_post(
				array(
					'ID'           => $page_id,
					'post_content' => $updated_content,
				),
				true
			);
			if ( is_wp_error( $result ) || ! $result ) {
				$failed   = true;
				$pending[] = $page_id;
				continue;
			}

			$updated_post = get_post( $page_id );
			if ( ! $updated_post instanceof WP_Post || false === strpos( $updated_post->post_content, '[cforex_hero_chart]' ) ) {
				$failed   = true;
				$pending[] = $page_id;
				continue;
			}

			update_post_meta( $page_id, '_cforex_core_hero_chart_version', $version );
			$migrated++;
		}

		$pending = array_values( array_unique( $pending ) );
		if ( $checked > 0 && ! $failed && empty( $pending ) ) {
			self::mark_migration_current( 'hero_chart', 'cforex_core_hero_chart_version', $version );
			update_option(
				'cforex_core_hero_chart_migration',
				array(
					'updated_home_pages' => $migrated,
					'checked_home_pages' => $checked,
					'completed'          => true,
				),
				false
			);
			return;
		}

		update_option(
			'cforex_core_hero_chart_migration',
			array(
				'updated_home_pages' => $migrated,
				'checked_home_pages' => $checked,
				'pending_page_ids'   => $pending,
				'completed'          => false,
				'last_attempt'       => current_time( 'mysql', true ),
			),
			false
		);
	}

	/** Migrate managed starter pages and the configured single digital bundle to the CFOREX Atlas identity. */
	public static function migrate_atlas_branding() {
		$version = '2.3.0';
		if ( self::migration_is_current( 'atlas_branding', 'cforex_core_atlas_branding_version', $version ) ) {
			self::migrate_atlas_download_name();
			return;
		}
		$map = self::get_page_map();
		if ( ! is_array( $map ) || empty( $map ) ) return;
		$replace = array(
			'CFOREX · مجموعه ابزارهای متاتریدر ۵' => 'CFOREX ATLAS · مجموعه ابزارهای MT5',
			'CFOREX · METATRADER 5 TOOLKIT' => 'CFOREX ATLAS · MT5 TOOLKIT',
			'CFOREX · METATRADER-5-TOOLKIT' => 'CFOREX ATLAS · MT5-TOOLKIT',
			'تحلیل دقیق‌تر؛ مدیریت منظم‌تر پوزیشن.' => 'تحلیل بازار. مدیریت پوزیشن.',
			'Clarity for analysis. Control for position management.' => 'Market insight. Position control.',
			'Mehr Klarheit in der Analyse. Mehr Struktur im Positionsmanagement.' => 'Marktanalyse. Positionsmanagement.',
			'بسته کامل CFOREX برای MT5' => 'CFOREX Atlas برای MetaTrader 5',
			'CFOREX MT5 Complete Bundle' => 'CFOREX Atlas — MT5 Suite',
			'CFOREX MT5 Komplett-Bundle' => 'CFOREX Atlas — MT5-Toolkit',
			'مجموعه ابزارهای معاملاتی برای متاتریدر ۵' => 'تحلیل تکنیکال. مدیریت پوزیشن.',
			'A coordinated trading toolkit for MetaTrader 5' => 'Technical analysis. Position management.',
			'Ein abgestimmtes Trading-Toolkit für MetaTrader 5' => 'Technische Analyse. Positionsmanagement.',
			'فروشگاه CFOREX' => 'فروشگاه CFOREX',
			'CFOREX Store' => 'CFOREX Store',
			'CFOREX-Shop' => 'CFOREX-Shop',
			'بسته ابزارهای CFOREX' => 'CFOREX Atlas برای MetaTrader 5',
			'CFOREX trading software' => 'The CFOREX Atlas MT5 suite',
			'CFOREX Trading-Software' => 'Das CFOREX Atlas MT5-Toolkit',
			'محصول اصلی CFOREX' => 'محصول CFOREX ATLAS',
			'THE CFOREX PRODUCT' => 'THE CFOREX ATLAS PRODUCT',
			'DAS CFOREX-PRODUKT' => 'DAS CFOREX ATLAS PRODUKT',
			'در بسته CFOREX چه چیزهایی وجود دارد؟' => 'CFOREX Atlas شامل چیست؟',
			'CFOREX WORKSPACE' => 'CFOREX ATLAS WORKSPACE',
			'محیط کاری CFOREX' => 'CFOREX ATLAS WORKSPACE',
			'تحلیل بازار و مدیریت پوزیشن در یک محیط' => 'تحلیل و مدیریت، کنار هم',
			'Market analysis and position management in one workspace' => 'Analysis and control in one workspace',
			'Marktanalyse und Positionsmanagement in einem Workspace' => 'Analyse und Kontrolle in einem Workspace',
			'CFOREX <b>MT5</b>' => 'CFOREX <b>ATLAS</b>',
			'طراحی‌شده برای کار واقعی با نمودار' => 'CFOREX ATLAS · ابزارهای MT5',
			'از تحلیل بازار تا مدیریت پوزیشن، بدون شلوغی اضافه' => 'همه ابزارهای اصلی، در یک مجموعه',
			'اندیکاتورهای تخصصی برای بررسی ساختار، روند و شرایط بازار در محیط آشنای MetaTrader 5.' => 'برای بررسی ساختار بازار، روند و شرایط نمودار.',
			'یک اکسپرت اختصاصی برای کمک به مدیریت پوزیشن‌ها؛ نه سیستم معامله‌گر خودکار.' => 'اکسپرتی برای مدیریت پوزیشن‌های باز؛ نه اجرای خودکار معاملات.',
			'ابزارهای تحلیل و مدیریت در یک بسته دیجیتال، همراه با مستندات و مسیر دریافت مشخص.' => 'اندیکاتورها، اکسپرت و مستندات در یک محصول واحد.',
			'BUILT FOR YOUR CHART WORKFLOW' => 'CFOREX ATLAS · MT5 TOOLKIT',
			'From market context to position management — with less clutter' => 'A focused toolkit for MetaTrader 5',
			'FÜR DEN ARBEITSALLTAG AM CHART' => 'CFOREX ATLAS · MT5-TOOLKIT',
			'Von der Marktanalyse bis zum Positionsmanagement — klar strukturiert' => 'Ein fokussiertes Toolkit für MetaTrader 5',
			'Read the market with clarity' => 'Technical analysis',
			'Keep position management in focus' => 'Position management',
			'One considered toolkit' => 'One digital bundle',
			'Den Markt klarer lesen' => 'Technische Analyse',
			'Positionsmanagement im Fokus' => 'Positionsmanagement',
			'Ein durchdachtes Toolkit' => 'Ein digitales Paket',
			'Bring more structure to position management' => 'Meet CFOREX Atlas',
			'Bringen Sie mehr Struktur in Ihr Positionsmanagement' => 'Lernen Sie CFOREX Atlas kennen',
			'مدیریت پوزیشن‌های خود را منظم‌تر کنید' => 'با CFOREX Atlas آشنا شوید'
		);
		$product_titles = array( 'بسته کامل CFOREX برای MT5', 'CFOREX MT5 Complete Bundle', 'CFOREX MT5 Komplett-Bundle', 'CFOREX MT5 Bundle', 'Complete CFOREX MT5 Bundle' );
		$shop_titles = array( 'فروشگاه CFOREX', 'CFOREX Store', 'CFOREX-Shop', 'فروشگاه CFOREX Atlas', 'CFOREX Atlas Store', 'CFOREX Atlas Shop' );
		foreach ( $map as $language => $pages ) {
			if ( ! is_array( $pages ) ) continue;
			foreach ( array( 'home', 'product', 'shop' ) as $key ) {
				if ( empty( $pages[ $key ] ) ) continue;
				$id = absint( $pages[ $key ] );
				$post = get_post( $id );
				if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || ! get_post_meta( $id, '_cforex_core_managed', true ) ) continue;
				$args = array( 'ID' => $id );
				$changed = false;
				$content = str_replace( array_keys( $replace ), array_values( $replace ), $post->post_content );
				if ( $content !== $post->post_content ) { $args['post_content'] = $content; $changed = true; }
				if ( 'product' === $key && in_array( $post->post_title, $product_titles, true ) ) {
					$args['post_title'] = 'fa' === $language ? 'CFOREX Atlas برای MetaTrader 5' : ( 'de' === $language ? 'CFOREX Atlas — MT5-Toolkit' : 'CFOREX Atlas — MT5 Suite' );
					$changed = true;
				} elseif ( 'shop' === $key && in_array( $post->post_title, $shop_titles, true ) ) {
					$args['post_title'] = 'fa' === $language ? 'فروشگاه CFOREX' : ( 'de' === $language ? 'CFOREX-Shop' : 'CFOREX Store' );
					$changed = true;
				}
				if ( $changed ) wp_update_post( $args );
			}
		}
		self::migrate_atlas_download_name();
		self::mark_migration_current( 'atlas_branding', 'cforex_core_atlas_branding_version', $version );
	}


	/** Keep the CFOREX Atlas name on the product itself, not on generic site or shop identity. */
	public static function migrate_product_name_scope() {
		$version = '1.0.0';
		if ( self::migration_is_current( 'product_name_scope', 'cforex_core_product_name_scope_version', $version ) ) {
			return;
		}

		$map = self::get_page_map();
		$shop_titles = array(
			'fa' => 'فروشگاه CFOREX',
			'en' => 'CFOREX Store',
			'de' => 'CFOREX-Shop',
			'es' => 'Tienda CFOREX',
			'fr' => 'Boutique CFOREX',
			'pt' => 'Loja CFOREX',
			'ar' => 'متجر CFOREX',
			'ru' => 'Магазин CFOREX',
			'zh' => 'CFOREX 商店',
			'ja' => 'CFOREX ストア',
			'tr' => 'CFOREX Mağazası',
			'it' => 'Negozio CFOREX',
			'hi' => 'CFOREX स्टोर',
			'id' => 'Toko CFOREX',
			'nl' => 'CFOREX-winkel',
			'pl' => 'Sklep CFOREX',
			'ko' => 'CFOREX 스토어',
			'vi' => 'Cửa hàng CFOREX',
			'th' => 'ร้านค้า CFOREX',
			'ms' => 'Kedai CFOREX',
			'uk' => 'Магазин CFOREX',
		);

		if ( is_array( $map ) ) {
			foreach ( $map as $language => $pages ) {
				if ( ! is_array( $pages ) ) {
					continue;
				}
				foreach ( array( 'home', 'shop' ) as $key ) {
					if ( empty( $pages[ $key ] ) ) {
						continue;
					}
					$id = absint( $pages[ $key ] );
					$post = get_post( $id );
					if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || ! get_post_meta( $id, '_cforex_core_managed', true ) ) {
						continue;
					}

					$args = array( 'ID' => $id );
					$changed = false;
					if ( 'home' === $key ) {
						$replacements = array(
							'CFOREX ATLAS ·' => 'CFOREX ·',
							'CFOREX ATLAS WORKSPACE' => 'MT5 WORKSPACE',
							'CFOREX Atlas Workspace' => 'MT5 Workspace',
							'CFOREX <b>ATLAS</b>' => 'CFOREX',
							'Meet CFOREX Atlas' => 'Explore the MT5 toolkit',
							'Lernen Sie CFOREX Atlas kennen' => 'Entdecken Sie das MT5-Toolkit',
							'با CFOREX Atlas آشنا شوید' => 'آشنایی با ابزارهای MT5',
						);
						$content = str_replace( array_keys( $replacements ), array_values( $replacements ), $post->post_content );
						if ( $content !== $post->post_content ) {
							$args['post_content'] = $content;
							$changed = true;
						}
					} else {
						$title = isset( $shop_titles[ $language ] ) ? $shop_titles[ $language ] : 'CFOREX Store';
						if ( $post->post_title !== $title ) {
							$args['post_title'] = $title;
							$changed = true;
						}
					}

					if ( $changed ) {
						wp_update_post( $args );
					}
				}
			}
		}

		self::mark_migration_current( 'product_name_scope', 'cforex_core_product_name_scope_version', $version );
	}


	/** Rename the configured EDD download when it exists, even if EDD is configured after page setup. */
	private static function migrate_atlas_download_name() {
		$version = '2.3.0';
		if ( self::migration_is_current( 'atlas_download_name', 'cforex_core_atlas_download_name_version', $version ) || ! function_exists( 'cforex_core_get_settings' ) ) {
			return;
		}
		$settings = cforex_core_get_settings();
		$download_id = isset( $settings['download_id'] ) ? absint( $settings['download_id'] ) : 0;
		if ( ! $download_id || 'download' !== get_post_type( $download_id ) ) {
			return;
		}
		$ids = array( $download_id );
		if ( function_exists( 'pll_languages_list' ) && function_exists( 'pll_get_post' ) ) {
			foreach ( (array) pll_languages_list( array( 'fields' => 'slug' ) ) as $language ) {
				$translated_id = absint( pll_get_post( $download_id, $language ) );
				if ( $translated_id && 'download' === get_post_type( $translated_id ) ) {
					$ids[] = $translated_id;
				}
			}
		}
		foreach ( array_unique( $ids ) as $id ) {
			if ( 'CFOREX Atlas' !== get_the_title( $id ) ) {
				wp_update_post( array( 'ID' => $id, 'post_title' => 'CFOREX Atlas' ) );
			}
		}
		self::mark_migration_current( 'atlas_download_name', 'cforex_core_atlas_download_name_version', $version );
	}


	/** Create or repair pages without overwriting existing page content. */
	public static function create_pages() {
		$definitions = self::definitions();
		$content_languages = null;
		foreach ( $definitions as $page_definition ) {
			if ( ! is_array( $page_definition ) ) {
				continue;
			}
			$page_languages = array();
			foreach ( $page_definition as $language_slug => $copy ) {
				if ( is_array( $copy ) && isset( $copy['title'], $copy['sections'] ) ) {
					$page_languages[] = sanitize_key( $language_slug );
				}
			}
			$content_languages = null === $content_languages
				? $page_languages
				: array_values( array_intersect( $content_languages, $page_languages ) );
		}
		$content_languages = is_array( $content_languages ) ? array_values( array_unique( $content_languages ) ) : array();

		$map = get_option( self::OPTION_PAGES, array() );
		if ( ! is_array( $map ) ) {
			$map = array();
		}

		$polylang_active = function_exists( 'pll_languages_list' ) && function_exists( 'pll_set_post_language' ) && function_exists( 'pll_save_post_translations' );
		$default_language = 'fa';
		if ( $polylang_active ) {
			$configured = pll_languages_list( array( 'fields' => 'slug' ) );
			$configured = is_array( $configured ) ? array_values( array_unique( array_map( 'sanitize_key', $configured ) ) ) : array();
			$languages = array_values( array_intersect( $configured, $content_languages ) );
			$pll_default = function_exists( 'pll_default_language' ) ? pll_default_language( 'slug' ) : '';
			$default_language = $pll_default ? sanitize_key( $pll_default ) : 'fa';

			// Polylang owns language configuration. CFOREX only seeds a page when
			// an authored translation exists; it never creates fallback draft copies.
			if ( empty( $languages ) || ! in_array( $default_language, $languages, true ) ) {
				return array(
					'created'      => 0,
					'existing'     => 0,
					'drafts'       => 0,
					'languages'    => $languages,
					'translations' => 0,
					'polylang'     => true,
					'pages'        => $map,
					'reason'       => 'default-language-copy-missing',
				);
			}
		} else {
			$languages = in_array( 'fa', $content_languages, true ) ? array( 'fa' ) : array_slice( $content_languages, 0, 1 );
			$default_language = ! empty( $languages ) ? reset( $languages ) : '';
		}

		if ( empty( $languages ) ) {
			return array(
				'created'      => 0,
				'existing'     => 0,
				'drafts'       => 0,
				'languages'    => array(),
				'translations' => 0,
				'polylang'     => $polylang_active,
				'pages'        => $map,
				'reason'       => 'no-authored-language-copy',
			);
		}

		$created = 0;
		$existing = 0;
		$drafts = 0;
		$translations = array();

		$page_order = array( 'product', 'about', 'installation', 'faq', 'contact', 'privacy-policy', 'terms', 'refund-policy', 'risk-disclosure', 'imprint', 'home' );
		foreach ( $page_order as $key ) {
			$definition = $definitions[ $key ];
			$page_ids = array();
			foreach ( $languages as $language ) {
				$copy = $definition[ $language ];
				$slug = isset( $definition['slugs'][ $language ] ) ? $definition['slugs'][ $language ] : ( 'en' === $language ? $definition['slugs']['en'] : $definition['slugs']['en'] . '-' . $language );
				$found_id = 0;

				if ( ! empty( $map[ $language ][ $key ] ) && 'page' === get_post_type( absint( $map[ $language ][ $key ] ) ) ) {
					$candidate_id = absint( $map[ $language ][ $key ] );
					$candidate_language = $polylang_active && function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $candidate_id, 'slug' ) : '';
					if ( ! $candidate_language || $candidate_language === $language ) {
						$found_id = $candidate_id;
					}
				}
				if ( ! $found_id ) {
					$existing_page = get_page_by_path( $slug, OBJECT, 'page' );
					if ( $existing_page ) {
						$candidate_language = $polylang_active && function_exists( 'pll_get_post_language' ) ? pll_get_post_language( absint( $existing_page->ID ), 'slug' ) : '';
						if ( ! $candidate_language || $candidate_language === $language ) {
							$found_id = absint( $existing_page->ID );
						}
					}
				}

				if ( $found_id ) {
					$existing++;
					$page_ids[ $language ] = $found_id;
					$map[ $language ][ $key ] = $found_id;
					if ( $polylang_active ) {
						pll_set_post_language( $found_id, $language );
					}
					$existing_managed = get_post_meta( $found_id, '_cforex_core_managed', true ) && $key === get_post_meta( $found_id, '_cforex_core_page_key', true );
					if ( $existing_managed && 'en' !== $language && isset( $definition[ $language ] ) && 'draft' === get_post_status( $found_id ) ) {
						$target_status = isset( $definition['status'] ) ? $definition['status'] : 'publish';
						wp_update_post(
							array(
								'ID'           => $found_id,
								'post_title'   => $definition[ $language ]['title'],
								'post_content' => self::build_content( $key, $definition[ $language ], $language, $map, $definitions ),
								'post_status'  => $target_status,
							)
						);
						if ( 'home' === $key ) {
							update_post_meta( $found_id, '_cforex_core_home_language_copy', '1' );
						}
					}
					continue;
				}

				$english_page_id = ! empty( $map['en'][ $key ] ) ? absint( $map['en'][ $key ] ) : 0;
				$english_page = $english_page_id ? get_post( $english_page_id ) : null;
				$status = $english_page
					? $english_page->post_status
					: ( isset( $definition['status'] ) ? $definition['status'] : 'publish' );
				$content = self::build_content( $key, $copy, $language, $map, $definitions );
				$english_thumbnail_id = $english_page ? absint( get_post_thumbnail_id( $english_page_id ) ) : 0;
				$english_template = $english_page ? get_post_meta( $english_page_id, '_wp_page_template', true ) : '';
				$page_template = $english_template ? $english_template : self::page_template_for_key( $key, $definition );
				$meta_input = array(
					'_cforex_core_managed'      => 1,
					'_cforex_core_page_key'     => $key,
					'_cforex_core_seed_version' => '2.0.0',
					'_cforex_core_home_language_copy' => 'home' === $key && isset( $definition[ $language ] ) ? '1' : '',
					'_wp_page_template'         => $page_template,
				);
				if ( $english_thumbnail_id ) {
					$meta_input['_thumbnail_id'] = $english_thumbnail_id;
				}
				$post_id = wp_insert_post( array(
					'post_type'    => 'page',
					'post_status'  => $status,
					'post_title'   => $copy['title'],
					'post_name'    => sanitize_title( $slug ),
					'post_content' => $content,
					'menu_order'   => $english_page ? (int) $english_page->menu_order : count( $map, COUNT_RECURSIVE ),
					'meta_input'   => $meta_input,
				), true );

				if ( is_wp_error( $post_id ) ) {
					continue;
				}
				$post_id = absint( $post_id );
				$page_ids[ $language ] = $post_id;
				$map[ $language ][ $key ] = $post_id;
				$created++;
				if ( 'draft' === $status ) {
					$drafts++;
				}
				if ( $polylang_active ) {
					pll_set_post_language( $post_id, $language );
				}
			}

			if ( $polylang_active && count( $page_ids ) > 1 ) {
				pll_save_post_translations( $page_ids );
			}
			$translations[ $key ] = $page_ids;
		}

		update_option( self::OPTION_PAGES, $map, false );
		$layout_synced = self::sync_managed_pages_to_english_baseline();
		update_option( self::OPTION_SETUP_VERSION, '2.0.0', false );

		$front_page_id = ! empty( $map[ $default_language ]['home'] ) ? absint( $map[ $default_language ]['home'] ) : 0;
		if ( $front_page_id && ( 'posts' === get_option( 'show_on_front' ) || ! absint( get_option( 'page_on_front' ) ) || get_post_meta( absint( get_option( 'page_on_front' ) ), '_cforex_core_managed', true ) ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $front_page_id );
		}
		if ( 'page' === get_option( 'show_on_front' ) && function_exists( 'flush_rewrite_rules' ) ) {
			flush_rewrite_rules( false );
		}

		return array(
			'created'       => $created,
			'existing'      => $existing,
			'drafts'        => $drafts,
			'languages'     => $languages,
			'translations'  => count( $translations ),
			'polylang'      => $polylang_active,
			'pages'         => $map,
			'layout_synced' => isset( $layout_synced ) ? $layout_synced : 0,
		);
	}

	/**
	 * Permanently remove all managed non-English pages and recreate them
	 * from the canonical English page set, then link each language through Polylang.
	 * A complete database backup of the removed pages is stored in a non-autoloaded option first.
	 */
	public static function rebuild_translations_from_english() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return array( 'reason' => 'permission-denied' );
		}
		if (
			! function_exists( 'pll_languages_list' ) ||
			! function_exists( 'pll_get_post_language' ) ||
			! function_exists( 'pll_set_post_language' ) ||
			! function_exists( 'pll_get_post_translations' ) ||
			! function_exists( 'pll_save_post_translations' )
		) {
			return array( 'reason' => 'polylang-api-unavailable' );
		}

		$languages = pll_languages_list( array( 'fields' => 'slug' ) );
		$languages = is_array( $languages ) ? array_values( array_unique( array_map( 'sanitize_key', $languages ) ) ) : array();
		if ( ! in_array( 'en', $languages, true ) ) {
			return array( 'reason' => 'english-language-not-configured' );
		}

		$definitions = self::definitions();
		$page_order = array( 'product', 'about', 'installation', 'faq', 'contact', 'privacy-policy', 'terms', 'refund-policy', 'risk-disclosure', 'imprint', 'home' );
		$missing = array();
		foreach ( $languages as $language ) {
			foreach ( $page_order as $key ) {
				if ( empty( $definitions[ $key ][ $language ]['title'] ) || empty( $definitions[ $key ][ $language ]['sections'] ) ) {
					$missing[] = $language . ':' . $key;
				}
			}
		}
		if ( ! empty( $missing ) ) {
			return array(
				'reason'  => 'missing-localized-copy',
				'missing' => $missing,
			);
		}

		$map = self::get_page_map();
		$english_map = array();
		foreach ( $page_order as $key ) {
			$english_id = ! empty( $map['en'][ $key ] ) ? absint( $map['en'][ $key ] ) : 0;
			if ( ! $english_id || 'page' !== get_post_type( $english_id ) ) {
				$slug = isset( $definitions[ $key ]['slugs']['en'] ) ? $definitions[ $key ]['slugs']['en'] : '';
				$english_page = $slug ? get_page_by_path( $slug, OBJECT, 'page' ) : null;
				$english_id = $english_page ? absint( $english_page->ID ) : 0;
			}
			$english_page = $english_id ? get_post( $english_id ) : null;
			if (
				! $english_page ||
				'page' !== $english_page->post_type ||
				! get_post_meta( $english_id, '_cforex_core_managed', true ) ||
				$key !== get_post_meta( $english_id, '_cforex_core_page_key', true )
			) {
				return array(
					'reason' => 'english-source-page-missing',
					'page'   => $key,
				);
			}

			$source_language = pll_get_post_language( $english_id, 'slug' );
			if ( $source_language && 'en' !== sanitize_key( $source_language ) ) {
				return array(
					'reason' => 'english-source-language-mismatch',
					'page'   => $key,
					'id'     => $english_id,
					'found'  => $source_language,
				);
			}
			if ( ! $source_language ) {
				pll_set_post_language( $english_id, 'en' );
			}
			$english_map[ $key ] = $english_id;
		}

		$english_ids = array_fill_keys( array_values( $english_map ), true );
		$mapped_languages = array();
		foreach ( $map as $language => $page_ids ) {
			if ( ! is_array( $page_ids ) ) {
				continue;
			}
			foreach ( $page_ids as $key => $page_id ) {
				$page_id = absint( $page_id );
				if ( $page_id ) {
					$mapped_languages[ $page_id ] = sanitize_key( $language );
				}
			}
		}

		$managed_pages = get_posts(
			array(
				'post_type'              => 'page',
				'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page'         => -1,
				'fields'                 => 'all',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'meta_query'             => array(
					array( 'key' => '_cforex_core_managed', 'value' => '1' ),
				),
			)
		);

		$delete_ids = array();
		$unclassified = array();
		foreach ( $managed_pages as $page ) {
			$page_id = absint( $page->ID );
			if ( isset( $english_ids[ $page_id ] ) ) {
				continue;
			}
			$language = pll_get_post_language( $page_id, 'slug' );
			$language = $language ? sanitize_key( $language ) : ( isset( $mapped_languages[ $page_id ] ) ? $mapped_languages[ $page_id ] : '' );
			if ( ! $language ) {
				$unclassified[] = $page_id;
				continue;
			}
			if ( 'en' === $language ) {
				return array(
					'reason' => 'duplicate-english-managed-page',
					'id'     => $page_id,
				);
			}
			$delete_ids[ $page_id ] = $language;
		}
		if ( ! empty( $unclassified ) ) {
			return array(
				'reason' => 'unclassified-managed-pages',
				'ids'    => $unclassified,
			);
		}

		// Abort if a canonical English page is linked to a page outside the
		// CFOREX-managed set. This rebuild must not unlink or remove manual pages.
		$translation_groups = array();
		foreach ( $english_map as $key => $english_id ) {
			$group = pll_get_post_translations( $english_id );
			$group = is_array( $group ) ? $group : array( 'en' => $english_id );
			foreach ( $group as $language => $translated_id ) {
				$translated_id = absint( $translated_id );
				if ( ! $translated_id || $translated_id === $english_id ) {
					continue;
				}
				if (
					'page' !== get_post_type( $translated_id ) ||
					! get_post_meta( $translated_id, '_cforex_core_managed', true ) ||
					$key !== get_post_meta( $translated_id, '_cforex_core_page_key', true )
				) {
					return array(
						'reason' => 'unmanaged-polylang-translation',
						'page'   => $key,
						'id'     => $translated_id,
					);
				}
				$delete_ids[ $translated_id ] = sanitize_key( $language );
			}
			$translation_groups[ $key ] = $group;
		}

		// Refuse slug collisions with pages not owned by CFOREX.
		foreach ( $languages as $language ) {
			if ( 'en' === $language ) {
				continue;
			}
			foreach ( $page_order as $key ) {
				$slug = isset( $definitions[ $key ]['slugs'][ $language ] )
					? $definitions[ $key ]['slugs'][ $language ]
					: $definitions[ $key ]['slugs']['en'] . '-' . $language;
				$existing = get_page_by_path( $slug, OBJECT, 'page' );
				if (
					$existing &&
					! get_post_meta( absint( $existing->ID ), '_cforex_core_managed', true )
				) {
					return array(
						'reason' => 'unmanaged-page-slug-conflict',
						'page'   => $key,
						'lang'   => $language,
						'id'     => absint( $existing->ID ),
					);
				}
			}
		}

		$backup = array(
			'created_at'         => current_time( 'mysql', true ),
			'english_page_map'   => $english_map,
			'original_page_map'  => $map,
			'translation_groups' => $translation_groups,
			'pages'              => array(),
		);
		foreach ( $delete_ids as $page_id => $language ) {
			$page = get_post( $page_id );
			if ( ! $page || 'page' !== $page->post_type ) {
				continue;
			}
			$backup['pages'][ $page_id ] = array(
				'language'    => $language,
				'page_key'    => get_post_meta( $page_id, '_cforex_core_page_key', true ),
				'post_status' => $page->post_status,
				'post_title'  => $page->post_title,
				'post_name'   => $page->post_name,
				'post_content'=> $page->post_content,
				'post_excerpt'=> $page->post_excerpt,
				'post_parent' => (int) $page->post_parent,
				'menu_order'  => (int) $page->menu_order,
				'template'    => get_post_meta( $page_id, '_wp_page_template', true ),
				'thumbnail'   => absint( get_post_thumbnail_id( $page_id ) ),
				'meta'        => get_post_meta( $page_id ),
			);
		}

		$backup_option = 'cforex_core_translation_rebuild_backup_' . gmdate( 'Ymd_His' ) . '_' . wp_generate_password( 5, false, false );
		if ( ! update_option( $backup_option, $backup, false ) ) {
			return array( 'reason' => 'backup-save-failed' );
		}

		// Keep every English source as a singleton while old translated posts are removed.
		foreach ( $english_map as $english_id ) {
			pll_save_post_translations( array( 'en' => $english_id ) );
		}

		$deleted = 0;
		$delete_failed = array();
		foreach ( array_keys( $delete_ids ) as $page_id ) {
			if ( wp_delete_post( $page_id, true ) ) {
				$deleted++;
			} else {
				$delete_failed[] = absint( $page_id );
			}
		}
		if ( ! empty( $delete_failed ) ) {
			return array(
				'reason'      => 'delete-failed',
				'deleted'     => $deleted,
				'failed_ids'  => $delete_failed,
				'backup'      => $backup_option,
			);
		}

		$new_map = array( 'en' => $english_map );
		update_option( self::OPTION_PAGES, $new_map, false );
		$created = self::create_pages();
		if ( ! is_array( $created ) || ! empty( $created['reason'] ) ) {
			return array(
				'reason'       => 'rebuild-create-failed',
				'deleted'      => $deleted,
				'backup'       => $backup_option,
				'create_result'=> $created,
			);
		}

		return array(
			'deleted'   => $deleted,
			'created'   => isset( $created['created'] ) ? absint( $created['created'] ) : 0,
			'languages' => $languages,
			'backup'    => $backup_option,
			'pages'     => isset( $created['pages'] ) ? $created['pages'] : $new_map,
		);
	}


	/** Update only CFOREX-managed product copy with the verified Atlas bundle contents. */
	public static function migrate_atlas_suite_copy() {
		$version = '2.4.6';
		if ( self::migration_is_current( 'atlas_suite_copy', 'cforex_core_atlas_suite_copy_version', $version ) ) {
			return;
		}
		$map = self::get_page_map();
		if ( ! is_array( $map ) || empty( $map ) ) {
			return;
		}

		$replacements = array(
			'ابزارهای تحلیل نمودار برای بررسی ساختار بازار، روند و شرایط معاملاتی در محیط متاتریدر ۵.' => 'Market Signals برای سوینگ‌های اصلی، سیگنال‌های برگشت و راهنماهای چندتایم‌فریمی؛ Smart Zones برای FVG، Order Block و Breaker Block؛ و Candle Timer برای شمارش معکوس کندل و هشدار صوتی.',
			'یک اکسپرت اختصاصی برای مدیریت پوزیشن‌های معاملاتی در MetaTrader 5 که در کنار مجموعه اندیکاتورها ارائه می‌شود.' => 'اکسپرت Position Manager M1 برای مدیریت پوزیشن‌های موجود و تنظیم راهنماهای حد ضرر و حد سود؛ این اکسپرت به‌صورت خودکار معامله جدید باز نمی‌کند.',
			'Chart-analysis tools for reviewing market structure, trend context and trading conditions inside MetaTrader 5.' => 'Market Signals for swing structure, reversal triggers and multi-timeframe trade guides; Smart Zones for FVG, Order Blocks and Breaker Blocks; and Candle Timer for candle-close countdown with an audio alert.',
			'A dedicated Expert Advisor designed to help manage trading positions within MetaTrader 5, complementing the indicator suite.' => 'The Position Manager M1 helps manage existing positions and their stop-loss/take-profit levels. It does not autonomously open new trades.',
			'Chartanalyse-Werkzeuge zur Einschätzung von Marktstruktur, Trendkontext und Handelssituationen in MetaTrader 5.' => 'Market Signals für Swing-Struktur, Umkehrsignale und Multi-Timeframe-Handelsguides; Smart Zones für FVG, Order Blocks und Breaker Blocks; sowie Candle Timer mit Kerzen-Countdown und Audioalarm.',
			'Ein dedizierter Expert Advisor zur Verwaltung von Handelspositionen innerhalb derselben MetaTrader-5-Umgebung.' => 'Der Position Manager M1 unterstützt die Verwaltung bestehender Positionen sowie ihrer Stop-Loss- und Take-Profit-Level. Er eröffnet keine neuen Trades autonom.',
			'مجموعه اندیکاتورهای تخصصی CFOREX، یک اکسپرت مدیریت پوزیشن و مستندات نصب و راه‌اندازی در یک محصول واحد.' => 'بسته شامل سه اندیکاتور Market Signals، Smart Zones و Candle Timer به‌همراه اکسپرت Position Manager M1 و راهنمای نصب است. اکسپرت برای مدیریت پوزیشن‌های موجود است و معامله جدید باز نمی‌کند.',
			'The CFOREX indicator suite, a dedicated position management Expert Advisor, and product documentation are provided as one complete product.' => 'The package includes three indicators—Market Signals, Smart Zones and Candle Timer—plus the Position Manager M1 EA and setup documentation. The EA manages existing positions; it does not open trades autonomously.',
			'Das CFOREX-Indikatorenpaket, ein Expert Advisor für das Positionsmanagement sowie die Installations- und Konfigurationsdokumentation werden als ein vollständiges Produkt bereitgestellt.' => 'Das Paket enthält drei Indikatoren—Market Signals, Smart Zones und Candle Timer—sowie den Position Manager M1 und die Installationsdokumentation. Der EA verwaltet bestehende Positionen und eröffnet nicht autonom neue Trades.',
			'مجموعه اندیکاتورهای CFOREX به همراه یک اکسپرت مدیریت پوزیشن در قالب یک محصول واحد ارائه می‌شود.' => 'سه اندیکاتور Market Signals، Smart Zones و Candle Timer به‌همراه یک اکسپرت اختصاصی مدیریت پوزیشن M1 در قالب یک محصول واحد ارائه می‌شوند.',
			'The CFOREX indicator suite and one position management Expert Advisor are offered together as a single digital product.' => 'Three CFOREX indicators—Market Signals, Smart Zones and Candle Timer—are supplied with one dedicated M1 position management Expert Advisor as a single digital product.',

			'Das CFOREX-Indikatorenpaket und ein Positionsmanagement-Expert-Advisor werden gemeinsam als ein digitales Produkt angeboten.' => 'Drei CFOREX-Indikatoren—Market Signals, Smart Zones und Candle Timer—werden zusammen mit einem dedizierten M1-Expert-Advisor für das Positionsmanagement als ein digitales Produkt angeboten.',
			'برای بررسی روند، سوینگ‌ها و شرایط بازگشت قیمت در نمودار.' => 'Market Signals برای سوینگ‌های اصلی، سیگنال‌های برگشت و راهنماهای چندتایم‌فریمی؛ Smart Zones برای FVG، Order Block و Breaker Block؛ و Candle Timer برای شمارش معکوس کندل و هشدار صوتی.',
			'Tools to review trend context, swing points and potential reversal conditions.' => 'Market Signals for swing structure, reversal triggers and multi-timeframe trade guides; Smart Zones for FVG, Order Blocks and Breaker Blocks; and Candle Timer for candle-close countdown with an audio alert.',
			'Werkzeuge zur Einschätzung von Trendkontext, Swing-Punkten und möglichen Umkehrsituationen.' => 'Market Signals für Swing-Struktur, Umkehrsignale und Multi-Timeframe-Handelsguides; Smart Zones für FVG, Order Blocks und Breaker Blocks; sowie Candle Timer mit Kerzen-Countdown und Audioalarm.',
			'مجموعه اندیکاتورها' => 'سه اندیکاتور تخصصی',
			'Indicator suite' => 'Three specialist indicators',
			'Indikatorenpaket' => 'Drei spezialisierte Indikatoren',
			'An EA for managing open positions — not automated trade execution.' => 'The Position Manager M1 manages existing positions and their SL/TP levels; it does not autonomously open trades.',
			'یک اکسپرت اختصاصی برای مدیریت پوزیشن‌های معاملاتی در MetaTrader 5 که در کنار مجموعه اندیکاتورها ارائه می‌شود.' => 'اکسپرت Position Manager M1 برای مدیریت پوزیشن‌های موجود و تنظیم راهنماهای حد ضرر و حد سود؛ این اکسپرت معامله جدید را خودکار باز نمی‌کند.',
			'The CFOREX indicator suite and a dedicated position management Expert Advisor are supplied together as one complete digital product.' => 'The package includes three indicators—Market Signals, Smart Zones and Candle Timer—plus the Position Manager M1 EA and setup documentation. The EA manages existing positions; it does not open trades autonomously.',
			'Das CFOREX-Indikatorenpaket und ein dedizierter Expert Advisor für das Positionsmanagement werden gemeinsam als ein vollständiges digitales Produkt bereitgestellt.' => 'Das Paket enthält drei Indikatoren—Market Signals, Smart Zones und Candle Timer—sowie den Position Manager M1 und die Installationsdokumentation. Der EA verwaltet bestehende Positionen und eröffnet nicht autonom neue Trades.',
			'The CFOREX indicator suite and a dedicated position management Expert Advisor for MetaTrader 5 are supplied together as one complete digital product.' => 'The package includes three indicators—Market Signals, Smart Zones and Candle Timer—plus the Position Manager M1 EA and setup documentation. The EA manages existing positions; it does not open trades autonomously.'
		);

		$updated = 0;
		foreach ( $map as $language_pages ) {
			if ( ! is_array( $language_pages ) ) {
				continue;
			}
			foreach ( array( 'home', 'product', 'shop' ) as $key ) {
				if ( empty( $language_pages[ $key ] ) ) {
					continue;
				}
				$page_id = absint( $language_pages[ $key ] );
				$post = get_post( $page_id );
				if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || ! get_post_meta( $page_id, '_cforex_core_managed', true ) ) {
					continue;
				}
				$content = strtr( $post->post_content, $replacements );
				if ( $content !== $post->post_content ) {
					$result = wp_update_post( array( 'ID' => $page_id, 'post_content' => $content ), true );
					if ( ! is_wp_error( $result ) ) {
						$updated++;
					}
				}
			}
		}
		update_option( 'cforex_core_atlas_suite_copy_migration', array( 'updated_pages' => $updated ), false );
		self::mark_migration_current( 'atlas_suite_copy', 'cforex_core_atlas_suite_copy_version', $version );
	}


/** Rebuild managed product and terms copy for the permanent, one-payment product model. */
	public static function migrate_atlas_lifetime_copy() {
		$version = '2.8.1';
		if ( self::migration_is_current( 'atlas_lifetime_copy', 'cforex_core_atlas_lifetime_copy_version', $version ) ) {
			return;
		}
		$map = self::get_page_map();
		if ( ! is_array( $map ) || empty( $map ) ) {
			return;
		}
		$definitions = self::definitions();
		$languages = function_exists( 'pll_languages_list' )
			? pll_languages_list( array( 'fields' => 'slug' ) )
			: array( 'fa' );
		if ( ! is_array( $languages ) || empty( $languages ) ) {
			return;
		}
		// Do not mark the migration complete while any active locale lacks either page.
		foreach ( $languages as $language ) {
			if ( empty( $map[ $language ]['product'] ) || empty( $map[ $language ]['terms'] )
				|| empty( $definitions['product'][ $language ] ) || empty( $definitions['terms'][ $language ] ) ) {
				return;
			}
		}
		$needs_retry = false;
		$updated = 0;
		foreach ( $languages as $language ) {
			foreach ( array( 'product', 'terms' ) as $key ) {
				$page_id = absint( $map[ $language ][ $key ] );
				$post = get_post( $page_id );
				if ( ! $post instanceof WP_Post || 'page' !== $post->post_type
					|| ! get_post_meta( $page_id, '_cforex_core_managed', true )
					|| $key !== get_post_meta( $page_id, '_cforex_core_page_key', true ) ) {
					$needs_retry = true;
					continue;
				}
				$backup_key = '_cforex_core_atlas_lifetime_' . $key . '_backup';
				if ( ! metadata_exists( 'post', $page_id, $backup_key ) ) {
					add_post_meta( $page_id, $backup_key, array(
						'title' => $post->post_title,
						'content' => $post->post_content,
						'status' => $post->post_status,
						'saved_at' => current_time( 'mysql' ),
					), true );
				}
				$copy = $definitions[ $key ][ $language ];
				$content = self::build_content( $key, $copy, $language, $map, $definitions );
				$result = wp_update_post( array(
					'ID' => $page_id,
					'post_title' => $copy['title'],
					'post_content' => $content,
					'post_status' => isset( $definitions[ $key ]['status'] ) ? $definitions[ $key ]['status'] : $post->post_status,
				), true );
				if ( is_wp_error( $result ) ) {
					$needs_retry = true;
				} else {
					$updated++;
				}
			}
		}
		if ( ! $needs_retry ) {
			update_option( 'cforex_core_atlas_lifetime_copy_stats', array(
				'updated_pages' => $updated,
				'languages' => count( $languages ),
			), false );
			self::mark_migration_current( 'atlas_lifetime_copy', 'cforex_core_atlas_lifetime_copy_version', $version );
		}
	}

	/** Repair the exact English sentence accidentally substituted for numbered card zeros. */
    public static function repair_atlas_numbered_copy_content( $content ) {
        if ( ! is_string( $content ) || '' === $content || false === stripos( $content, 'Market' ) || false === stripos( $content, 'Position' ) ) {
            return $content;
        }

        $space = '(?:\\s|&nbsp;|&#0*160;|&#x0*a0;|&#0*32;|&#x0*20;)+';
        $dash  = '(?:—|–|-|&mdash;|&#0*8212;|&#x0*2014;)';
        $pattern = '/(?:The' . $space . 'package' . $space . ')?includes' . $space .
            'three' . $space . 'indicators' . '(?:' . $space . ')?' . $dash . '(?:' . $space . ')?' .
            'Market' . $space . 'Signals,' . $space . 'Smart' . $space . 'Zones' . $space .
            'and' . $space . 'Candle' . $space . 'Timer' . '(?:' . $space . ')?' . $dash . '(?:' . $space . ')?' .
            'plus' . $space . 'the' . $space . 'Position' . $space . 'Manager' . $space .
            'M1' . $space . 'EA' . $space . 'and' . $space . 'setup' . $space .
            'documentation\\.' . $space . 'The' . $space . 'EA' . $space . 'manages' . $space .
            'existing' . $space . 'positions;' . $space . 'it' . $space . 'does' . $space .
            'not' . $space . 'open' . $space . 'trades' . $space . 'autonomously\\./iu';

        $repaired = preg_replace( $pattern, '0', $content );
        return is_string( $repaired ) ? $repaired : $content;
    }

    /** Reverse the accidental zero-to-English replacement from the old copy migration. */
    public static function migrate_atlas_repair_numbered_copy() {
        $version = '2.4.9';
        if ( self::migration_is_current( 'atlas_repair_numbered_copy', 'cforex_core_atlas_repair_numbered_copy_version', $version ) ) {
            return;
        }
        $map = self::get_page_map();
        if ( ! is_array( $map ) || empty( $map ) ) {
            return;
        }

        $page_ids = array();
        foreach ( $map as $language_pages ) {
            if ( ! is_array( $language_pages ) ) {
                continue;
            }
            foreach ( array( 'home', 'product', 'shop', 'terms' ) as $key ) {
                if ( ! empty( $language_pages[ $key ] ) ) {
                    $page_id = absint( $language_pages[ $key ] );
                    if ( $page_id > 0 ) {
                        $page_ids[ $page_id ] = $page_id;
                    }
                }
            }
        }

        $updated = 0;
        $needs_retry = false;
        foreach ( $page_ids as $page_id ) {
            $post = get_post( $page_id );
            if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
                continue;
            }

            $content = self::repair_atlas_numbered_copy_content( $post->post_content );
            if ( $content !== $post->post_content ) {
                $result = wp_update_post( array( 'ID' => $page_id, 'post_content' => $content ), true );
                if ( is_wp_error( $result ) ) {
                    $needs_retry = true;
                } else {
                    $updated++;
                }
            }
        }
        if ( ! $needs_retry ) {
            update_option( 'cforex_core_atlas_repair_numbered_copy_migration', array( 'updated_pages' => $updated ), false );
            self::mark_migration_current( 'atlas_repair_numbered_copy', 'cforex_core_atlas_repair_numbered_copy_version', $version );
        }
    }

	/** Create one structurally identical EDD system-page translation for each active Polylang language. */
	private static function sync_edd_store_page_translations( $option_key, $page_id, $definition, $default_language, $languages ) {
		if (
			! $page_id ||
			! $default_language ||
			! function_exists( 'pll_get_post' ) ||
			! function_exists( 'pll_set_post_language' ) ||
			! function_exists( 'pll_save_post_translations' )
		) {
			return;
		}

		$translation_ids = array( $default_language => absint( $page_id ) );
		foreach ( $languages as $language ) {
			$language = sanitize_key( $language );
			if ( ! $language || $language === $default_language ) {
				continue;
			}

			$translated_id = absint( pll_get_post( $page_id, $language ) );
			if ( ! $translated_id ) {
				$managed = get_posts(
					array(
						'post_type'              => 'page',
						'post_status'            => array( 'publish', 'draft', 'private' ),
						'posts_per_page'         => 1,
						'fields'                 => 'ids',
						'no_found_rows'          => true,
						'update_post_meta_cache' => false,
						'meta_query'             => array(
							'relation' => 'AND',
							array( 'key' => '_cforex_edd_page', 'value' => $option_key ),
							array( 'key' => '_cforex_edd_language', 'value' => $language ),
						),
					)
				);
				$translated_id = ! empty( $managed[0] ) ? absint( $managed[0] ) : 0;
			}

			$title = class_exists( 'CFOREX_EDD_Checkout' )
				? CFOREX_EDD_Checkout::get_store_page_title( $option_key, $language )
				: $definition['title'];

			if ( ! $translated_id ) {
				$slug = sanitize_title( $definition['slug'] . '-' . $language );
				$slug = wp_unique_post_slug( $slug, 0, 'publish', 'page', 0 );
				$translated_id = wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_status'  => 'publish',
						'post_title'   => $title,
						'post_name'    => $slug,
						'post_content' => $definition['content'],
						'meta_input'   => array(
							'_cforex_edd_page'     => $option_key,
							'_cforex_edd_language' => $language,
						),
					),
					true
				);
				if ( is_wp_error( $translated_id ) || ! $translated_id ) {
					continue;
				}
				$translated_id = absint( $translated_id );
				pll_set_post_language( $translated_id, $language );
				$is_managed = true;
			} else {
				$post = get_post( $translated_id );
				if ( $post instanceof WP_Post ) {
					$update = array( 'ID' => $translated_id );
					if ( $post->post_title !== $title ) {
						$update['post_title'] = $title;
					}
					if ( trim( (string) $post->post_content ) !== $definition['content'] ) {
						$update['post_content'] = $definition['content'];
					}
					if ( count( $update ) > 1 ) {
						wp_update_post( $update );
					}
				}

				if ( ! function_exists( 'pll_get_post_language' ) || ! pll_get_post_language( $translated_id, 'slug' ) ) {
					pll_set_post_language( $translated_id, $language );
				}
			}

			if ( $translated_id ) {
				update_post_meta( $translated_id, '_cforex_edd_page', $option_key );
				update_post_meta( $translated_id, '_cforex_edd_language', $language );
				$translation_ids[ $language ] = $translated_id;
			}
		}

		if ( count( $translation_ids ) > 1 ) {
			pll_save_post_translations( $translation_ids );
		}
	}

	/** Ensure EDD's assigned system pages use the canonical CFOREX checkout and account layouts. */
	/**
	 * Build a stable signature for EDD's managed pages and locale labels.
	 * Validate assigned pages before allowing an early return so deleted or
	 * edited system pages still enter the established repair path.
	 */
	private static function edd_store_pages_signature( $definitions, $default_language, $languages ) {
		$signature_parts = array( 'cforex-edd-system-pages-v4', (string) $default_language );
		$valid = true;
		$seen_page_ids = array();

		foreach ( (array) $languages as $language ) {
			$language = sanitize_key( $language );
			if ( $language ) {
				$signature_parts[] = 'locale:' . $language;
			}
		}

		foreach ( $definitions as $option_key => $definition ) {
			$page_id = absint( edd_get_option( $option_key, 0 ) );
			$signature_parts[] = 'page:' . $option_key . ':' . $page_id;
			$signature_parts[] = 'content:' . $option_key . ':' . hash( 'sha256', (string) $definition['content'] );
			$desired_title = ( $default_language && class_exists( 'CFOREX_EDD_Checkout' ) )
				? CFOREX_EDD_Checkout::get_store_page_title( $option_key, $default_language )
				: $definition['title'];
			$signature_parts[] = 'base-title:' . $option_key . ':' . $desired_title;

			if ( ! $page_id || isset( $seen_page_ids[ $page_id ] ) ) {
				$valid = false;
				$signature_parts[] = 'invalid-assignment:' . $option_key;
				continue;
			}
			$seen_page_ids[ $page_id ] = true;

			$page = get_post( $page_id );
			if ( ! $page instanceof WP_Post ) {
				$valid = false;
				$signature_parts[] = 'missing-post:' . $page_id;
				continue;
			}

			$page_marker = (string) get_post_meta( $page_id, '_cforex_edd_page', true );
			$language_marker = (string) get_post_meta( $page_id, '_cforex_edd_language', true );
			$signature_parts[] = 'state:' . $option_key . ':' . hash(
				'sha256',
				implode(
					'|',
					array(
						(string) $page->post_type,
					(string) $page->post_status,
					(string) $page->post_title,
					(string) $page->post_content,
					$page_marker,
					$language_marker,
				)
				)
			);

			if (
				'page' !== $page->post_type ||
				'publish' !== $page->post_status ||
				$desired_title !== $page->post_title ||
				trim( (string) $page->post_content ) !== (string) $definition['content'] ||
				$option_key !== $page_marker ||
				( $default_language && $default_language !== $language_marker )
			) {
				$valid = false;
			}
		}

		foreach ( $definitions as $option_key => $definition ) {
			foreach ( (array) $languages as $language ) {
				$language = sanitize_key( $language );
				if ( ! $language ) {
					continue;
				}
				$title = class_exists( 'CFOREX_EDD_Checkout' )
					? CFOREX_EDD_Checkout::get_store_page_title( $option_key, $language )
					: $definition['title'];
				$signature_parts[] = 'title:' . $option_key . ':' . $language . ':' . $title;
			}
		}

		return array(
			'signature' => hash( 'sha256', implode( '|', $signature_parts ) ),
			'valid'     => $valid,
		);
	}

	public static function ensure_edd_store_pages() {
		if (
			( ! is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) ) &&
			! ( defined( 'WP_CLI' ) && WP_CLI )
		) {
			return;
		}
		if ( ! function_exists( 'edd_get_option' ) || ! function_exists( 'edd_update_option' ) ) {
			return;
		}

		$definitions = array(
			'cart_page' => array(
				'slug' => 'cart',
				'legacy_slugs' => array(),
				'fallback_slug' => 'cforex-cart',
				'title' => 'Cart',
				'content' => '<!-- wp:shortcode -->[download_cart]<!-- /wp:shortcode -->',
				'legacy_content' => array( '[download_cart]' ),
			),
			'purchase_page' => array(
				'slug' => 'checkout',
				'legacy_slugs' => array(),
				'fallback_slug' => 'cforex-checkout',
				'title' => 'Checkout',
				'content' => '<!-- wp:shortcode -->[download_checkout]<!-- /wp:shortcode -->',
				'legacy_content' => array( '[download_checkout]', '<!-- wp:edd/checkout /-->' ),
			),
			'success_page' => array(
				'slug' => 'order-receipt',
				'legacy_slugs' => array( 'order-confirmation' ),
				'fallback_slug' => 'order-receipt-edd',
				'title' => 'Order receipt',
				'content' => '<!-- wp:edd/receipt --><div class="wp-block-edd-receipt"></div><!-- /wp:edd/receipt -->',
				'legacy_content' => array( '[edd_receipt]' ),
			),
			'confirmation_page' => array(
				'slug' => 'order-confirmation',
				'legacy_slugs' => array( 'order-confirmation-status' ),
				'fallback_slug' => 'order-confirmation-status',
				'title' => 'Order confirmation',
				'content' => '<!-- wp:edd/confirmation --><div class="wp-block-edd-confirmation"></div><!-- /wp:edd/confirmation -->',
				'legacy_content' => array( '[edd_receipt]' ),
			),
			'purchase_history_page' => array(
				'slug' => 'purchase-history',
				'legacy_slugs' => array( 'customer-account' ),
				'fallback_slug' => 'customer-account',
				'title' => 'Customer account',
				'content' => '<!-- wp:edd/order-history /-->' . "\n" . '<!-- wp:edd/profile-editor /-->',
				'legacy_content' => array( '[purchase_history]', '<!-- wp:edd/order-history /-->', '<!-- wp:edd/order-history /-->' . "\n" . '<!-- wp:edd/profile-editor /-->', '<!-- wp:edd/profile-editor /-->' . "\n\n" . '<!-- wp:edd/order-history /-->' ),
			),
			'failure_page' => array(
				'slug' => 'payment-failed',
				'legacy_slugs' => array( 'transaction-failed' ),
				'fallback_slug' => 'payment-failed-edd',
				'title' => 'Payment failed',
				'content' => '<!-- wp:shortcode -->[cforex_edd_payment_failed]<!-- /wp:shortcode -->',
				'legacy_content' => array( '[cforex_edd_payment_failed]', 'Your transaction failed, please try again or contact site support.' ),
			),
		);

		$default_language = function_exists( 'pll_default_language' ) ? pll_default_language( 'slug' ) : '';
		$languages = function_exists( 'pll_languages_list' ) ? (array) pll_languages_list( array( 'fields' => 'slug' ) ) : array();
		$cached_signature = self::edd_store_pages_signature( $definitions, $default_language, $languages );
		if ( ! empty( $cached_signature['valid'] ) && get_option( 'cforex_core_edd_page_translation_signature' ) === $cached_signature['signature'] ) {
			return;
		}

		$assigned_ids = array();

		foreach ( $definitions as $option_key => $definition ) {
			$existing_id = absint( edd_get_option( $option_key, 0 ) );
			$page_id = 0;
			$page = false;

			// Preserve an assigned page unless it collides with another EDD page role.
			if (
				$existing_id &&
				'page' === get_post_type( $existing_id ) &&
				'publish' === get_post_status( $existing_id ) &&
				! in_array( $existing_id, $assigned_ids, true )
			) {
				$page_id = $existing_id;
				$page = get_post( $page_id );
			}

			// Reuse a legacy EDD page only when it has no custom content.
			if ( ! $page_id ) {
				$candidates = array_merge( array( $definition['slug'] ), (array) $definition['legacy_slugs'] );
				foreach ( array_unique( $candidates ) as $candidate_slug ) {
					$candidate = get_page_by_path( $candidate_slug, OBJECT, 'page' );
					if ( ! $candidate instanceof WP_Post || 'publish' !== $candidate->post_status ) {
						continue;
					}
					$candidate_content = trim( (string) $candidate->post_content );
					$owned_key = (string) get_post_meta( $candidate->ID, '_cforex_edd_page', true );
					$canonical = '' === $candidate_content
						|| $candidate_content === $definition['content']
						|| in_array( $candidate_content, $definition['legacy_content'], true )
						|| $option_key === $owned_key;
					if ( $canonical && ! in_array( absint( $candidate->ID ), $assigned_ids, true ) ) {
						$page_id = absint( $candidate->ID );
						$page = $candidate;
						break;
					}
				}
			}

			if ( ! $page_id ) {
				$slug = $definition['slug'];
				if ( get_page_by_path( $slug, OBJECT, 'page' ) ) {
					$slug = $definition['fallback_slug'];
				}
				$slug = wp_unique_post_slug( $slug, 0, 'publish', 'page', 0 );
				$page_id = wp_insert_post(
					array(
						'post_type' => 'page',
						'post_status' => 'publish',
						'post_title' => ( $default_language && class_exists( 'CFOREX_EDD_Checkout' ) ) ? CFOREX_EDD_Checkout::get_store_page_title( $option_key, $default_language ) : $definition['title'],
						'post_name' => $slug,
						'post_content' => $definition['content'],
						'meta_input' => array( '_cforex_edd_page' => $option_key ),
					),
					true
				);
				if ( is_wp_error( $page_id ) || ! $page_id ) {
					continue;
				}
				$page_id = absint( $page_id );
				$page = get_post( $page_id );
			} elseif ( $page instanceof WP_Post ) {
				$current_content = trim( (string) $page->post_content );
				$desired_title = ( $default_language && class_exists( 'CFOREX_EDD_Checkout' ) ) ? CFOREX_EDD_Checkout::get_store_page_title( $option_key, $default_language ) : $definition['title'];
				if ( $current_content !== $definition['content'] || $page->post_title !== $desired_title ) {
					wp_update_post(
						array(
							'ID' => $page_id,
							'post_title' => $desired_title,
							'post_content' => $definition['content'],
						)
					);
				}
			}

			if ( ! $page_id ) {
				continue;
			}

			update_post_meta( $page_id, '_cforex_edd_page', $option_key );
			if ( $default_language ) {
				update_post_meta( $page_id, '_cforex_edd_language', $default_language );
			}
			if (
				function_exists( 'pll_set_post_language' ) &&
				$default_language &&
				( ! function_exists( 'pll_get_post_language' ) || ! pll_get_post_language( $page_id, 'slug' ) )
			) {
				pll_set_post_language( $page_id, $default_language );
			}
			edd_update_option( $option_key, $page_id );
			$assigned_ids[] = $page_id;
		}

		$signature_state = self::edd_store_pages_signature( $definitions, $default_language, $languages );
		if ( ! empty( $signature_state['valid'] ) ) {
			$signature = $signature_state['signature'];
			if (
				get_option( 'cforex_core_edd_page_translation_signature' ) !== $signature &&
				$default_language &&
				! empty( $languages ) &&
				function_exists( 'pll_save_post_translations' )
			) {
				foreach ( $definitions as $option_key => $definition ) {
					$page_id = absint( edd_get_option( $option_key, 0 ) );
					if ( $page_id && 'page' === get_post_type( $page_id ) ) {
						self::sync_edd_store_page_translations( $option_key, $page_id, $definition, $default_language, $languages );
					}
				}
			}
			update_option( 'cforex_core_edd_page_translation_signature', $signature, false );
		}
	}
	/**
	 * Rebuild legacy managed pages from the English block/layout baseline once.
	 * Original page bodies and template assignments are retained in post meta
	 * before any change, so a previous manual edit remains recoverable.
	 */
	public static function sync_managed_pages_to_english_baseline() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return 0;
		}
		$version = '2.0.0';
		if ( self::migration_is_current( 'english_layout_baseline', 'cforex_core_english_layout_baseline_version', $version ) ) {
			return 0;
		}

		$definitions = self::definitions();
		$managed_pages = get_posts(
			array(
				'post_type' => 'page',
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields' => 'all',
				'no_found_rows' => true,
				'update_post_meta_cache' => true,
				'meta_query' => array(
					array( 'key' => '_cforex_core_managed', 'value' => '1' ),
				),
			)
		);
		if ( empty( $managed_pages ) ) {
			self::mark_migration_current( 'english_layout_baseline', 'cforex_core_english_layout_baseline_version', $version );
			return 0;
		}

		$map = self::get_page_map();
		$synced = 0;
		$needs_retry = false;
		foreach ( $managed_pages as $page ) {
			$page_id = absint( $page->ID );
			$key = sanitize_key( get_post_meta( $page_id, '_cforex_core_page_key', true ) );
			if ( ! $key || empty( $definitions[ $key ] ) || ! is_array( $definitions[ $key ] ) ) {
				continue;
			}

			$language = function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $page_id, 'slug' ) : 'fa';
			$language = $language ? sanitize_key( $language ) : 'en';
			if ( 'en' === $language ) {
				continue;
			}
			$copy = ! empty( $definitions[ $key ][ $language ] ) && is_array( $definitions[ $key ][ $language ] )
				? $definitions[ $key ][ $language ]
				: $definitions[ $key ]['en'];
			$copy = self::normalize_copy_to_english_structure( $key, $copy, $definitions );
			$content = self::build_content( $key, $copy, $language, $map, $definitions );
			$template = self::page_template_for_key( $key, $definitions[ $key ] );

			// A new backup namespace preserves the exact live values immediately
			// before this sync, without overwriting the earlier v1 migration backup.
			$backup = static function ( $field, $value ) use ( $page_id ) {
				$meta_key = '_cforex_core_english_layout_v2_backup_' . sanitize_key( $field );
				if ( ! metadata_exists( 'post', $page_id, $meta_key ) ) {
					add_post_meta( $page_id, $meta_key, $value, true );
				}
			};

			$post_updates = array( 'ID' => $page_id );
			if ( $page->post_title !== $copy['title'] ) {
				$backup( 'title', $page->post_title );
				$post_updates['post_title'] = $copy['title'];
			}
			if ( $page->post_content !== $content ) {
				$backup( 'content', $page->post_content );
				$post_updates['post_content'] = $content;
			}

			$english_page_id = ! empty( $map['en'][ $key ] ) ? absint( $map['en'][ $key ] ) : 0;
			$english_page = $english_page_id ? get_post( $english_page_id ) : null;
			if ( $english_page && 'page' === $english_page->post_type && (int) $page->menu_order !== (int) $english_page->menu_order ) {
				$backup( 'menu_order', (int) $page->menu_order );
				$post_updates['menu_order'] = (int) $english_page->menu_order;
			}

			if ( count( $post_updates ) > 1 ) {
				$result = wp_update_post( $post_updates, true );
				if ( is_wp_error( $result ) ) {
					$needs_retry = true;
					continue;
				}
			}

			$current_template = get_post_meta( $page_id, '_wp_page_template', true );
			if ( $current_template !== $template ) {
				$backup( 'template', $current_template );
				update_post_meta( $page_id, '_wp_page_template', $template );
			}

			if ( $english_page && 'page' === $english_page->post_type ) {
				$source_thumbnail_id = absint( get_post_thumbnail_id( $english_page_id ) );
				$current_thumbnail_id = absint( get_post_thumbnail_id( $page_id ) );
				if ( $current_thumbnail_id !== $source_thumbnail_id ) {
					$backup( 'thumbnail', $current_thumbnail_id );
					if ( $source_thumbnail_id ) {
						update_post_meta( $page_id, '_thumbnail_id', $source_thumbnail_id );
					} else {
						delete_post_meta( $page_id, '_thumbnail_id' );
					}
				}
			}

			update_post_meta( $page_id, '_cforex_core_english_layout_version', $version );
			$synced++;
		}

		if ( ! $needs_retry ) {
			self::mark_migration_current( 'english_layout_baseline', 'cforex_core_english_layout_baseline_version', $version );
		}
		return $synced;
	}

	/** Expose page map for dashboard links. */
	public static function get_page_map() {
		$map = get_option( self::OPTION_PAGES, array() );
		return is_array( $map ) ? $map : array();
	}

	/** Count missing or unpublished legal/contact items for the launch checklist. */
	public static function get_page_status() {
		$map = self::get_page_map();
		$default = function_exists( 'pll_default_language' ) ? pll_default_language( 'slug' ) : 'fa';
		$default = $default ? $default : 'fa';
		$keys = array( 'home', 'product', 'about', 'installation', 'faq', 'contact', 'privacy-policy', 'terms', 'refund-policy', 'risk-disclosure', 'imprint' );
		$status = array();
		foreach ( $keys as $key ) {
			$id = isset( $map[ $default ][ $key ] ) ? absint( $map[ $default ][ $key ] ) : 0;
			$post = $id ? get_post( $id ) : null;
			$status[ $key ] = array(
				'id'      => $id,
				'exists'  => $post instanceof WP_Post,
				'status'  => $post ? $post->post_status : 'missing',
				'url'     => $post ? get_edit_post_link( $id, 'raw' ) : '',
			);
		}
		return $status;
	}}

if ( function_exists( 'add_action' ) ) {
	add_action( 'admin_init', array( 'CFOREX_Site_Setup', 'sync_managed_pages_to_english_baseline' ), 20 );
}

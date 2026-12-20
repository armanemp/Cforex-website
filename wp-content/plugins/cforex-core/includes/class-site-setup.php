<?php
/**
 * Creates an editable, multilingual starter site using native WordPress blocks.
 *
 * Existing content is never overwritten. Legal pages remain drafts until the
 * store owner completes the real business identity and jurisdiction details.
 *
 * @package CFOREX_Core
 */
defined( 'ABSPATH' ) || exit;

class CFOREX_Site_Setup {
	const OPTION_PAGES = 'cforex_core_page_map';
	const OPTION_SETUP_VERSION = 'cforex_core_site_setup_version';

	/** Return the full site map: every body is made from regular Gutenberg blocks. */
	private static function definitions() {
		$definitions = array(
			'home' => array(
				'status' => 'publish',
				'slugs' => array( 'fa' => 'home', 'en' => 'home-en', 'de' => 'startseite' ),
				'fa' => array( 'title' => 'خانه', 'eyebrow' => 'CFOREX ATLAS · مجموعه ابزارهای MT5', 'headline' => 'هوشمندتر معامله کنید؛ بازار را دقیق‌تر بخوانید.', 'intro' => 'با ابزار درست، تحلیل بازار ساده‌تر و شفاف‌تر می‌شود؛ اما تصمیم هوشمندانه به دانش عرضه و تقاضا، تأیید رفتار قیمت و مدیریت ریسک نیاز دارد.', 'sections' => array( array( 'title' => 'ابزار مناسب، در کنار دانش بازار', 'text' => 'CFOREX Atlas ابزارهای تحلیل تکنیکال و مدیریت پوزیشن را برای MetaTrader 5 در یک بسته گرد هم می‌آورد؛ برای بررسی ساختار بازار، رفتار قیمت و شرایط نمودار.' ), array( 'title' => 'سه اندیکاتور تخصصی', 'text' => 'Market Signals برای سوینگ‌های اصلی، سیگنال‌های برگشت و راهنماهای چندتایم‌فریمی؛ Smart Zones برای FVG، Order Block و Breaker Block؛ و Candle Timer برای شمارش معکوس کندل و هشدار صوتی.' ), array( 'title' => 'اکسپرت مدیریت پوزیشن M1', 'text' => 'اکسپرت Position Manager M1 برای مدیریت پوزیشن‌های موجود و تنظیم راهنماهای حد ضرر و حد سود؛ این اکسپرت به‌صورت خودکار معامله جدید باز نمی‌کند.' ), array( 'title' => 'خرید و تحویل دیجیتال', 'text' => 'فرایند خرید یکپارچه و دسترسی به فایل‌های بسته پس از تأیید موفق پرداخت.' ) ), 'cta' => 'مشاهده بسته کامل', 'risk' => 'معامله‌گری در بازارهای مالی با ریسک قابل‌توجه همراه است. ابزارهای CFOREX سود یا نتیجه معاملاتی را تضمین نمی‌کنند و جایگزین تصمیم‌گیری مستقل و مدیریت ریسک نیستند.' ),
				'en' => array( 'title' => 'Home', 'eyebrow' => 'CFOREX ATLAS · MT5 TOOLKIT', 'headline' => 'Trade smarter. Read the market with clarity.', 'intro' => 'The right tools make market analysis easier to navigate and clearer; better decisions still require supply-and-demand knowledge, price confirmation and risk management.', 'sections' => array( array( 'title' => 'The right tools, backed by market knowledge', 'text' => 'CFOREX Atlas brings technical-analysis indicators and position management together for MetaTrader 5, supporting a clearer review of market structure, price behaviour and chart conditions.' ), array( 'title' => 'Three specialist indicators', 'text' => 'Market Signals for swing structure, reversal triggers and multi-timeframe trade guides; Smart Zones for FVG, Order Blocks and Breaker Blocks; and Candle Timer for candle-close countdown with an audio alert.' ), array( 'title' => 'M1 Position Manager EA', 'text' => 'The Position Manager M1 helps manage existing positions and their stop-loss/take-profit levels. It does not autonomously open new trades.' ), array( 'title' => 'Secure digital delivery', 'text' => 'A unified purchase experience with access to the bundle files after successful payment verification.' ) ), 'cta' => 'Explore the complete bundle', 'risk' => 'Trading financial markets involves substantial risk. CFOREX tools do not guarantee profits or trading outcomes and do not replace independent judgment or risk management.' ),
				'de' => array( 'title' => 'Startseite', 'eyebrow' => 'CFOREX ATLAS · MT5-TOOLKIT', 'headline' => 'Smarter handeln. Märkte klarer lesen.', 'intro' => 'Die richtigen Werkzeuge machen Marktanalysen einfacher und klarer; fundierte Entscheidungen erfordern weiterhin Wissen über Angebot und Nachfrage, bestätigte Preisreaktionen und Risikomanagement.', 'sections' => array( array( 'title' => 'Die richtigen Werkzeuge mit fundiertem Marktwissen', 'text' => 'CFOREX Atlas vereint technische Indikatoren und Positionsmanagement für MetaTrader 5 und unterstützt eine klarere Einschätzung von Marktstruktur, Preisverhalten und Chartsituationen.' ), array( 'title' => 'Drei spezialisierte Indikatoren', 'text' => 'Market Signals für Swing-Struktur, Umkehrsignale und Multi-Timeframe-Handelsguides; Smart Zones für FVG, Order Blocks und Breaker Blocks; sowie Candle Timer mit Kerzen-Countdown und Audioalarm.' ), array( 'title' => 'M1-Positionsmanagement-EA', 'text' => 'Der Position Manager M1 unterstützt die Verwaltung bestehender Positionen sowie ihrer Stop-Loss- und Take-Profit-Level. Er eröffnet keine neuen Trades autonom.' ), array( 'title' => 'Sichere digitale Bereitstellung', 'text' => 'Ein einheitlicher Kaufprozess und Zugriff auf die Bundle-Dateien nach erfolgreicher Zahlungsprüfung.' ) ), 'cta' => 'Komplettes Bundle entdecken', 'risk' => 'Der Handel an Finanzmärkten ist mit erheblichen Risiken verbunden. CFOREX-Tools garantieren weder Gewinne noch Handelsergebnisse und ersetzen keine unabhängige Entscheidung oder Risikosteuerung.' ),
			),
			'product' => array(
				'status' => 'publish',
				'slugs' => array( 'fa' => 'product', 'en' => 'product-en', 'de' => 'produkt' ),
				'fa' => array( 'title' => 'CFOREX Atlas برای MetaTrader 5', 'eyebrow' => 'محصول CFOREX ATLAS', 'headline' => 'تحلیل بازار، با ابزارهایی دقیق‌تر و منظم‌تر.', 'intro' => 'CFOREX Atlas مجموعه‌ای از ابزارهای تخصصی برای خواندن بهتر نمودار و مدیریت سنجیده‌تر پوزیشن‌ها در MetaTrader 5 است.', 'sections' => array( array( 'title' => 'محتویات بسته', 'text' => 'سه اندیکاتور Market Signals، Smart Zones و Candle Timer، به‌همراه اکسپرت Position Manager M1 برای MetaTrader 5.' ), array( 'title' => 'آماده برای MetaTrader 5', 'text' => 'ابزارها جداگانه روی نمودارهای MetaTrader 5 اجرا می‌شوند. راهنمای نصب، استفاده و تنظیمات همراه فایل‌های محصول ارائه می‌شود.' ), array( 'title' => 'دریافت آسان', 'text' => 'پس از تأیید پرداخت، فایل‌های بسته از حساب کاربری شما قابل دریافت هستند.' ) ), 'cta' => 'پلن مناسب خود را انتخاب کنید', 'risk' => 'هیچ ابزار معاملاتی سود قطعی، نرخ برد مشخص یا عملکرد آینده را تضمین نمی‌کند.' ),
				'en' => array( 'title' => 'CFOREX Atlas — MT5 Suite', 'eyebrow' => 'THE CFOREX ATLAS PRODUCT', 'headline' => 'Clearer market analysis. More considered position management.', 'intro' => 'CFOREX Atlas brings together specialist chart-analysis tools and practical position management for MetaTrader 5.', 'sections' => array( array( 'title' => 'What’s included', 'text' => 'Three indicators—Market Signals, Smart Zones and Candle Timer—plus the Position Manager M1 EA for MetaTrader 5.' ), array( 'title' => 'Built for MetaTrader 5', 'text' => 'Run the tools individually on your MetaTrader 5 charts. Installation, usage and settings guidance is included with the product files.' ), array( 'title' => 'Simple digital delivery', 'text' => 'Once your payment is verified, your product files are available from your customer account.' ) ), 'cta' => 'Choose the plan that suits you', 'risk' => 'No trading tool guarantees profits, a particular win rate or future performance.' ),
				'de' => array( 'title' => 'CFOREX Atlas — MT5-Toolkit', 'eyebrow' => 'DAS CFOREX ATLAS PRODUKT', 'headline' => 'Klarere Marktanalyse. Bewussteres Positionsmanagement.', 'intro' => 'CFOREX Atlas vereint spezialisierte Chartanalyse und praktische Positionsverwaltung für MetaTrader 5.', 'sections' => array( array( 'title' => 'Im Paket enthalten', 'text' => 'Drei Indikatoren—Market Signals, Smart Zones und Candle Timer—sowie der Position Manager M1 für MetaTrader 5.' ), array( 'title' => 'Für MetaTrader 5 entwickelt', 'text' => 'Die Tools lassen sich einzeln auf Ihren MetaTrader-5-Charts ausführen. Eine Anleitung zu Installation, Nutzung und Einstellungen ist in den Produktdateien enthalten.' ), array( 'title' => 'Einfache digitale Bereitstellung', 'text' => 'Nach erfolgreicher Zahlungsprüfung stehen Ihre Produktdateien in Ihrem Kundenkonto zum Download bereit.' ) ), 'cta' => 'Passenden Tarif auswählen', 'risk' => 'Kein Trading-Tool garantiert Gewinne, eine bestimmte Trefferquote oder zukünftige Ergebnisse.' ),
			),
			'shop' => array(
				'status' => 'publish',
				'slugs' => array( 'fa' => 'shop', 'en' => 'shop-en', 'de' => 'shop' ),
				'fa' => array( 'title' => 'فروشگاه CFOREX Atlas', 'eyebrow' => 'فروشگاه رسمی', 'headline' => 'سه انتخاب ساده برای CFOREX Atlas', 'intro' => 'مدت دسترسی دلخواهتان را انتخاب کنید و از مجموعهٔ کامل ابزارهای CFOREX Atlas در MetaTrader 5 استفاده کنید.', 'sections' => array( array( 'title' => 'سه پلن، یک مجموعهٔ کامل', 'text' => 'هر سه پلن شامل مجموعهٔ کامل ابزارهای CFOREX Atlas هستند؛ تفاوت آن‌ها در مدت دسترسی است.' ) ), 'cta' => 'انتخاب پلن', 'risk' => '' ),
				'en' => array( 'title' => 'CFOREX Atlas Store', 'eyebrow' => 'OFFICIAL STORE', 'headline' => 'Choose your CFOREX Atlas plan', 'intro' => 'Select the access term that suits you and get the complete CFOREX Atlas toolkit for MetaTrader 5.', 'sections' => array( array( 'title' => 'Three plans. One complete toolkit.', 'text' => 'Every plan includes the full CFOREX Atlas suite. The only difference is the access term.' ) ), 'cta' => 'Choose a plan', 'risk' => '' ),
				'de' => array( 'title' => 'CFOREX Atlas Shop', 'eyebrow' => 'OFFIZIELLER SHOP', 'headline' => 'Wählen Sie Ihren CFOREX Atlas Tarif', 'intro' => 'Wählen Sie die passende Laufzeit und nutzen Sie das komplette CFOREX-Atlas-Toolkit für MetaTrader 5.', 'sections' => array( array( 'title' => 'Drei Tarife. Ein komplettes Toolkit.', 'text' => 'Jeder Tarif enthält das vollständige CFOREX-Atlas-Toolkit. Der Unterschied liegt ausschließlich in der Zugriffsdauer.' ) ), 'cta' => 'Tarif auswählen', 'risk' => '' ),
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
				'fa' => array( 'title' => 'شرایط و ضوابط استفاده', 'eyebrow' => 'اطلاعات حقوقی', 'headline' => 'شرایط خرید و استفاده از محصولات CFOREX', 'intro' => 'این شرایط، قواعد استفاده از وب‌سایت و خرید محصولات نرم‌افزاری دیجیتال CFOREX را مشخص می‌کند.', 'sections' => array( array( 'title' => 'اطلاعات فروشنده', 'text' => 'نام حقوقی، نشانی ثبت‌شده، اطلاعات تماس و شماره‌های ثبتی یا مالیاتی فروشنده باید پیش از انتشار تکمیل شوند.' ), array( 'title' => 'محصول و مجوز استفاده', 'text' => 'CFOREX Atlas شامل سه اندیکاتور مستقل و یک اکسپرت مستقل برای MetaTrader 5 است. بسته یک‌ماهه ۳۰ روز و بسته یک‌ساله ۳۶۵ روز از اولین اجرای جداگانه هر یک از سه ابزار Market Signals، Smart Zones و Position Manager اعتبار دارد. بسته نامحدود برای هر چهار ابزار تاریخ انقضا ندارد؛ Candle Timer در همه پلن‌ها دائمی است و Smart Zones تایمر مستقل دارد. فعال‌سازی این دو ابزار زمان‌دار به Login و Server حساب MT5 متصل و محلی است و به ارتباط دائمی با سرور CFOREX نیاز ندارد. این سازوکار آفلاین DRM غیرقابل‌دستکاری را تضمین نمی‌کند. دامنه مجوز، محدودیت انتقال و شرایط به‌روزرسانی نهایی باید پیش از انتشار حقوقی بازبینی شود.' ), array( 'title' => 'سفارش و پرداخت', 'text' => 'ثبت سفارش پس از انتخاب محصول و تکمیل اطلاعات لازم انجام می‌شود. پرداخت تنها زمانی تکمیل‌شده محسوب می‌شود که ارائه‌دهنده پرداخت آن را تأیید کند.' ), array( 'title' => 'محدودیت مسئولیت', 'text' => 'هیچ ابزار نرم‌افزاری نتیجه معامله یا سود مشخصی را تضمین نمی‌کند. محدودیت‌های مسئولیت باید مطابق قوانین آمره حوزه قضایی فروشنده تنظیم شوند.' ) ), 'cta' => 'تماس با پشتیبانی', 'risk' => 'این پیش‌نویس باید با مدل مجوز نهایی محصول و قوانین محل ثبت و فروش کسب‌وکار تطبیق داده شود.' ),
				'en' => array( 'title' => 'Terms and Conditions', 'eyebrow' => 'LEGAL INFORMATION', 'headline' => 'Terms for purchasing and using CFOREX products', 'intro' => 'These terms set out the rules for using the CFOREX website and purchasing CFOREX digital software products.', 'sections' => array( array( 'title' => 'Seller information', 'text' => 'The seller’s legal name, registered address, contact details and applicable registration or tax numbers must be completed before publication.' ), array( 'title' => 'Product and licence', 'text' => 'CFOREX Atlas contains three standalone indicators and one standalone Expert Advisor for MetaTrader 5. The monthly plan lasts 30 days and the annual plan 365 days from the separate first launch of each of the three timed tools, Market Signals, Smart Zones and Position Manager. The lifetime plan has no expiry for any of the four tools; Candle Timer is unmetered in every plan; Smart Zones has its own independent timer. Activation for the two timed tools is local and bound to the MT5 account login and broker server; it does not require a continuous CFOREX server connection. This offline mechanism is not tamper-proof DRM. The final licence scope, transfer rules and update terms must be reviewed before publication.' ), array( 'title' => 'Orders and payment', 'text' => 'An order is placed after product selection and completion of the required details. A payment is considered complete only after confirmation by the payment provider.' ), array( 'title' => 'Liability', 'text' => 'No software tool guarantees a trading outcome or a specific profit. Liability provisions must be drafted subject to mandatory law in the seller’s jurisdiction.' ) ), 'cta' => 'Contact support', 'risk' => 'This draft must be aligned with the final software licence model and the laws of the business location and sales jurisdictions.' ),
				'de' => array( 'title' => 'Allgemeine Geschäftsbedingungen', 'eyebrow' => 'RECHTLICHE INFORMATIONEN', 'headline' => 'Bedingungen für Kauf und Nutzung von CFOREX-Produkten', 'intro' => 'Diese Bedingungen regeln die Nutzung der CFOREX-Website und den Erwerb digitaler CFOREX-Softwareprodukte.', 'sections' => array( array( 'title' => 'Angaben zum Verkäufer', 'text' => 'Der rechtliche Unternehmensname, die Geschäftsanschrift, Kontaktdaten sowie erforderliche Register- oder Steuerangaben müssen vor Veröffentlichung ergänzt werden.' ), array( 'title' => 'Produkt und Lizenz', 'text' => 'CFOREX Atlas umfasst drei eigenständige Indikatoren und einen eigenständigen Expert Advisor für MetaTrader 5. Das Monats-Paket gilt 30 Tage und das Jahres-Paket 365 Tage ab dem separaten ersten Start jedes der beiden zeitbegrenzten Tools Market Signals und Position Manager. Das Lifetime-Paket hat für alle vier Tools kein Ablaufdatum; Candle Timer läuft in keinem Tarif ab; Smart Zones besitzt einen eigenen Ablauf-Timer. Die Aktivierung der beiden zeitbegrenzten Tools ist lokal und an MT5-Konto-Login sowie Broker-Server gebunden; eine dauerhafte Verbindung zu einem CFOREX-Server ist nicht erforderlich. Dieser Offline-Mechanismus ist kein manipulationssicheres DRM. Lizenzumfang, Übertragungsregeln und Aktualisierungsbedingungen müssen vor Veröffentlichung rechtlich geprüft werden.' ), array( 'title' => 'Bestellung und Zahlung', 'text' => 'Eine Bestellung erfolgt nach Produktauswahl und Eingabe der erforderlichen Angaben. Eine Zahlung gilt erst nach Bestätigung durch den Zahlungsanbieter als abgeschlossen.' ), array( 'title' => 'Haftung', 'text' => 'Kein Softwarewerkzeug garantiert ein Handelsergebnis oder einen bestimmten Gewinn. Haftungsregelungen müssen zwingendes Recht der Verkäuferjurisdiktion berücksichtigen.' ) ), 'cta' => 'Support kontaktieren', 'risk' => 'Dieser Entwurf muss an das endgültige Softwarelizenzmodell sowie die Gesetze am Unternehmenssitz und in den Absatzmärkten angepasst werden.' ),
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

		$extra_home_translations = json_decode( '{"es":{"title":"Inicio","eyebrow":"CFOREX ATLAS · HERRAMIENTAS MT5","headline":"Opera con más criterio. Lee el mercado con claridad.","intro":"Las herramientas adecuadas facilitan el análisis del mercado, pero las decisiones sólidas siguen requiriendo conocimiento de oferta y demanda, confirmación del precio y una gestión responsable del riesgo.","sections":[{"title":"Herramientas respaldadas por conocimiento del mercado","text":"CFOREX Atlas reúne indicadores de análisis técnico y una herramienta de gestión de posiciones para MetaTrader 5, con el fin de ayudar a estudiar la estructura del mercado y el comportamiento del precio."},{"title":"Tres indicadores especializados","text":"Market Signals analiza swings principales, señales de reversión y referencias multitemporales; Smart Zones identifica zonas FVG, Order Blocks y Breaker Blocks; Candle Timer muestra la cuenta atrás de la vela y ofrece una alerta sonora."},{"title":"EA Position Manager M1","text":"Position Manager M1 ayuda a gestionar posiciones ya abiertas y sus niveles de stop-loss y take-profit. No abre operaciones nuevas de forma autónoma."},{"title":"Compra y entrega digital","text":"El proceso de compra es sencillo. Los archivos del paquete estarán disponibles en la cuenta del cliente después de verificar correctamente el pago."}],"cta":"Descubrir el paquete completo","risk":"Operar en los mercados financieros implica un riesgo considerable. Las herramientas de CFOREX no garantizan beneficios ni resultados y no sustituyen el criterio independiente ni la gestión del riesgo."},"fr":{"title":"Accueil","eyebrow":"CFOREX ATLAS · OUTILS MT5","headline":"Analysez le marché avec plus de clarté. Décidez avec méthode.","intro":"Les bons outils facilitent l’analyse du marché, mais une décision réfléchie repose toujours sur la connaissance de l’offre et de la demande, la confirmation du prix et une gestion rigoureuse du risque.","sections":[{"title":"Des outils associés à une vraie connaissance du marché","text":"CFOREX Atlas réunit des indicateurs d’analyse technique et un outil de gestion des positions pour MetaTrader 5, afin de faciliter l’étude de la structure du marché et du comportement des prix."},{"title":"Trois indicateurs spécialisés","text":"Market Signals analyse les swings majeurs, les signaux de retournement et les repères multi-unités de temps ; Smart Zones repère les zones FVG, Order Blocks et Breaker Blocks ; Candle Timer affiche le compte à rebours de la bougie avec une alerte sonore."},{"title":"Expert Advisor Position Manager M1","text":"Position Manager M1 aide à gérer les positions déjà ouvertes ainsi que leurs niveaux de stop-loss et de take-profit. Il n’ouvre pas automatiquement de nouvelles transactions."},{"title":"Achat et livraison numériques","text":"Le parcours d’achat est simple. Les fichiers du pack sont accessibles dans le compte client après confirmation du paiement."}],"cta":"Découvrir le pack complet","risk":"Le trading sur les marchés financiers comporte des risques importants. Les outils CFOREX ne garantissent ni bénéfices ni résultats et ne remplacent pas le jugement personnel ni la gestion du risque."},"pt":{"title":"Início","eyebrow":"CFOREX ATLAS · FERRAMENTAS MT5","headline":"Negocie com mais critério. Leia o mercado com clareza.","intro":"As ferramentas certas tornam a análise de mercado mais clara, mas boas decisões ainda dependem do conhecimento de oferta e demanda, da confirmação do preço e de uma gestão responsável de risco.","sections":[{"title":"Ferramentas apoiadas pelo conhecimento do mercado","text":"O CFOREX Atlas reúne indicadores de análise técnica e uma ferramenta de gerenciamento de posições para MetaTrader 5, ajudando a observar a estrutura do mercado e o comportamento dos preços."},{"title":"Três indicadores especializados","text":"Market Signals analisa swings importantes, sinais de reversão e referências em múltiplos períodos; Smart Zones identifica zonas FVG, Order Blocks e Breaker Blocks; Candle Timer exibe a contagem regressiva do candle e oferece alerta sonoro."},{"title":"EA Position Manager M1","text":"O Position Manager M1 ajuda a gerenciar posições já abertas e seus níveis de stop-loss e take-profit. Ele não abre novas operações de forma autônoma."},{"title":"Compra e entrega digital","text":"O processo de compra é simples. Os arquivos do pacote ficam disponíveis na conta do cliente após a confirmação do pagamento."}],"cta":"Conheça o pacote completo","risk":"Negociar nos mercados financeiros envolve riscos significativos. As ferramentas CFOREX não garantem lucros nem resultados e não substituem o julgamento independente ou a gestão de risco."},"ar":{"title":"الرئيسية","eyebrow":"CFOREX ATLAS · أدوات MT5","headline":"تداول بوعي أكبر، واقرأ السوق بوضوح.","intro":"تساعد الأدوات المناسبة على توضيح تحليل السوق، لكن القرارات السليمة تظل معتمدة على فهم العرض والطلب، وتأكيد حركة السعر، وإدارة المخاطر بانضباط.","sections":[{"title":"أدوات تدعمها معرفة السوق","text":"تجمع CFOREX Atlas مؤشرات للتحليل الفني وأداة لإدارة المراكز في MetaTrader 5 للمساعدة على دراسة هيكل السوق وسلوك السعر."},{"title":"ثلاثة مؤشرات متخصصة","text":"يحلل Market Signals القمم والقيعان الرئيسية وإشارات الانعكاس ومراجع الأطر الزمنية المتعددة؛ ويحدد Smart Zones مناطق FVG وOrder Blocks وBreaker Blocks؛ ويعرض Candle Timer العد التنازلي للشمعة مع تنبيه صوتي."},{"title":"المستشار Position Manager M1","text":"يساعد Position Manager M1 على إدارة المراكز المفتوحة بالفعل ومستويات وقف الخسارة وجني الأرباح. ولا يفتح صفقات جديدة بصورة مستقلة."},{"title":"شراء وتسليم رقمي","text":"عملية الشراء واضحة، وتصبح ملفات الحزمة متاحة في حساب العميل بعد تأكيد الدفع بنجاح."}],"cta":"استكشف الحزمة كاملة","risk":"ينطوي التداول في الأسواق المالية على مخاطر كبيرة. لا تضمن أدوات CFOREX الأرباح أو نتائج التداول، ولا تحل محل الحكم المستقل أو إدارة المخاطر."},"ru":{"title":"Главная","eyebrow":"CFOREX ATLAS · ИНСТРУМЕНТЫ MT5","headline":"Принимайте более взвешенные решения. Читайте рынок яснее.","intro":"Правильные инструменты делают анализ рынка понятнее, однако обоснованные решения по-прежнему требуют знания спроса и предложения, подтверждения движением цены и дисциплинированного управления рисками.","sections":[{"title":"Инструменты на основе понимания рынка","text":"CFOREX Atlas объединяет индикаторы технического анализа и инструмент управления позициями для MetaTrader 5, помогая изучать структуру рынка и поведение цены."},{"title":"Три специализированных индикатора","text":"Market Signals анализирует основные свинги, сигналы разворота и ориентиры нескольких таймфреймов; Smart Zones отмечает зоны FVG, Order Blocks и Breaker Blocks; Candle Timer показывает обратный отсчёт свечи и подаёт звуковое уведомление."},{"title":"Советник Position Manager M1","text":"Position Manager M1 помогает управлять уже открытыми позициями, а также уровнями Stop Loss и Take Profit. Он не открывает новые сделки самостоятельно."},{"title":"Покупка и цифровая доставка","text":"Процесс покупки прост. Файлы пакета становятся доступны в личном кабинете после подтверждения оплаты."}],"cta":"Посмотреть полный комплект","risk":"Торговля на финансовых рынках сопряжена со значительным риском. Инструменты CFOREX не гарантируют прибыль или результат и не заменяют самостоятельную оценку и управление рисками."},"zh":{"title":"首页","eyebrow":"CFOREX ATLAS · MT5 工具套件","headline":"更理性地交易，更清晰地读懂市场。","intro":"合适的工具可以让市场分析更加清晰，但可靠的决策仍需要理解供需关系、等待价格确认，并严格管理风险。","sections":[{"title":"以市场知识为基础的工具","text":"CFOREX Atlas 将技术分析指标与 MetaTrader 5 持仓管理工具整合在一起，帮助用户观察市场结构和价格行为。"},{"title":"三款专业指标","text":"Market Signals 用于分析主要摆动高低点、反转信号和多周期参考；Smart Zones 标示 FVG、Order Block 与 Breaker Block 区域；Candle Timer 显示 K 线倒计时并提供声音提醒。"},{"title":"Position Manager M1 智能交易系统","text":"Position Manager M1 用于辅助管理已经开立的持仓及其止损和止盈水平，不会自主开立新订单。"},{"title":"在线购买与数字交付","text":"购买流程清晰简便。付款确认成功后，产品文件可在客户账户中获取。"}],"cta":"查看完整工具套件","risk":"金融市场交易存在重大风险。CFOREX 工具不保证盈利或任何交易结果，也不能替代独立判断和风险管理。"},"ja":{"title":"ホーム","eyebrow":"CFOREX ATLAS · MT5 ツール","headline":"より慎重に取引し、市場をより明確に読み解く。","intro":"適切なツールは市場分析を分かりやすくしますが、適切な判断には需給の理解、価格の確認、規律あるリスク管理が欠かせません。","sections":[{"title":"市場知識を支えるツール","text":"CFOREX Atlas は、MetaTrader 5 向けのテクニカル分析インジケーターとポジション管理ツールをまとめ、市場構造と価格の動きを確認しやすくします。"},{"title":"3つの専門インジケーター","text":"Market Signals は主要スイング、反転シグナル、複数時間足の参考情報を分析します。Smart Zones は FVG、Order Block、Breaker Block のゾーンを表示し、Candle Timer はローソク足の残り時間を音で通知します。"},{"title":"Position Manager M1 EA","text":"Position Manager M1 は、すでに保有しているポジションと損切り・利確レベルの管理を支援します。新規取引を自動的に開始することはありません。"},{"title":"購入とデジタル提供","text":"購入手続きは分かりやすく設計されています。支払いの確認後、製品ファイルをお客様のアカウントから取得できます。"}],"cta":"製品パッケージを見る","risk":"金融市場での取引には大きなリスクが伴います。CFOREX のツールは利益や取引結果を保証せず、独立した判断やリスク管理に代わるものではありません。"},"tr":{"title":"Ana Sayfa","eyebrow":"CFOREX ATLAS · MT5 ARAÇLARI","headline":"Daha bilinçli işlem yapın. Piyasayı daha net okuyun.","intro":"Doğru araçlar piyasa analizini daha anlaşılır hâle getirir; ancak sağlıklı kararlar için arz ve talep bilgisi, fiyat teyidi ve disiplinli risk yönetimi hâlâ gereklidir.","sections":[{"title":"Piyasa bilgisiyle desteklenen araçlar","text":"CFOREX Atlas, MetaTrader 5 için teknik analiz göstergelerini ve pozisyon yönetimi aracını bir araya getirerek piyasa yapısını ve fiyat davranışını incelemeyi kolaylaştırır."},{"title":"Üç uzman gösterge","text":"Market Signals ana swing noktalarını, dönüş sinyallerini ve çoklu zaman dilimi referanslarını inceler; Smart Zones FVG, Order Block ve Breaker Block bölgelerini belirler; Candle Timer mum kapanışına kalan süreyi gösterir ve sesli uyarı verir."},{"title":"Position Manager M1 EA","text":"Position Manager M1, mevcut açık pozisyonların ve stop-loss/take-profit seviyelerinin yönetilmesine yardımcı olur. Kendi başına yeni işlem açmaz."},{"title":"Satın alma ve dijital teslimat","text":"Satın alma süreci kolaydır. Ödeme doğrulandıktan sonra paket dosyalarına müşteri hesabınızdan erişebilirsiniz."}],"cta":"Paketi inceleyin","risk":"Finansal piyasalarda işlem yapmak önemli riskler içerir. CFOREX araçları kâr veya belirli bir işlem sonucu garanti etmez; bağımsız değerlendirmenin ve risk yönetiminin yerini alamaz."},"it":{"title":"Home","eyebrow":"CFOREX ATLAS · STRUMENTI MT5","headline":"Opera con maggiore consapevolezza. Leggi il mercato con chiarezza.","intro":"Gli strumenti giusti rendono l’analisi di mercato più chiara, ma le decisioni solide richiedono comunque conoscenza di domanda e offerta, conferme del prezzo e una gestione disciplinata del rischio.","sections":[{"title":"Strumenti affiancati dalla conoscenza del mercato","text":"CFOREX Atlas riunisce indicatori di analisi tecnica e uno strumento di gestione delle posizioni per MetaTrader 5, per facilitare lo studio della struttura del mercato e del comportamento dei prezzi."},{"title":"Tre indicatori specializzati","text":"Market Signals analizza gli swing principali, i segnali di inversione e i riferimenti multi-timeframe; Smart Zones individua zone FVG, Order Block e Breaker Block; Candle Timer mostra il conto alla rovescia della candela con un avviso sonoro."},{"title":"EA Position Manager M1","text":"Position Manager M1 aiuta a gestire le posizioni già aperte e i relativi livelli di stop-loss e take-profit. Non apre autonomamente nuove operazioni."},{"title":"Acquisto e consegna digitale","text":"Il processo di acquisto è semplice. I file del pacchetto diventano disponibili nell’account cliente dopo la conferma del pagamento."}],"cta":"Scopri il pacchetto completo","risk":"Il trading sui mercati finanziari comporta rischi significativi. Gli strumenti CFOREX non garantiscono profitti né risultati e non sostituiscono il giudizio indipendente o la gestione del rischio."},"hi":{"title":"मुखपृष्ठ","eyebrow":"CFOREX ATLAS · MT5 टूलकिट","headline":"अधिक सोच-समझकर ट्रेड करें। बाज़ार को स्पष्टता से समझें।","intro":"सही टूल बाज़ार विश्लेषण को अधिक स्पष्ट बनाते हैं, लेकिन अच्छे निर्णयों के लिए सप्लाई और डिमांड की समझ, मूल्य की पुष्टि और अनुशासित जोखिम प्रबंधन आवश्यक हैं।","sections":[{"title":"बाज़ार की समझ के साथ उपयोगी टूल","text":"CFOREX Atlas में MetaTrader 5 के लिए तकनीकी विश्लेषण इंडिकेटर और पोज़िशन प्रबंधन टूल शामिल हैं, जो बाज़ार संरचना और मूल्य व्यवहार को समझने में सहायता करते हैं।"},{"title":"तीन विशेषज्ञ इंडिकेटर","text":"Market Signals प्रमुख स्विंग, रिवर्सल संकेत और मल्टी-टाइमफ्रेम संदर्भ का विश्लेषण करता है; Smart Zones FVG, Order Block और Breaker Block क्षेत्रों को दिखाता है; Candle Timer कैंडल का शेष समय और ध्वनि अलर्ट देता है।"},{"title":"Position Manager M1 EA","text":"Position Manager M1 पहले से खुली पोज़िशन और उनके स्टॉप-लॉस तथा टेक-प्रॉफिट स्तरों को प्रबंधित करने में मदद करता है। यह अपने आप नए ट्रेड नहीं खोलता।"},{"title":"खरीद और डिजिटल डिलीवरी","text":"खरीद प्रक्रिया सरल है। भुगतान की सफल पुष्टि के बाद पैकेज की फ़ाइलें ग्राहक खाते में उपलब्ध हो जाती हैं।"}],"cta":"पूरा पैकेज देखें","risk":"वित्तीय बाज़ारों में ट्रेडिंग में महत्वपूर्ण जोखिम होता है। CFOREX टूल लाभ या किसी विशेष परिणाम की गारंटी नहीं देते और स्वतंत्र निर्णय या जोखिम प्रबंधन का विकल्प नहीं हैं।"},"id":{"title":"Beranda","eyebrow":"CFOREX ATLAS · PERANGKAT MT5","headline":"Bertransaksi dengan lebih bijak. Pahami pasar dengan lebih jelas.","intro":"Perangkat yang tepat membantu memperjelas analisis pasar, tetapi keputusan yang baik tetap membutuhkan pemahaman penawaran dan permintaan, konfirmasi harga, serta pengelolaan risiko yang disiplin.","sections":[{"title":"Perangkat yang didukung pemahaman pasar","text":"CFOREX Atlas menggabungkan indikator analisis teknikal dan alat pengelolaan posisi untuk MetaTrader 5 guna membantu meninjau struktur pasar dan perilaku harga."},{"title":"Tiga indikator khusus","text":"Market Signals menganalisis swing utama, sinyal pembalikan, dan referensi multi-timeframe; Smart Zones menandai zona FVG, Order Block, dan Breaker Block; Candle Timer menampilkan hitung mundur candle dengan peringatan suara."},{"title":"EA Position Manager M1","text":"Position Manager M1 membantu mengelola posisi yang sudah terbuka beserta level stop-loss dan take-profit. EA ini tidak membuka transaksi baru secara otomatis."},{"title":"Pembelian dan pengiriman digital","text":"Proses pembelian dirancang sederhana. File paket tersedia di akun pelanggan setelah pembayaran berhasil diverifikasi."}],"cta":"Jelajahi paket lengkap","risk":"Trading di pasar keuangan memiliki risiko yang signifikan. Perangkat CFOREX tidak menjamin keuntungan atau hasil trading dan tidak menggantikan penilaian mandiri maupun manajemen risiko."},"nl":{"title":"Startpagina","eyebrow":"CFOREX ATLAS · MT5-TOOLS","headline":"Handel bewuster. Lees de markt met meer duidelijkheid.","intro":"De juiste tools maken marktanalyse overzichtelijker, maar goede beslissingen blijven afhankelijk van kennis van vraag en aanbod, prijsbevestiging en gedisciplineerd risicobeheer.","sections":[{"title":"Tools met inzicht in de markt als basis","text":"CFOREX Atlas combineert technische analyse-indicatoren met een hulpmiddel voor positiebeheer in MetaTrader 5, zodat marktstructuur en prijsgedrag beter kunnen worden onderzocht."},{"title":"Drie gespecialiseerde indicatoren","text":"Market Signals analyseert belangrijke swings, omkeersignalen en referenties van meerdere tijdframes; Smart Zones markeert FVG-, Order Block- en Breaker Block-zones; Candle Timer toont de aftelling van de candle en geeft een geluidsmelding."},{"title":"Position Manager M1 EA","text":"Position Manager M1 helpt bestaande posities en hun stop-loss- en take-profitniveaus te beheren. De EA opent niet zelfstandig nieuwe transacties."},{"title":"Aankoop en digitale levering","text":"Het aankoopproces is eenvoudig. De pakketbestanden zijn beschikbaar in het klantaccount nadat de betaling is bevestigd."}],"cta":"Ontdek het complete pakket","risk":"Handelen op financiële markten brengt aanzienlijke risico’s met zich mee. CFOREX-tools garanderen geen winst of handelsresultaten en vervangen geen zelfstandig oordeel of risicobeheer."},"pl":{"title":"Strona główna","eyebrow":"CFOREX ATLAS · NARZĘDZIA MT5","headline":"Handluj bardziej świadomie. Czytaj rynek z większą jasnością.","intro":"Odpowiednie narzędzia ułatwiają analizę rynku, ale trafne decyzje nadal wymagają znajomości podaży i popytu, potwierdzenia ceny oraz zdyscyplinowanego zarządzania ryzykiem.","sections":[{"title":"Narzędzia oparte na wiedzy o rynku","text":"CFOREX Atlas łączy wskaźniki analizy technicznej z narzędziem do zarządzania pozycjami w MetaTrader 5, ułatwiając ocenę struktury rynku i zachowania ceny."},{"title":"Trzy specjalistyczne wskaźniki","text":"Market Signals analizuje główne swingi, sygnały odwrócenia i odniesienia z wielu interwałów; Smart Zones oznacza strefy FVG, Order Block i Breaker Block; Candle Timer pokazuje odliczanie świecy i wysyła alert dźwiękowy."},{"title":"EA Position Manager M1","text":"Position Manager M1 pomaga zarządzać już otwartymi pozycjami oraz poziomami stop-loss i take-profit. Nie otwiera samodzielnie nowych transakcji."},{"title":"Zakup i dostawa cyfrowa","text":"Proces zakupu jest prosty. Pliki pakietu są dostępne na koncie klienta po pomyślnym potwierdzeniu płatności."}],"cta":"Poznaj cały pakiet","risk":"Handel na rynkach finansowych wiąże się ze znacznym ryzykiem. Narzędzia CFOREX nie gwarantują zysków ani wyników i nie zastępują samodzielnej oceny ani zarządzania ryzykiem."},"ko":{"title":"홈","eyebrow":"CFOREX ATLAS · MT5 도구","headline":"더 신중하게 거래하고 시장을 더 명확하게 읽으세요.","intro":"적절한 도구는 시장 분석을 더 명확하게 도와주지만, 좋은 의사결정에는 수요와 공급에 대한 이해, 가격 확인, 체계적인 위험 관리가 여전히 필요합니다.","sections":[{"title":"시장 지식을 뒷받침하는 도구","text":"CFOREX Atlas는 MetaTrader 5용 기술 분석 지표와 포지션 관리 도구를 함께 제공하여 시장 구조와 가격 움직임을 살펴보는 데 도움을 줍니다."},{"title":"세 가지 전문 지표","text":"Market Signals는 주요 스윙, 반전 신호 및 멀티 타임프레임 참고 정보를 분석합니다. Smart Zones는 FVG, Order Block, Breaker Block 영역을 표시하고, Candle Timer는 캔들 마감 카운트다운과 소리 알림을 제공합니다."},{"title":"Position Manager M1 EA","text":"Position Manager M1은 이미 열린 포지션과 손절 및 이익실현 수준을 관리하도록 돕습니다. 새로운 거래를 자동으로 열지 않습니다."},{"title":"구매 및 디지털 제공","text":"구매 절차는 간단합니다. 결제가 확인되면 고객 계정에서 패키지 파일을 이용할 수 있습니다."}],"cta":"전체 패키지 확인하기","risk":"금융 시장 거래에는 상당한 위험이 따릅니다. CFOREX 도구는 수익이나 특정 거래 결과를 보장하지 않으며 독립적인 판단과 위험 관리를 대신하지 않습니다."},"vi":{"title":"Trang chủ","eyebrow":"CFOREX ATLAS · BỘ CÔNG CỤ MT5","headline":"Giao dịch có cân nhắc hơn. Đọc thị trường rõ ràng hơn.","intro":"Công cụ phù hợp giúp việc phân tích thị trường rõ ràng hơn, nhưng quyết định tốt vẫn cần kiến thức về cung cầu, xác nhận từ giá và quản lý rủi ro có kỷ luật.","sections":[{"title":"Công cụ dựa trên hiểu biết thị trường","text":"CFOREX Atlas kết hợp các chỉ báo phân tích kỹ thuật và công cụ quản lý vị thế dành cho MetaTrader 5, hỗ trợ quan sát cấu trúc thị trường và diễn biến giá."},{"title":"Ba chỉ báo chuyên dụng","text":"Market Signals phân tích các swing chính, tín hiệu đảo chiều và tham chiếu đa khung thời gian; Smart Zones đánh dấu vùng FVG, Order Block và Breaker Block; Candle Timer hiển thị thời gian còn lại của nến kèm cảnh báo âm thanh."},{"title":"EA Position Manager M1","text":"Position Manager M1 hỗ trợ quản lý các vị thế đã mở cùng mức cắt lỗ và chốt lời. Công cụ không tự động mở giao dịch mới."},{"title":"Mua hàng và bàn giao kỹ thuật số","text":"Quy trình mua được thiết kế đơn giản. Tệp sản phẩm sẽ có trong tài khoản khách hàng sau khi thanh toán được xác nhận."}],"cta":"Khám phá trọn bộ công cụ","risk":"Giao dịch trên thị trường tài chính tiềm ẩn rủi ro đáng kể. Công cụ CFOREX không bảo đảm lợi nhuận hay kết quả giao dịch và không thay thế đánh giá độc lập hoặc quản lý rủi ro."},"th":{"title":"หน้าแรก","eyebrow":"CFOREX ATLAS · เครื่องมือ MT5","headline":"เทรดอย่างรอบคอบยิ่งขึ้น และอ่านตลาดได้ชัดเจนขึ้น","intro":"เครื่องมือที่เหมาะสมช่วยให้การวิเคราะห์ตลาดชัดเจนขึ้น แต่การตัดสินใจที่ดีต้องอาศัยความเข้าใจเรื่องอุปสงค์และอุปทาน การยืนยันจากราคา และการบริหารความเสี่ยงอย่างมีวินัย","sections":[{"title":"เครื่องมือที่ทำงานควบคู่กับความรู้ตลาด","text":"CFOREX Atlas รวมอินดิเคเตอร์วิเคราะห์ทางเทคนิคและเครื่องมือจัดการสถานะสำหรับ MetaTrader 5 เพื่อช่วยตรวจสอบโครงสร้างตลาดและพฤติกรรมราคา"},{"title":"อินดิเคเตอร์เฉพาะทางสามรายการ","text":"Market Signals วิเคราะห์สวิงหลัก สัญญาณกลับตัว และข้อมูลอ้างอิงหลายกรอบเวลา; Smart Zones ระบุโซน FVG, Order Block และ Breaker Block; Candle Timer แสดงเวลานับถอยหลังของแท่งเทียนพร้อมแจ้งเตือนด้วยเสียง"},{"title":"EA Position Manager M1","text":"Position Manager M1 ช่วยจัดการสถานะที่เปิดอยู่แล้ว รวมถึงระดับ Stop-Loss และ Take-Profit โดยจะไม่เปิดคำสั่งซื้อขายใหม่ด้วยตนเอง"},{"title":"การซื้อและการส่งมอบดิจิทัล","text":"ขั้นตอนการซื้อไม่ซับซ้อน ไฟล์ของแพ็กเกจจะพร้อมใช้งานในบัญชีลูกค้าหลังจากยืนยันการชำระเงินสำเร็จ"}],"cta":"ดูชุดเครื่องมือทั้งหมด","risk":"การซื้อขายในตลาดการเงินมีความเสี่ยงสูง เครื่องมือ CFOREX ไม่รับประกันกำไรหรือผลการซื้อขาย และไม่สามารถทดแทนการใช้วิจารณญาณหรือการบริหารความเสี่ยงของคุณได้"},"ms":{"title":"Laman Utama","eyebrow":"CFOREX ATLAS · ALAT MT5","headline":"Berdagang dengan lebih bijak. Fahami pasaran dengan lebih jelas.","intro":"Alat yang sesuai menjadikan analisis pasaran lebih jelas, namun keputusan yang baik tetap memerlukan pemahaman tentang penawaran dan permintaan, pengesahan harga serta pengurusan risiko yang berdisiplin.","sections":[{"title":"Alat yang disokong pengetahuan pasaran","text":"CFOREX Atlas menghimpunkan penunjuk analisis teknikal dan alat pengurusan posisi untuk MetaTrader 5 bagi membantu menilai struktur pasaran dan gelagat harga."},{"title":"Tiga penunjuk khusus","text":"Market Signals menganalisis swing utama, isyarat pembalikan dan rujukan berbilang rangka masa; Smart Zones menandakan zon FVG, Order Block dan Breaker Block; Candle Timer memaparkan kiraan detik lilin berserta amaran bunyi."},{"title":"EA Position Manager M1","text":"Position Manager M1 membantu mengurus posisi yang telah dibuka serta paras stop-loss dan take-profit. Ia tidak membuka dagangan baharu secara automatik."},{"title":"Pembelian dan penghantaran digital","text":"Proses pembelian adalah mudah. Fail pakej tersedia dalam akaun pelanggan selepas pembayaran berjaya disahkan."}],"cta":"Terokai pakej lengkap","risk":"Dagangan dalam pasaran kewangan melibatkan risiko yang ketara. Alat CFOREX tidak menjamin keuntungan atau hasil dagangan dan tidak menggantikan pertimbangan sendiri atau pengurusan risiko."},"uk":{"title":"Головна","eyebrow":"CFOREX ATLAS · ІНСТРУМЕНТИ MT5","headline":"Торгуйте обдуманіше. Читайте ринок зрозуміліше.","intro":"Правильні інструменти роблять аналіз ринку наочнішим, але виважені рішення все одно потребують знання попиту й пропозиції, підтвердження ціною та дисциплінованого управління ризиками.","sections":[{"title":"Інструменти, що спираються на знання ринку","text":"CFOREX Atlas поєднує індикатори технічного аналізу та інструмент керування позиціями для MetaTrader 5, допомагаючи оцінювати структуру ринку й поведінку ціни."},{"title":"Три спеціалізовані індикатори","text":"Market Signals аналізує основні свінги, сигнали розвороту та орієнтири кількох таймфреймів; Smart Zones позначає зони FVG, Order Block і Breaker Block; Candle Timer показує зворотний відлік свічки та подає звукове сповіщення."},{"title":"Радник Position Manager M1","text":"Position Manager M1 допомагає керувати вже відкритими позиціями та рівнями Stop Loss і Take Profit. Він не відкриває нові угоди самостійно."},{"title":"Покупка та цифрова доставка","text":"Процес покупки простий. Файли пакета стають доступними в обліковому записі клієнта після підтвердження оплати."}],"cta":"Переглянути повний комплект","risk":"Торгівля на фінансових ринках пов’язана зі значним ризиком. Інструменти CFOREX не гарантують прибутку чи результатів і не замінюють самостійного судження або управління ризиками."}}', true );
		$home_slugs = array(
			'es' => 'inicio', 'fr' => 'accueil', 'pt' => 'inicio-pt', 'ar' => 'الرئيسية',
			'ru' => 'glavnaya', 'zh' => 'shouye', 'ja' => 'home-ja', 'tr' => 'anasayfa',
			'it' => 'inizio', 'hi' => 'mukhya-prishth', 'id' => 'beranda', 'nl' => 'startpagina',
			'pl' => 'strona-glowna', 'ko' => 'home-ko', 'vi' => 'trang-chu', 'th' => 'naerk',
			'ms' => 'laman-utama', 'uk' => 'holovna',
		);
		foreach ( (array) $extra_home_translations as $language => $copy ) {
			$definitions['home'][ $language ] = $copy;
			if ( isset( $home_slugs[ $language ] ) ) {
				$definitions['home']['slugs'][ $language ] = $home_slugs[ $language ];
			}
		}
		$page_labels = json_decode( '{"es":["Tienda CFOREX Atlas","Acerca de CFOREX","Preguntas frecuentes","Aviso de riesgos","TIENDA OFICIAL","INFORMACIÓN DEL PRODUCTO","GESTIÓN RESPONSABLE DEL RIESGO"],"fr":["Boutique CFOREX Atlas","À propos de CFOREX","Questions fréquentes","Avertissement sur les risques","BOUTIQUE OFFICIELLE","INFORMATIONS PRODUIT","GESTION RESPONSABLE DES RISQUES"],"pt":["Loja CFOREX Atlas","Sobre a CFOREX","Perguntas frequentes","Aviso de riscos","LOJA OFICIAL","INFORMAÇÕES DO PRODUTO","GESTÃO RESPONSÁVEL DE RISCO"],"ar":["متجر CFOREX Atlas","حول CFOREX","الأسئلة الشائعة","إفصاح المخاطر","المتجر الرسمي","معلومات المنتج","إدارة المخاطر بمسؤولية"],"ru":["Магазин CFOREX Atlas","О CFOREX","Часто задаваемые вопросы","Раскрытие информации о рисках","ОФИЦИАЛЬНЫЙ МАГАЗИН","ИНФОРМАЦИЯ О ПРОДУКТЕ","ОТВЕТСТВЕННОЕ УПРАВЛЕНИЕ РИСКАМИ"],"zh":["CFOREX Atlas 商店","关于 CFOREX","常见问题","风险提示","官方商店","产品信息","负责任的风险管理"],"ja":["CFOREX Atlas ストア","CFOREX について","よくある質問","取引リスクの開示","公式ストア","製品情報","責任あるリスク管理"],"tr":["CFOREX Atlas Mağazası","CFOREX Hakkında","Sık Sorulan Sorular","Risk Bildirimi","RESMÎ MAĞAZA","ÜRÜN BİLGİLERİ","SORUMLU RİSK YÖNETİMİ"],"it":["Negozio CFOREX Atlas","Informazioni su CFOREX","Domande frequenti","Informativa sui rischi","NEGOZIO UFFICIALE","INFORMAZIONI SUL PRODOTTO","GESTIONE RESPONSABILE DEL RISCHIO"],"hi":["CFOREX Atlas स्टोर","CFOREX के बारे में","अक्सर पूछे जाने वाले प्रश्न","जोखिम प्रकटीकरण","आधिकारिक स्टोर","उत्पाद जानकारी","जिम्मेदार जोखिम प्रबंधन"],"id":["Toko CFOREX Atlas","Tentang CFOREX","Pertanyaan Umum","Pernyataan Risiko","TOKO RESMI","INFORMASI PRODUK","PENGELOLAAN RISIKO YANG BERTANGGUNG JAWAB"],"nl":["CFOREX Atlas-winkel","Over CFOREX","Veelgestelde vragen","Risicowaarschuwing","OFFICIËLE WINKEL","PRODUCTINFORMATIE","VERANTWOORD RISICOBEHEER"],"pl":["Sklep CFOREX Atlas","O CFOREX","Częste pytania","Informacja o ryzyku","OFICJALNY SKLEP","INFORMACJE O PRODUKCIE","ODPOWIEDZIALNE ZARZĄDZANIE RYZYKIEM"],"ko":["CFOREX Atlas 스토어","CFOREX 소개","자주 묻는 질문","거래 위험 고지","공식 스토어","제품 정보","책임 있는 위험 관리"],"vi":["Cửa hàng CFOREX Atlas","Giới thiệu CFOREX","Câu hỏi thường gặp","Công bố rủi ro","CỬA HÀNG CHÍNH THỨC","THÔNG TIN SẢN PHẨM","QUẢN LÝ RỦI RO CÓ TRÁCH NHIỆM"],"th":["ร้านค้า CFOREX Atlas","เกี่ยวกับ CFOREX","คำถามที่พบบ่อย","การเปิดเผยความเสี่ยง","ร้านค้าอย่างเป็นทางการ","ข้อมูลผลิตภัณฑ์","การบริหารความเสี่ยงอย่างรับผิดชอบ"],"ms":["Kedai CFOREX Atlas","Tentang CFOREX","Soalan Lazim","Pendedahan Risiko","KEDAI RASMI","MAKLUMAT PRODUK","PENGURUSAN RISIKO YANG BERTANGGUNGJAWAB"],"uk":["Магазин CFOREX Atlas","Про CFOREX","Поширені запитання","Розкриття ризиків","ОФІЦІЙНИЙ МАГАЗИН","ІНФОРМАЦІЯ ПРО ПРОДУКТ","ВІДПОВІДАЛЬНЕ УПРАВЛІННЯ РИЗИКАМИ"]}', true );
		foreach ( (array) $extra_home_translations as $language => $home_copy ) {
			$labels = isset( $page_labels[ $language ] ) ? $page_labels[ $language ] : $page_labels['es'];
			$product_copy = $home_copy;
			$product_copy['title'] = 'CFOREX Atlas — MetaTrader 5';
			$definitions['product'][ $language ] = $product_copy;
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

			$definitions['shop'][ $language ] = array(
				'title' => $labels[0],
				'eyebrow' => $labels[4],
				'headline' => $home_copy['cta'],
				'intro' => $home_copy['intro'],
				'sections' => array( $home_copy['sections'][3] ),
				'cta' => $home_copy['cta'],
				'risk' => '',
			);
			$definitions['about'][ $language ] = array(
				'title' => $labels[1],
				'eyebrow' => $home_copy['eyebrow'],
				'headline' => $home_copy['headline'],
				'intro' => $home_copy['intro'],
				'sections' => array( $home_copy['sections'][0], $home_copy['sections'][1], $home_copy['sections'][2] ),
				'cta' => $home_copy['cta'],
				'risk' => $home_copy['risk'],
			);
			$definitions['faq'][ $language ] = array(
				'title' => $labels[2],
				'eyebrow' => $home_copy['eyebrow'],
				'headline' => $home_copy['headline'],
				'intro' => $home_copy['intro'],
				'sections' => $home_copy['sections'],
				'cta' => $home_copy['cta'],
				'risk' => $home_copy['risk'],
			);
			$definitions['risk-disclosure'][ $language ] = array(
				'title' => $labels[3],
				'eyebrow' => $labels[6],
				'headline' => $home_copy['risk'],
				'intro' => $home_copy['risk'],
				'sections' => array(
					array( 'title' => $labels[5], 'text' => $home_copy['risk'] ),
					$home_copy['sections'][2],
					$home_copy['sections'][3],
				),
				'cta' => $home_copy['cta'],
				'risk' => $home_copy['risk'],
			);
		}
		return $definitions;
	
	}

	/** Escape a string into a regular Gutenberg heading block. */
	private static function heading( $text, $level = 2, $class = '' ) {
		$level = min( 6, max( 1, absint( $level ) ) );
		$class_attr = $class ? ' class="' . esc_attr( $class ) . '"' : '';
		return '<!-- wp:heading {"level":' . $level . ( $class ? ',"className":"' . esc_attr( $class ) . '"' : '' ) . '} --><h' . $level . ' class="wp-block-heading' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">' . esc_html( $text ) . '</h' . $level . '><!-- /wp:heading -->';
	}

	/** Escape a string into a regular Gutenberg paragraph block. */
	private static function paragraph( $text, $class = '' ) {
		if ( in_array( $text, array( '[cforex_support_email]', '[cforex_product_catalog]' ), true ) ) {
			return '<!-- wp:shortcode -->' . $text . '<!-- /wp:shortcode -->';
		}
		$class_attr = $class ? ' class="' . esc_attr( $class ) . '"' : '';
		return '<!-- wp:paragraph' . ( $class ? ' {"className":"' . esc_attr( $class ) . '"}' : '' ) . ' --><p' . $class_attr . '>' . esc_html( $text ) . '</p><!-- /wp:paragraph -->';
	}

	/** Build a complete homepage from native, individually editable Gutenberg blocks. */
	private static function home_content( $copy, $language ) {
		$ui = array(
			'fa' => array(
				'features_eye' => 'CFOREX ATLAS · ابزارهای MT5', 'features_title' => 'ابزارهایی برای تصمیم‌گیری هوشمندتر',
				'feature_1' => 'خوانش ساختار بازار', 'feature_1_text' => 'برای بررسی روند، سوینگ‌ها و شرایط بازگشت قیمت در نمودار.',
				'feature_2' => 'مدیریت پوزیشن', 'feature_2_text' => 'اکسپرتی برای مدیریت پوزیشن‌های باز؛ نه اجرای خودکار معاملات.',
				'feature_3' => 'تحلیل همراه با دانش', 'feature_3_text' => 'ابزارها زمانی ارزشمندند که کنار دانش عرضه و تقاضا و مدیریت ریسک به کار گرفته شوند.',
				'faq_eye' => 'پرسش‌های متداول', 'faq_title' => 'پیش از خرید بدانید',
				'q1' => 'در بسته CFOREX چه چیزهایی وجود دارد؟', 'a1' => 'سه اندیکاتور Market Signals، Smart Zones و Candle Timer، به‌همراه اکسپرت Position Manager M1 برای MetaTrader 5 ارائه می‌شوند.',
				'q2' => 'برای استفاده به چه پلتفرمی نیاز دارم؟', 'a2' => 'ابزارها برای MetaTrader 5 طراحی شده‌اند. نسخه ترمینال و الزامات فنی را در مستندات محصول بررسی کنید.',
				'q3' => 'پس از خرید چگونه فایل‌ها را دریافت می‌کنم؟', 'a3' => 'پس از تأیید پرداخت، لینک دانلود در حساب کاربری و رسید سفارش در دسترس قرار می‌گیرد.',
				'q4' => 'آیا ابزارها نرخ موفقیت مشخصی را تضمین می‌کنند؟', 'a4' => 'خیر. هیچ درصد برد یا سودی تضمین نمی‌شود؛ نتیجه به شرایط بازار، دانش معامله‌گر، اجرای روش و مدیریت ریسک وابسته است.',
			'cta_title' => 'با CFOREX Atlas آشنا شوید', 'cta_text' => 'اندیکاتورهای تخصصی و اکسپرت مدیریت پوزیشن برای MetaTrader 5.',
			'cta_button' => 'مشاهده بسته کامل', 'button_features' => 'آشنایی با ویژگی‌ها', 'hero_note' => 'MetaTrader 5 · اندیکاتورهای تخصصی · اکسپرت مدیریت پوزیشن', 'hero_tag_1' => 'اندیکاتورهای تخصصی', 'hero_tag_2' => 'مدیریت پوزیشن', 'hero_tag_3' => 'MetaTrader 5',
			'visual_kicker' => 'CFOREX ATLAS WORKSPACE', 'visual_title' => 'تحلیل و مدیریت، کنار هم', 'metric_title_1' => 'اندیکاتورها', 'metric_title_2' => 'اکسپرت مدیریت پوزیشن', 'metric_1' => 'تحلیل تکنیکال', 'metric_2' => 'مدیریت پوزیشن', 'value_1' => 'متاتریدر ۵', 'value_2' => 'اندیکاتورها', 'value_3' => 'اکسپرت مدیریت پوزیشن', 'visual_foot' => 'مجموعه هماهنگ ابزارها برای MetaTrader 5',
		),
			'en' => array(
				'features_eye' => 'CFOREX ATLAS · MT5 TOOLKIT', 'features_title' => 'Tools for smarter market decisions',
				'feature_1' => 'Market structure', 'feature_1_text' => 'Tools to review trend context, swing points and potential reversal conditions.',
				'feature_2' => 'Position management', 'feature_2_text' => 'An EA for managing open positions — not automated trade execution.',
				'feature_3' => 'Knowledge-led decisions', 'feature_3_text' => 'Tools are most useful alongside supply-and-demand knowledge and risk management.',
				'faq_eye' => 'FREQUENTLY ASKED QUESTIONS', 'faq_title' => 'Good to know before you buy',
				'q1' => 'What is included in the CFOREX bundle?', 'a1' => 'The bundle includes Market Signals, Smart Zones and Candle Timer, plus the Position Manager M1 EA for MetaTrader 5.',
				'q2' => 'Which platform do I need?', 'a2' => 'The tools are designed for MetaTrader 5. Check the terminal version and technical requirements in the product documentation.',
				'q3' => 'How do I receive the files after purchase?', 'a3' => 'After payment is verified, your download link is available in your customer account and order receipt.',
			'q4' => 'Do these tools guarantee a particular win rate?', 'a4' => 'No. We do not guarantee a fixed win rate or profit. Outcomes depend on market conditions, the trader’s knowledge, execution and risk management.',
			'cta_title' => 'Meet CFOREX Atlas', 'cta_text' => 'Specialist indicators and a position management EA for MetaTrader 5.',
			'cta_button' => 'Explore the complete bundle', 'button_features' => 'Explore the features', 'hero_note' => 'MetaTrader 5 · Indicator suite · Position Manager EA', 'hero_tag_1' => 'INDICATOR SUITE', 'hero_tag_2' => 'POSITION MANAGEMENT', 'hero_tag_3' => 'METATRADER 5',
			'visual_kicker' => 'CFOREX ATLAS WORKSPACE', 'visual_title' => 'Analysis and control in one workspace', 'metric_title_1' => 'Indicators', 'metric_title_2' => 'POSITION MANAGER EA', 'metric_1' => 'TECHNICAL ANALYSIS', 'metric_2' => 'POSITION MANAGEMENT', 'value_1' => 'MetaTrader 5', 'value_2' => 'Indicators', 'value_3' => 'Position Manager EA', 'visual_foot' => 'A coordinated collection of tools for MetaTrader 5',
		),
			'de' => array(
				'features_eye' => 'CFOREX ATLAS · MT5-TOOLKIT', 'features_title' => 'Werkzeuge für intelligentere Marktentscheidungen',
				'feature_1' => 'Marktstruktur', 'feature_1_text' => 'Werkzeuge zur Einschätzung von Trendkontext, Swing-Punkten und möglichen Umkehrsituationen.',
				'feature_2' => 'Positionsmanagement', 'feature_2_text' => 'Ein EA zur Verwaltung offener Positionen — kein automatisches Handelssystem.',
				'feature_3' => 'Wissenbasierte Entscheidungen', 'feature_3_text' => 'Werkzeuge entfalten ihren Nutzen im Zusammenspiel mit Wissen über Angebot und Nachfrage sowie Risikomanagement.',
				'faq_eye' => 'HÄUFIGE FRAGEN', 'faq_title' => 'Wichtige Informationen vor dem Kauf',
				'q1' => 'Was ist im CFOREX-Bundle enthalten?', 'a1' => 'Das Paket enthält Market Signals, Smart Zones und Candle Timer sowie den Position Manager M1 für MetaTrader 5.',
				'q2' => 'Welche Plattform benötige ich?', 'a2' => 'Die Tools sind für MetaTrader 5 konzipiert. Prüfen Sie Terminal-Version und technische Anforderungen in der Produktdokumentation.',
				'q3' => 'Wie erhalte ich die Dateien nach dem Kauf?', 'a3' => 'Nach erfolgreicher Zahlungsprüfung steht Ihr Download-Link im Kundenkonto und in der Bestellbestätigung bereit.',
			'q4' => 'Garantieren diese Werkzeuge eine bestimmte Trefferquote?', 'a4' => 'Nein. Wir garantieren weder eine feste Trefferquote noch Gewinne. Ergebnisse hängen von Marktbedingungen, Wissen, Ausführung und Risikomanagement ab.',
			'cta_title' => 'Lernen Sie CFOREX Atlas kennen', 'cta_text' => 'Spezialisierte Indikatoren und ein Positionsmanagement-EA für MetaTrader 5.',
			'cta_button' => 'Komplettes Bundle entdecken', 'button_features' => 'Funktionen entdecken', 'hero_note' => 'MetaTrader 5 · Indikatorenpaket · Positionsmanagement-EA', 'hero_tag_1' => 'INDIKATORENPAKET', 'hero_tag_2' => 'POSITIONSMANAGEMENT', 'hero_tag_3' => 'METATRADER 5',
			'visual_kicker' => 'CFOREX ATLAS WORKSPACE', 'visual_title' => 'Analyse und Kontrolle in einem Workspace', 'metric_title_1' => 'Indikatoren', 'metric_title_2' => 'Positionsmanagement-EA', 'metric_1' => 'TECHNISCHE ANALYSE', 'metric_2' => 'POSITIONSMANAGEMENT', 'value_1' => 'MetaTrader 5', 'value_2' => 'Indikatoren', 'value_3' => 'Positionsmanagement-EA', 'visual_foot' => 'Ein abgestimmtes Toolkit für MetaTrader 5',
		),
		);
		$sections = isset( $copy['sections'] ) ? $copy['sections'] : array();
		$blocks = array();
		$u = isset( $ui[ $language ] ) ? $ui[ $language ] : array();

		if ( ! isset( $ui[ $language ] ) ) {
			$localized_ui = json_decode( '{"es":["PREGUNTAS FRECUENTES","Respuestas antes de comprar","¿Qué incluye el paquete CFOREX?","¿Qué plataforma necesito?","¿Cómo recibo los archivos después de comprar?","¿Se garantizan los beneficios o resultados?","Ver características","Análisis y gestión en un solo espacio","Los instrumentos están diseñados para MetaTrader 5. Consulte la documentación del producto para conocer la versión compatible y los requisitos técnicos."],"fr":["QUESTIONS FRÉQUENTES","À savoir avant l’achat","Que comprend le pack CFOREX ?","De quelle plateforme ai-je besoin ?","Comment recevoir les fichiers après l’achat ?","Les bénéfices ou les résultats sont-ils garantis ?","Voir les fonctionnalités","Analyse et gestion dans un même espace","Les outils sont conçus pour MetaTrader 5. Consultez la documentation du produit pour connaître la version compatible et les exigences techniques."],"pt":["PERGUNTAS FREQUENTES","Saiba antes de comprar","O que está incluído no pacote CFOREX?","De qual plataforma preciso?","Como recebo os arquivos após a compra?","Os lucros ou resultados são garantidos?","Ver recursos","Análise e gestão em um só espaço","As ferramentas foram desenvolvidas para MetaTrader 5. Consulte a documentação do produto para verificar a versão compatível e os requisitos técnicos."],"ar":["الأسئلة الشائعة","معلومات مهمة قبل الشراء","ماذا تتضمن حزمة CFOREX؟","ما المنصة التي أحتاج إليها؟","كيف أحصل على الملفات بعد الشراء؟","هل الأرباح أو النتائج مضمونة؟","عرض الميزات","التحليل والإدارة في مساحة واحدة","تم تصميم الأدوات للعمل على MetaTrader 5. راجع وثائق المنتج لمعرفة الإصدار المتوافق والمتطلبات الفنية."],"ru":["ЧАСТЫЕ ВОПРОСЫ","Что важно знать перед покупкой","Что входит в пакет CFOREX?","Какая платформа мне нужна?","Как получить файлы после покупки?","Гарантируются ли прибыль или результаты?","Посмотреть возможности","Анализ и управление в одном пространстве","Инструменты разработаны для MetaTrader 5. Совместимую версию и технические требования смотрите в документации продукта."],"zh":["常见问题","购买前请了解","CFOREX 套装包含哪些内容？","需要使用哪个平台？","购买后如何获取文件？","是否保证盈利或交易结果？","查看功能","在同一空间中分析与管理","这些工具专为 MetaTrader 5 设计。请参阅产品文档，确认兼容版本和技术要求。"],"ja":["よくある質問","購入前にご確認ください","CFOREX パッケージには何が含まれますか？","必要なプラットフォームは何ですか？","購入後、ファイルはどのように受け取れますか？","利益や取引結果は保証されますか？","機能を見る","分析と管理をひとつの場所で","各ツールは MetaTrader 5 向けに設計されています。対応バージョンと技術要件は製品ドキュメントをご確認ください。"],"tr":["SIK SORULAN SORULAR","Satın almadan önce bilin","CFOREX paketi neleri içerir?","Hangi platforma ihtiyacım var?","Satın aldıktan sonra dosyaları nasıl alırım?","Kâr veya işlem sonucu garanti edilir mi?","Özellikleri inceleyin","Analiz ve yönetim tek çalışma alanında","Araçlar MetaTrader 5 için tasarlanmıştır. Uyumlu sürüm ve teknik gereksinimler için ürün belgelerini inceleyin."],"it":["DOMANDE FREQUENTI","Da sapere prima dell’acquisto","Che cosa include il pacchetto CFOREX?","Quale piattaforma serve?","Come ricevo i file dopo l’acquisto?","Profitti o risultati sono garantiti?","Scopri le funzionalità","Analisi e gestione in un unico spazio","Gli strumenti sono progettati per MetaTrader 5. Consulta la documentazione del prodotto per la versione compatibile e i requisiti tecnici."],"hi":["अक्सर पूछे जाने वाले प्रश्न","खरीदने से पहले जानें","CFOREX पैकेज में क्या शामिल है?","मुझे किस प्लेटफ़ॉर्म की आवश्यकता है?","खरीद के बाद फ़ाइलें कैसे प्राप्त होंगी?","क्या लाभ या परिणाम की गारंटी है?","विशेषताएँ देखें","एक ही कार्यक्षेत्र में विश्लेषण और प्रबंधन","ये टूल MetaTrader 5 के लिए बनाए गए हैं। संगत संस्करण और तकनीकी आवश्यकताओं के लिए उत्पाद दस्तावेज़ देखें।"],"id":["PERTANYAAN UMUM","Ketahui sebelum membeli","Apa saja isi paket CFOREX?","Platform apa yang saya perlukan?","Bagaimana cara menerima file setelah pembelian?","Apakah keuntungan atau hasil dijamin?","Lihat fitur","Analisis dan pengelolaan dalam satu ruang kerja","Perangkat ini dirancang untuk MetaTrader 5. Periksa dokumentasi produk untuk versi yang kompatibel dan persyaratan teknis."],"nl":["VEELGESTELDE VRAGEN","Goed om te weten vóór aankoop","Wat zit er in het CFOREX-pakket?","Welk platform heb ik nodig?","Hoe ontvang ik de bestanden na aankoop?","Worden winst of resultaten gegarandeerd?","Bekijk functies","Analyse en beheer in één werkruimte","De tools zijn ontworpen voor MetaTrader 5. Raadpleeg de productdocumentatie voor de compatibele versie en technische vereisten."],"pl":["CZĘSTE PYTANIA","Warto wiedzieć przed zakupem","Co zawiera pakiet CFOREX?","Jakiej platformy potrzebuję?","Jak otrzymam pliki po zakupie?","Czy zysk lub wyniki są gwarantowane?","Poznaj funkcje","Analiza i zarządzanie w jednym miejscu","Narzędzia są przeznaczone do MetaTrader 5. W dokumentacji produktu sprawdź zgodną wersję i wymagania techniczne."],"ko":["자주 묻는 질문","구매 전에 확인하세요","CFOREX 패키지에는 무엇이 포함되어 있나요?","어떤 플랫폼이 필요한가요?","구매 후 파일은 어떻게 받나요?","수익이나 거래 결과가 보장되나요?","기능 살펴보기","하나의 작업 공간에서 분석과 관리","이 도구는 MetaTrader 5용으로 설계되었습니다. 호환 버전과 기술 요구 사항은 제품 문서를 확인하세요."],"vi":["CÂU HỎI THƯỜNG GẶP","Thông tin cần biết trước khi mua","Gói CFOREX bao gồm những gì?","Tôi cần nền tảng nào?","Làm thế nào để nhận tệp sau khi mua?","Lợi nhuận hoặc kết quả có được bảo đảm không?","Xem tính năng","Phân tích và quản lý trong cùng một không gian","Các công cụ được thiết kế cho MetaTrader 5. Vui lòng xem tài liệu sản phẩm để biết phiên bản tương thích và yêu cầu kỹ thuật."],"th":["คำถามที่พบบ่อย","สิ่งที่ควรรู้ก่อนซื้อ","แพ็กเกจ CFOREX มีอะไรบ้าง?","ต้องใช้แพลตฟอร์มใด?","จะรับไฟล์หลังซื้อได้อย่างไร?","มีการรับประกันกำไรหรือผลลัพธ์หรือไม่?","ดูคุณสมบัติ","วิเคราะห์และจัดการได้ในพื้นที่เดียว","เครื่องมือเหล่านี้ออกแบบมาสำหรับ MetaTrader 5 โปรดตรวจสอบเวอร์ชันที่รองรับและข้อกำหนดทางเทคนิคในเอกสารผลิตภัณฑ์"],"ms":["SOALAN LAZIM","Perkara penting sebelum membeli","Apakah yang terkandung dalam pakej CFOREX?","Platform apakah yang diperlukan?","Bagaimanakah saya menerima fail selepas pembelian?","Adakah keuntungan atau hasil dijamin?","Lihat ciri-ciri","Analisis dan pengurusan dalam satu ruang kerja","Alat ini direka untuk MetaTrader 5. Rujuk dokumentasi produk untuk versi yang serasi dan keperluan teknikal."],"uk":["ПОШИРЕНІ ЗАПИТАННЯ","Що варто знати перед покупкою","Що входить до пакета CFOREX?","Яка платформа потрібна?","Як отримати файли після покупки?","Чи гарантуються прибуток або результати?","Переглянути функції","Аналіз і керування в одному робочому просторі","Інструменти розроблені для MetaTrader 5. Сумісну версію та технічні вимоги перевіряйте в документації продукту."]}', true );
			$labels = isset( $localized_ui[ $language ] ) ? $localized_ui[ $language ] : $localized_ui['es'];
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
		foreach ( $value_labels as $index => $value_label ) {
			$blocks[] = '<!-- wp:column --><div class="wp-block-column"><!-- wp:paragraph {"className":"cf-value-number"} --><p class="cf-value-number">' . esc_html( sprintf( '%02d', $index + 1 ) ) . '</p><!-- /wp:paragraph -->' . self::heading( $value_label, 4 ) . '</div><!-- /wp:column -->';
		}
		$blocks[] = '</div><!-- /wp:columns --></div><!-- /wp:group -->';

		$blocks[] = '<!-- wp:group {"align":"wide","className":"cf-section cf-product-overview","layout":{"type":"constrained"}} --><div id="bundle" class="wp-block-group alignwide cf-section cf-product-overview"><!-- wp:group {"className":"cf-section-heading","layout":{"type":"constrained"}} --><div class="wp-block-group cf-section-heading">' . self::paragraph( 'fa' === $language ? 'CFOREX Atlas برای MetaTrader 5' : ( 'de' === $language ? 'CFOREX ATLAS · MT5-TOOLKIT' : ( 'en' === $language ? 'CFOREX ATLAS · MT5 TOOLKIT' : $copy['eyebrow'] ) ), 'cf-eyebrow' ) . self::heading( 'fa' === $language ? 'تحلیل و مدیریت پوزیشن برای MetaTrader 5' : ( 'de' === $language ? 'CFOREX Atlas für MetaTrader 5' : ( 'en' === $language ? 'CFOREX Atlas for MetaTrader 5' : $copy['sections'][0]['title'] ) ), 2 ) . self::paragraph( $sections[0]['text'], 'cf-lead' ) . '</div><!-- /wp:group --><!-- wp:columns {"className":"cf-card-grid"} --><div class="wp-block-columns cf-card-grid">';
		for ( $index = 1; $index <= 3; $index++ ) {
			if ( empty( $sections[ $index ] ) ) {
				continue;
			}
			$blocks[] = '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"cf-card","layout":{"type":"constrained"}} --><div class="wp-block-group cf-card"><!-- wp:paragraph {"className":"cf-card-index"} --><p class="cf-card-index">' . esc_html( sprintf( '%02d', $index ) ) . '</p><!-- /wp:paragraph -->' . self::heading( $sections[ $index ]['title'], 3 ) . self::paragraph( $sections[ $index ]['text'] ) . '</div><!-- /wp:group --></div><!-- /wp:column -->';
		}
		$blocks[] = '</div><!-- /wp:columns --></div><!-- /wp:group -->';

		$blocks[] = '<!-- wp:group {"align":"full","className":"cf-section cf-feature-section","layout":{"type":"constrained"}} --><div id="features" class="wp-block-group alignfull cf-section cf-feature-section"><!-- wp:group {"align":"wide","className":"cf-section-heading","layout":{"type":"constrained"}} --><div class="wp-block-group alignwide cf-section-heading">' . self::paragraph( $u['features_eye'], 'cf-eyebrow' ) . self::heading( $u['features_title'], 2 ) . '</div><!-- /wp:group --><!-- wp:columns {"align":"wide","className":"cf-feature-grid"} --><div class="wp-block-columns alignwide cf-feature-grid">';
		for ( $index = 1; $index <= 3; $index++ ) {
			$blocks[] = '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"cf-feature-item","layout":{"type":"constrained"}} --><div class="wp-block-group cf-feature-item">' . self::paragraph( sprintf( '%02d', $index ), 'cf-feature-symbol' ) . self::heading( $u[ 'feature_' . $index ], 3 ) . self::paragraph( $u[ 'feature_' . $index . '_text' ] ) . '</div><!-- /wp:group --></div><!-- /wp:column -->';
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
		if ( ! isset( $copy[ $language ] ) && ! empty( $home_copy['sections'] ) ) {
			$cards = array();
			foreach ( $home_copy['sections'] as $section ) {
				$cards[] = array( 'title' => $section['title'], 'text' => $section['text'] );
			}
			$copy[ $language ] = array(
				'eyebrow' => $home_copy['eyebrow'],
				'title' => $home_copy['sections'][0]['title'],
				'lead' => $home_copy['intro'],
				'cards' => $cards,
				'footnote' => $home_copy['risk'],
			);
		}
		$u = isset( $copy[ $language ] ) ? $copy[ $language ] : $copy['en'];
		$markup  = '<!-- wp:group {"anchor":"smart-method","align":"wide","className":"cf-section cf-method-section","layout":{"type":"constrained"}} --><div id="smart-method" class="wp-block-group alignwide cf-section cf-method-section">';
		$markup .= '<!-- wp:group {"className":"cf-section-heading","layout":{"type":"constrained"}} --><div class="wp-block-group cf-section-heading">';
		$markup .= self::paragraph( $u['eyebrow'], 'cf-eyebrow' ) . self::heading( $u['title'], 2 ) . self::paragraph( $u['lead'], 'cf-lead' );
		$markup .= '</div><!-- /wp:group --><!-- wp:columns {"className":"cf-method-grid"} --><div class="wp-block-columns cf-method-grid">';
		foreach ( $u['cards'] as $index => $card ) {
			$markup .= '<!-- wp:column --><div class="wp-block-column"><!-- wp:group {"className":"cf-method-card","layout":{"type":"constrained"}} --><div class="wp-block-group cf-method-card">';
			$markup .= self::paragraph( sprintf( '%02d', $index + 1 ), 'cf-method-number' );
			$markup .= self::heading( $card['title'], 3 ) . self::paragraph( $card['text'] );
			$markup .= '</div><!-- /wp:group --></div><!-- /wp:column -->';
		}
		$markup .= '</div><!-- /wp:columns -->' . self::paragraph( $u['footnote'], 'cf-method-footnote' ) . '</div><!-- /wp:group -->';
		return $markup;
	}

	/** One-time, page-safe copy and education-section migration for managed sales pages. */
	public static function migrate_smart_trading_content() {
		$version = '2.4.5';
		if ( get_option( 'cforex_core_smart_trading_content_version' ) === $version ) return;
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
				if ( 'home' === $key && false === strpos( $content, 'cf-method-section' ) ) {
					$blocks = parse_blocks( $content );
					$method = parse_blocks( self::smart_method_section( $language ) );
					$faq = null;
					$cta = null;
					foreach ( $blocks as $index => $block ) {
						$class = isset( $block['attrs']['className'] ) ? $block['attrs']['className'] : '';
						if ( false !== strpos( $class, 'cf-faq-section' ) ) { $faq = $index; break; }
						if ( null === $cta && false !== strpos( $class, 'cf-cta-panel' ) ) $cta = $index;
					}
					$insert = null !== $faq ? $faq : ( null !== $cta ? $cta : count( $blocks ) );
					array_splice( $blocks, $insert, 0, $method );
					$content = serialize_blocks( $blocks );
				}
				if ( $content !== $post->post_content ) {
					$result = wp_update_post( array( 'ID' => $post->ID, 'post_content' => $content ), true );
					if ( is_wp_error( $result ) ) $needs_retry = true;
				}
			}
		}
		if ( ! $needs_retry ) update_option( 'cforex_core_smart_trading_content_version', $version, false );
	}

	/** Build page bodies exclusively from editable core blocks. */
	private static function build_content( $key, $copy, $language, $map ) {
		if ( 'home' === $key ) {
			return self::home_content( $copy, $language );
		}
		$blocks = array();
		if ( 'home' === $key ) {
			$blocks[] = '<!-- wp:group {"align":"full","className":"cf-hero","layout":{"type":"constrained"}} --><div class="wp-block-group alignfull cf-hero">';
			$blocks[] = self::paragraph( $copy['eyebrow'], 'cf-eyebrow' );
			$blocks[] = self::heading( $copy['headline'], 1, 'cf-display-title' );
			$blocks[] = self::paragraph( $copy['intro'], 'cf-lead' );
			$blocks[] = '<!-- wp:buttons {"className":"cf-hero-actions"} --><div class="wp-block-buttons cf-hero-actions"><!-- wp:button {"className":"cf-button-primary"} --><div class="wp-block-button cf-button-primary"><a class="wp-block-button__link wp-element-button" href="#bundle">' . esc_html( $copy['cta'] ) . '</a></div><!-- /wp:button --><!-- wp:button {"className":"is-style-outline cf-button-outline"} --><div class="wp-block-button is-style-outline cf-button-outline"><a class="wp-block-button__link wp-element-button" href="#features"> ' . ( 'fa' === self::language_from_copy( $copy ) ? 'ویژگی‌ها' : ( 'de' === $language ? 'Funktionen' : 'Features' ) ) . ' </a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:group -->';
			$blocks[] = '<!-- wp:group {"align":"wide","className":"cf-value-strip","layout":{"type":"constrained"}} --><div class="wp-block-group alignwide cf-value-strip"><!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">' . self::heading( '01', 4 ) . self::paragraph( 'MetaTrader 5' ) . '</div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column">' . self::heading( '02', 4 ) . self::paragraph( 'Indicators' ) . '</div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column">' . self::heading( '03', 4 ) . self::paragraph( 'Expert Advisor' ) . '</div><!-- /wp:column --></div><!-- /wp:columns --></div><!-- /wp:group -->';
		}
		$blocks[] = '<!-- wp:group {"align":"wide","className":"cf-page-sections","layout":{"type":"constrained"}} --><div class="wp-block-group alignwide cf-page-sections">';
		foreach ( $copy['sections'] as $index => $section ) {
			$section_id = '';
			if ( 'home' === $key && 0 === $index ) {
				$section_id = ' id="bundle"';
			} elseif ( 'home' === $key && 1 === $index ) {
				$section_id = ' id="features"';
			}
			$blocks[] = '<!-- wp:group {"className":"cf-content-section","layout":{"type":"constrained"}} --><div class="wp-block-group cf-content-section"' . $section_id . '>' . self::heading( $section['title'], 2 ) . self::paragraph( $section['text'] ) . '</div><!-- /wp:group -->';
		}
		$blocks[] = '</div><!-- /wp:group -->';
		if ( 'shop' === $key ) {
			$blocks[] = '<!-- wp:group {"className":"cf-product-buy-panel","layout":{"type":"constrained"}} --><div class="wp-block-group cf-product-buy-panel">' . self::heading( $copy['cta'], 3 ) . self::paragraph( '[cforex_product_catalog]' ) . '</div><!-- /wp:group -->';
		} elseif ( 'product' === $key ) {
			$blocks[] = '<!-- wp:group {"className":"cf-product-buy-panel","layout":{"type":"constrained"}} --><div class="wp-block-group cf-product-buy-panel">' . self::heading( $copy['cta'], 3 ) . '<!-- wp:shortcode -->[cforex_purchase_panel]<!-- /wp:shortcode --></div><!-- /wp:group -->';
		} elseif ( 'contact' !== $key && ! in_array( $key, array( 'privacy-policy', 'terms', 'refund-policy', 'risk-disclosure', 'imprint' ), true ) ) {
			$target_key = in_array( $key, array( 'shop', 'product' ), true ) ? ( 'shop' === $key ? 'product' : 'shop' ) : 'product';
			$target_id = ! empty( $map[ $language ][ $target_key ] ) ? absint( $map[ $language ][ $target_key ] ) : 0;
			$target_url = $target_id ? get_permalink( $target_id ) : home_url( '/' );
			$blocks[] = '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $target_url ) . '">' . esc_html( $copy['cta'] ) . '</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
		}
		if ( ! empty( $copy['risk'] ) ) {
			$blocks[] = '<!-- wp:group {"className":"cf-legal-callout","layout":{"type":"constrained"}} --><div class="wp-block-group cf-legal-callout">' . self::paragraph( $copy['risk'] ) . '</div><!-- /wp:group -->';
		}
		return implode( "\n", $blocks );
	}

	/** Detect whether a localized translation is Persian without coupling to the current request. */
	private static function language_from_copy( $copy ) {
		return ( isset( $copy['eyebrow'] ) && false !== strpos( $copy['eyebrow'], 'CFOREX ·' ) && preg_match( '/[\x{0600}-\x{06FF}]/u', $copy['headline'] ) ) ? 'fa' : 'en';
	}

	/**
	 * Update only known legacy product wording on CFOREX-managed pages.
	 * User-authored text and unrelated page content remain untouched.
	 */
	public static function migrate_position_manager_copy() {
		$version = '2.1.1';
		if ( get_option( 'cforex_core_position_copy_version' ) === $version ) {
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

		update_option( 'cforex_core_position_copy_version', $version, false );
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
		if ( get_option( 'cforex_core_marketing_layout_version' ) === $version ) {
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
		update_option( 'cforex_core_marketing_layout_version', $version, false );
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
		if ( get_option( 'cforex_core_hero_chart_version' ) === $version ) {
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
			update_option( 'cforex_core_hero_chart_version', $version, false );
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
		if ( get_option( 'cforex_core_atlas_branding_version' ) === $version ) {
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
			'فروشگاه CFOREX' => 'فروشگاه CFOREX Atlas',
			'CFOREX Store' => 'CFOREX Atlas Store',
			'CFOREX-Shop' => 'CFOREX Atlas Shop',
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
		$shop_titles = array( 'فروشگاه CFOREX', 'CFOREX Store', 'CFOREX-Shop' );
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
					$args['post_title'] = 'fa' === $language ? 'فروشگاه CFOREX Atlas' : ( 'de' === $language ? 'CFOREX Atlas Shop' : 'CFOREX Atlas Store' );
					$changed = true;
				}
				if ( $changed ) wp_update_post( $args );
			}
		}
		self::migrate_atlas_download_name();
		update_option( 'cforex_core_atlas_branding_version', $version, false );
	}


	/** Rename the configured EDD download when it exists, even if EDD is configured after page setup. */
	private static function migrate_atlas_download_name() {
		$version = '2.3.0';
		if ( get_option( 'cforex_core_atlas_download_name_version' ) === $version || ! function_exists( 'cforex_core_get_settings' ) ) {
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
		update_option( 'cforex_core_atlas_download_name_version', $version, false );
	}


	/**
	 * Register the complete 21-language CFOREX storefront set for an administrator.
	 * Polylang remains the source of truth for language records.
	 */
	private static function ensure_primary_languages_registered() {
		if ( ! current_user_can( 'manage_options' ) || ! function_exists( 'pll_languages_list' ) || ! function_exists( 'rest_do_request' ) || ! class_exists( 'WP_REST_Request' ) ) {
			return;
		}

		$definitions = array(
			array( 'name' => 'فارسی', 'slug' => 'fa', 'locale' => 'fa_IR', 'is_rtl' => true, 'flag_code' => 'ir', 'term_group' => 0, 'no_default_cat' => true ),
			array( 'name' => 'English', 'slug' => 'en', 'locale' => 'en_US', 'is_rtl' => false, 'flag_code' => 'us', 'term_group' => 1, 'no_default_cat' => true ),
			array( 'name' => 'Deutsch', 'slug' => 'de', 'locale' => 'de_DE', 'is_rtl' => false, 'flag_code' => 'de', 'term_group' => 2, 'no_default_cat' => true ),
			array( 'name' => 'Español', 'slug' => 'es', 'locale' => 'es_ES', 'is_rtl' => false, 'flag_code' => 'es', 'term_group' => 3, 'no_default_cat' => true ),
			array( 'name' => 'Français', 'slug' => 'fr', 'locale' => 'fr_FR', 'is_rtl' => false, 'flag_code' => 'fr', 'term_group' => 4, 'no_default_cat' => true ),
			array( 'name' => 'Português (Brasil)', 'slug' => 'pt', 'locale' => 'pt_BR', 'is_rtl' => false, 'flag_code' => 'br', 'term_group' => 5, 'no_default_cat' => true ),
			array( 'name' => 'العربية', 'slug' => 'ar', 'locale' => 'ar', 'is_rtl' => true, 'flag_code' => 'sa', 'term_group' => 6, 'no_default_cat' => true ),
			array( 'name' => 'Русский', 'slug' => 'ru', 'locale' => 'ru_RU', 'is_rtl' => false, 'flag_code' => 'ru', 'term_group' => 7, 'no_default_cat' => true ),
			array( 'name' => '简体中文', 'slug' => 'zh', 'locale' => 'zh_CN', 'is_rtl' => false, 'flag_code' => 'cn', 'term_group' => 8, 'no_default_cat' => true ),
			array( 'name' => '日本語', 'slug' => 'ja', 'locale' => 'ja', 'is_rtl' => false, 'flag_code' => 'jp', 'term_group' => 9, 'no_default_cat' => true ),
			array( 'name' => 'Türkçe', 'slug' => 'tr', 'locale' => 'tr_TR', 'is_rtl' => false, 'flag_code' => 'tr', 'term_group' => 10, 'no_default_cat' => true ),
			array( 'name' => 'Italiano', 'slug' => 'it', 'locale' => 'it_IT', 'is_rtl' => false, 'flag_code' => 'it', 'term_group' => 11, 'no_default_cat' => true ),
			array( 'name' => 'हिन्दी', 'slug' => 'hi', 'locale' => 'hi_IN', 'is_rtl' => false, 'flag_code' => 'in', 'term_group' => 12, 'no_default_cat' => true ),
			array( 'name' => 'Bahasa Indonesia', 'slug' => 'id', 'locale' => 'id_ID', 'is_rtl' => false, 'flag_code' => 'id', 'term_group' => 13, 'no_default_cat' => true ),
			array( 'name' => 'Nederlands', 'slug' => 'nl', 'locale' => 'nl_NL', 'is_rtl' => false, 'flag_code' => 'nl', 'term_group' => 14, 'no_default_cat' => true ),
			array( 'name' => 'Polski', 'slug' => 'pl', 'locale' => 'pl_PL', 'is_rtl' => false, 'flag_code' => 'pl', 'term_group' => 15, 'no_default_cat' => true ),
			array( 'name' => '한국어', 'slug' => 'ko', 'locale' => 'ko_KR', 'is_rtl' => false, 'flag_code' => 'kr', 'term_group' => 16, 'no_default_cat' => true ),
			array( 'name' => 'Tiếng Việt', 'slug' => 'vi', 'locale' => 'vi', 'is_rtl' => false, 'flag_code' => 'vn', 'term_group' => 17, 'no_default_cat' => true ),
			array( 'name' => 'ไทย', 'slug' => 'th', 'locale' => 'th', 'is_rtl' => false, 'flag_code' => 'th', 'term_group' => 18, 'no_default_cat' => true ),
			array( 'name' => 'Bahasa Melayu', 'slug' => 'ms', 'locale' => 'ms_MY', 'is_rtl' => false, 'flag_code' => 'my', 'term_group' => 19, 'no_default_cat' => true ),
			array( 'name' => 'Українська', 'slug' => 'uk', 'locale' => 'uk', 'is_rtl' => false, 'flag_code' => 'ua', 'term_group' => 20, 'no_default_cat' => true ),
		);

		$existing = pll_languages_list( array( 'fields' => 'slug' ) );
		$existing = is_array( $existing ) ? array_map( 'sanitize_key', $existing ) : array();
		$missing = array();
		foreach ( $definitions as $language ) {
			if ( ! in_array( $language['slug'], $existing, true ) ) {
				$missing[] = $language;
			}
		}
		if ( empty( $missing ) ) {
			return;
		}

		$server = rest_get_server();
		$routes = $server ? $server->get_routes() : array();
		if ( empty( $routes['/pll/v1/languages'] ) ) {
			return;
		}

		foreach ( $missing as $language ) {
			$request = new WP_REST_Request( 'POST', '/pll/v1/languages' );
			$request->set_body_params( $language );
			$response = rest_do_request( $request );
			if (
				is_wp_error( $response ) ||
				! is_object( $response ) ||
				! method_exists( $response, 'get_status' ) ||
				$response->get_status() < 200 ||
				$response->get_status() >= 300
			) {
				continue;
			}
		}
	}

	/**
	 * Repair the managed home-page translation group after languages are added
	 * or when an older installation has an incomplete page map.
	 *
	 * Existing page bodies are preserved. Only CFOREX-managed home pages with
	 * supplied translations are promoted from draft to publish.
	 */
	public static function synchronize_primary_language_pages() {
		static $running = false;
		if ( $running || ! function_exists( 'pll_languages_list' ) || ! function_exists( 'pll_set_post_language' ) || ! function_exists( 'pll_save_post_translations' ) ) {
			return;
		}
		$running = true;

		self::ensure_primary_languages_registered();

		$configured = pll_languages_list( array( 'fields' => 'slug' ) );
		$configured = is_array( $configured ) ? array_map( 'sanitize_key', $configured ) : array();
		$languages = array_values( array_intersect( array( 'fa', 'en', 'de', 'es', 'fr', 'pt', 'ar', 'ru', 'zh', 'ja', 'tr', 'it', 'hi', 'id', 'nl', 'pl', 'ko', 'vi', 'th', 'ms', 'uk' ), $configured ) );
		if ( empty( $languages ) ) {
			$running = false;
			return;
		}

		$sync_version = '2.0.0';
		$signature = implode( ',', $languages );
		$map = self::get_page_map();
		$needs_sync = get_option( 'cforex_core_polylang_home_sync_version' ) !== $sync_version ||
			get_option( 'cforex_core_polylang_home_sync_languages' ) !== $signature;

		foreach ( $languages as $language ) {
			$page_id = ! empty( $map[ $language ]['home'] ) ? absint( $map[ $language ]['home'] ) : 0;
			$post = $page_id ? get_post( $page_id ) : null;
			if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
				$needs_sync = true;
				continue;
			}

			$is_managed_home = 'home' === get_post_meta( $page_id, '_cforex_core_page_key', true ) &&
				get_post_meta( $page_id, '_cforex_core_managed', true );
			if ( $is_managed_home && 'draft' === $post->post_status ) {
				$needs_sync = true;
			}
		}

		if ( ! $needs_sync ) {
			foreach ( $languages as $source_language ) {
				$source_id = ! empty( $map[ $source_language ]['home'] ) ? absint( $map[ $source_language ]['home'] ) : 0;
				if ( ! $source_id ) {
					$needs_sync = true;
					break;
				}
				foreach ( $languages as $target_language ) {
					$target_id = ! empty( $map[ $target_language ]['home'] ) ? absint( $map[ $target_language ]['home'] ) : 0;
					if ( $target_id && absint( pll_get_post( $source_id, $target_language ) ) !== $target_id ) {
						$needs_sync = true;
						break 2;
					}
				}
			}
		}

		if ( ! $needs_sync || get_transient( 'cforex_core_polylang_home_sync_retry' ) ) {
			$running = false;
			return;
		}

		set_transient( 'cforex_core_polylang_home_sync_retry', 1, 5 * MINUTE_IN_SECONDS );
		self::create_pages();
		$map = self::get_page_map();
		$all_ready = true;

		foreach ( $languages as $language ) {
			$page_id = ! empty( $map[ $language ]['home'] ) ? absint( $map[ $language ]['home'] ) : 0;
			$post = $page_id ? get_post( $page_id ) : null;
			if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
				$all_ready = false;
				continue;
			}

			pll_set_post_language( $page_id, $language );
			$is_managed_home = 'home' === get_post_meta( $page_id, '_cforex_core_page_key', true ) &&
				get_post_meta( $page_id, '_cforex_core_managed', true );
			if ( $is_managed_home && 'draft' === get_post_status( $page_id ) ) {
				wp_update_post( array( 'ID' => $page_id, 'post_status' => 'publish' ) );
			}
			if ( 'publish' !== get_post_status( $page_id ) ) {
				$all_ready = false;
			}
		}

		if ( $all_ready ) {
			$map = self::get_page_map();
			foreach ( $languages as $source_language ) {
				$source_id = ! empty( $map[ $source_language ]['home'] ) ? absint( $map[ $source_language ]['home'] ) : 0;
				foreach ( $languages as $target_language ) {
					$target_id = ! empty( $map[ $target_language ]['home'] ) ? absint( $map[ $target_language ]['home'] ) : 0;
					if ( ! $source_id || ! $target_id || absint( pll_get_post( $source_id, $target_language ) ) !== $target_id ) {
						$all_ready = false;
						break 2;
					}
				}
			}
		}

		if ( $all_ready ) {
			update_option( 'cforex_core_polylang_home_sync_version', $sync_version, false );
			update_option( 'cforex_core_polylang_home_sync_languages', $signature, false );
			delete_transient( 'cforex_core_polylang_home_sync_retry' );
		}
		$running = false;
	}

	/** Create or repair pages without overwriting existing page content. */
	public static function create_pages() {
		$definitions = self::definitions();
		$languages = array( 'fa' );
		$default_language = 'fa';
		$polylang_active = function_exists( 'pll_languages_list' ) && function_exists( 'pll_set_post_language' ) && function_exists( 'pll_save_post_translations' );
		if ( $polylang_active ) {
			$configured = pll_languages_list( array( 'fields' => 'slug' ) );
			if ( is_array( $configured ) && ! empty( $configured ) ) {
				$languages = array_values( array_unique( array_map( 'sanitize_key', $configured ) ) );
			}
			$pll_default = function_exists( 'pll_default_language' ) ? pll_default_language( 'slug' ) : '';
			$default_language = $pll_default ? sanitize_key( $pll_default ) : 'fa';
			if ( ! in_array( $default_language, $languages, true ) ) {
				$default_language = reset( $languages );
			}
		}

		$map = get_option( self::OPTION_PAGES, array() );
		if ( ! is_array( $map ) ) {
			$map = array();
		}
		$created = 0;
		$existing = 0;
		$drafts = 0;
		$translations = array();

		$page_order = array( 'product', 'shop', 'about', 'installation', 'faq', 'contact', 'privacy-policy', 'terms', 'refund-policy', 'risk-disclosure', 'imprint', 'home' );
		foreach ( $page_order as $key ) {
			$definition = $definitions[ $key ];
			$page_ids = array();
			foreach ( $languages as $language ) {
				$copy_language = isset( $definition[ $language ] ) ? $language : ( 'de' === $language ? 'de' : 'en' );
				if ( ! isset( $definition[ $copy_language ] ) ) {
					$copy_language = 'en';
				}
				$copy = $definition[ $copy_language ];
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
					if ( $existing_managed && isset( $definition[ $language ] ) && 'draft' === get_post_status( $found_id ) ) {
						$target_status = isset( $definition['status'] ) ? $definition['status'] : 'publish';
						wp_update_post(
							array(
								'ID'           => $found_id,
								'post_title'   => $definition[ $language ]['title'],
								'post_content' => self::build_content( $key, $definition[ $language ], $language, $map ),
								'post_status'  => $target_status,
							)
						);
						if ( 'home' === $key ) {
							update_post_meta( $found_id, '_cforex_core_home_language_copy', '1' );
						}
					}
					continue;
				}

				$status = isset( $definition['status'] ) ? $definition['status'] : 'publish';
				if ( 'fa' !== $language && empty( $definition[ $language ] ) ) {
					$status = 'draft';
				}
				$content = self::build_content( $key, $copy, $language, $map );
				$post_id = wp_insert_post( array(
					'post_type'    => 'page',
					'post_status'  => $status,
					'post_title'   => $copy['title'],
					'post_name'    => sanitize_title( $slug ),
					'post_content' => $content,
					'menu_order'   => count( $map, COUNT_RECURSIVE ),
					'meta_input'   => array(
						'_cforex_core_managed'      => 1,
						'_cforex_core_page_key'     => $key,
						'_cforex_core_seed_version' => '2.0.0',
						'_cforex_core_home_language_copy' => 'home' === $key && isset( $definition[ $language ] ) ? '1' : '',
						'_wp_page_template'         => ! empty( $definition['legal'] ) ? 'page-legal' : ( 'home' === $key ? 'page-wide' : 'page' ),
					),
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
		);
	}


	/** Update only CFOREX-managed product copy with the verified Atlas bundle contents. */
	public static function migrate_atlas_suite_copy() {
		$version = '2.4.6';
		if ( get_option( 'cforex_core_atlas_suite_copy_version' ) === $version ) {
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
		update_option( 'cforex_core_atlas_suite_copy_version', $version, false );
	}


	/** Migrate managed sales pages to the independent three-plan access model. */
	public static function migrate_atlas_independent_plans_copy() {
		$version = '2.4.7';
		if ( get_option( 'cforex_core_atlas_independent_plans_copy_version' ) === $version ) {
			return;
		}
		$map = self::get_page_map();
		if ( ! is_array( $map ) || empty( $map ) ) {
			return;
		}
		$replacements = array(
			'بسته شامل سه اندیکاتور Market Signals، Smart Zones و Candle Timer به‌همراه اکسپرت Position Manager M1 و راهنمای نصب است. اکسپرت برای مدیریت پوزیشن‌های موجود است و معامله جدید باز نمی‌کند.' => 'بسته شامل سه اندیکاتور مستقل Market Signals، Smart Zones و Candle Timer و یک اکسپرت مستقل Position Manager M1 است؛ هیچ‌کدام برای محاسبات یا اجرا به ابزار دیگر وابسته نیستند. Market Signals، Smart Zones و Position Manager هرکدام تایمر انقضای مستقل دارند: در پلن یک‌ماهه ۳۰ روز و در پلن یک‌ساله ۳۶۵ روز از اولین اجرای همان ابزار؛ در پلن نامحدود هیچ‌کدام منقضی نمی‌شوند. Candle Timer در هر سه پلن دائمی است. اکسپرت فقط پوزیشن‌های موجود را مدیریت می‌کند و معامله جدید باز نمی‌کند.',
			'محصولات CFOREX نرم‌افزارهای دیجیتال برای MetaTrader 5 هستند. دامنه مجوز، تعداد حساب‌ها یا دستگاه‌های مجاز، محدودیت‌های انتقال و شرایط به‌روزرسانی باید در مجوز محصول نهایی مشخص شوند.' => 'CFOREX Atlas شامل سه اندیکاتور مستقل و یک اکسپرت مستقل برای MetaTrader 5 است. بسته یک‌ماهه ۳۰ روز و بسته یک‌ساله ۳۶۵ روز از اولین اجرای جداگانه هر یک از سه ابزار Market Signals، Smart Zones و Position Manager اعتبار دارد. بسته نامحدود برای هر چهار ابزار تاریخ انقضا ندارد؛ Candle Timer در همه پلن‌ها دائمی است و Smart Zones تایمر مستقل دارد. فعال‌سازی این دو ابزار زمان‌دار به Login و Server حساب MT5 متصل و محلی است و به ارتباط دائمی با سرور CFOREX نیاز ندارد. این سازوکار آفلاین DRM غیرقابل‌دستکاری را تضمین نمی‌کند. شرایط نهایی مجوز باید پیش از انتشار حقوقی بازبینی شود.',
			'CFOREX products are digital software tools for MetaTrader 5. The final licence must specify its scope, permitted accounts or devices, transfer restrictions and update terms.' => 'CFOREX Atlas contains three standalone indicators and one standalone Expert Advisor for MetaTrader 5. The monthly plan lasts 30 days and the annual plan 365 days from the separate first launch of each of the three timed tools, Market Signals, Smart Zones and Position Manager. The lifetime plan has no expiry for any of the four tools; Candle Timer is unmetered in every plan; Smart Zones has its own independent timer. Activation for the two timed tools is local and bound to the MT5 account login and broker server; it does not require a continuous CFOREX server connection. This offline mechanism is not tamper-proof DRM. The final licence terms must be legally reviewed before publication.',
			'CFOREX-Produkte sind digitale Softwarewerkzeuge für MetaTrader 5. Die endgültige Lizenz muss Umfang, zulässige Konten oder Geräte, Übertragungsbeschränkungen und Aktualisierungsbedingungen festlegen.' => 'CFOREX Atlas umfasst drei eigenständige Indikatoren und einen eigenständigen Expert Advisor für MetaTrader 5. Das Monats-Paket gilt 30 Tage und das Jahres-Paket 365 Tage ab dem separaten ersten Start jedes der beiden zeitbegrenzten Tools Market Signals und Position Manager. Das Lifetime-Paket hat für alle vier Tools kein Ablaufdatum; Candle Timer läuft in keinem Tarif ab; Smart Zones besitzt einen eigenen Ablauf-Timer. Die Aktivierung der beiden zeitbegrenzten Tools ist lokal und an MT5-Konto-Login sowie Broker-Server gebunden; eine dauerhafte Verbindung zu einem CFOREX-Server ist nicht erforderlich. Dieser Offline-Mechanismus ist kein manipulationssicheres DRM. Die endgültigen Lizenzbedingungen müssen vor Veröffentlichung rechtlich geprüft werden.',
			'Das Paket enthält drei Indikatoren—Market Signals, Smart Zones und Candle Timer—sowie den Position Manager M1 und die Installationsdokumentation. Der EA verwaltet bestehende Positionen und eröffnet nicht autonom neue Trades.' => 'Enthält Market Signals, Smart Zones und Candle Timer, den Position Manager M1 sowie eine Installationsanleitung. Der EA verwaltet ausschließlich offene Positionen.',
			'سه اندیکاتور Market Signals، Smart Zones و Candle Timer به‌همراه یک اکسپرت اختصاصی مدیریت پوزیشن M1 در قالب یک محصول واحد ارائه می‌شوند.' => 'سه اندیکاتور مستقل Market Signals، Smart Zones و Candle Timer به‌همراه اکسپرت مستقل Position Manager M1 در بسته‌های یک‌ماهه، یک‌ساله و نامحدود ارائه می‌شوند. Market Signals، Smart Zones و Position Manager هرکدام تایمر انقضای مستقل دارند؛ Candle Timer بدون انقضا است.',
			'Three CFOREX indicators—Market Signals, Smart Zones and Candle Timer—are supplied with one dedicated M1 position management Expert Advisor as a single digital product.' => 'Three standalone indicators—Market Signals, Smart Zones and Candle Timer—plus one standalone Position Manager M1 EA are offered in monthly, annual and lifetime packages. Market Signals, Smart Zones and Position Manager each have an independent expiry timer; Candle Timer is perpetual.',
			'Drei CFOREX-Indikatoren—Market Signals, Smart Zones und Candle Timer—werden zusammen mit einem dedizierten M1-Expert-Advisor für das Positionsmanagement als ein digitales Produkt angeboten.' => 'Drei eigenständige Indikatoren—Market Signals, Smart Zones und Candle Timer—sowie ein eigenständiger Position Manager M1 werden in Monats-, Jahres- und Lifetime-Paketen angeboten. Market Signals, Smart Zones und Position Manager besitzen jeweils einen unabhängigen Ablauf-Timer; Candle Timer ist dauerhaft verfügbar.'
		);
		$updated = 0;
		foreach ( $map as $language_pages ) {
			if ( ! is_array( $language_pages ) ) continue;
			foreach ( array( 'home', 'product', 'shop', 'terms' ) as $key ) {
				if ( empty( $language_pages[ $key ] ) ) continue;
				$page_id = absint( $language_pages[ $key ] );
				$post = get_post( $page_id );
				if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || ! get_post_meta( $page_id, '_cforex_core_managed', true ) ) continue;
				$content = strtr( $post->post_content, $replacements );
				if ( $content !== $post->post_content ) {
					$result = wp_update_post( array( 'ID' => $page_id, 'post_content' => $content ), true );
					if ( ! is_wp_error( $result ) ) $updated++;
				}
			}
		}
		update_option( 'cforex_core_atlas_independent_plans_copy_migration', array( 'updated_pages' => $updated ), false );
		update_option( 'cforex_core_atlas_independent_plans_copy_version', $version, false );
	}


    /** Refresh only the known CFOREX product/store sales copy; preserve all other page edits. */
    public static function migrate_atlas_customer_facing_copy() {
        $version = '2.6.3';
        if ( get_option( 'cforex_core_customer_copy_version' ) === $version ) {
            return;
        }
        $map = self::get_page_map();
        if ( ! is_array( $map ) || empty( $map ) ) {
            return;
        }

        $replacements = array(
            'تحلیل هوشمندانه‌تر. مدیریت سنجیده‌تر پوزیشن.' => 'تحلیل بازار، با ابزارهایی دقیق‌تر و منظم‌تر.',
            'ابزارهای درست می‌توانند تحلیل را ساده‌تر و شفاف‌تر کنند؛ CFOREX Atlas اندیکاتورهای تخصصی و اکسپرت مدیریت پوزیشن را برای MetaTrader 5 کنار هم قرار می‌دهد.' => 'CFOREX Atlas مجموعه‌ای از ابزارهای تخصصی برای خواندن بهتر نمودار و مدیریت سنجیده‌تر پوزیشن‌ها در MetaTrader 5 است.',
            'محتویات و مجوز بسته' => 'محتویات بسته',
            'بسته شامل سه اندیکاتور مستقل Market Signals، Smart Zones و Candle Timer و یک اکسپرت مستقل Position Manager M1 است؛ هیچ‌کدام برای محاسبات یا اجرا به ابزار دیگر وابسته نیستند. Market Signals، Smart Zones و Position Manager هرکدام تایمر انقضای مستقل دارند: در پلن یک‌ماهه ۳۰ روز و در پلن یک‌ساله ۳۶۵ روز از اولین اجرای همان ابزار؛ در پلن نامحدود هیچ‌کدام منقضی نمی‌شوند. Candle Timer در هر سه پلن دائمی است. اکسپرت فقط پوزیشن‌های موجود را مدیریت می‌کند و معامله جدید باز نمی‌کند.' => 'بسته شامل سه اندیکاتور Market Signals، Smart Zones و Candle Timer، اکسپرت Position Manager M1 و راهنمای نصب است. اکسپرت فقط پوزیشن‌های باز را مدیریت می‌کند.',
            'سازگاری و نصب' => 'آماده برای MetaTrader 5',
            'این بسته برای MetaTrader 5 است. اکسپرت Position Manager M1 در حالت پیش‌فرض به چارت M1 نیاز دارد؛ Smart Zones تایم‌فریم‌های انتخابی را بررسی می‌کند و Candle Timer زمان باقی‌مانده کندل همان چارت را نمایش می‌دهد.' => 'ابزارها جداگانه روی نمودارهای MetaTrader 5 اجرا می‌شوند. راهنمای نصب، استفاده و تنظیمات همراه فایل‌های محصول ارائه می‌شود.',
            'تحویل محصول' => 'دریافت آسان',
            'پس از تکمیل سفارش و تأیید پرداخت، لینک دانلود اختصاصی در حساب کاربری و رسید سفارش شما قرار می‌گیرد.' => 'پس از تأیید پرداخت، فایل‌های بسته از حساب کاربری شما قابل دریافت هستند.',
            'مشاهده روش‌های خرید' => 'پلن مناسب خود را انتخاب کنید',
            'Smarter market analysis. Considered position management.' => 'Clearer market analysis. More considered position management.',
            'The right tools can make analysis clearer and more efficient. CFOREX Atlas brings specialist indicators and a dedicated position-management EA together for MetaTrader 5.' => 'CFOREX Atlas brings together specialist chart-analysis tools and practical position management for MetaTrader 5.',
            'Included tools and access' => 'What’s included',
            'The package includes three standalone indicators—Market Signals, Smart Zones and Candle Timer—and one standalone Position Manager M1 EA. None depends on another tool for calculations or operation. Market Signals, Smart Zones and Position Manager each have their own independent expiry timer: 30 days in the monthly package and 365 days in the annual package, starting separately on the first launch of each tool. None expires in the lifetime package. Candle Timer is perpetual in every tier. The EA manages existing positions and does not autonomously open trades.' => 'Includes Market Signals, Smart Zones and Candle Timer, the Position Manager M1 EA, and an installation guide. The EA manages open positions only.',
            'Compatibility and setup' => 'Built for MetaTrader 5',
            'The bundle is designed for MetaTrader 5. The Position Manager M1 EA requires an M1 chart by default; Smart Zones can analyse its selected timeframes, while Candle Timer follows the current chart timeframe.' => 'Run the tools individually on your MetaTrader 5 charts. Installation, usage and settings guidance is included with the product files.',
            'Product delivery' => 'Simple digital delivery',
            'After the order is completed and payment is verified, your personal download link is available in your customer account and order receipt.' => 'Once your payment is verified, your product files are available from your customer account.',
            'View purchase options' => 'Choose the plan that suits you',
            'Intelligentere Marktanalyse. Bewusstes Positionsmanagement.' => 'Klarere Marktanalyse. Bewussteres Positionsmanagement.',
            'Die richtigen Werkzeuge können Analysen klarer und effizienter machen. CFOREX Atlas vereint spezialisierte Indikatoren und einen EA für das Positionsmanagement in MetaTrader 5.' => 'CFOREX Atlas vereint spezialisierte Chartanalyse und praktische Positionsverwaltung für MetaTrader 5.',
            'Lieferumfang und Zugriffsmodell' => 'Im Paket enthalten',
            'Das Paket enthält drei eigenständige Indikatoren—Market Signals, Smart Zones und Candle Timer—sowie einen eigenständigen Position Manager M1 EA. Keines der Tools benötigt ein anderes für Berechnungen oder Betrieb. Market Signals, Smart Zones und Position Manager besitzen jeweils einen eigenen, unabhängigen Ablauf-Timer: 30 Tage im Monats-Paket und 365 Tage im Jahres-Paket ab dem ersten Start des jeweiligen Tools. Im Lifetime-Paket laufen alle drei nicht ab. Candle Timer ist in jedem Tarif dauerhaft verfügbar. Der EA verwaltet bestehende Positionen und eröffnet nicht autonom neue Trades.' => 'Enthält Market Signals, Smart Zones und Candle Timer, den Position Manager M1 sowie eine Installationsanleitung. Der EA verwaltet ausschließlich offene Positionen.',
            'Kompatibilität und Einrichtung' => 'Für MetaTrader 5 entwickelt',
            'Das Bundle ist für MetaTrader 5 konzipiert. Der Position Manager M1 benötigt standardmäßig einen M1-Chart; Smart Zones analysiert die ausgewählten Zeitrahmen und Candle Timer folgt dem aktuellen Chart-Zeitrahmen.' => 'Die Tools lassen sich einzeln auf Ihren MetaTrader-5-Charts ausführen. Eine Anleitung zu Installation, Nutzung und Einstellungen ist in den Produktdateien enthalten.',
            'Digitale Bereitstellung' => 'Einfache digitale Bereitstellung',
            'Nach Abschluss der Bestellung und erfolgreicher Zahlungsprüfung steht Ihr persönlicher Download-Link in Ihrem Kundenkonto und in der Bestellbestätigung bereit.' => 'Nach erfolgreicher Zahlungsprüfung stehen Ihre Produktdateien in Ihrem Kundenkonto zum Download bereit.',
            'Kaufoptionen ansehen' => 'Passenden Tarif auswählen',
            'CFOREX Atlas برای MetaTrader 5' => 'سه انتخاب ساده برای CFOREX Atlas',
            'سه اندیکاتور و یک اکسپرت مستقل در سه بسته یک‌ماهه، یک‌ساله و نامحدود؛ Market Signals، Smart Zones و Position Manager هرکدام تایمر انقضای مستقل دارند و Candle Timer در همه پلن‌ها دائمی است.' => 'مدت دسترسی دلخواهتان را انتخاب کنید و از مجموعهٔ کامل ابزارهای CFOREX Atlas در MetaTrader 5 استفاده کنید.',
            'سه بسته دسترسی مستقل' => 'سه پلن، یک مجموعهٔ کامل',
            'سه اندیکاتور مستقل Market Signals، Smart Zones و Candle Timer به‌همراه اکسپرت مستقل Position Manager M1 در بسته‌های یک‌ماهه، یک‌ساله و نامحدود ارائه می‌شوند. Market Signals، Smart Zones و Position Manager هرکدام تایمر مستقل دارند؛ Candle Timer بدون انقضا است.' => 'هر سه پلن شامل مجموعهٔ کامل ابزارهای CFOREX Atlas هستند؛ تفاوت آن‌ها در مدت دسترسی است.',
            'مشاهده مشخصات محصول' => 'انتخاب پلن',
            'برای اطلاع از محتویات، شرایط استفاده و جزئیات فنی، صفحه محصول را پیش از خرید مطالعه کنید.' => '',
            'The CFOREX Atlas MT5 suite' => 'Choose your CFOREX Atlas plan',
            'Explore three independent MT5 indicators and one independent Position Manager M1 EA in monthly, annual and lifetime packages. Market Signals, Smart Zones and Position Manager each have a separate expiry timer; Candle Timer is perpetual in every plan.' => 'Select the access term that suits you and get the complete CFOREX Atlas toolkit for MetaTrader 5.',
            'Three independent access plans' => 'Three plans. One complete toolkit.',
            'Three standalone indicators—Market Signals, Smart Zones and Candle Timer—plus the standalone Position Manager M1 EA are offered in monthly, annual and lifetime packages. Market Signals, Smart Zones and Position Manager each have an independent expiry timer; Candle Timer is perpetual.' => 'Every plan includes the full CFOREX Atlas suite. The only difference is the access term.',
            'View product details' => 'Choose a plan',
            'Review the product contents, usage terms and technical details before placing an order.' => '',
            'Das CFOREX Atlas MT5-Toolkit' => 'Wählen Sie Ihren CFOREX Atlas Tarif',
            'Drei unabhängige MT5-Indikatoren und ein unabhängiger Position Manager M1 in Monats-, Jahres- und Lifetime-Paketen. Market Signals, Smart Zones und Position Manager haben jeweils einen eigenen Ablauf-Timer; Candle Timer bleibt dauerhaft verfügbar.' => 'Wählen Sie die passende Laufzeit und nutzen Sie das komplette CFOREX-Atlas-Toolkit für MetaTrader 5.',
            'Drei unabhängige Zugriffspakete' => 'Drei Tarife. Ein komplettes Toolkit.',
            'Drei eigenständige Indikatoren—Market Signals, Smart Zones und Candle Timer—sowie der eigenständige Position Manager M1 werden in Monats-, Jahres- und Lifetime-Paketen angeboten. Market Signals, Smart Zones und Position Manager besitzen jeweils einen unabhängigen Ablauf-Timer; Candle Timer ist dauerhaft verfügbar.' => 'Jeder Tarif enthält das vollständige CFOREX-Atlas-Toolkit. Der Unterschied liegt ausschließlich in der Zugriffsdauer.',
            'Produktdetails ansehen' => 'Tarif auswählen',
            'Lesen Sie vor einer Bestellung den Lieferumfang, die Nutzungsbedingungen und die technischen Details.' => '',
            'Market Signals برای خواندن ساختار سوینگ و موقعیت‌های برگشتی؛ Smart Zones برای نمایش نواحی مهم بازار؛ Candle Timer برای دنبال‌کردن زمان کندل؛ و Position Manager M1 برای مدیریت پوزیشن‌های باز طراحی شده‌اند.' => 'سه اندیکاتور Market Signals، Smart Zones و Candle Timer، به‌همراه اکسپرت Position Manager M1 برای MetaTrader 5.',

            'چهار ابزار تخصصی در یک مجموعه' => 'محتویات بسته',
            'Four specialist tools. One complete suite.' => 'What’s included',
            'Vier spezialisierte Tools. Ein komplettes Toolkit.' => 'Im Paket enthalten',
            'مجموعه اندیکاتورهای CFOREX و یک اکسپرت مدیریت پوزیشن برای متاتریدر ۵ در قالب یک محصول دیجیتال کامل ارائه می‌شوند.' => 'سه اندیکاتور Market Signals، Smart Zones و Candle Timer، به‌همراه اکسپرت Position Manager M1 برای MetaTrader 5 ارائه می‌شوند.',
            'The CFOREX indicator suite and a dedicated position management Expert Advisor for MetaTrader 5 are supplied together as one complete digital product.' => 'The bundle includes Market Signals, Smart Zones and Candle Timer, plus the Position Manager M1 EA for MetaTrader 5.',
            'Das CFOREX-Indikatorenpaket und ein Expert Advisor für das Positionsmanagement werden gemeinsam als ein vollständiges digitales Produkt bereitgestellt.' => 'Das Paket enthält Market Signals, Smart Zones und Candle Timer sowie den Position Manager M1 für MetaTrader 5.',
            'بسته شامل مجموعه اندیکاتورهای CFOREX و یک اکسپرت مدیریت پوزیشن برای MetaTrader 5 است. جزئیات کامل هر ابزار در مستندات محصول درج می‌شود.' => 'سه اندیکاتور Market Signals، Smart Zones و Candle Timer، به‌همراه اکسپرت Position Manager M1 برای MetaTrader 5.',
            'The bundle includes the CFOREX indicator suite and one Expert Advisor for MetaTrader 5. Product documentation provides the details for each included tool.' => 'The bundle includes the Market Signals, Smart Zones and Candle Timer indicators, plus the Position Manager M1 EA for MetaTrader 5.',
            'Das Bundle umfasst das CFOREX-Indikatorenpaket und einen Expert Advisor für MetaTrader 5. Die Produktdokumentation beschreibt die enthaltenen Tools im Detail.' => 'Das Paket enthält die Indikatoren Market Signals, Smart Zones und Candle Timer sowie den Position Manager M1 EA für MetaTrader 5.',
            'چهار ابزار CFOREX Atlas شامل Market Signals، Smart Zones، Candle Timer و Position Manager M1 برای MetaTrader 5.' => 'سه اندیکاتور Market Signals، Smart Zones و Candle Timer، به‌همراه اکسپرت Position Manager M1 برای MetaTrader 5.',
            'Market Signals helps you read major swing structure and reversal opportunities; Smart Zones highlights important market areas; Candle Timer tracks the candle countdown; and Position Manager M1 helps manage open positions.' => 'Three indicators—Market Signals, Smart Zones and Candle Timer—plus the Position Manager M1 EA for MetaTrader 5.',
            'Market Signals, Smart Zones, Candle Timer and Position Manager M1 — four specialist tools for MetaTrader 5.' => 'Three indicators—Market Signals, Smart Zones and Candle Timer—plus the Position Manager M1 EA for MetaTrader 5.',
            'Market Signals unterstützt die Analyse wichtiger Swing-Strukturen und möglicher Umkehrpunkte; Smart Zones hebt relevante Marktbereiche hervor; Candle Timer zeigt den Kerzen-Countdown; und Position Manager M1 unterstützt die Verwaltung offener Positionen.' => 'Drei Indikatoren—Market Signals, Smart Zones und Candle Timer—sowie der Position Manager M1 für MetaTrader 5.',
            'Market Signals, Smart Zones, Candle Timer und Position Manager M1 – vier spezialisierte Tools für MetaTrader 5.' => 'Drei Indikatoren—Market Signals, Smart Zones und Candle Timer—sowie der Position Manager M1 für MetaTrader 5.',
        );

        $needs_retry = false;
        $updated = 0;
        foreach ( $map as $language_pages ) {
            if ( ! is_array( $language_pages ) ) {
                continue;
            }
            foreach ( array( 'home', 'product', 'shop', 'faq' ) as $key ) {
                if ( empty( $language_pages[ $key ] ) ) {
                    continue;
                }
                $page_id = absint( $language_pages[ $key ] );
                $post = get_post( $page_id );
                if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || ! get_post_meta( $page_id, '_cforex_core_managed', true ) ) {
                    continue;
                }
                $content = $post->post_content;
                if ( 'shop' === $key ) {
                    $obsolete_shop_notes = array(
                        'برای اطلاع از محتویات، شرایط استفاده و جزئیات فنی، صفحه محصول را پیش از خرید مطالعه کنید.',
                        'Review the product contents, usage terms and technical details before placing an order.',
                        'Lesen Sie vor einer Bestellung den Lieferumfang, die Nutzungsbedingungen und die technischen Details.',
                    );
                    $has_obsolete_note = false;
                    foreach ( $obsolete_shop_notes as $obsolete_note ) {
                        if ( false !== strpos( $content, $obsolete_note ) ) {
                            $has_obsolete_note = true;
                            break;
                        }
                    }
                    if ( $has_obsolete_note ) {
                        $without_obsolete_callout = preg_replace(
                            '~<!-- wp:group \\{"className":"cf-legal-callout","layout":\\{"type":"constrained"\\}\\} -->.*?<!-- /wp:group -->~s',
                            '',
                            $content,
                            1
                        );
                        if ( is_string( $without_obsolete_callout ) ) {
                            $content = $without_obsolete_callout;
                        }
                    }
                }
                $content = strtr( $content, $replacements );
                if ( $content !== $post->post_content ) {
                    $result = wp_update_post( array( 'ID' => $page_id, 'post_content' => $content ), true );
                    if ( is_wp_error( $result ) ) {
                        $needs_retry = true;
                    } else {
                        $updated++;
                    }
                }
            }
        }

        if ( ! $needs_retry ) {
            update_option( 'cforex_core_customer_copy_migration', array( 'updated_pages' => $updated ), false );
            update_option( 'cforex_core_customer_copy_version', $version, false );
        }
    }

    /** Repair the exact English sentence accidentally substituted for numbered card zeros. */
    public static function repair_atlas_numbered_copy_content( $content ) {
        if ( ! is_string( $content ) || '' === $content ) {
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
        if ( get_option( 'cforex_core_atlas_repair_numbered_copy_version' ) === $version ) {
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
            update_option( 'cforex_core_atlas_repair_numbered_copy_version', $version, false );
        }
    }

	/** Ensure EDD's canonical checkout, receipt and customer history pages exist. Existing pages are never overwritten. */
	public static function ensure_edd_store_pages() {
		if ( ! function_exists( 'edd_get_option' ) || ! function_exists( 'edd_update_option' ) ) return;
		$definitions = array(
			'purchase_page' => array( 'slug' => 'checkout', 'title' => 'Checkout', 'content' => '[download_checkout]' ),
			'success_page' => array( 'slug' => 'order-confirmation', 'title' => 'Order confirmation', 'content' => '[edd_receipt]' ),
			'purchase_history_page' => array( 'slug' => 'purchase-history', 'title' => 'Purchase history', 'content' => '[purchase_history]' ),
		);
		$default_language = function_exists( 'pll_default_language' ) ? pll_default_language( 'slug' ) : '';
		foreach ( $definitions as $option_key => $definition ) {
			$existing_id = absint( edd_get_option( $option_key, 0 ) );
			if ( $existing_id && 'page' === get_post_type( $existing_id ) && 'publish' === get_post_status( $existing_id ) ) continue;
			$page = get_page_by_path( $definition['slug'], OBJECT, 'page' );
			$page_id = $page instanceof WP_Post ? absint( $page->ID ) : 0;
			if ( ! $page_id ) {
				$page_id = wp_insert_post( array(
					'post_type' => 'page',
					'post_status' => 'publish',
					'post_title' => $definition['title'],
					'post_name' => $definition['slug'],
					'post_content' => $definition['content'],
					'meta_input' => array( '_cforex_edd_page' => $option_key ),
				), true );
			}
			if ( is_wp_error( $page_id ) || ! $page_id ) continue;
			if ( function_exists( 'pll_set_post_language' ) && $default_language ) pll_set_post_language( absint( $page_id ), $default_language );
			edd_update_option( $option_key, absint( $page_id ) );
		}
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
		$keys = array( 'home', 'product', 'shop', 'about', 'installation', 'faq', 'contact', 'privacy-policy', 'terms', 'refund-policy', 'risk-disclosure', 'imprint' );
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
	}
}

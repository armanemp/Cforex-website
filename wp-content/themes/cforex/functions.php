<?php
/**
 * CFOREX theme bootstrap.
 *
 * @package CFOREX
 */

defined( 'ABSPATH' ) || exit;

/** Register theme supports and translations. */
function cforex_theme_setup() {
	load_theme_textdomain( 'cforex', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'custom-logo', array( 'height' => 64, 'width' => 220, 'flex-height' => true, 'flex-width' => true ) );
	add_editor_style( 'assets/css/editor.css' );
}
add_action( 'after_setup_theme', 'cforex_theme_setup' );

/** Enqueue the theme design system. */
function cforex_theme_assets() {
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'cforex-theme', get_theme_file_uri( 'assets/css/site.css' ), array(), $version );
	wp_enqueue_script( 'cforex-theme', get_theme_file_uri( 'assets/js/site.js' ), array(), $version, true );
}
add_action( 'wp_enqueue_scripts', 'cforex_theme_assets' );

/** Add semantic body classes without forcing text direction. */
function cforex_theme_body_classes( $classes ) {
	$classes[] = 'cforex-site';
	if ( function_exists( 'pll_current_language' ) ) {
		$classes[] = 'cforex-lang-' . sanitize_html_class( pll_current_language( 'slug' ) );
	}
	return $classes;
}
add_filter( 'body_class', 'cforex_theme_body_classes' );

/** Build translated links that work from every page and follow the active Polylang home URL. */
function cforex_theme_navigation() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array( 'خانه', 'بسته ابزارها', 'ویژگی‌ها', 'پرداخت', 'پرسش‌ها' ),
		'de' => array( 'Start', 'Bundle', 'Funktionen', 'Zahlung', 'FAQ' ),
		'en' => array( 'Home', 'Bundle', 'Features', 'Payment', 'FAQ' ),
	);
	$labels = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];
	$home = function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
	$links = array(
		array( $home, $labels[0] ),
		array( $home . '#bundle', $labels[1] ),
		array( $home . '#features', $labels[2] ),
		array( $home . '#payment', $labels[3] ),
		array( $home . '#faq', $labels[4] ),
	);
	$html = '<nav class="cforex-primary-nav" aria-label="' . esc_attr( $labels[0] ) . '"><ul>';
	foreach ( $links as $link ) {
		$html .= '<li><a href="' . esc_url( $link[0] ) . '">' . esc_html( $link[1] ) . '</a></li>';
	}
	$html .= '</ul></nav>';
	return $html;
}
add_shortcode( 'cforex_navigation', 'cforex_theme_navigation' );


/** Render the language selector only when Polylang is active. */
function cforex_theme_language_switcher() {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return '';
	}
	$items = pll_the_languages(
		array(
			'display_names_as' => 'slug',
			'show_flags'       => 0,
			'show_names'       => 1,
			'hide_if_empty'    => 0,
			'echo'             => 0,
			'force_home'       => 0,
		)
	);
	if ( empty( $items ) ) {
		return '';
	}
	return '<nav class="cforex-language-switcher" aria-label="' . esc_attr__( 'Choose language', 'cforex' ) . '">' . wp_kses_post( $items ) . '</nav>';
}
add_shortcode( 'cforex_language_switcher', 'cforex_theme_language_switcher' );


/** Render the footer legal/support links in the active language. */
function cforex_theme_footer_links() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array( 'حریم خصوصی', 'شرایط استفاده', 'پشتیبانی' ),
		'en' => array( 'Privacy', 'Terms', 'Support' ),
		'de' => array( 'Datenschutz', 'Nutzungsbedingungen', 'Support' ),
	);
	$labels = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];
	$slugs = array( 'privacy-policy', 'terms', 'support' );
	$links = array();
	foreach ( $slugs as $index => $slug ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		$page_id = $page ? absint( $page->ID ) : 0;
		if ( $page_id && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
			$translated_id = absint( pll_get_post( $page_id, pll_current_language( 'slug' ) ) );
			if ( $translated_id ) {
				$page_id = $translated_id;
			}
		}
		$url = $page_id ? get_permalink( $page_id ) : home_url( '/' . $slug . '/' );
		$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $labels[ $index ] ) . '</a>';
	}
	return '<nav class="footer-links" aria-label="' . esc_attr( $labels[0] ) . '">' . implode( '<span aria-hidden="true">·</span>', $links ) . '</nav>';
}
add_shortcode( 'cforex_footer_links', 'cforex_theme_footer_links' );

/** Localized copyright descriptor for the site footer. */
function cforex_theme_footer_copy() {
	$copy = array(
		'fa' => '© CFOREX · ابزارهای معاملاتی متاتریدر ۵',
		'en' => '© CFOREX · Trading tools for MetaTrader 5',
		'de' => '© CFOREX · Trading-Tools für MetaTrader 5',
	);
	$language = cforex_theme_language();
	return '<p class="footer-copy">' . esc_html( isset( $copy[ $language ] ) ? $copy[ $language ] : $copy['en'] ) . '</p>';
}
add_shortcode( 'cforex_footer_copy', 'cforex_theme_footer_copy' );

/** Resolve the active storefront language. */
function cforex_theme_language() {
	if ( function_exists( 'pll_current_language' ) ) {
		$language = pll_current_language( 'slug' );
		if ( $language ) {
			return $language;
		}
	}
	$locale = determine_locale();
	if ( 0 === strpos( $locale, 'fa' ) ) {
		return 'fa';
	}
	if ( 0 === strpos( $locale, 'de' ) ) {
		return 'de';
	}
	return 'en';
}

/** Localized landing-page copy. Content is intentionally provisional until the MT5 bundle is finalized. */
function cforex_theme_home_copy() {
	$language = cforex_theme_language();
	$copy = array(
		'en' => array(
			'eyebrow' => 'THE CFOREX TRADING TOOLKIT', 'title_a' => 'Trade with a clearer', 'title_b' => 'technical edge.',
			'intro' => 'A focused toolkit for MetaTrader 5 traders: a coordinated collection of indicators and one Expert Advisor, built to bring your chart workflow together.',
			'primary' => 'Explore the bundle', 'secondary' => 'What is included', 'status' => 'Built for MetaTrader 5',
			'visual_label' => 'TRADING WORKSPACE', 'visual_caption' => 'A cleaner view of your market workflow', 'market' => 'MARKET STRUCTURE', 'trend' => 'Trend context', 'signal' => 'Signal tools', 'risk' => 'Risk framework', 'ready' => 'Toolkit preview',
			'metric_one' => 'One unified bundle', 'metric_two' => 'Indicators + Expert Advisor', 'metric_three' => 'Designed for MT5',
			'card_one_tag' => 'INDICATORS', 'card_two_tag' => 'AUTOMATION', 'card_three_tag' => 'RELEASES', 'bundle_label' => 'CFOREX · MT5 COMPLETE BUNDLE',
			'chip_one' => 'MetaTrader 5', 'chip_two' => 'EXPERT ADVISOR', 'chip_three' => 'VERSIONED',
			'products_eyebrow' => 'ONE TOOLKIT. ONE WORKFLOW.', 'products_title' => 'Everything in one focused package.',
			'products_intro' => 'The final package contents and version notes will be published here as development is completed. No hidden add-ons or separate purchases.',
			'indicator_title' => 'Indicator collection', 'indicator_text' => 'A coordinated set of chart tools designed to work together in one MetaTrader 5 environment.',
			'ea_title' => 'Expert Advisor', 'ea_text' => 'One automated trading component, with its final operating rules and safeguards documented before release.',
			'updates_title' => 'Future updates', 'updates_text' => 'Bundle versioning and release notes will be provided with each published update.',
			'features_eyebrow' => 'DESIGNED FOR REAL WORKFLOWS', 'features_title' => 'Purposeful tools. Clear information.',
			'feature_one_title' => 'A coherent toolkit', 'feature_one_text' => 'Indicators and the Expert Advisor are presented as one product, with consistent setup and documentation.',
			'feature_two_title' => 'Transparent delivery', 'feature_two_text' => 'A single checkout, a clear order record and protected downloads after payment verification.',
			'feature_three_title' => 'Built for your platform', 'feature_three_text' => 'The product is designed for MetaTrader 5. Compatibility details will be listed with the finished release.',
			'payment_eyebrow' => 'CRYPTO CHECKOUT', 'payment_title' => 'Pay in USDT. Choose your network.',
			'payment_text' => 'Checkout will offer three clearly separated Tether networks. Always select the same network in your wallet as the one selected at checkout.',
			'network_tron' => 'TRON · TRC20', 'network_eth' => 'ETHEREUM · ERC20', 'network_bsc' => 'BNB SMART CHAIN · BEP20',
			'payment_note' => 'Payments are verified server-to-server before any download is released.',
			'faq_eyebrow' => 'GOOD TO KNOW', 'faq_title' => 'A few quick answers.',
			'faq_q1' => 'What do I receive?', 'faq_a1' => 'One downloadable package containing the finalized MT5 indicators and Expert Advisor. The full inventory will appear here before sales open.',
			'faq_q2' => 'Which platform is supported?', 'faq_a2' => 'MetaTrader 5. The final product page will specify supported terminal builds, broker conditions and installation steps.',
			'faq_q3' => 'How does USDT payment work?', 'faq_a3' => 'Choose TRC20, ERC20 or BSC at checkout, complete the invoice, then wait for the blockchain payment to be verified. Do not send a different token or use a different network.',
			'faq_q4' => 'Is this financial advice or a profit guarantee?', 'faq_a4' => 'No. Trading involves substantial risk. Tools do not guarantee results, and past performance does not predict future outcomes.',
			'cta_title' => 'Build a more deliberate trading workflow.', 'cta_text' => 'The CFOREX MT5 bundle is being prepared. Product details and the release version will be published here before checkout opens.',
			'footer_note' => 'Tools for analysis — not a promise of performance.', 'soon' => 'Bundle details coming soon',
		),
		'fa' => array(
			'eyebrow' => 'مجموعه ابزارهای معاملاتی CFOREX', 'title_a' => 'با دیدی شفاف‌تر', 'title_b' => 'در بازار معامله کنید.',
			'intro' => 'یک مجموعه متمرکز برای معامله‌گران متاتریدر ۵؛ شامل چند اندیکاتور هماهنگ و یک اکسپرت، برای منظم‌تر کردن جریان تحلیل و معامله.',
			'primary' => 'مشاهده بسته ابزارها', 'secondary' => 'محتویات بسته', 'status' => 'طراحی‌شده برای MetaTrader 5',
			'visual_label' => 'محیط تحلیل بازار', 'visual_caption' => 'نمایی منظم‌تر از جریان کاری شما', 'market' => 'ساختار بازار', 'trend' => 'بررسی روند', 'signal' => 'ابزارهای سیگنال', 'risk' => 'چارچوب مدیریت ریسک', 'ready' => 'پیش‌نمایش مجموعه',
			'metric_one' => 'یک بسته یکپارچه', 'metric_two' => 'اندیکاتورها + اکسپرت', 'metric_three' => 'ویژه متاتریدر ۵',
			'card_one_tag' => 'اندیکاتورها', 'card_two_tag' => 'اتوماسیون', 'card_three_tag' => 'به‌روزرسانی‌ها', 'bundle_label' => 'بسته جامع CFOREX برای MT5',
			'chip_one' => 'متاتریدر ۵', 'chip_two' => 'اکسپرت معاملاتی', 'chip_three' => 'دارای نسخه‌بندی',
			'products_eyebrow' => 'یک مجموعه، یک جریان کاری', 'products_title' => 'همه ابزارها در یک بسته متمرکز.',
			'products_intro' => 'فهرست نهایی ابزارها و شماره نسخه هم‌زمان با تکمیل توسعه در همین صفحه منتشر می‌شود. هیچ افزونه پنهان یا خرید جداگانه‌ای در نظر گرفته نشده است.',
			'indicator_title' => 'مجموعه اندیکاتورها', 'indicator_text' => 'چند ابزار نموداری هماهنگ که برای استفاده در یک محیط متاتریدر ۵ طراحی می‌شوند.',
			'ea_title' => 'اکسپرت معاملاتی', 'ea_text' => 'یک جزء معاملاتی خودکار که قوانین عملکرد و سازوکارهای حفاظتی آن پیش از انتشار مستند خواهد شد.',
			'updates_title' => 'به‌روزرسانی‌های آینده', 'updates_text' => 'شماره نسخه و گزارش تغییرات همراه هر به‌روزرسانی منتشر خواهد شد.',
			'features_eyebrow' => 'برای جریان کاری واقعی طراحی شده', 'features_title' => 'ابزارهای هدفمند، اطلاعات شفاف.',
			'feature_one_title' => 'مجموعه‌ای هماهنگ', 'feature_one_text' => 'اندیکاتورها و اکسپرت به‌عنوان یک محصول واحد با راه‌اندازی و مستندات هماهنگ ارائه می‌شوند.',
			'feature_two_title' => 'تحویل شفاف', 'feature_two_text' => 'یک تسویه‌حساب، سابقه سفارش مشخص و دانلود محافظت‌شده پس از تأیید پرداخت.',
			'feature_three_title' => 'ویژه پلتفرم شما', 'feature_three_text' => 'این محصول برای MetaTrader 5 طراحی شده است. جزئیات سازگاری در نسخه نهایی اعلام می‌شود.',
			'payment_eyebrow' => 'پرداخت رمزارزی', 'payment_title' => 'پرداخت با تتر؛ انتخاب شبکه با شماست.',
			'payment_text' => 'در تسویه‌حساب سه شبکه مجزا برای تتر نمایش داده می‌شود. حتماً شبکه انتخابی کیف پول شما با شبکه انتخابی در سایت یکسان باشد.',
			'network_tron' => 'ترون · TRC20', 'network_eth' => 'اتریوم · ERC20', 'network_bsc' => 'بایننس اسمارت چین · BEP20',
			'payment_note' => 'فایل دانلودی فقط پس از تأیید پرداخت از سمت سرور آزاد می‌شود.',
			'faq_eyebrow' => 'پیش از خرید بدانید', 'faq_title' => 'پاسخ چند پرسش مهم.',
			'faq_q1' => 'چه چیزی دریافت می‌کنم؟', 'faq_a1' => 'یک بسته قابل دانلود شامل اندیکاتورهای نهایی MT5 و اکسپرت. فهرست دقیق محتویات پیش از آغاز فروش در همین صفحه قرار می‌گیرد.',
			'faq_q2' => 'از چه پلتفرمی پشتیبانی می‌شود؟', 'faq_a2' => 'MetaTrader 5. نسخه نهایی، بیلدهای پشتیبانی‌شده، شرایط بروکر و مراحل نصب را مشخص می‌کند.',
			'faq_q3' => 'پرداخت با تتر چگونه است؟', 'faq_a3' => 'در تسویه‌حساب TRC20 یا ERC20 یا BSC را انتخاب می‌کنید، فاکتور را پرداخت می‌کنید و منتظر تأیید تراکنش می‌مانید. از توکن یا شبکه دیگری استفاده نکنید.',
			'faq_q4' => 'آیا سود یا توصیه مالی تضمین می‌شود؟', 'faq_a4' => 'خیر. معامله‌گری ریسک قابل‌توجهی دارد. ابزارها نتیجه را تضمین نمی‌کنند و عملکرد گذشته تضمینی برای آینده نیست.',
			'cta_title' => 'جریان معاملاتی منظم‌تری بسازید.', 'cta_text' => 'بسته CFOREX برای متاتریدر ۵ در حال آماده‌سازی است. جزئیات محصول و نسخه انتشار پیش از فعال شدن خرید اعلام می‌شود.',
			'footer_note' => 'ابزارهایی برای تحلیل؛ نه وعده سود.', 'soon' => 'جزئیات بسته به‌زودی منتشر می‌شود',
		),
		'de' => array(
			'eyebrow' => 'DAS CFOREX TRADING-TOOLKIT', 'title_a' => 'Mit mehr Klarheit', 'title_b' => 'am Markt handeln.',
			'intro' => 'Ein fokussiertes Toolkit für MetaTrader-5-Trader: eine abgestimmte Sammlung von Indikatoren und ein Expert Advisor für einen strukturierten Chart-Workflow.',
			'primary' => 'Bundle ansehen', 'secondary' => 'Inhalte ansehen', 'status' => 'Für MetaTrader 5 entwickelt',
			'visual_label' => 'TRADING-ARBEITSPLATZ', 'visual_caption' => 'Ein übersichtlicherer Markt-Workflow', 'market' => 'Marktstruktur', 'trend' => 'Trendkontext', 'signal' => 'Signalwerkzeuge', 'risk' => 'Risikokonzept', 'ready' => 'Toolkit-Vorschau',
			'metric_one' => 'Ein integriertes Bundle', 'metric_two' => 'Indikatoren + Expert Advisor', 'metric_three' => 'Für MT5 entwickelt',
			'card_one_tag' => 'INDIKATOREN', 'card_two_tag' => 'AUTOMATISIERUNG', 'card_three_tag' => 'UPDATES', 'bundle_label' => 'CFOREX · MT5 KOMPLETT-BUNDLE',
			'chip_one' => 'MetaTrader 5', 'chip_two' => 'EXPERT ADVISOR', 'chip_three' => 'VERSIONIERT',
			'products_eyebrow' => 'EIN TOOLKIT. EIN WORKFLOW.', 'products_title' => 'Alles in einem fokussierten Paket.',
			'products_intro' => 'Die endgültigen Paketbestandteile und Versionshinweise werden nach Abschluss der Entwicklung hier veröffentlicht. Keine versteckten Add-ons oder Einzelkäufe.',
			'indicator_title' => 'Indikatorensammlung', 'indicator_text' => 'Eine abgestimmte Auswahl von Chart-Werkzeugen für eine gemeinsame MetaTrader-5-Umgebung.',
			'ea_title' => 'Expert Advisor', 'ea_text' => 'Eine automatisierte Handelskomponente mit vor der Veröffentlichung dokumentierten Regeln und Schutzmechanismen.',
			'updates_title' => 'Zukünftige Updates', 'updates_text' => 'Versionsnummern und Änderungsprotokolle werden mit jeder Aktualisierung bereitgestellt.',
			'features_eyebrow' => 'FÜR ECHTE WORKFLOWS ENTWICKELT', 'features_title' => 'Gezielte Werkzeuge. Klare Informationen.',
			'feature_one_title' => 'Ein abgestimmtes Toolkit', 'feature_one_text' => 'Indikatoren und Expert Advisor werden als ein Produkt mit einheitlicher Einrichtung und Dokumentation angeboten.',
			'feature_two_title' => 'Transparente Lieferung', 'feature_two_text' => 'Ein Checkout, ein eindeutiger Bestellnachweis und geschützte Downloads nach Zahlungsprüfung.',
			'feature_three_title' => 'Für Ihre Plattform', 'feature_three_text' => 'Das Produkt ist für MetaTrader 5 konzipiert. Kompatibilitätsdetails folgen mit der fertigen Version.',
			'payment_eyebrow' => 'KRYPTOWÄHRUNGS-CHECKOUT', 'payment_title' => 'Mit USDT bezahlen. Netzwerk auswählen.',
			'payment_text' => 'Der Checkout bietet drei getrennte Tether-Netzwerke. Verwenden Sie in Ihrer Wallet unbedingt dasselbe Netzwerk wie im Checkout.',
			'network_tron' => 'TRON · TRC20', 'network_eth' => 'ETHEREUM · ERC20', 'network_bsc' => 'BNB SMART CHAIN · BEP20',
			'payment_note' => 'Downloads werden erst nach serverseitiger Zahlungsbestätigung freigegeben.',
			'faq_eyebrow' => 'GUT ZU WISSEN', 'faq_title' => 'Häufige Fragen.',
			'faq_q1' => 'Was erhalte ich?', 'faq_a1' => 'Ein Download-Paket mit den fertigen MT5-Indikatoren und dem Expert Advisor. Die vollständige Liste wird vor Verkaufsstart veröffentlicht.',
			'faq_q2' => 'Welche Plattform wird unterstützt?', 'faq_a2' => 'MetaTrader 5. Die fertige Produktseite nennt unterstützte Terminal-Builds, Brokerbedingungen und Installationsschritte.',
			'faq_q3' => 'Wie funktioniert die USDT-Zahlung?', 'faq_a3' => 'Wählen Sie TRC20, ERC20 oder BSC im Checkout, bezahlen Sie die Rechnung und warten Sie auf die Blockchain-Bestätigung. Verwenden Sie kein anderes Netzwerk oder Asset.',
			'faq_q4' => 'Gibt es eine Gewinn- oder Anlageberatungsgarantie?', 'faq_a4' => 'Nein. Handel ist mit erheblichen Risiken verbunden. Werkzeuge garantieren keine Ergebnisse; vergangene Leistungen sind kein Indikator für zukünftige Ergebnisse.',
			'cta_title' => 'Gestalten Sie Ihren Trading-Workflow bewusster.', 'cta_text' => 'Das CFOREX-MT5-Bundle wird vorbereitet. Produktdetails und Release-Version werden vor Aktivierung des Checkouts veröffentlicht.',
			'footer_note' => 'Werkzeuge zur Analyse — keine Performance-Versprechen.', 'soon' => 'Bundle-Details folgen in Kürze',
		),
	);
	return isset( $copy[ $language ] ) ? $copy[ $language ] : $copy['en'];
}

/** Render the complete CFOREX product landing page. */
function cforex_render_homepage() {
	$t = cforex_theme_home_copy();
	$buy_url = function_exists( 'cforex_core_get_bundle_url' ) ? cforex_core_get_bundle_url() : '#bundle';
	$price_html = function_exists( 'cforex_core_get_bundle_price_html' ) ? cforex_core_get_bundle_price_html() : '<span>—</span>';
	ob_start();
	?>
	<main id="main-content" class="cforex-home">
		<section class="hero shell" aria-labelledby="cforex-hero-title">
			<div class="hero__content">
				<p class="eyebrow"><span class="eyebrow__dot"></span><?php echo esc_html( $t['eyebrow'] ); ?></p>
				<h1 id="cforex-hero-title"><?php echo esc_html( $t['title_a'] ); ?><br><span><?php echo esc_html( $t['title_b'] ); ?></span></h1>
				<p class="hero__intro"><?php echo esc_html( $t['intro'] ); ?></p>
				<div class="hero__actions">
					<a class="button button--primary" href="<?php echo esc_url( $buy_url ); ?>"><?php echo esc_html( $t['primary'] ); ?><span aria-hidden="true">↗</span></a>
					<a class="button button--ghost" href="#bundle"><?php echo esc_html( $t['secondary'] ); ?></a>
				</div>
				<div class="hero__trust"><span class="trust-mark">✳</span><span><?php echo esc_html( $t['status'] ); ?></span><span class="trust-divider"></span><span><?php echo esc_html( $t['soon'] ); ?></span></div>
			</div>
			<div class="hero__visual" aria-label="<?php echo esc_attr( $t['visual_caption'] ); ?>">
				<div class="visual-glow"></div>
				<div class="terminal-card">
					<div class="terminal-card__top"><div class="terminal-dots"><i></i><i></i><i></i></div><span><?php echo esc_html( $t['visual_label'] ); ?></span><b>MT5</b></div>
					<div class="terminal-card__body">
						<div class="chart-meta"><span><?php echo esc_html( $t['market'] ); ?></span><strong>EURUSD <small>· H1</small></strong></div>
						<svg class="market-chart" viewBox="0 0 540 260" role="img" aria-label="Decorative market chart illustration" preserveAspectRatio="none">
							<defs><linearGradient id="cforex-area" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#c7f36b" stop-opacity=".25"/><stop offset="1" stop-color="#c7f36b" stop-opacity="0"/></linearGradient></defs>
							<g class="chart-grid"><path d="M0 45H540M0 95H540M0 145H540M0 195H540M60 0V260M160 0V260M260 0V260M360 0V260M460 0V260"/></g>
							<path class="chart-area" d="M0 205 C35 190 45 212 70 180 S110 145 135 166 S170 183 195 130 S230 158 250 120 S290 85 315 112 S350 145 375 98 S410 70 435 90 S475 32 500 55 S520 40 540 22 V260H0Z"/>
							<path class="chart-line" d="M0 205 C35 190 45 212 70 180 S110 145 135 166 S170 183 195 130 S230 158 250 120 S290 85 315 112 S350 145 375 98 S410 70 435 90 S475 32 500 55 S520 40 540 22"/>
							<path class="chart-dash" d="M0 122H540"/><circle cx="500" cy="55" r="5" class="chart-point"/>
						</svg>
						<div class="chart-footer"><span><?php echo esc_html( $t['trend'] ); ?><b class="positive">↗</b></span><span><?php echo esc_html( $t['signal'] ); ?><b>●</b></span></div>
					</div>
					<div class="terminal-float terminal-float--left"><span class="float-icon">✧</span><span><?php echo esc_html( $t['risk'] ); ?><b><?php echo esc_html( $t['ready'] ); ?></b></span></div>
					<div class="terminal-float terminal-float--right"><span class="float-dot"></span><span> CFOREX <b>MT5 TOOLKIT</b></span></div>
				</div>
				<p class="visual-caption"><?php echo esc_html( $t['visual_caption'] ); ?></p>
			</div>
		</section>

		<section class="signal-strip shell" aria-label="CFOREX bundle summary">
			<div><span class="signal-strip__icon">01</span><p><?php echo esc_html( $t['metric_one'] ); ?></p></div>
			<div><span class="signal-strip__icon">02</span><p><?php echo esc_html( $t['metric_two'] ); ?></p></div>
			<div><span class="signal-strip__icon">03</span><p><?php echo esc_html( $t['metric_three'] ); ?></p></div>
		</section>

		<section id="bundle" class="section shell bundle-section">
			<div class="section-heading"><p class="eyebrow"><?php echo esc_html( $t['products_eyebrow'] ); ?></p><h2><?php echo esc_html( $t['products_title'] ); ?></h2><p><?php echo esc_html( $t['products_intro'] ); ?></p></div>
			<div class="bundle-grid">
				<article class="bundle-card bundle-card--main"><div class="bundle-card__number">01 / <?php echo esc_html( $t['card_one_tag'] ); ?></div><div class="bundle-icon bundle-icon--chart"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M7 37V11M7 37H42M13 29l8-9 7 5 12-15"/><path d="M32 10h8v8"/></svg></div><h3><?php echo esc_html( $t['indicator_title'] ); ?></h3><p><?php echo esc_html( $t['indicator_text'] ); ?></p><span class="bundle-card__tag"><?php echo esc_html( $t['chip_one'] ); ?></span></article>
				<article class="bundle-card"><div class="bundle-card__number">02 / <?php echo esc_html( $t['card_two_tag'] ); ?></div><div class="bundle-icon bundle-icon--bot"><svg viewBox="0 0 48 48" aria-hidden="true"><rect x="8" y="13" width="32" height="25" rx="8"/><path d="M24 13V7m-5 0h10M16 25h.01M32 25h.01M18 32h12"/></svg></div><h3><?php echo esc_html( $t['ea_title'] ); ?></h3><p><?php echo esc_html( $t['ea_text'] ); ?></p><span class="bundle-card__tag"><?php echo esc_html( $t['chip_two'] ); ?></span></article>
				<article class="bundle-card"><div class="bundle-card__number">03 / <?php echo esc_html( $t['card_three_tag'] ); ?></div><div class="bundle-icon bundle-icon--update"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M39 21a15 15 0 0 0-26-8L8 18m0-9v9h9M9 27a15 15 0 0 0 26 8l5-5m0 9v-9h-9"/></svg></div><h3><?php echo esc_html( $t['updates_title'] ); ?></h3><p><?php echo esc_html( $t['updates_text'] ); ?></p><span class="bundle-card__tag"><?php echo esc_html( $t['chip_three'] ); ?></span></article>
			</div>
			<div class="bundle-summary"><div><span class="bundle-summary__label"><?php echo esc_html( $t['bundle_label'] ); ?></span><strong><?php echo wp_kses_post( $price_html ); ?></strong><small><?php echo esc_html( $t['soon'] ); ?></small></div><a class="button button--primary" href="<?php echo esc_url( $buy_url ); ?>"><?php echo esc_html( $t['primary'] ); ?><span aria-hidden="true">↗</span></a></div>
		</section>

		<section id="features" class="section feature-section"><div class="shell"><div class="section-heading section-heading--center"><p class="eyebrow"><?php echo esc_html( $t['features_eyebrow'] ); ?></p><h2><?php echo esc_html( $t['features_title'] ); ?></h2></div><div class="feature-grid">
			<article class="feature-card"><span class="feature-card__icon">⌘</span><h3><?php echo esc_html( $t['feature_one_title'] ); ?></h3><p><?php echo esc_html( $t['feature_one_text'] ); ?></p></article>
			<article class="feature-card"><span class="feature-card__icon">◈</span><h3><?php echo esc_html( $t['feature_two_title'] ); ?></h3><p><?php echo esc_html( $t['feature_two_text'] ); ?></p></article>
			<article class="feature-card"><span class="feature-card__icon">↗</span><h3><?php echo esc_html( $t['feature_three_title'] ); ?></h3><p><?php echo esc_html( $t['feature_three_text'] ); ?></p></article>
		</div></div></section>

		<section id="payment" class="section shell payment-section"><div class="payment-panel"><div class="payment-panel__content"><p class="eyebrow"><?php echo esc_html( $t['payment_eyebrow'] ); ?></p><h2><?php echo esc_html( $t['payment_title'] ); ?></h2><p><?php echo esc_html( $t['payment_text'] ); ?></p><div class="payment-note"><span>✓</span><?php echo esc_html( $t['payment_note'] ); ?></div></div><div class="network-list"><div class="network-item"><span class="network-symbol network-symbol--tron">T</span><span><?php echo esc_html( $t['network_tron'] ); ?></span><b>USDT</b></div><div class="network-item"><span class="network-symbol network-symbol--eth">Ξ</span><span><?php echo esc_html( $t['network_eth'] ); ?></span><b>USDT</b></div><div class="network-item"><span class="network-symbol network-symbol--bsc">◆</span><span><?php echo esc_html( $t['network_bsc'] ); ?></span><b>USDT</b></div></div></div></section>

		<section id="faq" class="section shell faq-section"><div class="section-heading"><p class="eyebrow"><?php echo esc_html( $t['faq_eyebrow'] ); ?></p><h2><?php echo esc_html( $t['faq_title'] ); ?></h2></div><div class="faq-list">
			<details><summary><?php echo esc_html( $t['faq_q1'] ); ?><span>+</span></summary><p><?php echo esc_html( $t['faq_a1'] ); ?></p></details>
			<details><summary><?php echo esc_html( $t['faq_q2'] ); ?><span>+</span></summary><p><?php echo esc_html( $t['faq_a2'] ); ?></p></details>
			<details><summary><?php echo esc_html( $t['faq_q3'] ); ?><span>+</span></summary><p><?php echo esc_html( $t['faq_a3'] ); ?></p></details>
			<details><summary><?php echo esc_html( $t['faq_q4'] ); ?><span>+</span></summary><p><?php echo esc_html( $t['faq_a4'] ); ?></p></details>
		</div></section>

		<section class="section shell final-cta"><div class="final-cta__inner"><div><p class="eyebrow"><?php echo esc_html( $t['eyebrow'] ); ?></p><h2><?php echo esc_html( $t['cta_title'] ); ?></h2><p><?php echo esc_html( $t['cta_text'] ); ?></p></div><a class="button button--primary" href="<?php echo esc_url( $buy_url ); ?>"><?php echo esc_html( $t['primary'] ); ?><span aria-hidden="true">↗</span></a></div></section>
		<p class="risk-disclaimer shell"><?php echo esc_html( $t['footer_note'] ); ?> <?php echo esc_html( $t['faq_a4'] ); ?></p>
	</main>
	<?php
	return ob_get_clean();
}
add_shortcode( 'cforex_homepage', 'cforex_render_homepage' );

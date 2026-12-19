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

	// A Latin UI family and a native Persian typeface keep all storefront languages consistent.
	wp_enqueue_style(
		'cforex-font-inter',
		'https://fonts.bunny.net/css?family=Inter:400,500,600,700,800,900&display=swap',
		array(),
		null
	);
	wp_enqueue_style(
		'cforex-font-vazirmatn',
		'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css',
		array(),
		'33.003'
	);
	wp_enqueue_style(
		'cforex-theme',
		get_theme_file_uri( 'assets/css/site.css' ),
		array( 'cforex-font-inter', 'cforex-font-vazirmatn' ),
		$version
	);
	wp_enqueue_script( 'cforex-theme', get_theme_file_uri( 'assets/js/site.js' ), array(), $version, true );
}
add_action( 'wp_enqueue_scripts', 'cforex_theme_assets' );

/** Establish early connections to the font providers without changing wp-admin typography. */
function cforex_theme_font_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = array(
			'href'        => 'https://fonts.bunny.net',
			'crossorigin' => 'anonymous',
		);
		$urls[] = array(
			'href'        => 'https://cdn.jsdelivr.net',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'cforex_theme_font_resource_hints', 10, 2 );

/** Add semantic body classes without forcing text direction. */
function cforex_theme_body_classes( $classes ) {
	$classes[] = 'cforex-site';
	if ( function_exists( 'pll_current_language' ) ) {
		$classes[] = 'cforex-lang-' . sanitize_html_class( pll_current_language( 'slug' ) );
	}
	return $classes;
}
add_filter( 'body_class', 'cforex_theme_body_classes' );

/** Resolve the storefront language without changing the WordPress dashboard locale. */
function cforex_theme_language() {
	$language = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : 'fa';
	$language = $language ? sanitize_key( $language ) : 'fa';
	return in_array( $language, array( 'fa', 'en', 'de' ), true ) ? $language : 'en';
}

/** Resolve a CFOREX-managed page for the active public language. */
function cforex_theme_page_url( $page_key, $fallback = '' ) {
	$language = cforex_theme_language();
	if ( class_exists( 'CFOREX_Site_Setup' ) ) {
		$map = CFOREX_Site_Setup::get_page_map();
		$page_id = ! empty( $map[ $language ][ $page_key ] ) ? absint( $map[ $language ][ $page_key ] ) : 0;
		if ( ! $page_id && ! empty( $map['fa'][ $page_key ] ) && function_exists( 'pll_get_post' ) ) {
			$page_id = absint( pll_get_post( absint( $map['fa'][ $page_key ] ), $language ) );
		}
		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			return get_permalink( $page_id );
		}
	}
	return $fallback ? $fallback : home_url( '/' );
}

/** Build translated links that work from every page and follow the active Polylang home URL. */
function cforex_theme_navigation() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array( 'خانه', 'بسته ابزارها', 'ویژگی‌ها', 'پرداخت', 'سؤالات' ),
		'de' => array( 'Startseite', 'Bundle', 'Vorteile', 'Zahlung', 'FAQ' ),
		'en' => array( 'Home', 'Bundle', 'Features', 'Payment', 'FAQ' ),
	);
	$labels = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];
	$home = function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
	$product = cforex_theme_page_url( 'product', $home . '#bundle' );
	$faq = cforex_theme_page_url( 'faq', $home . '#faq' );
	$links = array(
		array( $home, $labels[0] ),
		array( $product, $labels[1] ),
		array( $home . '#features', $labels[2] ),
		array( $home . '#payment', $labels[3] ),
		array( $faq, $labels[4] ),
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
		'fa' => array( 'حریم خصوصی', 'شرایط استفاده', 'بازپرداخت', 'بیانیه ریسک', 'تماس' ),
		'en' => array( 'Privacy', 'Terms', 'Refunds', 'Risk disclosure', 'Contact' ),
		'de' => array( 'Datenschutz', 'AGB', 'Erstattung', 'Risikohinweis', 'Kontakt' ),
	);
	$labels = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];
	$keys = array( 'privacy-policy', 'terms', 'refund-policy', 'risk-disclosure', 'contact' );
	$links = array();
	foreach ( $keys as $index => $key ) {
		$url = cforex_theme_page_url( $key );
		if ( ! $url ) {
			continue;
		}
		$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $labels[ $index ] ) . '</a>';
	}
	if ( empty( $links ) ) {
		return '';
	}
	return '<nav class="footer-links" aria-label="' . esc_attr__( 'Legal and support links', 'cforex' ) . '">' . implode( '<span aria-hidden="true">·</span>', $links ) . '</nav>';
}
add_shortcode( 'cforex_footer_links', 'cforex_theme_footer_links' );

/** Return the localized copy dictionary used by the editable homepage renderer. */
function cforex_theme_home_copy() {
	$copy = array(
		'en' => array(
			'eyebrow' => 'CFOREX · METATRADER 5 TOOLKIT', 'title_a' => 'A more structured', 'title_b' => 'way to trade.',
			'intro' => 'Bring chart analysis and execution into one MT5 workflow with a coordinated suite of trading indicators and a dedicated Expert Advisor.',
			'primary' => 'Get the complete bundle', 'view_bundle' => 'Explore the bundle', 'secondary' => 'Explore what is included', 'status' => 'Designed for MetaTrader 5',
			'visual_label' => 'MARKET ANALYSIS WORKSPACE', 'visual_caption' => 'A unified view of your trading workflow', 'market' => 'MARKET STRUCTURE', 'trend' => 'Trend context', 'signal' => 'Analysis tools', 'risk' => 'Trading framework', 'ready' => 'Integrated MT5 toolkit',
			'trust_secondary' => 'Indicators and one Expert Advisor', 'metric_one' => 'One complete bundle', 'metric_two' => 'Indicators + Expert Advisor', 'metric_three' => 'MetaTrader 5',
			'card_one_tag' => 'INDICATORS', 'card_two_tag' => 'AUTOMATION', 'card_three_tag' => 'ONE PRODUCT', 'bundle_label' => 'CFOREX · COMPLETE MT5 BUNDLE',
			'chip_one' => 'MetaTrader 5', 'chip_two' => 'EXPERT ADVISOR', 'chip_three' => 'INTEGRATED PACKAGE',
			'products_eyebrow' => 'ONE COMPLETE MT5 TOOLKIT', 'products_title' => 'Analysis tools and automation, brought together.',
			'products_intro' => 'A complete MetaTrader 5 package combining a coordinated indicator suite and one Expert Advisor. The components are brought together in one product for a consistent trading workflow.',
			'indicator_title' => 'Indicator suite', 'indicator_text' => 'A coordinated collection of technical-analysis tools designed to bring essential chart analysis into one MetaTrader 5 environment.',
			'ea_title' => 'Expert Advisor', 'ea_text' => 'A dedicated automated-trading component designed to complement the indicator suite within the same MetaTrader 5 workflow.',
			'updates_title' => 'One complete package', 'updates_text' => 'The complete toolkit is offered as one product, with a straightforward purchase and protected digital delivery.',
			'features_eyebrow' => 'BUILT AS ONE ECOSYSTEM', 'features_title' => 'A coherent toolkit for MetaTrader 5.',
			'feature_one_title' => 'Coordinated by design', 'feature_one_text' => 'The indicators and Expert Advisor are assembled into one product, with a consistent setup and a unified MT5 workflow.',
			'feature_two_title' => 'Secure digital delivery', 'feature_two_text' => 'Orders are recorded by the store and download access is granted after payment verification.',
			'feature_three_title' => 'Made for MetaTrader 5', 'feature_three_text' => 'Keep chart analysis and automated trading tools within the MetaTrader 5 platform you already use.',
			'payment_eyebrow' => 'USDT CHECKOUT', 'payment_title' => 'Pay in USDT. Select your network.',
			'payment_text' => 'Choose Tether on TRON, Ethereum or BNB Smart Chain at checkout. Before sending, make sure your wallet uses the exact network shown on the payment invoice.',
			'network_tron' => 'TRON · TRC20', 'network_eth' => 'ETHEREUM · ERC20', 'network_bsc' => 'BNB SMART CHAIN · BEP20',
			'payment_note' => 'Downloads are released only after the payment has been verified.',
			'faq_eyebrow' => 'PRODUCT & PURCHASE', 'faq_title' => 'Questions, answered.',
			'faq_q1' => 'What is included in the CFOREX bundle?', 'faq_a1' => 'The bundle brings together the CFOREX indicator suite and one Expert Advisor for MetaTrader 5, delivered as one complete digital product.',
			'faq_q2' => 'Which platform do I need?', 'faq_a2' => 'The tools are designed for MetaTrader 5. Product documentation covers installation and the essential steps for getting started.',
			'faq_q3' => 'How do I pay with USDT?', 'faq_a3' => 'Select TRC20, ERC20 or BNB Smart Chain (BEP20) at checkout, then pay the invoice using the same network in your wallet. Sending through a different network or with a different asset may result in a loss of funds.',
			'faq_q4' => 'Does CFOREX guarantee trading profits?', 'faq_a4' => 'No. Trading involves substantial risk. CFOREX provides software tools, not investment advice or guaranteed outcomes. Past performance does not predict future results.',
			'cta_title' => 'Bring more structure to your trading workflow.', 'cta_text' => 'Explore the CFOREX MT5 toolkit: a coordinated indicator suite and one Expert Advisor, combined in a single complete product.',
			'footer_note' => 'CFOREX provides trading software, not investment advice.', 'summary_value' => 'Indicators + Expert Advisor', 'summary_detail' => 'One integrated product · MetaTrader 5',
		),
		'fa' => array(
			'eyebrow' => 'CFOREX · مجموعه ابزارهای متاتریدر ۵', 'title_a' => 'تحلیل منسجم‌تر،', 'title_b' => 'معامله هدفمندتر.',
			'intro' => 'مجموعه‌ای یکپارچه برای متاتریدر ۵ که ابزارهای تحلیل نمودار و یک اکسپرت معاملاتی را در قالب یک بسته کامل گرد هم می‌آورد.',
			'primary' => 'دریافت بسته کامل', 'view_bundle' => 'مشاهده بسته', 'secondary' => 'آشنایی با محتویات', 'status' => 'طراحی‌شده برای MetaTrader 5',
			'visual_label' => 'محیط تحلیل بازار', 'visual_caption' => 'نمایی یکپارچه از جریان تحلیل و معامله', 'market' => 'ساختار بازار', 'trend' => 'بررسی روند', 'signal' => 'ابزارهای تحلیل', 'risk' => 'چارچوب معاملاتی', 'ready' => 'مجموعه یکپارچه MT5',
			'trust_secondary' => 'مجموعه اندیکاتورها و یک اکسپرت', 'metric_one' => 'یک بسته کامل', 'metric_two' => 'اندیکاتورها و اکسپرت', 'metric_three' => 'ویژه متاتریدر ۵',
			'card_one_tag' => 'اندیکاتورها', 'card_two_tag' => 'معامله خودکار', 'card_three_tag' => 'یک محصول کامل', 'bundle_label' => 'بسته جامع CFOREX برای MT5',
			'chip_one' => 'متاتریدر ۵', 'chip_two' => 'اکسپرت معاملاتی', 'chip_three' => 'بسته یکپارچه',
			'products_eyebrow' => 'یک مجموعه کامل برای MT5', 'products_title' => 'ابزارهای تحلیل و معامله خودکار، در کنار هم.',
			'products_intro' => 'بسته کامل CFOREX برای متاتریدر ۵، مجموعه‌ای هماهنگ از اندیکاتورها را در کنار یک اکسپرت معاملاتی ارائه می‌کند؛ یک محصول یکپارچه برای تجربه‌ای منظم‌تر در تحلیل و معامله.',
			'indicator_title' => 'مجموعه اندیکاتورها', 'indicator_text' => 'مجموعه‌ای هماهنگ از ابزارهای تحلیل تکنیکال که ابزارهای ضروری بررسی نمودار را در یک محیط متاتریدر ۵ گرد هم می‌آورد.',
			'ea_title' => 'اکسپرت معاملاتی', 'ea_text' => 'اکسپرت معاملاتی اختصاصی که در کنار مجموعه اندیکاتورها، قابلیت معامله خودکار را در همان محیط متاتریدر ۵ فراهم می‌کند.',
			'updates_title' => 'یک بسته کامل', 'updates_text' => 'تمام اجزای مجموعه در قالب یک محصول واحد ارائه می‌شوند؛ با فرایند خرید مشخص و تحویل دیجیتال محافظت‌شده.',
			'features_eyebrow' => 'یک مجموعه هماهنگ', 'features_title' => 'ابزارهای یکپارچه برای متاتریدر ۵.',
			'feature_one_title' => 'هماهنگ در طراحی', 'feature_one_text' => 'اندیکاتورها و اکسپرت در قالب یک محصول واحد و با ساختار و راه‌اندازی هماهنگ برای MT5 ارائه شده‌اند.',
			'feature_two_title' => 'تحویل دیجیتال امن', 'feature_two_text' => 'سفارش‌ها در فروشگاه ثبت می‌شوند و دسترسی به فایل‌ها پس از تأیید پرداخت فراهم خواهد شد.',
			'feature_three_title' => 'ویژه MetaTrader 5', 'feature_three_text' => 'ابزارهای تحلیل نمودار و معامله خودکار را در همان پلتفرم MetaTrader 5 در اختیار داشته باشید.',
			'payment_eyebrow' => 'پرداخت با تتر', 'payment_title' => 'پرداخت با USDT؛ انتخاب شبکه با شماست.',
			'payment_text' => 'در زمان پرداخت می‌توانید تتر را روی شبکه ترون، اتریوم یا BNB Smart Chain انتخاب کنید. پیش از ارسال، شبکه کیف پول را با شبکه درج‌شده در فاکتور تطبیق دهید.',
			'network_tron' => 'ترون · TRC20', 'network_eth' => 'اتریوم · ERC20', 'network_bsc' => 'BNB اسمارت چین · BEP20',
			'payment_note' => 'دسترسی به فایل‌ها فقط پس از تأیید پرداخت فعال می‌شود.',
			'faq_eyebrow' => 'محصول و خرید', 'faq_title' => 'پاسخ پرسش‌های شما.',
			'faq_q1' => 'در بسته CFOREX چه چیزهایی وجود دارد؟', 'faq_a1' => 'این بسته شامل مجموعه اندیکاتورهای CFOREX و یک اکسپرت معاملاتی برای متاتریدر ۵ است که به‌صورت یک محصول دیجیتال کامل ارائه می‌شود.',
			'faq_q2' => 'برای استفاده به چه پلتفرمی نیاز دارم؟', 'faq_a2' => 'ابزارها برای MetaTrader 5 طراحی شده‌اند. راهنمای محصول، مراحل نصب و شروع استفاده را توضیح می‌دهد.',
			'faq_q3' => 'پرداخت با تتر چگونه انجام می‌شود؟', 'faq_a3' => 'در زمان پرداخت یکی از شبکه‌های TRC20، ERC20 یا BNB Smart Chain (BEP20) را انتخاب کنید و فاکتور را با همان شبکه در کیف پول خود بپردازید. ارسال دارایی با شبکه یا ارز اشتباه ممکن است باعث از دست رفتن وجه شود.',
			'faq_q4' => 'آیا CFOREX سود معاملات را تضمین می‌کند؟', 'faq_a4' => 'خیر. معامله‌گری با ریسک قابل‌توجه همراه است. CFOREX ابزار نرم‌افزاری ارائه می‌کند، نه توصیه سرمایه‌گذاری یا تضمین نتیجه. عملکرد گذشته تضمینی برای نتایج آینده نیست.',
			'cta_title' => 'جریان معاملاتی خود را منظم‌تر کنید.', 'cta_text' => 'مجموعه CFOREX برای متاتریدر ۵ را بررسی کنید؛ مجموعه‌ای هماهنگ از اندیکاتورها و یک اکسپرت معاملاتی در قالب یک محصول کامل.',
			'footer_note' => 'CFOREX ارائه‌دهنده ابزار نرم‌افزاری است، نه توصیه سرمایه‌گذاری.', 'summary_value' => 'اندیکاتورها + اکسپرت معاملاتی', 'summary_detail' => 'یک محصول یکپارچه · متاتریدر ۵',
		),
		'de' => array(
			'eyebrow' => 'CFOREX · METATRADER-5-TOOLKIT', 'title_a' => 'Strukturierter', 'title_b' => 'am Markt handeln.',
			'intro' => 'Verbinden Sie Chartanalyse und Handelsausführung in einem MT5-Workflow – mit einem abgestimmten Indikatorenpaket und einem Expert Advisor.',
			'primary' => 'Komplettes Bundle kaufen', 'view_bundle' => 'Bundle entdecken', 'secondary' => 'Inhalte ansehen', 'status' => 'Für MetaTrader 5 entwickelt',
			'visual_label' => 'MARKTANALYSE-ARBEITSPLATZ', 'visual_caption' => 'Ein integrierter Blick auf Ihren Trading-Workflow', 'market' => 'MARKTSTRUKTUR', 'trend' => 'Trendkontext', 'signal' => 'Analysetools', 'risk' => 'Trading-Rahmen', 'ready' => 'Integriertes MT5-Toolkit',
			'trust_secondary' => 'Indikatoren und ein Expert Advisor', 'metric_one' => 'Ein komplettes Bundle', 'metric_two' => 'Indikatoren + Expert Advisor', 'metric_three' => 'MetaTrader 5',
			'card_one_tag' => 'INDIKATOREN', 'card_two_tag' => 'AUTOMATISIERUNG', 'card_three_tag' => 'EIN PRODUKT', 'bundle_label' => 'CFOREX · KOMPLETTES MT5-BUNDLE',
			'chip_one' => 'MetaTrader 5', 'chip_two' => 'EXPERT ADVISOR', 'chip_three' => 'INTEGRIERTES PAKET',
			'products_eyebrow' => 'EIN KOMPLETTES MT5-TOOLKIT', 'products_title' => 'Analyse und Automatisierung in einem Paket.',
			'products_intro' => 'Das vollständige CFOREX-Paket für MetaTrader 5 vereint eine abgestimmte Indikatorensammlung und einen Expert Advisor in einem Produkt – für einen klar strukturierten Trading-Workflow.',
			'indicator_title' => 'Indikatorenpaket', 'indicator_text' => 'Eine abgestimmte Sammlung technischer Analysewerkzeuge, die wichtige Chartanalysen in einer MetaTrader-5-Umgebung zusammenführt.',
			'ea_title' => 'Expert Advisor', 'ea_text' => 'Ein dedizierter Expert Advisor, der das Indikatorenpaket ergänzt und automatisierte Handelsfunktionen in derselben MetaTrader-5-Umgebung bereitstellt.',
			'updates_title' => 'Ein vollständiges Paket', 'updates_text' => 'Das gesamte Toolkit wird als ein Produkt angeboten – mit einem klaren Kaufprozess und geschützter digitaler Bereitstellung.',
			'features_eyebrow' => 'EIN ABGESTIMMTES ÖKOSYSTEM', 'features_title' => 'Ein durchdachtes Toolkit für MetaTrader 5.',
			'feature_one_title' => 'Aufeinander abgestimmt', 'feature_one_text' => 'Indikatoren und Expert Advisor sind als ein Produkt mit einheitlicher Struktur und einem abgestimmten MT5-Workflow zusammengestellt.',
			'feature_two_title' => 'Sichere digitale Bereitstellung', 'feature_two_text' => 'Bestellungen werden im Shop verwaltet. Der Download wird nach erfolgreicher Zahlungsprüfung freigeschaltet.',
			'feature_three_title' => 'Für MetaTrader 5', 'feature_three_text' => 'Chartanalyse und automatisierte Handelswerkzeuge innerhalb der MetaTrader-5-Plattform, die Sie bereits verwenden.',
			'payment_eyebrow' => 'USDT-ZAHLUNG', 'payment_title' => 'Mit USDT bezahlen. Netzwerk auswählen.',
			'payment_text' => 'Wählen Sie Tether auf TRON, Ethereum oder BNB Smart Chain. Achten Sie vor dem Senden darauf, dass das Wallet-Netzwerk exakt mit dem Zahlungsbeleg übereinstimmt.',
			'network_tron' => 'TRON · TRC20', 'network_eth' => 'ETHEREUM · ERC20', 'network_bsc' => 'BNB SMART CHAIN · BEP20',
			'payment_note' => 'Downloads werden erst nach erfolgreicher Zahlungsprüfung freigeschaltet.',
			'faq_eyebrow' => 'PRODUKT & KAUF', 'faq_title' => 'Häufige Fragen. Klar beantwortet.',
			'faq_q1' => 'Was ist im CFOREX-Bundle enthalten?', 'faq_a1' => 'Das Bundle umfasst das CFOREX-Indikatorenpaket und einen Expert Advisor für MetaTrader 5 – zusammen als ein vollständiges digitales Produkt.',
			'faq_q2' => 'Welche Plattform benötige ich?', 'faq_a2' => 'Die Tools sind für MetaTrader 5 entwickelt. Die Produktdokumentation erläutert Installation und erste Schritte.',
			'faq_q3' => 'Wie bezahle ich mit USDT?', 'faq_a3' => 'Wählen Sie im Checkout TRC20, ERC20 oder BNB Smart Chain (BEP20) und bezahlen Sie mit demselben Netzwerk in Ihrer Wallet. Eine Zahlung mit einem anderen Netzwerk oder Asset kann zum Verlust der Mittel führen.',
			'faq_q4' => 'Garantiert CFOREX Handelsgewinne?', 'faq_a4' => 'Nein. Der Handel ist mit erheblichen Risiken verbunden. CFOREX stellt Softwarewerkzeuge bereit, keine Anlageberatung und keine garantierten Ergebnisse. Vergangene Leistungen sind kein Indikator für zukünftige Ergebnisse.',
			'cta_title' => 'Bringen Sie mehr Struktur in Ihren Trading-Workflow.', 'cta_text' => 'Entdecken Sie das CFOREX-MT5-Toolkit: ein abgestimmtes Indikatorenpaket und ein Expert Advisor – vereint in einem vollständigen Produkt.',
			'footer_note' => 'CFOREX bietet Trading-Software, keine Anlageberatung.', 'summary_value' => 'Indikatoren + Expert Advisor', 'summary_detail' => 'Ein integriertes Produkt · MetaTrader 5',
		),
	);
		return isset( $copy[ $language ] ) ? $copy[ $language ] : $copy['en'];
}

/** Render a compact copyright line in the public storefront language. */
function cforex_theme_footer_copy() {
	$language = cforex_theme_language();
	$messages = array(
		'fa' => 'تمامی حقوق محفوظ است.',
		'en' => 'All rights reserved.',
		'de' => 'Alle Rechte vorbehalten.',
	);
	$message = isset( $messages[ $language ] ) ? $messages[ $language ] : $messages['en'];
	return '<p class="footer-copy">© ' . esc_html( wp_date( 'Y' ) ) . ' CFOREX. ' . esc_html( $message ) . '</p>';
}
add_shortcode( 'cforex_footer_copy', 'cforex_theme_footer_copy' );

/** Render the complete CFOREX product landing page. */
function cforex_render_homepage() {
	$t = cforex_theme_home_copy();
	$buy_url = function_exists( 'cforex_core_get_bundle_url' ) ? cforex_core_get_bundle_url() : '#bundle';
	$price_html = function_exists( 'cforex_core_get_bundle_price_html' ) ? cforex_core_get_bundle_price_html() : '';
	$purchase_available = '#bundle' !== $buy_url && '' !== trim( wp_strip_all_tags( $price_html ) );
	$primary_label = $purchase_available ? $t['primary'] : $t['view_bundle'];
	ob_start();
	?>
	<main id="main-content" class="cforex-home">
		<section class="hero shell" aria-labelledby="cforex-hero-title">
			<div class="hero__content">
				<p class="eyebrow"><span class="eyebrow__dot"></span><?php echo esc_html( $t['eyebrow'] ); ?></p>
				<h1 id="cforex-hero-title"><?php echo esc_html( $t['title_a'] ); ?><br><span><?php echo esc_html( $t['title_b'] ); ?></span></h1>
				<p class="hero__intro"><?php echo esc_html( $t['intro'] ); ?></p>
				<div class="hero__actions">
					<a class="button button--primary" href="<?php echo esc_url( $buy_url ); ?>"><?php echo esc_html( $primary_label ); ?><span aria-hidden="true">↗</span></a>
					<a class="button button--ghost" href="#bundle"><?php echo esc_html( $t['secondary'] ); ?></a>
				</div>
				<div class="hero__trust"><span class="trust-mark">✳</span><span><?php echo esc_html( $t['status'] ); ?></span><span class="trust-divider"></span><span><?php echo esc_html( $t['trust_secondary'] ); ?></span></div>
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
			<div class="bundle-summary"><div><span class="bundle-summary__label"><?php echo esc_html( $t['bundle_label'] ); ?></span><strong><?php echo $purchase_available ? wp_kses_post( $price_html ) : esc_html( $t['summary_value'] ); ?></strong><small><?php echo esc_html( $t['summary_detail'] ); ?></small></div><a class="button button--primary" href="<?php echo esc_url( $buy_url ); ?>"><?php echo esc_html( $primary_label ); ?><span aria-hidden="true">↗</span></a></div>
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

		<section class="section shell final-cta"><div class="final-cta__inner"><div><p class="eyebrow"><?php echo esc_html( $t['eyebrow'] ); ?></p><h2><?php echo esc_html( $t['cta_title'] ); ?></h2><p><?php echo esc_html( $t['cta_text'] ); ?></p></div><a class="button button--primary" href="<?php echo esc_url( $buy_url ); ?>"><?php echo esc_html( $primary_label ); ?><span aria-hidden="true">↗</span></a></div></section>
		<p class="risk-disclaimer shell"><?php echo esc_html( $t['footer_note'] ); ?> <?php echo esc_html( $t['faq_a4'] ); ?></p>
	</main>
	<?php
	return ob_get_clean();
}
add_shortcode( 'cforex_homepage', 'cforex_render_homepage' );

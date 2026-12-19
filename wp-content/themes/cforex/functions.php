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
	$version  = wp_get_theme()->get( 'Version' );
	$css_path = get_theme_file_path( 'assets/css/site.css' );
	$js_path  = get_theme_file_path( 'assets/js/site.js' );
	$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : $version;
	$js_ver   = file_exists( $js_path ) ? (string) filemtime( $js_path ) : $version;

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
		'cforex-regional-fonts',
		'https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700;800&family=Noto+Sans+JP:wght@400;500;600;700;800&family=Noto+Sans+KR:wght@400;500;600;700;800&family=Noto+Sans+SC:wght@400;500;600;700;800&family=Noto+Sans+Thai:wght@400;500;600;700;800&display=swap',
		array(),
		null
	);
	wp_enqueue_style(
		'cforex-theme',
		get_theme_file_uri( 'assets/css/site.css' ),
		array( 'cforex-font-inter', 'cforex-font-vazirmatn', 'cforex-regional-fonts' ),
		$css_ver
	);
	wp_enqueue_script( 'cforex-theme', get_theme_file_uri( 'assets/js/site.js' ), array(), $js_ver, true );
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
		$urls[] = array(
			'href'        => 'https://fonts.googleapis.com',
		);
		$urls[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'cforex_theme_font_resource_hints', 10, 2 );

/** Improve WordPress administration typography without altering the user's dashboard language. */
function cforex_theme_admin_typography() {
	$font_url = 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Arabic:wght@400;500;600;700;800&family=Noto+Sans+KR:wght@400;500;600;700;800&family=Noto+Sans+Thai:wght@400;500;600;700;800&family=Vazirmatn:wght@400;500;600;700;800&display=swap';
	wp_enqueue_style( 'cforex-admin-fonts', $font_url, array(), '2.2.0' );
	$css = '
		body.wp-admin, .wp-admin #wpwrap, .wp-admin button, .wp-admin input, .wp-admin select, .wp-admin textarea,
		.wp-admin .button, .wp-admin .notice, .wp-admin .wrap, .wp-admin .components-editor-notices__snackbar {
			font-family: Inter, Vazirmatn, Tahoma, "Segoe UI", sans-serif;
			font-size: 14px;
			line-height: 1.65;
		}
		.wp-admin .wrap > h1, .wp-admin .wrap > h2 { font-weight: 750; letter-spacing: -.025em; }
		.wp-admin .wrap > h1 { font-size: 26px; line-height: 1.35; }
		.wp-admin input[type="text"], .wp-admin input[type="email"], .wp-admin input[type="password"],
		.wp-admin input[type="search"], .wp-admin input[type="url"], .wp-admin input[type="number"],
		.wp-admin select, .wp-admin textarea { min-height: 36px; font-size: 14px; }
		.wp-admin .button { min-height: 34px; padding-inline: 12px; font-weight: 600; }
		.wp-admin .cforex-admin-wrap, .wp-admin .cforex-admin-wrap button,
		.wp-admin .cforex-admin-wrap input, .wp-admin .cforex-admin-wrap select,
		.wp-admin .cforex-admin-wrap textarea, .wp-admin .cforex-admin-wrap table {
			font-family: Vazirmatn, Tahoma, "Segoe UI", sans-serif;
			font-size: 14px;
			line-height: 1.8;
		}
		.wp-admin .cforex-admin-wrap .cforex-admin-hero h1 { font-size: 27px; line-height: 1.5; }
		.wp-admin .cforex-admin-wrap .cforex-admin-hero p:not(.cforex-admin-kicker),
		.wp-admin .cforex-admin-wrap .cforex-panel-heading p,
		.wp-admin .cforex-admin-wrap .cforex-admin-steps small,
		.wp-admin .cforex-admin-wrap .cforex-quick-links small,
		.wp-admin .cforex-admin-wrap .cforex-warning,
		.wp-admin .cforex-admin-wrap .cforex-notice { font-size: 13px; line-height: 1.85; }
		.wp-admin .cforex-admin-wrap .cforex-status-card__top,
		.wp-admin .cforex-admin-wrap .cforex-status-card strong,
		.wp-admin .cforex-admin-wrap .cforex-field label,
		.wp-admin .cforex-admin-wrap .cforex-page-table { font-size: 13px; }
		.wp-admin .cforex-admin-wrap .cforex-status-card small,
		.wp-admin .cforex-admin-wrap .cforex-field small,
		.wp-admin .cforex-admin-wrap .cforex-form-footer span { font-size: 12px; line-height: 1.8; }
		.wp-admin code, .wp-admin pre, .wp-admin kbd, .wp-admin samp { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; }
	';
	wp_add_inline_style( 'cforex-admin-fonts', $css );
}
add_action( 'admin_enqueue_scripts', 'cforex_theme_admin_typography', 20 );

/** Add semantic body classes without forcing text direction. */
function cforex_theme_body_classes( $classes ) {
	$classes[] = 'cforex-site';
	$classes[] = 'cforex-lang-' . cforex_theme_language();
	return $classes;
}
add_filter( 'body_class', 'cforex_theme_body_classes' );

/** Resolve the storefront language without changing the WordPress dashboard locale. */
function cforex_theme_language() {
	$language = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : 'fa';
	if ( ! $language && function_exists( 'pll_default_language' ) ) {
		$language = pll_default_language( 'slug' );
	}
	$language = $language ? sanitize_key( $language ) : 'fa';
	return preg_match( '/^[a-z][a-z0-9_-]*$/', $language ) ? $language : 'fa';
}

/** Set the public document language and direction without changing wp-admin. */
function cforex_theme_language_attributes( $output ) {
	if ( is_admin() ) {
		return $output;
	}

	$language = cforex_theme_language();
	$locale   = function_exists( 'pll_current_language' ) ? pll_current_language( 'locale' ) : '';
	$locales  = array(
		'fa' => 'fa_IR', 'en' => 'en_US', 'de' => 'de_DE', 'es' => 'es_ES',
		'fr' => 'fr_FR', 'pt' => 'pt_BR', 'ar' => 'ar', 'ru' => 'ru_RU',
		'zh' => 'zh_CN', 'ja' => 'ja', 'tr' => 'tr_TR', 'it' => 'it_IT',
		'hi' => 'hi_IN', 'id' => 'id_ID', 'nl' => 'nl_NL', 'pl' => 'pl_PL',
		'ko' => 'ko_KR', 'vi' => 'vi', 'th' => 'th', 'ms' => 'ms_MY', 'uk' => 'uk',
	);
	$locale = $locale ? $locale : ( isset( $locales[ $language ] ) ? $locales[ $language ] : $language );
	$locale = str_replace( '_', '-', sanitize_text_field( $locale ) );
	$direction = in_array( $language, array( 'fa', 'ar' ), true ) ? 'rtl' : 'ltr';

	return 'lang="' . esc_attr( $locale ) . '" dir="' . esc_attr( $direction ) . '"';
}
add_filter( 'language_attributes', 'cforex_theme_language_attributes', 20 );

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
	return $fallback ? $fallback : '';
}

/** Build a focused, conversion-led navigation in the active storefront language. */
function cforex_theme_navigation() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array( 'خانه', 'محصول', 'ویژگی‌ها', 'سؤالات', 'درباره ما' ),
		'en' => array( 'Home', 'Product', 'Features', 'FAQ', 'About' ),
		'de' => array( 'Startseite', 'Produkt', 'Funktionen', 'FAQ', 'Über uns' ),
		'es' => array( 'Inicio', 'Producto', 'Funciones', 'Preguntas', 'Nosotros' ),
		'fr' => array( 'Accueil', 'Produit', 'Fonctionnalités', 'FAQ', 'À propos' ),
		'pt' => array( 'Início', 'Produto', 'Recursos', 'FAQ', 'Sobre' ),
		'ar' => array( 'الرئيسية', 'المنتج', 'المميزات', 'الأسئلة', 'من نحن' ),
		'ru' => array( 'Главная', 'Продукт', 'Возможности', 'Вопросы', 'О CFOREX' ),
		'zh' => array( '首页', '产品', '功能', '常见问题', '关于我们' ),
		'ja' => array( 'ホーム', '製品', '機能', 'FAQ', '会社概要' ),
		'tr' => array( 'Ana sayfa', 'Ürün', 'Özellikler', 'SSS', 'Hakkımızda' ),
		'it' => array( 'Home', 'Prodotto', 'Funzionalità', 'FAQ', 'Chi siamo' ),
		'hi' => array( 'होम', 'उत्पाद', 'विशेषताएँ', 'सामान्य प्रश्न', 'हमारे बारे में' ),
		'id' => array( 'Beranda', 'Produk', 'Fitur', 'FAQ', 'Tentang' ),
		'nl' => array( 'Home', 'Product', 'Functies', 'FAQ', 'Over ons' ),
		'pl' => array( 'Strona główna', 'Produkt', 'Funkcje', 'FAQ', 'O nas' ),
		'ko' => array( '홈', '제품', '기능', '자주 묻는 질문', '소개' ),
		'vi' => array( 'Trang chủ', 'Sản phẩm', 'Tính năng', 'Câu hỏi', 'Giới thiệu' ),
		'th' => array( 'หน้าแรก', 'ผลิตภัณฑ์', 'คุณสมบัติ', 'คำถามที่พบบ่อย', 'เกี่ยวกับเรา' ),
		'ms' => array( 'Laman utama', 'Produk', 'Ciri-ciri', 'Soalan Lazim', 'Tentang kami' ),
		'uk' => array( 'Головна', 'Продукт', 'Можливості', 'Питання', 'Про нас' ),
	);
	$labels = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];

	$buy_labels = array(
		'fa' => 'مشاهده بسته', 'en' => 'Explore bundle', 'de' => 'Bundle ansehen',
		'es' => 'Ver el paquete', 'fr' => 'Voir le pack', 'pt' => 'Ver pacote',
		'ar' => 'عرض الحزمة', 'ru' => 'Смотреть пакет', 'zh' => '查看套装', 'ja' => '製品を見る',
		'tr' => 'Paketi incele', 'it' => 'Scopri il pacchetto', 'hi' => 'बंडल देखें',
		'id' => 'Lihat paket', 'nl' => 'Bekijk bundel', 'pl' => 'Zobacz pakiet',
		'ko' => '번들 보기', 'vi' => 'Xem bộ sản phẩm', 'th' => 'ดูชุดเครื่องมือ',
		'ms' => 'Lihat pakej', 'uk' => 'Переглянути пакет',
	);

	$home    = function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
	$product = cforex_theme_page_url( 'product', $home . '#bundle' );
	$faq     = cforex_theme_page_url( 'faq', $home . '#faq' );
	$about   = cforex_theme_page_url( 'about', $home . '#about' );
	$links   = array(
		array( $home, $labels[0] ),
		array( $product, $labels[1] ),
		array( $home . '#features', $labels[2] ),
		array( $faq, $labels[3] ),
		array( $about, $labels[4] ),
	);

	$html = '<nav class="cforex-primary-nav" aria-label="' . esc_attr( 'fa' === $language ? 'ناوبری اصلی' : 'Primary navigation' ) . '"><ul>';
	foreach ( $links as $link ) {
		$html .= '<li><a href="' . esc_url( $link[0] ) . '">' . esc_html( $link[1] ) . '</a></li>';
	}
	$html .= '<li class="cforex-nav-cta"><a href="' . esc_url( $product ) . '">' . esc_html( isset( $buy_labels[ $language ] ) ? $buy_labels[ $language ] : $buy_labels['en'] ) . '<span aria-hidden="true">↗</span></a></li>';
	$language_menu = cforex_theme_language_switcher();
	if ( $language_menu ) {
		$html .= '<li class="cforex-language-menu-item">' . $language_menu . '</li>';
	}
	$html .= '</ul></nav>';
	return $html;
}
add_shortcode( 'cforex_navigation', 'cforex_theme_navigation' );

/** Render the animated, explicitly simulated CFOREX Atlas hero chart. */
function cforex_theme_hero_chart_shortcode() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array(
			'aria' => 'نمودار نمایشی CFOREX Atlas با سیگنال‌ها و مدیریت پوزیشن',
			'demo' => 'شبیه‌سازی', 'price' => 'قیمت نمایشی',
			'supply' => 'ناحیه عرضه', 'demand' => 'ناحیه تقاضا',
			'swing' => 'برگشت سوینگ', 'swing_note' => 'سیگنال برگشت ساختار',
			'entry' => 'تأیید ورود', 'entry_note' => 'فلش تأیید ورود',
			'position' => 'پوزیشن نمونه', 'buy' => 'خرید · باز',
			'stop' => 'حد ضرر', 'trailing' => 'در حال دنبال‌کردن', 'locked' => 'محافظت‌شده',
			'target' => 'حد سود', 'target_set' => 'هدف تنظیم‌شده',
			'disclaimer' => 'این چارت صرفاً نمایشی و مبتنی بر داده‌های شبیه‌سازی‌شده است؛ قیمت، سیگنال یا معامله زنده را نمایش نمی‌دهد.',
			'screen_reader' => 'نمایش نمونه از کندل‌ها، ناحیه عرضه و تقاضا، سیگنال برگشت سوینگ، فلش تأیید ورود و یک پوزیشن فرضی که حد ضرر آن دنبال و حد سود آن مشخص شده است.',
		),
		'en' => array(
			'aria' => 'CFOREX Atlas animated illustrative chart with signals and position management',
			'demo' => 'SIMULATED', 'price' => 'DEMO PRICE',
			'supply' => 'SUPPLY ZONE', 'demand' => 'DEMAND ZONE',
			'swing' => 'SWING REVERSAL', 'swing_note' => 'Reversal signal',
			'entry' => 'ENTRY CONFIRMED', 'entry_note' => 'Confirmation arrow',
			'position' => 'DEMO POSITION', 'buy' => 'BUY · OPEN',
			'stop' => 'STOP LOSS', 'trailing' => 'TRAILING', 'locked' => 'PROTECTED',
			'target' => 'TAKE PROFIT', 'target_set' => 'TARGET SET',
			'disclaimer' => 'Illustrative chart using simulated data only. It does not show live prices, live signals or executed trades.',
			'screen_reader' => 'Illustration of moving candles, supply and demand zones, a swing-reversal signal, an entry-confirmation arrow and a hypothetical position with a trailing stop-loss and a take-profit target.',
		),
		'de' => array(
			'aria' => 'Animiertes CFOREX Atlas Beispieldiagramm mit Signalen und Positionsmanagement',
			'demo' => 'SIMULIERT', 'price' => 'DEMO-KURS',
			'supply' => 'ANGEBOTSZONE', 'demand' => 'NACHFRAGEZONE',
			'swing' => 'SWING-UMKEHR', 'swing_note' => 'Umkehrsignal',
			'entry' => 'EINSTIEG BESTÄTIGT', 'entry_note' => 'Bestätigungs-Pfeil',
			'position' => 'BEISPIELPOSITION', 'buy' => 'KAUF · OFFEN',
			'stop' => 'STOP-LOSS', 'trailing' => 'NACHGEZOGEN', 'locked' => 'GESICHERT',
			'target' => 'TAKE-PROFIT', 'target_set' => 'ZIEL GESETZT',
			'disclaimer' => 'Nur eine beispielhafte Darstellung mit simulierten Daten. Keine Live-Kurse, Live-Signale oder ausgeführten Trades.',
			'screen_reader' => 'Beispiel mit laufenden Kerzen, Angebots- und Nachfragezonen, Swing-Umkehrsignal, Einstiegsbestätigung und einer hypothetischen Position mit nachgezogenem Stop-Loss und Take-Profit-Ziel.',
		),
	);
	$copy = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];

	ob_start();
	?>
	<div class="cf-chart-widget" data-cforex-chart-widget data-trailing-label="<?php echo esc_attr( $copy['trailing'] ); ?>" data-locked-label="<?php echo esc_attr( $copy['locked'] ); ?>" role="group" aria-label="<?php echo esc_attr( $copy['aria'] ); ?>">
		<div class="cf-chart-topbar">
			<div class="cf-chart-brand">
				<span class="cf-chart-brand__name">CFOREX <b>ATLAS</b></span>
				<span class="cf-chart-brand__platform">METATRADER 5</span>
			</div>
			<div class="cf-chart-market">
				<strong>EURUSD</strong>
				<span class="cf-chart-timeframe">M5</span>
				<span class="cf-chart-demo"><?php echo esc_html( $copy['demo'] ); ?></span>
			</div>
			<div class="cf-chart-price">
				<span><?php echo esc_html( $copy['price'] ); ?></span>
				<strong data-cf-live-price>1.08420</strong>
			</div>
		</div>
		<div class="cf-chart-stage">
			<canvas data-cf-price-chart aria-hidden="true"></canvas>
			<div class="cf-chart-stage__watermark" aria-hidden="true">CFOREX ATLAS</div>
			<div class="cf-chart-legend" aria-hidden="true">
				<span><i class="cf-chart-legend__supply"></i><?php echo esc_html( $copy['supply'] ); ?></span>
				<span><i class="cf-chart-legend__demand"></i><?php echo esc_html( $copy['demand'] ); ?></span>
			</div>
		</div>
		<div class="cf-chart-bottom">
			<div class="cf-chart-signal-chain">
				<div class="cf-chart-signal">
					<span class="cf-chart-signal__icon cf-chart-signal__icon--swing" aria-hidden="true">↗</span>
					<span class="cf-chart-signal__copy"><strong><?php echo esc_html( $copy['swing'] ); ?></strong><small><?php echo esc_html( $copy['swing_note'] ); ?></small></span>
				</div>
				<span class="cf-chart-signal-arrow" aria-hidden="true">→</span>
				<div class="cf-chart-signal">
					<span class="cf-chart-signal__icon cf-chart-signal__icon--entry" aria-hidden="true">↑</span>
					<span class="cf-chart-signal__copy"><strong><?php echo esc_html( $copy['entry'] ); ?></strong><small><?php echo esc_html( $copy['entry_note'] ); ?></small></span>
				</div>
			</div>
			<div class="cf-chart-position">
				<div class="cf-chart-position__item cf-chart-position__item--primary">
					<span><?php echo esc_html( $copy['position'] ); ?></span>
					<strong><?php echo esc_html( $copy['buy'] ); ?></strong>
				</div>
				<div class="cf-chart-position__item">
					<span><?php echo esc_html( $copy['stop'] ); ?></span>
					<strong data-cf-sl-state><?php echo esc_html( $copy['trailing'] ); ?></strong>
				</div>
				<div class="cf-chart-position__item">
					<span><?php echo esc_html( $copy['target'] ); ?></span>
					<strong><?php echo esc_html( $copy['target_set'] ); ?></strong>
				</div>
			</div>
		</div>
		<p class="cf-chart-disclaimer"><?php echo esc_html( $copy['disclaimer'] ); ?></p>
		<span class="screen-reader-text"><?php echo esc_html( $copy['screen_reader'] ); ?></span>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'cforex_hero_chart', 'cforex_theme_hero_chart_shortcode' );

/**
 * Replace the known decorative Atlas-era hero panel with the live-rendered chart.
 * This is a front-end fallback for pages whose stored Gutenberg content could not
 * be migrated automatically. It runs before do_blocks()/do_shortcode().
 */
function cforex_theme_replace_legacy_hero_markup( $content ) {
	if (
		! is_string( $content ) ||
		false !== strpos( $content, '[cforex_hero_chart]' ) ||
		false === strpos( $content, 'cf-visual-panel' ) ||
		( false === strpos( $content, 'cf-visual-orbit' ) && false === strpos( $content, 'cf-visual-module' ) )
	) {
		return $content;
	}

	$pattern = '/<div\\b(?=[^>]*\\bclass\\s*=\\s*(["\\'])[^"\\']*\\bcf-visual-panel\\b[^"\\']*\\1)[^>]*>/i';
	if ( ! preg_match( $pattern, $content, $opening, PREG_OFFSET_CAPTURE ) ) {
		return $content;
	}

	$opening_offset = $opening[0][1];
	$depth          = 0;
	$visual_end     = false;
	if ( preg_match_all( '/<\\/?div\\b[^>]*>/i', $content, $div_tags, PREG_OFFSET_CAPTURE, $opening_offset ) ) {
		foreach ( $div_tags[0] as $tag_match ) {
			$tag = $tag_match[0];
			if ( 0 === stripos( $tag, '</div' ) ) {
				$depth--;
				if ( 0 === $depth ) {
					$visual_end = $tag_match[1] + strlen( $tag );
					break;
				}
			} elseif ( ! preg_match( '/\\/\\s*>$/', $tag ) ) {
				$depth++;
			}
		}
	}
	if ( false === $visual_end ) {
		return $content;
	}

	$prefix         = substr( $content, 0, $opening_offset );
	$block_start    = strrpos( $prefix, '<!-- wp:group' );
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

/** Render the chart in the real homepage even if the one-time DB migration is pending. */
function cforex_theme_frontpage_hero_chart_fallback( $content ) {
	if ( is_admin() || is_feed() || ! is_front_page() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	return cforex_theme_replace_legacy_hero_markup( $content );
}
add_filter( 'the_content', 'cforex_theme_frontpage_hero_chart_fallback', 8 );




/** Accessible mobile menu control with labels in the active public language. */
function cforex_theme_mobile_menu_toggle() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array( 'باز کردن منو', 'بستن منو' ), 'en' => array( 'Open menu', 'Close menu' ),
		'de' => array( 'Menü öffnen', 'Menü schließen' ), 'es' => array( 'Abrir menú', 'Cerrar menú' ),
		'fr' => array( 'Ouvrir le menu', 'Fermer le menu' ), 'pt' => array( 'Abrir menu', 'Fechar menu' ),
		'ar' => array( 'فتح القائمة', 'إغلاق القائمة' ), 'ru' => array( 'Открыть меню', 'Закрыть меню' ),
		'zh' => array( '打开菜单', '关闭菜单' ), 'ja' => array( 'メニューを開く', 'メニューを閉じる' ),
		'tr' => array( 'Menüyü aç', 'Menüyü kapat' ), 'it' => array( 'Apri menu', 'Chiudi menu' ),
		'hi' => array( 'मेनू खोलें', 'मेनू बंद करें' ), 'id' => array( 'Buka menu', 'Tutup menu' ),
		'nl' => array( 'Menu openen', 'Menu sluiten' ), 'pl' => array( 'Otwórz menu', 'Zamknij menu' ),
		'ko' => array( '메뉴 열기', '메뉴 닫기' ), 'vi' => array( 'Mở menu', 'Đóng menu' ),
		'th' => array( 'เปิดเมนู', 'ปิดเมนู' ), 'ms' => array( 'Buka menu', 'Tutup menu' ),
		'uk' => array( 'Відкрити меню', 'Закрити меню' ),
	);
	$label = isset( $labels[ $language ] ) ? $labels[ $language ] : $labels['en'];

	return '<button type="button" class="cf-mobile-menu-toggle" data-cforex-menu-toggle data-open-label="' . esc_attr( $label[0] ) . '" data-close-label="' . esc_attr( $label[1] ) . '" aria-expanded="false" aria-controls="cforex-header-menu" aria-label="' . esc_attr( $label[0] ) . '"><span class="cf-mobile-menu-icon" aria-hidden="true"><i></i><i></i><i></i></span><span class="screen-reader-text">' . esc_html( $label[0] ) . '</span></button>';
}
add_shortcode( 'cforex_mobile_menu_toggle', 'cforex_theme_mobile_menu_toggle' );


/** Hide languages whose managed homepage is still an untranslated draft. */
function cforex_theme_language_is_public( $slug ) {
	if ( ! class_exists( 'CFOREX_Site_Setup' ) ) {
		return true;
	}
	$map = CFOREX_Site_Setup::get_page_map();
	if ( empty( $map[ $slug ]['home'] ) ) {
		return true;
	}
	return 'publish' === get_post_status( absint( $map[ $slug ]['home'] ) );
}

/** Render an accessible, page-aware language menu using Polylang's raw API. */
function cforex_theme_language_switcher() {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return '';
	}

	$languages = pll_the_languages(
		array(
			'raw'                    => true,
			'hide_if_empty'          => false,
			'hide_if_no_translation' => false,
		)
	);
	if ( ! is_array( $languages ) || empty( $languages ) ) {
		return '';
	}

	$current_slug = cforex_theme_language();
	$names        = array( 'fa' => 'فارسی', 'en' => 'English', 'de' => 'Deutsch' );
	$current_name = isset( $names[ $current_slug ] ) ? $names[ $current_slug ] : strtoupper( $current_slug );
	$items_html   = '';

	foreach ( $languages as $slug => $language ) {
		if ( ! is_array( $language ) ) {
			continue;
		}

		$slug = sanitize_key( ! empty( $language['slug'] ) ? $language['slug'] : $slug );
		if ( ! $slug || ( $slug !== $current_slug && ! cforex_theme_language_is_public( $slug ) ) ) {
			continue;
		}

		$name = isset( $names[ $slug ] ) ? $names[ $slug ] : ( ! empty( $language['name'] ) ? sanitize_text_field( $language['name'] ) : strtoupper( $slug ) );
		$code = strtoupper( $slug );
		$is_current = ! empty( $language['is_current'] ) || $slug === $current_slug;
		$url = ! empty( $language['url'] ) ? $language['url'] : '';

		// If this page has no translation yet, send the visitor to that language's homepage.
		if ( ! $is_current && empty( $language['has_translations'] ) && function_exists( 'pll_home_url' ) ) {
			$url = pll_home_url( $slug );
		}
		if ( ! $url && function_exists( 'pll_home_url' ) ) {
			$url = pll_home_url( $slug );
		}
		if ( ! $url ) {
			continue;
		}

		$locale = ! empty( $language['locale'] ) ? str_replace( '_', '-', sanitize_text_field( $language['locale'] ) ) : $slug;
		$aria_current = $is_current ? ' aria-current="page"' : '';
		$current_class = $is_current ? ' class="is-current"' : '';
		if ( $is_current ) {
			$current_name = $name;
		}

		$items_html .= '<li><a href="' . esc_url( $url ) . '" lang="' . esc_attr( $locale ) . '" hreflang="' . esc_attr( $locale ) . '"' . $aria_current . $current_class . '><span class="cf-language-code">' . esc_html( $code ) . '</span><span class="cf-language-name">' . esc_html( $name ) . '</span>' . ( $is_current ? '<span class="cf-language-check" aria-hidden="true">✓</span>' : '' ) . '</a></li>';
	}

	if ( ! $items_html ) {
		return '';
	}

	$labels = array(
		'fa' => 'انتخاب زبان', 'en' => 'Choose language', 'de' => 'Sprache wählen',
		'es' => 'Elegir idioma', 'fr' => 'Choisir la langue', 'pt' => 'Selecionar idioma',
		'ar' => 'اختر اللغة', 'ru' => 'Выбрать язык', 'zh' => '选择语言', 'ja' => '言語を選択',
		'tr' => 'Dil seçin', 'it' => 'Scegli la lingua', 'hi' => 'भाषा चुनें',
		'id' => 'Pilih bahasa', 'nl' => 'Kies taal', 'pl' => 'Wybierz język',
		'ko' => '언어 선택', 'vi' => 'Chọn ngôn ngữ', 'th' => 'เลือกภาษา', 'ms' => 'Pilih bahasa', 'uk' => 'Оберіть мову',
	);
	$label = isset( $labels[ $current_slug ] ) ? $labels[ $current_slug ] : $labels['en'];
	$html  = '<details class="cforex-language-switcher">';
	$html .= '<summary aria-label="' . esc_attr( $label ) . '"><span class="cf-language-current-code">' . esc_html( strtoupper( $current_slug ) ) . '</span><span class="cf-language-current-name">' . esc_html( $current_name ) . '</span><svg class="cf-language-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m3.5 6 4.5 4 4.5-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></summary>';
	$html .= '<ul class="cf-language-options">' . $items_html . '</ul>';
	$html .= '</details>';

	return $html;
}
add_shortcode( 'cforex_language_switcher', 'cforex_theme_language_switcher' );


/** Render the footer legal/support links in the active language. */
function cforex_theme_footer_links() {
	$language = cforex_theme_language();
	$labels = array(
		'fa' => array( 'حریم خصوصی', 'شرایط استفاده', 'بازپرداخت', 'بیانیه ریسک', 'تماس' ),
		'en' => array( 'Privacy', 'Terms', 'Refunds', 'Risk disclosure', 'Contact' ),
		'de' => array( 'Datenschutz', 'AGB', 'Erstattung', 'Risikohinweis', 'Kontakt' ),
		'es' => array( 'Privacidad', 'Términos', 'Reembolsos', 'Aviso de riesgo', 'Contacto' ),
		'fr' => array( 'Confidentialité', 'Conditions', 'Remboursements', 'Avis de risque', 'Contact' ),
		'pt' => array( 'Privacidade', 'Termos', 'Reembolsos', 'Aviso de risco', 'Contato' ),
		'ar' => array( 'الخصوصية', 'الشروط', 'استرداد الأموال', 'إخلاء المخاطر', 'اتصل بنا' ),
		'ru' => array( 'Конфиденциальность', 'Условия', 'Возврат', 'Предупреждение о рисках', 'Контакты' ),
		'zh' => array( '隐私政策', '使用条款', '退款', '风险披露', '联系' ),
		'ja' => array( 'プライバシー', '利用規約', '返金', 'リスク開示', 'お問い合わせ' ),
		'tr' => array( 'Gizlilik', 'Şartlar', 'İadeler', 'Risk bildirimi', 'İletişim' ),
		'it' => array( 'Privacy', 'Termini', 'Rimborsi', 'Informativa sui rischi', 'Contatti' ),
		'hi' => array( 'गोपनीयता', 'शर्तें', 'रिफंड', 'जोखिम प्रकटीकरण', 'संपर्क' ),
		'id' => array( 'Privasi', 'Ketentuan', 'Pengembalian dana', 'Pengungkapan risiko', 'Kontak' ),
		'nl' => array( 'Privacy', 'Voorwaarden', 'Terugbetalingen', 'Risicowaarschuwing', 'Contact' ),
		'pl' => array( 'Prywatność', 'Warunki', 'Zwroty', 'Informacja o ryzyku', 'Kontakt' ),
		'ko' => array( '개인정보', '이용약관', '환불', '위험 고지', '문의' ),
		'vi' => array( 'Quyền riêng tư', 'Điều khoản', 'Hoàn tiền', 'Cảnh báo rủi ro', 'Liên hệ' ),
		'th' => array( 'ความเป็นส่วนตัว', 'ข้อกำหนด', 'การคืนเงิน', 'การเปิดเผยความเสี่ยง', 'ติดต่อ' ),
		'ms' => array( 'Privasi', 'Terma', 'Bayaran balik', 'Pendedahan risiko', 'Hubungi' ),
		'uk' => array( 'Конфіденційність', 'Умови', 'Повернення', 'Розкриття ризиків', 'Контакти' ),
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

/** Render a compact copyright line in the public storefront language. */
function cforex_theme_footer_copy() {
	$language = cforex_theme_language();
	$messages = array(
		'fa' => 'تمامی حقوق محفوظ است.', 'en' => 'All rights reserved.', 'de' => 'Alle Rechte vorbehalten.',
		'es' => 'Todos los derechos reservados.', 'fr' => 'Tous droits réservés.', 'pt' => 'Todos os direitos reservados.',
		'ar' => 'جميع الحقوق محفوظة.', 'ru' => 'Все права защищены.', 'zh' => '版权所有。', 'ja' => '無断転載を禁じます。',
		'tr' => 'Tüm hakları saklıdır.', 'it' => 'Tutti i diritti riservati.', 'hi' => 'सर्वाधिकार सुरक्षित।',
		'id' => 'Hak cipta dilindungi.', 'nl' => 'Alle rechten voorbehouden.', 'pl' => 'Wszelkie prawa zastrzeżone.',
		'ko' => '모든 권리 보유.', 'vi' => 'Đã đăng ký bản quyền.', 'th' => 'สงวนลิขสิทธิ์.', 'ms' => 'Hak cipta terpelihara.', 'uk' => 'Усі права захищені.',
	);
	$message = isset( $messages[ $language ] ) ? $messages[ $language ] : $messages['en'];
	return '<p class="footer-copy">© ' . esc_html( wp_date( 'Y' ) ) . ' CFOREX. ' . esc_html( $message ) . '</p>';
}
add_shortcode( 'cforex_footer_copy', 'cforex_theme_footer_copy' );

/** Localized footer tagline, kept editable as a Shortcode block in the Site Editor. */
function cforex_theme_footer_tagline() {
	$language = cforex_theme_language();
	$messages = array(
		'fa' => 'ابزارهای تخصصی برای MetaTrader 5', 'en' => 'Specialist tools for MetaTrader 5', 'de' => 'Spezialisierte Tools für MetaTrader 5',
		'es' => 'Herramientas especializadas para MetaTrader 5', 'fr' => 'Outils spécialisés pour MetaTrader 5', 'pt' => 'Ferramentas especializadas para MetaTrader 5',
		'ar' => 'أدوات متخصصة لمنصة MetaTrader 5', 'ru' => 'Специализированные инструменты для MetaTrader 5', 'zh' => 'MetaTrader 5 专业工具', 'ja' => 'MetaTrader 5 専門ツール',
		'tr' => 'MetaTrader 5 için uzman araçlar', 'it' => 'Strumenti specializzati per MetaTrader 5', 'hi' => 'MetaTrader 5 के लिए विशेष टूल',
		'id' => 'Alat khusus untuk MetaTrader 5', 'nl' => 'Gespecialiseerde tools voor MetaTrader 5', 'pl' => 'Specjalistyczne narzędzia dla MetaTrader 5',
		'ko' => 'MetaTrader 5 전문 도구', 'vi' => 'Công cụ chuyên dụng cho MetaTrader 5', 'th' => 'เครื่องมือเฉพาะทางสำหรับ MetaTrader 5',
		'ms' => 'Alat khusus untuk MetaTrader 5', 'uk' => 'Спеціалізовані інструменти для MetaTrader 5',
	);
	$message = isset( $messages[ $language ] ) ? $messages[ $language ] : $messages['en'];
	return '<p class="cf-footer-tagline">' . esc_html( $message ) . '</p>';
}
add_shortcode( 'cforex_footer_tagline', 'cforex_theme_footer_tagline' );

/** Register the CFOREX pattern category for the WordPress block inserter. */
function cforex_theme_register_pattern_category() {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category(
			'cforex',
			array( 'label' => __( 'CFOREX Sections', 'cforex' ) )
		);
	}
}
add_action( 'init', 'cforex_theme_register_pattern_category' );



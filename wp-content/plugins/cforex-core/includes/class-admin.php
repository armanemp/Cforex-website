<?php
/** Persian RTL dark CFOREX dashboard and settings. */

defined( 'ABSPATH' ) || exit;

class CFOREX_Admin {
	/** @var self|null */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_cforex_save_settings', array( $this, 'save_settings' ) );
	}

	public function register_menu() {
		add_menu_page(
			'مرکز مدیریت CFOREX',
			'CFOREX',
			'manage_options',
			'cforex-core',
			array( $this, 'render_page' ),
			'dashicons-chart-area',
			3
		);
	}

	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_cforex-core' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'cforex-core-admin', CFOREX_CORE_URL . 'assets/css/admin.css', array(), CFOREX_CORE_VERSION );
		wp_enqueue_script( 'cforex-core-admin', CFOREX_CORE_URL . 'assets/js/admin.js', array(), CFOREX_CORE_VERSION, true );
	}

	public function save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_save_settings' );
		$current = cforex_core_get_settings();
		$download_id = isset( $_POST['download_id'] ) ? absint( wp_unslash( $_POST['download_id'] ) ) : 0;
		$api_key = isset( $_POST['nowpayments_api_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['nowpayments_api_key'] ) ) ) : '';
		$ipn_secret = isset( $_POST['ipn_secret'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['ipn_secret'] ) ) ) : '';
		$settings = array(
			'download_id'         => $download_id,
			'nowpayments_api_key' => '' !== $api_key ? $api_key : $current['nowpayments_api_key'],
			'ipn_secret'          => '' !== $ipn_secret ? $ipn_secret : $current['ipn_secret'],
			'payment_enabled'     => isset( $_POST['payment_enabled'] ) ? 1 : 0,
		);
		update_option( 'cforex_core_settings', $settings, false );
		wp_safe_redirect( add_query_arg( array( 'page' => 'cforex-core', 'saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = cforex_core_get_settings();
		$edd_active = function_exists( 'edd_get_currency' );
		$polylang_active = function_exists( 'pll_the_languages' );
		$ready_reason = cforex_core_gateway_readiness();
		$gateway_ready = '' === $ready_reason;
		$edd_gateways_enabled = cforex_core_edd_gateways_enabled();
		$callback_url = rest_url( CFOREX_NowPayments_Gateway::REST_NAMESPACE . '/nowpayments/ipn' );
		$product_valid = cforex_core_bundle_is_ready();
		?>
		<div class="wrap cforex-admin-wrap" dir="rtl" lang="fa">
			<header class="cforex-admin-hero">
				<div class="cforex-admin-brand"><span class="cforex-admin-mark">✳</span><div><p class="cforex-admin-kicker">مرکز کنترل ابزارهای معاملاتی</p><h1>مرکز مدیریت CFOREX</h1><p>مدیریت فروش بسته متاتریدر ۵ و وضعیت اتصال‌ها · ارز فروشگاه: <?php echo esc_html( $edd_active ? edd_get_currency() : '—' ); ?></p></div></div>
				<div class="cforex-admin-version"><span class="cforex-live-dot"></span> نسخه <?php echo esc_html( CFOREX_CORE_VERSION ); ?></div>
			</header>
			<?php if ( isset( $_GET['saved'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['saved'] ) ) ) : ?>
				<div class="cforex-notice cforex-notice--success">تنظیمات با موفقیت ذخیره شد.</div>
			<?php endif; ?>
			<section class="cforex-status-grid" aria-label="وضعیت سرویس‌ها">
				<?php $this->status_card( 'فروشگاه دیجیتال', 'Easy Digital Downloads', $edd_active, $edd_active ? 'فعال و آماده پیکربندی' : 'نصب یا فعال نشده است' ); ?>
				<?php $this->status_card( 'مدیریت زبان‌ها', 'Polylang', $polylang_active, $polylang_active ? 'اتصال چندزبانه فعال است' : 'برای چندزبانه شدن سایت نصب شود' ); ?>
				<?php $this->status_card( 'پرداخت تتر', 'NOWPayments · سه شبکه', $gateway_ready && $edd_gateways_enabled, $gateway_ready ? ( $edd_gateways_enabled ? 'سه شبکه در EDD فعال شده‌اند' : 'تنظیمات درگاه در EDD تکمیل نشده است' ) : 'غیرفعال تا تکمیل پیش‌نیازها' ); ?>
				<?php $this->status_card( 'محصول اصلی', 'بسته ابزارهای MT5', $product_valid, $product_valid ? 'محصول منتشرشده متصل است' : 'شناسه محصول هنوز معتبر نیست' ); ?>
			</section>

			<div class="cforex-admin-columns">
				<section class="cforex-admin-panel cforex-admin-settings">
					<div class="cforex-panel-heading"><div><span class="cforex-panel-eyebrow">پیکربندی فروشگاه</span><h2>تنظیمات فروش و پرداخت</h2></div><span class="cforex-panel-icon">⚙</span></div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="cforex_save_settings">
						<?php wp_nonce_field( 'cforex_save_settings' ); ?>
						<div class="cforex-field"><label for="cforex-download-id">شناسه محصول بسته در EDD</label><input id="cforex-download-id" name="download_id" type="number" min="1" step="1" value="<?php echo esc_attr( $settings['download_id'] ); ?>" placeholder="مثلاً 123"><small>یک محصول Download منتشرشده که نماینده کل بسته اندیکاتورها و اکسپرت است.</small></div>
						<div class="cforex-field"><label for="cforex-api-key">کلید API درگاه NOWPayments</label><input id="cforex-api-key" name="nowpayments_api_key" type="password" autocomplete="new-password" value="" placeholder="<?php echo esc_attr( empty( $settings['nowpayments_api_key'] ) ? 'کلید API را وارد کنید' : 'کلید فعلی ذخیره شده است؛ برای جایگزینی مقدار جدید وارد کنید' ); ?>"><small>مقدار ذخیره‌شده هیچ‌گاه در صفحه نمایش داده نمی‌شود.</small></div>
						<div class="cforex-field"><label for="cforex-ipn-secret">IPN Secret</label><input id="cforex-ipn-secret" name="ipn_secret" type="password" autocomplete="new-password" value="" placeholder="<?php echo esc_attr( empty( $settings['ipn_secret'] ) ? 'کلید محرمانه IPN را وارد کنید' : 'مقدار فعلی ذخیره شده است؛ برای جایگزینی مقدار جدید وارد کنید' ); ?>"><small>برای اعتبارسنجی امضای HMAC-SHA512 اعلان‌های پرداخت استفاده می‌شود.</small></div>
						<label class="cforex-switch-row"><input type="checkbox" name="payment_enabled" value="1" <?php checked( ! empty( $settings['payment_enabled'] ) ); ?>><span class="cforex-switch"></span><span><b>فعال‌سازی درگاه‌های پرداخت</b><small>تنها پس از ثبت کلیدها، محصول و استقرار HTTPS فعال شود.</small></span></label>
						<div class="cforex-form-footer"><button type="submit" class="button button-primary">ذخیره تنظیمات</button><span>کلیدها را در Git یا پیام عمومی قرار ندهید.</span></div>
					</form>
				</section>

				<aside class="cforex-admin-side">
					<section class="cforex-admin-panel">
						<div class="cforex-panel-heading"><div><span class="cforex-panel-eyebrow">اعلان پرداخت</span><h2>نشانی IPN</h2></div><span class="cforex-panel-icon">↗</span></div>
						<p class="cforex-side-copy">این نشانی را در تنظیمات NOWPayments قرار دهید. سرور درگاه باید بتواند از اینترنت به این آدرس دسترسی داشته باشد.</p>
					<div class="cforex-copy-field"><code><?php echo esc_html( $callback_url ); ?></code><button type="button" data-cforex-copy="<?php echo esc_attr( $callback_url ); ?>">کپی</button></div>
						<div class="cforex-warning"><b>توجه:</b> آدرس localhost در XAMPP برای دریافت اعلان واقعی پرداخت قابل استفاده نیست. ابتدا روی دامنه عمومی با HTTPS آزمایش کنید.</div>
					</section>
					<section class="cforex-admin-panel">
						<div class="cforex-panel-heading"><div><span class="cforex-panel-eyebrow">شبکه‌های پشتیبانی‌شده</span><h2>شبکه‌های مجاز</h2></div><span class="cforex-panel-icon">◈</span></div>
						<ul class="cforex-network-checks"><li><span>TRON</span><b>USDT · TRC20</b></li><li><span>ETHEREUM</span><b>USDT · ERC20</b></li><li><span>BNB SMART CHAIN</span><b>USDT · BEP20</b></li></ul>
						<p class="cforex-side-copy">پس از تکمیل تنظیمات این صفحه و نمایش درگاه‌ها، در Downloads ← Settings ← Payments فقط همین سه روش را فعال کنید. هیچ رمزارز یا شبکه دیگری در درگاه اختصاصی CFOREX ثبت نشده است.</p>
					</section>
				</aside>
			</div>

			<section class="cforex-admin-panel cforex-checklist-panel">
				<div class="cforex-panel-heading"><div><span class="cforex-panel-eyebrow">چک‌لیست راه‌اندازی</span><h2>چک‌لیست آماده‌سازی سایت</h2></div><span class="cforex-panel-icon">✓</span></div>
				<div class="cforex-checklist">
					<?php $this->check_item( 'نصب و فعال‌سازی Easy Digital Downloads', $edd_active ); ?>
					<?php $this->check_item( 'نصب Polylang و افزودن زبان‌های فارسی، انگلیسی و آلمانی', $polylang_active ); ?>
					<?php $this->check_item( 'ساخت محصول واحد بسته MT5 و ثبت شناسه آن', $product_valid ); ?>
					<?php $this->check_item( 'ثبت API Key و IPN Secret درگاه NOWPayments', ! empty( $settings['nowpayments_api_key'] ) && ! empty( $settings['ipn_secret'] ) ); ?>
					<?php $this->check_item( 'فعال‌سازی هر سه شبکه CFOREX در تنظیمات پرداخت EDD', $edd_gateways_enabled ); ?>
					<?php $this->check_item( 'استقرار روی دامنه عمومی HTTPS', 'https' === strtolower( (string) wp_parse_url( home_url(), PHP_URL_SCHEME ) ) ); ?>
					<?php $this->check_item( 'آزمایش پرداخت واقعی روی هر سه شبکه', false ); ?>
				</div>
				<?php if ( ! $gateway_ready ) : ?><div class="cforex-notice cforex-notice--warning"><b>درگاه هنوز فعال نیست.</b> <?php echo esc_html( $ready_reason ); ?></div><?php else : ?><div class="cforex-notice cforex-notice--success">پیش‌نیازهای فنی تکمیل شده‌اند. قبل از فروش عمومی، پرداخت آزمایشی هر سه شبکه را انجام دهید.</div><?php endif; ?>
			</section>
			<footer class="cforex-admin-footer"><span>CFOREX CONTROL CENTER</span><span>ساخته‌شده برای مدیریت ساده و ایمن فروش ابزارهای MT5</span></footer>
		</div>
		<?php
	}

	private function status_card( $label, $name, $is_ready, $description ) {
		?>
		<div class="cforex-status-card"><div class="cforex-status-card__top"><span><?php echo esc_html( $label ); ?></span><i class="<?php echo $is_ready ? 'is-ready' : 'is-pending'; ?>"></i></div><strong><?php echo esc_html( $name ); ?></strong><small><?php echo esc_html( $description ); ?></small></div>
		<?php
	}

	private function check_item( $label, $done ) {
		?>
		<div class="cforex-check-item"><span class="cforex-check-icon <?php echo $done ? 'is-done' : ''; ?>"><?php echo $done ? '✓' : '•'; ?></span><span><?php echo esc_html( $label ); ?></span><b><?php echo $done ? 'انجام شده' : 'در انتظار'; ?></b></div>
		<?php
	}
}

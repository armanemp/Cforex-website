<?php
/**
 * CFOREX-native editor for the single EDD product.
 *
 * @package CFOREX_Core
 */
defined( 'ABSPATH' ) || exit;

class CFOREX_Product_Admin {
	const DEFAULT_PRICE = '139.00';

	public static function init() {
		add_action( 'admin_post_cforex_save_product', array( __CLASS__, 'save' ) );
	}

	private static function redirect( $notice ) {
		$url = add_query_arg(
			array(
				'page'          => 'cforex-core',
				'tab'           => 'payments',
				'cforex_notice' => sanitize_key( $notice ),
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	private static function is_zip_url( $url ) {
		$parts = wp_parse_url( $url );
		if (
			! is_array( $parts ) ||
			empty( $parts['host'] ) ||
			empty( $parts['path'] ) ||
			empty( $parts['scheme'] ) ||
			! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true )
		) {
			return false;
		}
		return 'zip' === strtolower( pathinfo( $parts['path'], PATHINFO_EXTENSION ) );
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_save_product' );
		if ( ! function_exists( 'edd_get_currency' ) || ! post_type_exists( 'download' ) ) {
			self::redirect( 'edd-missing' );
		}

		$settings    = cforex_core_get_settings();
		$download_id = absint( $settings['download_id'] );
		if (
			! $download_id ||
			'download' !== get_post_type( $download_id ) ||
			! current_user_can( 'edit_post', $download_id ) ||
			! current_user_can( 'edit_product', $download_id )
		) {
			wp_die( esc_html__( 'The configured CFOREX product cannot be edited by this account.', 'cforex-core' ) );
		}
		if ( 'USD' !== strtoupper( (string) edd_get_currency() ) ) {
			self::redirect( 'product-currency-required' );
		}

		$title = isset( $_POST['product_title'] ) ? sanitize_text_field( wp_unslash( $_POST['product_title'] ) ) : '';
		$slug = isset( $_POST['product_slug'] ) ? sanitize_title( wp_unslash( $_POST['product_slug'] ) ) : '';
		$excerpt = isset( $_POST['product_excerpt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['product_excerpt'] ) ) : '';
		$content = isset( $_POST['product_content'] ) ? wp_kses_post( wp_unslash( $_POST['product_content'] ) ) : '';
		$price_input = isset( $_POST['product_price'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['product_price'] ) ) ) : '';
		if ( '' === $title || ! preg_match( '/^\d+(?:\.\d{1,2})?$/', $price_input ) || (float) $price_input <= 0 ) {
			self::redirect( 'product-invalid' );
		}

		$attachment_id = isset( $_POST['product_file_attachment_id'] ) ? absint( wp_unslash( $_POST['product_file_attachment_id'] ) ) : 0;
		$file_url = isset( $_POST['product_file_url'] ) ? esc_url_raw( wp_unslash( $_POST['product_file_url'] ) ) : '';
		if ( $attachment_id ) {
			$attachment = get_post( $attachment_id );
			if ( ! $attachment || 'attachment' !== $attachment->post_type || ! current_user_can( 'edit_post', $attachment_id ) ) {
				self::redirect( 'product-invalid-file' );
			}
			$attachment_url = wp_get_attachment_url( $attachment_id );
			if ( ! $attachment_url ) {
				self::redirect( 'product-invalid-file' );
			}
			$file_url = esc_url_raw( $attachment_url );
		}
		if ( '' !== $file_url && ! self::is_zip_url( $file_url ) ) {
			self::redirect( 'product-invalid-file' );
		}

		$file_name = isset( $_POST['product_file_name'] ) ? sanitize_text_field( wp_unslash( $_POST['product_file_name'] ) ) : '';
		if ( '' !== $file_url && '' === $file_name ) {
			$file_name = sanitize_text_field( rawurldecode( basename( (string) wp_parse_url( $file_url, PHP_URL_PATH ) ) ) );
		}
		$product_status = isset( $_POST['product_status'] ) ? sanitize_key( wp_unslash( $_POST['product_status'] ) ) : 'draft';
		$product_status = in_array( $product_status, array( 'draft', 'publish' ), true ) ? $product_status : 'draft';
		if ( 'publish' === $product_status && '' === $file_url ) {
			self::redirect( 'product-publish-needs-file' );
		}

		$post = get_post( $download_id );
		$updated = wp_update_post(
			array(
				'ID'           => $download_id,
				'post_title'   => $title,
				'post_name'    => $slug ? $slug : $post->post_name,
				'post_excerpt' => $excerpt,
				'post_content' => $content,
				'post_status'  => $product_status,
			),
			true
		);
		if ( is_wp_error( $updated ) || ! $updated ) {
			self::redirect( 'product-save-failed' );
		}

		$price = function_exists( 'edd_sanitize_amount' )
			? edd_sanitize_amount( $price_input )
			: number_format( (float) $price_input, 2, '.', '' );
		update_post_meta( $download_id, 'edd_price', $price );

		// Always restore EDD's standard single-product type and keep Variable Pricing disabled.
		delete_post_meta( $download_id, '_edd_product_type' );
		update_post_meta( $download_id, '_variable_pricing', '0' );
		delete_post_meta( $download_id, 'edd_variable_prices' );
		delete_post_meta( $download_id, '_edd_price_options_mode' );
		update_post_meta( $download_id, '_edd_hide_purchase_link', '1' );

		if ( '' !== $file_url ) {
			$file = array(
				'name'      => $file_name,
				'file'      => $file_url,
				'condition' => 'all',
			);
			if ( $attachment_id ) {
				$file['attachment_id'] = $attachment_id;
			}
			update_post_meta( $download_id, 'edd_download_files', array( 1 => $file ) );
		} else {
			delete_post_meta( $download_id, 'edd_download_files' );
		}

		$sku = isset( $_POST['product_sku'] ) ? sanitize_text_field( wp_unslash( $_POST['product_sku'] ) ) : '';
		if ( '' !== $sku ) {
			update_post_meta( $download_id, 'edd_sku', $sku );
		} else {
			delete_post_meta( $download_id, 'edd_sku' );
		}

		$notes = isset( $_POST['product_notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['product_notes'] ) ) : '';
		if ( '' !== $notes ) {
			update_post_meta( $download_id, 'edd_product_notes', $notes );
		} else {
			delete_post_meta( $download_id, 'edd_product_notes' );
		}

		// Product changes never enable the NOWPayments gateways.
		self::redirect( 'product-saved' );
	}

	public static function render( $settings ) {
		$download_id = isset( $settings['download_id'] ) ? absint( $settings['download_id'] ) : 0;
		if ( ! $download_id || 'download' !== get_post_type( $download_id ) ) {
			return;
		}
		$post = get_post( $download_id );
		if ( ! $post ) {
			return;
		}

		$files = function_exists( 'edd_get_download_files' )
			? edd_get_download_files( $download_id )
			: get_post_meta( $download_id, 'edd_download_files', true );
		$file = is_array( $files ) && ! empty( $files ) ? reset( $files ) : array();
		$file = is_array( $file ) ? $file : array();
		$price = function_exists( 'cforex_core_get_bundle_price' ) ? cforex_core_get_bundle_price( $download_id ) : 0;
		$price = $price > 0 ? number_format( $price, 2, '.', '' ) : self::DEFAULT_PRICE;
		$file_url = isset( $file['file'] ) ? (string) $file['file'] : '';
		$file_name = isset( $file['name'] ) ? (string) $file['name'] : '';
		$attachment_id = isset( $file['attachment_id'] ) ? absint( $file['attachment_id'] ) : 0;
		$currency = function_exists( 'edd_get_currency' ) ? strtoupper( (string) edd_get_currency() ) : '';
		?>
		<section class="cforex-admin-panel cforex-product-editor">
			<div class="cforex-panel-heading">
				<div><h2>مدیریت محصول CFOREX Atlas</h2><p>تمام فیلدهای اصلی محصول، قیمت و فایل تحویل را از همین بخش ویرایش کن.</p></div>
				<span class="cforex-panel-icon dashicons dashicons-products"></span>
			</div>
			<?php if ( 'USD' !== $currency ) : ?>
				<div class="cforex-warning"><b>واحد پول فروشگاه USD نیست.</b> برای اینکه مبلغ ۱۳۹ واقعاً ۱۳۹ دلار باشد، واحد پول EDD را از مسیر <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=download&page=edd-settings&tab=general' ) ); ?>">تنظیمات عمومی EDD</a> روی USD قرار بده. فرم قیمت تا آن زمان ذخیره نخواهد شد.</div>
			<?php endif; ?>
			<div class="cforex-product-editor__model">
				<span><b>نوع محصول:</b> یک محصول دیجیتال</span>
				<span><b>مدل قیمت:</b> یک قیمت ثابت</span>
				<span><b>Variable Pricing:</b> خاموش و قفل‌شده</span>
				<span><b>فایل تحویل:</b> فقط یک ZIP برای همه خریداران</span>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-settings-form cforex-product-editor__form">
				<input type="hidden" name="action" value="cforex_save_product">
				<input type="hidden" name="product_id" value="<?php echo esc_attr( $download_id ); ?>">
				<?php wp_nonce_field( 'cforex_save_product' ); ?>
				<div class="cforex-form-grid">
					<div class="cforex-field">
						<label for="cforex-product-title">نام محصول</label>
						<input id="cforex-product-title" name="product_title" type="text" required value="<?php echo esc_attr( $post->post_title ); ?>">
					</div>
					<div class="cforex-field">
						<label for="cforex-product-slug">نامک محصول</label>
						<input id="cforex-product-slug" name="product_slug" type="text" value="<?php echo esc_attr( $post->post_name ); ?>" dir="ltr">
					</div>
					<div class="cforex-field">
						<label for="cforex-product-price">قیمت ثابت محصول (USD)</label>
						<div class="cforex-product-price-input"><span>$</span><input id="cforex-product-price" name="product_price" type="number" min="0.01" step="0.01" required value="<?php echo esc_attr( $price ); ?>"></div>
						<small>قیمت پیشنهادی اولیه ۱۳۹ دلار است؛ می‌توانی هر زمان آن را تغییر بدهی. این مبلغ در خود رکورد EDD ذخیره می‌شود.</small>
					</div>
					<div class="cforex-field">
						<label for="cforex-product-sku">شناسه داخلی محصول (SKU)</label>
						<input id="cforex-product-sku" name="product_sku" type="text" value="<?php echo esc_attr( get_post_meta( $download_id, 'edd_sku', true ) ); ?>" placeholder="اختیاری" dir="ltr">
					</div>
					<div class="cforex-field cforex-field--full">
						<label for="cforex-product-excerpt">توضیح کوتاه محصول</label>
						<textarea id="cforex-product-excerpt" name="product_excerpt" rows="2"><?php echo esc_textarea( $post->post_excerpt ); ?></textarea>
					</div>
					<div class="cforex-field cforex-field--full">
						<label for="cforex-product-content">توضیحات کامل محصول در EDD</label>
						<textarea id="cforex-product-content" name="product_content" rows="6"><?php echo esc_textarea( $post->post_content ); ?></textarea>
						<small>این توضیحات مربوط به رکورد محصول EDD است؛ ساختار ۲۱ زبانه صفحه معرفی CFOREX جداگانه و بدون تغییر باقی می‌ماند.</small>
					</div>
					<div class="cforex-field cforex-field--full">
						<label for="cforex-product-file-name">نام فایل برای خریدار</label>
						<input id="cforex-product-file-name" name="product_file_name" type="text" value="<?php echo esc_attr( $file_name ); ?>" placeholder="CFOREX-Atlas-MT5.zip">
					</div>
					<div class="cforex-field cforex-field--full">
						<label for="cforex-product-file-url">فایل ZIP نهایی</label>
						<div class="cforex-product-file-control">
							<input id="cforex-product-file-url" name="product_file_url" type="url" value="<?php echo esc_attr( $file_url ); ?>" placeholder="پس از انتخاب فایل، نشانی اینجا قرار می‌گیرد." dir="ltr">
							<input id="cforex-product-file-attachment-id" name="product_file_attachment_id" type="hidden" value="<?php echo esc_attr( $attachment_id ); ?>">
							<button type="button" class="button button-secondary" data-cforex-select-product-zip>انتخاب / بارگذاری ZIP</button>
							<button type="button" class="button" data-cforex-clear-product-zip>حذف فایل انتخابی</button>
						</div>
						<small>فقط یک فایل با پسوند ZIP پذیرفته می‌شود. برای فایل نهایی، از فضای دانلود محافظت‌شده EDD استفاده کن؛ صرفاً قراردادن ZIP در یک نشانی عمومی، محافظت از فایل را تضمین نمی‌کند.</small>
					</div>
					<div class="cforex-field cforex-field--full">
						<label for="cforex-product-notes">دستورالعمل تحویل و دانلود</label>
						<textarea id="cforex-product-notes" name="product_notes" rows="3"><?php echo esc_textarea( get_post_meta( $download_id, 'edd_product_notes', true ) ); ?></textarea>
						<small>این متن می‌تواند همراه رسید خرید برای مشتری نمایش داده شود. اطلاعات پشتیبانی یا لینک نهایی را فقط پس از آماده‌شدن وارد کن.</small>
					</div>
					<div class="cforex-field">
						<label for="cforex-product-status">وضعیت محصول</label>
						<select id="cforex-product-status" name="product_status">
							<option value="draft" <?php selected( 'publish' !== $post->post_status, true ); ?>>پیش‌نویس (پیشنهادی تا تکمیل محصول)</option>
							<option value="publish" <?php selected( 'publish', $post->post_status ); ?>>منتشرشده</option>
						</select>
					</div>
				</div>
				<div class="cforex-form-footer">
					<button type="submit" class="button button-primary">ذخیره تنظیمات محصول</button>
					<span>ذخیره این فرم درگاه پرداخت را فعال نمی‌کند؛ خرید فقط پس از تکمیل تمام پیش‌نیازهای فروش مجاز خواهد شد.</span>
				</div>
			</form>
		</section>
		<?php
	}
}

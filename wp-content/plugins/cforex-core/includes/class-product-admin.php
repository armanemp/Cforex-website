<?php
/**
 * CFOREX-native editor for the single EDD product.
 *
 * @package CFOREX_Core
 */
defined( 'ABSPATH' ) || exit;

class CFOREX_Product_Admin {
	const DEFAULT_PRICE = '139';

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

	/**
	 * Store the customer ZIP outside the web document root. EDD receives an
	 * absolute path and serves it only after checking its signed download URL.
	 *
	 * @return array|null|WP_Error Private file record, or null when no new file was selected.
	 */
	private static function store_private_zip_upload() {
		if ( empty( $_FILES['product_file_upload'] ) || ! is_array( $_FILES['product_file_upload'] ) ) {
			return null;
		}

		$upload = $_FILES['product_file_upload'];
		$error = isset( $upload['error'] ) ? absint( $upload['error'] ) : UPLOAD_ERR_NO_FILE;
		if ( UPLOAD_ERR_NO_FILE === $error ) {
			return null;
		}
		if (
			UPLOAD_ERR_OK !== $error ||
			empty( $upload['tmp_name'] ) ||
			! is_uploaded_file( $upload['tmp_name'] ) ||
			! isset( $upload['name'] )
		) {
			return new WP_Error( 'cforex_zip_upload_failed', 'ZIP upload did not complete successfully.' );
		}

		$original_name = sanitize_file_name( wp_unslash( $upload['name'] ) );
		$size = isset( $upload['size'] ) ? absint( $upload['size'] ) : 0;
		$max_size = function_exists( 'wp_max_upload_size' ) ? absint( wp_max_upload_size() ) : 0;
		if (
			'zip' !== strtolower( pathinfo( $original_name, PATHINFO_EXTENSION ) ) ||
			$size < 22 ||
			( $max_size > 0 && $size > $max_size )
		) {
			return new WP_Error( 'cforex_zip_upload_invalid', 'Choose a valid ZIP file within the server upload-size limit.' );
		}

		$signature = file_get_contents( $upload['tmp_name'], false, null, 0, 4 );
		if ( ! in_array( $signature, array( "PK\x03\x04", "PK\x05\x06", "PK\x07\x08" ), true ) ) {
			return new WP_Error( 'cforex_zip_signature_invalid', 'The uploaded file does not have a valid ZIP signature.' );
		}

		if ( class_exists( 'ZipArchive' ) ) {
			$archive = new ZipArchive();
			$opened = $archive->open( $upload['tmp_name'], ZipArchive::CHECKCONS );
			if ( true !== $opened ) {
				return new WP_Error( 'cforex_zip_archive_invalid', 'The uploaded ZIP archive failed integrity validation.' );
			}
			$archive->close();
		}

		$directory = cforex_core_private_download_directory( true );
		if ( ! $directory || ! is_writable( $directory ) ) {
			return new WP_Error( 'cforex_private_directory_unavailable', 'The private download directory outside the public web root is not writable.' );
		}

		$target_name = 'atlas-' . strtolower( wp_generate_password( 24, false, false ) ) . '.zip';
		$target_name = wp_unique_filename( $directory, $target_name );
		$target_path = trailingslashit( $directory ) . $target_name;
		if ( ! move_uploaded_file( $upload['tmp_name'], $target_path ) ) {
			return new WP_Error( 'cforex_private_move_failed', 'The ZIP could not be moved into private download storage.' );
		}
		@chmod( $target_path, 0640 );

		if ( ! cforex_core_is_private_download_file( $target_path ) ) {
			@unlink( $target_path );
			return new WP_Error( 'cforex_private_path_invalid', 'The stored ZIP is not inside the private download directory.' );
		}

		return array(
			'file' => $target_path,
			'name' => $original_name ? $original_name : 'CFOREX-Atlas.zip',
		);
	}

	/** Return the canonical product and every Polylang translation ID. */
	private static function translated_download_ids( $download_id ) {
		$ids = array( absint( $download_id ) );
		if ( function_exists( 'pll_languages_list' ) && function_exists( 'pll_get_post' ) ) {
			foreach ( (array) pll_languages_list( array( 'fields' => 'slug' ) ) as $language ) {
				$translated_id = absint( pll_get_post( $download_id, sanitize_key( $language ) ) );
				if ( $translated_id && 'download' === get_post_type( $translated_id ) ) {
					$ids[] = $translated_id;
				}
			}
		}
		return array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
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
		if ( '' === $title || ! preg_match( '/^\d+$/', $price_input ) || (float) $price_input <= 0 ) {
			self::redirect( 'product-invalid' );
		}

		$existing_files = function_exists( 'edd_get_download_files' )
			? edd_get_download_files( $download_id )
			: get_post_meta( $download_id, 'edd_download_files', true );
		$existing_file = is_array( $existing_files ) && ! empty( $existing_files ) ? reset( $existing_files ) : array();
		$existing_file = is_array( $existing_file ) ? $existing_file : array();
		$existing_path = isset( $existing_file['file'] ) ? (string) $existing_file['file'] : '';
		$private_file = cforex_core_is_private_download_file( $existing_path ) ? $existing_path : '';
		$upload_result = self::store_private_zip_upload();
		if ( is_wp_error( $upload_result ) ) {
			self::redirect( 'product-invalid-file' );
		}

		$file_name = isset( $_POST['product_file_name'] ) ? sanitize_file_name( wp_unslash( $_POST['product_file_name'] ) ) : '';
		$file_path = $private_file;
		if ( is_array( $upload_result ) ) {
			$file_path = $upload_result['file'];
			if ( '' === $file_name ) {
				$file_name = $upload_result['name'];
			}
		} elseif ( '' === $file_name && $private_file ) {
			$file_name = isset( $existing_file['name'] ) ? sanitize_file_name( $existing_file['name'] ) : 'CFOREX-Atlas.zip';
		}

		$product_status = isset( $_POST['product_status'] ) ? sanitize_key( wp_unslash( $_POST['product_status'] ) ) : 'draft';
		$product_status = in_array( $product_status, array( 'draft', 'publish' ), true ) ? $product_status : 'draft';
		if ( 'publish' === $product_status && ! $file_path ) {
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
			if ( is_array( $upload_result ) && ! empty( $upload_result['file'] ) ) {
				@unlink( $upload_result['file'] );
			}
			self::redirect( 'product-save-failed' );
		}

		$price = function_exists( 'edd_sanitize_amount' )
			? edd_sanitize_amount( $price_input )
			: number_format( (float) $price_input, 0, '.', '' );
		update_post_meta( $download_id, 'edd_price', $price );

		// Always restore EDD's standard single-product type and keep Variable Pricing disabled.
		delete_post_meta( $download_id, '_edd_product_type' );
		update_post_meta( $download_id, '_variable_pricing', '0' );
		delete_post_meta( $download_id, 'edd_variable_prices' );
		delete_post_meta( $download_id, '_edd_price_options_mode' );
		update_post_meta( $download_id, '_edd_hide_purchase_link', '1' );

		if ( $file_path ) {
			$file = array(
				'name'      => $file_name ? $file_name : 'CFOREX-Atlas.zip',
				'file'      => $file_path,
				'condition' => 'all',
			);
			foreach ( self::translated_download_ids( $download_id ) as $translated_download_id ) {
				update_post_meta( $translated_download_id, 'edd_download_files', array( 1 => $file ) );
			}
		} elseif ( empty( $existing_files ) ) {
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
		$price = $price > 0 ? number_format( $price, 0, '.', '' ) : self::DEFAULT_PRICE;
		$file_path = isset( $file['file'] ) ? (string) $file['file'] : '';
		$file_name = isset( $file['name'] ) ? (string) $file['name'] : '';
		$file_is_private = cforex_core_is_private_download_file( $file_path );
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
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-settings-form cforex-product-editor__form">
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
						<div class="cforex-product-price-input"><span>$</span><input id="cforex-product-price" name="product_price" type="number" min="1" step="1" required value="<?php echo esc_attr( $price ); ?>"></div>
						<small>قیمت باید به‌صورت عدد صحیح دلار و بدون رقم اعشار وارد شود. قیمت پیشنهادی اولیه ۱۳۹ دلار است و در رکورد EDD ذخیره می‌شود.</small>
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
						<label for="cforex-product-file-upload">فایل ZIP خصوصی محصول</label>
						<?php if ( '' !== $file_path ) : ?>
							<div class="<?php echo $file_is_private ? 'cforex-product-file-status is-secure' : 'cforex-product-file-status is-warning'; ?>">
								<strong><?php echo $file_is_private ? 'فایل خصوصی ثبت‌شده' : 'فایل فعلی در محل خصوصی نیست'; ?></strong>
								<code dir="ltr"><?php echo esc_html( $file_name ? $file_name : basename( $file_path ) ); ?></code>
								<?php if ( ! $file_is_private ) : ?><span>این فایل تا بارگذاری مجدد در فضای خصوصی خارج از public root برای فروش قابل استفاده نیست.</span><?php endif; ?>
							</div>
						<?php else : ?>
							<div class="cforex-product-file-status is-warning"><strong>هنوز فایل خصوصی ثبت نشده است.</strong><span>فایل ZIP نهایی را از رایانه انتخاب کن.</span></div>
						<?php endif; ?>
						<input id="cforex-product-file-upload" name="product_file_upload" type="file" accept=".zip,application/zip" class="cforex-private-zip-upload">
						<small>فایل به پوشه‌ای خارج از ریشهٔ عمومی وب منتقل می‌شود؛ لینک مستقیم عمومی یا پیوست Media Library برای تحویل محصول پذیرفته نیست. فایل قدیمی را یک بار دوباره از همین قسمت بارگذاری کن تا دسترسی مستقیم آن از بین برود.</small>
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

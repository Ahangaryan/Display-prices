<?php
/**
 * Admin view: connection settings and promo box settings.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$has_key = '' !== trim( (string) $settings['api_key'] );
?>
<div class="dp-settings-layout">
	<div class="dp-settings-main">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-form" data-dp-ajax-form>
			<?php DP_Admin::nonce_field(); ?>
			<input type="hidden" name="action" value="dp_save_connection">

			<div class="dp-card">
				<h2>اتصال به API ارزداد</h2>
				<div class="dp-field">
					<label for="dp-api-base">آدرس پایه API</label>
					<input id="dp-api-base" type="text" name="api_base" class="regular-text" value="<?php echo esc_attr( (string) $settings['api_base'] ); ?>" dir="ltr" placeholder="https://arzdad.ir">
					<p class="description">آدرس سرور ارزداد را وارد کنید. افزونه مسیر <code>/api/v1</code> را خودش به آدرس اضافه می‌کند. مثال: <code dir="ltr">https://arzdad.ir</code></p>
				</div>

				<div class="dp-field">
					<label for="dp-api-key">کلید API (X-API-Key)</label>
					<div class="dp-input-group">
						<input id="dp-api-key" type="password" name="api_key" class="regular-text" value="<?php echo esc_attr( (string) $settings['api_key'] ); ?>" dir="ltr" autocomplete="off">
						<button type="button" class="button dp-toggle-password" data-target="dp-api-key">نمایش کلید</button>
					</div>
					<p class="description">برای دریافت کلید API و خرید اشتراک به <a href="https://arzdad.ir" target="_blank" rel="noopener nofollow">arzdad.ir</a> مراجعه کنید. برای نگهداری کلید فعلی، این فیلد را خالی نگذارید.</p>
					<label class="dp-check"><input type="checkbox" name="clear_key" value="1"> کلید ذخیره‌شده حذف شود</label>
				</div>

				<div class="dp-number-grid">
					<div class="dp-field">
						<label for="dp-cache-ttl">مدت کش قیمت‌ها (ثانیه)</label>
						<input id="dp-cache-ttl" type="number" name="cache_ttl" min="5" max="300" value="<?php echo esc_attr( (string) (int) $settings['cache_ttl'] ); ?>">
						<p class="description">کش فقط زمان پاسخ را در وضعیت سالم کوتاه می‌کند. مقدار پیشنهادی: ۶۰ ثانیه. با هر تغییر تنظیمات کش فورا پاک می‌شود و در خطای API هیچ قیمت کش‌شده‌ای نمایش داده نمی‌شود.</p>
					</div>
					<div class="dp-field">
						<label for="dp-update-format">قالب پیش‌فرض زمان به‌روزرسانی</label>
						<select id="dp-update-format" name="update_format">
							<option value="relative" <?php selected( $settings['update_format'], 'relative' ); ?>>زمان نسبی (مثلا ۲ دقیقه پیش)</option>
							<option value="jalali" <?php selected( $settings['update_format'], 'jalali' ); ?>>تاریخ و ساعت شمسی</option>
							<option value="both" <?php selected( $settings['update_format'], 'both' ); ?>>نسبی و شمسی</option>
						</select>
					</div>
				</div>

				<div class="dp-test-box">
					<button type="button" id="dp-test-connection" class="button button-secondary">بررسی اتصال</button>
					<span id="dp-test-result" class="dp-test-result" role="status" aria-live="polite"></span>
				</div>
				<?php if ( $has_key && ! empty( $status['message'] ) ) : ?>
					<p class="description">آخرین نتیجه بررسی: <?php echo esc_html( (string) $status['message'] ); ?></p>
				<?php endif; ?>
			</div>

			<div class="dp-card">
				<h2>باکس تبلیغاتی نبود API</h2>
				<p class="description">این باکس فقط وقتی نمایش داده می‌شود که کلید API وارد نشده یا کلید نامعتبر یا غیرفعال باشد. با داشتن کلید معتبر و اتصال موفق، این باکس در هیچ خروجی شورت‌کد یا المنتور نمایش داده نمی‌شود. متن، تصویر، لینک و رنگ‌ها کاملا قابل ویرایش هستند.</p>
				<label class="dp-check"><input type="checkbox" name="promo_enabled" value="1" <?php checked( ! empty( $settings['promo_enabled'] ) ); ?>> نمایش باکس به کاربران وقتی کلید API معتبر نیست</label>

				<div class="dp-field">
					<label for="dp-promo-title">عنوان باکس</label>
					<input id="dp-promo-title" type="text" name="promo_title" class="large-text" value="<?php echo esc_attr( (string) $settings['promo_title'] ); ?>">
				</div>
				<div class="dp-field">
					<label for="dp-promo-text">متن پیام</label>
					<textarea id="dp-promo-text" name="promo_text" rows="3" class="large-text"><?php echo esc_textarea( (string) $settings['promo_text'] ); ?></textarea>
				</div>
				<div class="dp-number-grid">
					<div class="dp-field">
						<label for="dp-promo-button-text">متن دکمه</label>
						<input id="dp-promo-button-text" type="text" name="promo_button_text" class="regular-text" value="<?php echo esc_attr( (string) $settings['promo_button_text'] ); ?>">
					</div>
					<div class="dp-field">
						<label for="dp-promo-url">لینک دکمه</label>
						<input id="dp-promo-url" type="url" name="promo_url" class="regular-text" value="<?php echo esc_attr( (string) $settings['promo_url'] ); ?>" dir="ltr" placeholder="https://arzdad.ir">
					</div>
				</div>
				<div class="dp-field">
					<label for="dp-promo-image">آدرس تصویر یا آیکن (اختیاری)</label>
					<input id="dp-promo-image" type="url" name="promo_image" class="regular-text" value="<?php echo esc_attr( (string) $settings['promo_image'] ); ?>" dir="ltr" placeholder="https://example.com/icon.png">
					<p class="description">اگر خالی باشد، آیکن پیش‌فرض نمایش داده می‌شود.</p>
				</div>

				<h3 class="dp-subtitle">رنگ‌های باکس</h3>
				<div class="dp-color-grid">
					<div class="dp-field">
						<label for="dp-promo-bg-color">پس‌زمینه باکس</label>
						<input id="dp-promo-bg-color" type="color" name="promo_bg_color" value="<?php echo esc_attr( DP_Settings::sanitize_hex( $settings['promo_bg_color'], '#ffffff' ) ); ?>">
					</div>
					<div class="dp-field">
						<label for="dp-promo-text-color">رنگ متن</label>
						<input id="dp-promo-text-color" type="color" name="promo_text_color" value="<?php echo esc_attr( DP_Settings::sanitize_hex( $settings['promo_text_color'], '#1f2937' ) ); ?>">
					</div>
					<div class="dp-field">
						<label for="dp-promo-btn-color">رنگ دکمه</label>
						<input id="dp-promo-btn-color" type="color" name="promo_btn_color" value="<?php echo esc_attr( DP_Settings::sanitize_hex( $settings['promo_btn_color'], '#c9971c' ) ); ?>">
					</div>
					<div class="dp-field">
						<label for="dp-promo-btn-text-color">رنگ متن دکمه</label>
						<input id="dp-promo-btn-text-color" type="color" name="promo_btn_text_color" value="<?php echo esc_attr( DP_Settings::sanitize_hex( $settings['promo_btn_text_color'], '#ffffff' ) ); ?>">
					</div>
				</div>
			</div>

			<div class="dp-form-actions">
				<button type="submit" class="button button-primary button-hero">ذخیره تنظیمات</button>
			</div>
		</form>
	</div>

	<div class="dp-settings-side">
		<div class="dp-card">
			<h2>راهنمای سریع</h2>
			<ol class="dp-help-list">
				<li>از سایت <a href="https://arzdad.ir" target="_blank" rel="noopener nofollow">arzdad.ir</a> کلید API تهیه کنید.</li>
				<li>آدرس پایه API و کلید را در فرم روبه‌رو وارد کنید.</li>
				<li>دکمه «بررسی اتصال» را بزنید تا اتصال با API واقعی آزمایش شود.</li>
				<li>تنظیمات را ذخیره کنید و در صفحه «قیمت‌ها و نمایش» قیمت‌های مجاز کلید خود را ببینید.</li>
			</ol>
			<p class="description">فقط قیمت‌هایی که API برای کلید شما برمی‌گرداند در پنل و خروجی‌ها نمایش داده می‌شوند.</p>
		</div>
	</div>
</div>

<?php
/**
 * Admin view: connection settings.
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
					<input id="dp-api-base" type="text" name="api_base" class="regular-text" value="<?php echo esc_attr( (string) $settings['api_base'] ); ?>" dir="ltr" placeholder="https://api.arzdad.ir/">
					<p class="description">آدرس سرور ارزداد را وارد کنید. افزونه مسیر <code>/api/v1</code> را خودش به آدرس اضافه می‌کند. مثال: <code dir="ltr">https://api.arzdad.ir/</code></p>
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

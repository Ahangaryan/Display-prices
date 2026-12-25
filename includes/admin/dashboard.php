<?php
/**
 * Admin view: dashboard.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$has_key   = '' !== trim( (string) $settings['api_key'] );
$next_cron = isset( $next_cron ) ? $next_cron : false;
$status    = isset( $status ) ? $status : array();
$stats     = isset( $stats ) ? $stats : array();
?>
<div class="dp-dashboard-grid">
	<div class="dp-card">
		<h2>وضعیت اتصال به ارزداد</h2>
		<?php if ( ! $has_key ) : ?>
			<div class="dp-alert dp-alert-warning">
				<p>کلید API وارد نشده است. برای نمایش قیمت‌ها از ارزداد API تهیه کنید و به <a href="https://arzdad.ir" target="_blank" rel="noopener nofollow">arzdad.ir</a> مراجعه کنید.</p>
			</div>
		<?php elseif ( ! empty( $status['ok'] ) ) : ?>
			<div class="dp-alert dp-alert-success">
				<p><?php echo esc_html( (string) $status['message'] ); ?></p>
				<?php if ( ! empty( $status['time'] ) ) : ?>
					<small>آخرین بررسی: <?php echo esc_html( DP_Formatter::jalali_date( (int) $status['time'] ) ); ?></small>
				<?php endif; ?>
			</div>
		<?php elseif ( ! empty( $status['message'] ) ) : ?>
			<div class="dp-alert dp-alert-error">
				<p><?php echo esc_html( (string) $status['message'] ); ?></p>
				<?php if ( ! empty( $status['time'] ) ) : ?>
					<small>آخرین بررسی: <?php echo esc_html( DP_Formatter::jalali_date( (int) $status['time'] ) ); ?></small>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<div class="dp-alert dp-alert-info">
				<p>کلید API ذخیره شده است، اما اتصال هنوز بررسی نشده است. در صفحه تنظیمات اتصال دکمه بررسی اتصال را بزنید.</p>
			</div>
		<?php endif; ?>
		<div class="dp-actions">
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=dp-connection' ) ); ?>">تنظیمات اتصال</a>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-inline-form" data-dp-ajax-form>
				<?php DP_Admin::nonce_field(); ?>
				<input type="hidden" name="action" value="dp_refresh_prices">
				<button type="submit" class="button">به‌روزرسانی قیمت‌ها</button>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-inline-form" data-dp-ajax-form>
				<?php DP_Admin::nonce_field(); ?>
				<input type="hidden" name="action" value="dp_clear_cache">
				<input type="hidden" name="dp_return" value="display-prices">
				<button type="submit" class="button">پاک کردن کش</button>
			</form>
		</div>
	</div>

	<div class="dp-card">
		<h2>آمار کوتاه</h2>
		<div class="dp-stats">
			<div class="dp-stat">
				<span class="dp-stat-value"><?php echo esc_html( DP_Formatter::to_persian_digits( (string) ( $stats['catalog'] ?? 0 ) ) ); ?></span>
				<span class="dp-stat-label">قیمت مجاز کلید API</span>
			</div>
			<div class="dp-stat">
				<span class="dp-stat-value"><?php echo esc_html( DP_Formatter::to_persian_digits( (string) ( $stats['selected'] ?? 0 ) ) ); ?></span>
				<span class="dp-stat-label">قیمت انتخاب‌شده برای نمایش</span>
			</div>
			<div class="dp-stat">
				<span class="dp-stat-value"><?php echo esc_html( DP_Formatter::to_persian_digits( (string) ( $stats['subscribers_active'] ?? 0 ) ) ); ?></span>
				<span class="dp-stat-label">مشترک فعال خبرنامه</span>
			</div>
			<div class="dp-stat">
				<span class="dp-stat-value"><?php echo esc_html( DP_Formatter::to_persian_digits( (string) ( $stats['subscribers_total'] ?? 0 ) ) ); ?></span>
				<span class="dp-stat-label">کل مشترکان خبرنامه</span>
			</div>
		</div>
	</div>

	<div class="dp-card">
		<h2>آخرین داده‌ها و زمان‌بند</h2>
		<ul class="dp-list">
			<li><strong>آخرین دریافت موفق از API:</strong> <?php echo ! empty( $stats['last_fetch'] ) ? esc_html( DP_Formatter::jalali_date( (int) $stats['last_fetch'] ) . ' (' . DP_Formatter::relative_time( (int) $stats['last_fetch'] ) . ')' ) : 'هنوز داده‌ای دریافت نشده است.'; ?></li>
			<li><strong>آخرین به‌روزرسانی قیمت‌ها:</strong> <?php echo ! empty( $stats['last_update'] ) ? esc_html( DP_Formatter::jalali_date( (int) $stats['last_update'] ) . ' (' . DP_Formatter::relative_time( (int) $stats['last_update'] ) . ')' ) : 'نامشخص'; ?></li>
			<li><strong>زمان‌بند وردپرس:</strong>
				<?php if ( $next_cron ) : ?>
					فعال است. اجرای بعدی: <?php echo esc_html( DP_Formatter::jalali_date( (int) $next_cron ) ); ?>
				<?php else : ?>
					غیرفعال است و رویداد هر دقیقه ثبت نشده است. افزونه را یک بار غیرفعال و فعال کنید یا صفحه خبرنامه را ببینید.
				<?php endif; ?>
			</li>
			<li><strong>کلید API:</strong> <?php echo $has_key ? 'ذخیره شده است.' : 'وارد نشده است.'; ?></li>
		</ul>
	</div>

	<div class="dp-card">
		<h2>دسترسی سریع</h2>
		<div class="dp-quick-links">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=dp-prices' ) ); ?>">انتخاب قیمت‌ها و مجموعه‌ها</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=dp-style' ) ); ?>">استایل و رنگ</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=dp-newsletter' ) ); ?>">زمان‌بندی خبرنامه</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=dp-subscribers' ) ); ?>">مدیریت مشتریان</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=dp-guide' ) ); ?>">راهنمای شورت‌کدها</a>
		</div>
	</div>
</div>

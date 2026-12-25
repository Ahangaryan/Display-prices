<?php
/**
 * Admin view: send logs.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$level_labels = array(
	'success' => 'موفق',
	'error'   => 'خطا',
	'info'    => 'اطلاع',
	'warning' => 'هشدار',
);
$total_pages = max( 1, (int) ceil( $total / max( 1, $per ) ) );
?>
<div class="dp-card">
	<div class="dp-list-toolbar">
		<div class="dp-filter-tabs">
			<a class="button button-small <?php echo '' === $level ? 'button-primary' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=dp-logs' ) ); ?>">همه</a>
			<?php foreach ( $level_labels as $slug => $label ) : ?>
				<a class="button button-small <?php echo $level === $slug ? 'button-primary' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=dp-logs&level=' . $slug ) ); ?>"><?php echo esc_html( $label ); ?> (<?php echo esc_html( DP_Formatter::to_persian_digits( (string) DP_Log::count( $slug ) ) ); ?>)</a>
			<?php endforeach; ?>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="آیا از پاک کردن همه لاگ‌ها مطمئن هستید؟">
			<?php DP_Admin::nonce_field(); ?>
			<input type="hidden" name="action" value="dp_logs_clear">
			<button type="submit" class="button button-small dp-danger">پاک کردن لاگ‌ها</button>
		</form>
	</div>

	<p class="description">لاگ‌ها برای عیب‌یابی ارسال ایمیل‌های خبرنامه نگه داشته می‌شوند. تعداد کل: <?php echo esc_html( DP_Formatter::to_persian_digits( (string) $total ) ); ?></p>

	<div class="dp-table-scroll">
		<table class="widefat striped dp-logs-table">
			<thead>
				<tr><th style="width:170px;">زمان</th><th style="width:80px;">وضعیت</th><th style="width:130px;">بخش</th><th style="width:180px;">ایمیل</th><th>پیام</th></tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="5">هنوز لاگی ثبت نشده است.</td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( DP_Formatter::jalali_date( DP_Formatter::mysql_utc_to_ts( $row->created_at ) ) ); ?></td>
						<td><span class="dp-badge dp-badge-<?php echo esc_attr( 'success' === $row->level ? 'success' : ( 'error' === $row->level ? 'error' : ( 'warning' === $row->level ? 'warning' : 'info' ) ) ); ?>"><?php echo esc_html( isset( $level_labels[ $row->level ] ) ? $level_labels[ $row->level ] : $row->level ); ?></span></td>
						<td><?php echo esc_html( $row->context ); ?></td>
						<td dir="ltr" class="dp-email-cell"><?php echo esc_html( $row->email ); ?></td>
						<td><?php echo esc_html( $row->message ); ?> <?php if ( ! empty( $row->schedule_id ) ) : ?><br><small class="description">شناسه بازه: <code dir="ltr"><?php echo esc_html( $row->schedule_id ); ?></code></small><?php endif; ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if ( $total_pages > 1 ) : ?>
		<div class="dp-pagination">
			<?php for ( $i = 1; $i <= $total_pages; $i++ ) : ?>
				<?php $url = add_query_arg( array( 'page' => 'dp-logs', 'level' => $level, 'paged' => $i ), admin_url( 'admin.php' ) ); ?>
				<a class="button button-small <?php echo $i === $paged ? 'button-primary' : ''; ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( DP_Formatter::to_persian_digits( (string) $i ) ); ?></a>
			<?php endfor; ?>
		</div>
	<?php endif; ?>
</div>

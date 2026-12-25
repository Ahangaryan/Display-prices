<?php
/**
 * Admin view: subscribers management.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$base_args = array(
	'page'   => 'dp-subscribers',
	's'      => $filters['search'],
	'status' => $filters['status'],
	'group'  => $filters['group'],
);
$total_pages = max( 1, (int) ceil( $total / max( 1, $per ) ) );
?>
<div class="dp-card">
	<h2>افزودن مشترک دستی</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-inline-fields">
		<?php DP_Admin::nonce_field(); ?>
		<input type="hidden" name="action" value="dp_subscriber_add">
		<div class="dp-field">
			<label for="dp-add-email">ایمیل</label>
			<input id="dp-add-email" type="email" name="email" dir="ltr" required placeholder="user@example.com">
		</div>
		<div class="dp-field">
			<label for="dp-add-group">گروه</label>
			<select id="dp-add-group" name="group_id">
				<option value="0">عمومی</option>
				<?php foreach ( $groups as $group ) : ?>
					<option value="<?php echo esc_attr( (string) $group->id ); ?>"><?php echo esc_html( $group->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="dp-field">
			<label for="dp-add-status">وضعیت</label>
			<select id="dp-add-status" name="status">
				<option value="1">فعال</option>
				<option value="0">غیرفعال</option>
			</select>
		</div>
		<button type="submit" class="button button-primary">افزودن مشترک</button>
	</form>
</div>

<div class="dp-card">
	<div class="dp-list-toolbar">
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="dp-filter-form">
			<input type="hidden" name="page" value="dp-subscribers">
			<input type="search" name="s" value="<?php echo esc_attr( $filters['search'] ); ?>" placeholder="جست‌وجوی ایمیل...">
			<select name="status">
				<option value="">همه وضعیت‌ها</option>
				<option value="1" <?php selected( $filters['status'], '1' ); ?>>فعال</option>
				<option value="0" <?php selected( $filters['status'], '0' ); ?>>غیرفعال</option>
			</select>
			<select name="group">
				<option value="">همه گروه‌ها</option>
				<option value="0" <?php selected( $filters['group'], '0' ); ?>>عمومی</option>
				<?php foreach ( $groups as $group ) : ?>
					<option value="<?php echo esc_attr( (string) $group->id ); ?>" <?php selected( $filters['group'], (string) $group->id ); ?>><?php echo esc_html( $group->name ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button">فیلتر</button>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php DP_Admin::nonce_field(); ?>
			<input type="hidden" name="action" value="dp_subscribers_export">
			<input type="hidden" name="s" value="<?php echo esc_attr( $filters['search'] ); ?>">
			<input type="hidden" name="status" value="<?php echo esc_attr( $filters['status'] ); ?>">
			<input type="hidden" name="group" value="<?php echo esc_attr( $filters['group'] ); ?>">
			<button type="submit" class="button button-secondary">خروجی CSV</button>
		</form>
	</div>

	<p class="description">تعداد کل نتایج: <?php echo esc_html( DP_Formatter::to_persian_digits( (string) $total ) ); ?></p>

	<div class="dp-table-scroll">
		<table class="widefat striped dp-subscribers-table">
			<thead>
				<tr>
					<th>ایمیل</th>
					<th>گروه</th>
					<th>وضعیت</th>
					<th>تاریخ عضویت</th>
					<th>عملیات</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="5">مشترکی پیدا نشد.</td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td dir="ltr" class="dp-email-cell"><?php echo esc_html( $row->email ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-inline-fields dp-group-form">
								<?php DP_Admin::nonce_field(); ?>
								<input type="hidden" name="action" value="dp_subscriber_group">
								<input type="hidden" name="id" value="<?php echo esc_attr( (string) $row->id ); ?>">
								<input type="hidden" name="paged" value="<?php echo esc_attr( (string) $paged ); ?>">
								<select name="group_id" aria-label="گروه مشترک">
									<option value="0" <?php selected( (int) $row->group_id, 0 ); ?>>عمومی</option>
									<?php foreach ( $groups as $group ) : ?>
										<option value="<?php echo esc_attr( (string) $group->id ); ?>" <?php selected( (int) $row->group_id, (int) $group->id ); ?>><?php echo esc_html( $group->name ); ?></option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="button button-small">تغییر</button>
							</form>
						</td>
						<td>
							<?php if ( 1 === (int) $row->status ) : ?>
								<span class="dp-badge dp-badge-success">فعال</span>
							<?php else : ?>
								<span class="dp-badge dp-badge-muted">غیرفعال</span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( DP_Formatter::jalali_date( DP_Formatter::mysql_utc_to_ts( $row->created_at ) ) ); ?></td>
						<td class="dp-row-actions">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php DP_Admin::nonce_field(); ?>
								<input type="hidden" name="action" value="dp_subscriber_toggle">
								<input type="hidden" name="id" value="<?php echo esc_attr( (string) $row->id ); ?>">
								<input type="hidden" name="paged" value="<?php echo esc_attr( (string) $paged ); ?>">
								<button type="submit" class="button button-small"><?php echo 1 === (int) $row->status ? 'غیرفعال کردن' : 'فعال کردن'; ?></button>
							</form>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="آیا از حذف این مشترک مطمئن هستید؟">
								<?php DP_Admin::nonce_field(); ?>
								<input type="hidden" name="action" value="dp_subscriber_delete">
								<input type="hidden" name="id" value="<?php echo esc_attr( (string) $row->id ); ?>">
								<input type="hidden" name="paged" value="<?php echo esc_attr( (string) $paged ); ?>">
								<button type="submit" class="button button-small dp-danger">حذف</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if ( $total_pages > 1 ) : ?>
		<div class="dp-pagination">
			<?php
			for ( $i = 1; $i <= $total_pages; $i++ ) {
				if ( $total_pages > 12 && $i > 3 && $i < $total_pages - 2 && abs( $i - $paged ) > 1 ) {
					if ( $i === 4 ) {
						echo '<span>...</span>';
					}
					continue;
				}
				$url = add_query_arg( array_merge( $base_args, array( 'paged' => $i ) ), admin_url( 'admin.php' ) );
				echo '<a class="button button-small' . ( $i === $paged ? ' button-primary' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( DP_Formatter::to_persian_digits( (string) $i ) ) . '</a>';
			}
			?>
		</div>
	<?php endif; ?>
</div>

<?php
/**
 * Admin view: price selection and saved sets (only live API prices).
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$selected    = isset( $settings['selected_prices'] ) ? (array) $settings['selected_prices'] : array();
$order       = isset( $settings['price_order'] ) && is_array( $settings['price_order'] ) ? $settings['price_order'] : array();
$sets        = isset( $settings['sets'] ) && is_array( $settings['sets'] ) ? $settings['sets'] : array();
$name_map    = array();
foreach ( $rows as $row ) {
	$name_map[ $row['key'] ] = $row['name'];
}
$has_catalog = ! empty( $catalog );
$api_error   = isset( $status['ok'] ) && empty( $status['ok'] ) && ! empty( $status['message'] ) ? (string) $status['message'] : '';
?>
<div class="dp-card">
	<h2>لیست قیمت‌های API</h2>
	<p class="description">این لیست مستقیما از API ارزداد با کلید شما خوانده می‌شود. فقط قیمت‌هایی که پلن و کلید شما اجازه خواندن آن‌ها را دارد در این جدول و در خروجی‌ها وجود دارد.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-inline-form" data-dp-ajax-form>
		<?php DP_Admin::nonce_field(); ?>
		<input type="hidden" name="action" value="dp_fetch_catalog">
		<input type="hidden" name="dp_return" value="dp-prices">
		<button type="submit" class="button button-secondary">دریافت یا به‌روزرسانی لیست از API</button>
	</form>
	<?php if ( ! $has_catalog ) : ?>
		<div class="dp-alert dp-alert-info">
			<?php if ( '' !== $api_error ) : ?>
				<p><?php echo esc_html( $api_error ); ?></p>
			<?php else : ?>
				<p>هنوز قیمتی از API دریافت نشده است. کلید API را در تنظیمات اتصال بررسی کنید و دکمه دریافت لیست را بزنید.</p>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-form" data-dp-ajax-form>
	<?php DP_Admin::nonce_field(); ?>
	<input type="hidden" name="action" value="dp_save_prices">
	<div class="dp-card">
		<h2>انتخاب قیمت‌ها و ترتیب نمایش</h2>
		<p class="description">قیمت‌های موردنظر را تیک بزنید. اگر هیچ قیمتی تیک نخورد، همه قیمت‌های مجاز API نمایش داده می‌شوند. برای تغییر ترتیب، ردیف‌ها را با ماوس بکشید یا شماره ترتیب را وارد کنید.</p>
		<div class="dp-table-scroll">
			<table class="widefat striped dp-sortable" id="dp-price-rows">
				<thead>
					<tr>
						<th style="width:40px;">جابه‌جایی</th>
						<th style="width:64px;">نمایش</th>
						<th>نام قیمت</th>
						<th style="width:150px;">شناسه</th>
						<th style="width:150px;">واحد</th>
						<th style="width:180px;">قیمت فعلی (تومان)</th>
						<th style="width:100px;">زمان به‌روزرسانی</th>
						<th style="width:80px;">ترتیب</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rows ) ) : ?>
						<tr><td colspan="8">قیمتی برای نمایش نیست. ابتدا با کلید معتبر لیست قیمت‌ها را از API دریافت کنید.</td></tr>
					<?php endif; ?>
					<?php foreach ( $rows as $index => $row ) : ?>
						<?php
						$is_selected = empty( $selected ) ? true : in_array( $row['key'], $selected, true );
						$order_value = isset( $order[ $row['key'] ] ) ? (int) $order[ $row['key'] ] : ( $index + 1 );
						$unit_label  = isset( $row['unit_label'] ) && '' !== $row['unit_label'] ? $row['unit_label'] : 'تومان';
						?>
						<tr draggable="true" data-key="<?php echo esc_attr( $row['key'] ); ?>">
							<td class="dp-drag-handle" title="برای جابه‌جایی بکشید">≡</td>
							<td><input type="checkbox" name="selected[]" value="<?php echo esc_attr( $row['key'] ); ?>" <?php checked( $is_selected ); ?> aria-label="انتخاب <?php echo esc_attr( $row['name'] ); ?>"></td>
							<td><strong><?php echo esc_html( $row['name'] ); ?></strong></td>
							<td><code dir="ltr"><?php echo esc_html( $row['key'] ); ?></code></td>
							<td><?php echo esc_html( $unit_label ); ?></td>
							<td><?php echo esc_html( DP_Formatter::format_price( $row['toman'] ) ); ?> تومان</td>
							<td><?php echo ! empty( $row['updated_ts'] ) ? esc_html( DP_Formatter::relative_time( (int) $row['updated_ts'] ) ) : '<span class="description">نامشخص</span>'; ?></td>
							<td><input type="number" class="small-text dp-order-input" name="order[<?php echo esc_attr( $row['key'] ); ?>]" value="<?php echo esc_attr( (string) $order_value ); ?>" min="0" step="1"></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<div class="dp-form-actions">
			<button type="submit" class="button button-primary">ذخیره انتخاب‌ها</button>
		</div>
	</div>
</form>

<div class="dp-settings-layout">
	<div class="dp-settings-main">
		<div class="dp-card">
			<h2>مجموعه‌های ذخیره‌شده</h2>
			<p class="description">با ساخت مجموعه می‌توانید چند قیمت را با یک نامک در شورت‌کد یا ویجت المنتور استفاده کنید. مثال: <code dir="ltr">[display_price_table set="main"]</code></p>

			<?php if ( empty( $sets ) ) : ?>
				<p>هنوز مجموعه‌ای ساخته نشده است.</p>
			<?php else : ?>
				<div class="dp-table-scroll">
					<table class="widefat striped">
						<thead><tr><th>نام مجموعه</th><th>نامک</th><th>قیمت‌ها</th><th style="width:90px;">حذف</th></tr></thead>
						<tbody>
							<?php foreach ( $sets as $set ) : ?>
								<?php
								$set_slug = isset( $set['slug'] ) ? (string) $set['slug'] : '';
								$set_ids  = isset( $set['ids'] ) ? (array) $set['ids'] : array();
								$names    = array();
								foreach ( $set_ids as $key ) {
									$names[] = isset( $name_map[ $key ] ) ? $name_map[ $key ] : $key;
								}
								?>
								<tr>
									<td><strong><?php echo esc_html( isset( $set['name'] ) ? (string) $set['name'] : '' ); ?></strong></td>
									<td><code dir="ltr"><?php echo esc_html( $set_slug ); ?></code></td>
									<td><?php echo esc_html( implode( '، ', $names ) ); ?></td>
									<td>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="آیا از حذف این مجموعه مطمئن هستید؟" data-dp-ajax-form>
											<?php DP_Admin::nonce_field(); ?>
											<input type="hidden" name="action" value="dp_delete_set">
											<input type="hidden" name="set_slug" value="<?php echo esc_attr( $set_slug ); ?>">
											<button type="submit" class="button button-small dp-danger">حذف</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="dp-settings-side">
		<div class="dp-card">
			<h2>ساخت مجموعه جدید</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-dp-ajax-form>
				<?php DP_Admin::nonce_field(); ?>
				<input type="hidden" name="action" value="dp_save_set">
				<div class="dp-field">
					<label for="dp-set-name">نام مجموعه</label>
					<input id="dp-set-name" type="text" name="set_name" class="regular-text" required placeholder="مثلا قیمت‌های اصلی">
				</div>
				<div class="dp-field">
					<label for="dp-set-slug">نامک (حروف انگلیسی)</label>
					<input id="dp-set-slug" type="text" name="set_slug" class="regular-text" dir="ltr" placeholder="main">
					<p class="description">اگر خالی بگذارید، نامک خودکار ساخته می‌شود.</p>
				</div>
				<div class="dp-field">
					<label>قیمت‌های مجموعه</label>
					<?php if ( empty( $rows ) ) : ?>
						<p class="description">قیمتی از API دریافت نشده است.</p>
					<?php else : ?>
						<div class="dp-checkbox-list">
							<?php foreach ( $rows as $row ) : ?>
								<label class="dp-check"><input type="checkbox" name="set_ids[]" value="<?php echo esc_attr( $row['key'] ); ?>"> <?php echo esc_html( $row['name'] ); ?> <code dir="ltr"><?php echo esc_html( $row['key'] ); ?></code></label>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
				<button type="submit" class="button button-primary">ذخیره مجموعه</button>
			</form>
		</div>
	</div>
</div>

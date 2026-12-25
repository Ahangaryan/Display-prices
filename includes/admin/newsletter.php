<?php
/**
 * Admin view: newsletter schedules, groups and email settings.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tab = isset( $args['tab'] ) ? sanitize_key( (string) $args['tab'] ) : ( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'schedules' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$tab = in_array( $tab, array( 'schedules', 'groups', 'email' ), true ) ? $tab : 'schedules';

$next_cron  = wp_next_scheduled( DP_Cron::HOOK );
$labels     = DP_Cron::frequency_labels();
$edit       = is_array( $editing ) ? $editing : null;
$edit_freq  = $edit && isset( $edit['frequency'] ) ? (string) $edit['frequency'] : 'daily';
$edit_time  = $edit && isset( $edit['time'] ) ? (string) $edit['time'] : '09:00';
$edit_times = $edit && ! empty( $edit['times'] ) && is_array( $edit['times'] ) ? implode( ', ', $edit['times'] ) : '09:00, 18:00';
$edit_prices = $edit && ! empty( $edit['prices'] ) ? (array) $edit['prices'] : (array) $settings['selected_prices'];
$edit_receiver = $edit && ! empty( $edit['receiver'] ) ? (string) $edit['receiver'] : 'all';
$active_prices_tab = ! empty( $settings['selected_prices'] ) ? (array) $settings['selected_prices'] : array_keys( $price_options );
?>
<div class="dp-tabs" data-dp-tabs>
	<a href="#dp-tab-schedules" class="dp-tab <?php echo 'schedules' === $tab ? 'active' : ''; ?>" data-tab="schedules">بازه‌های ارسال</a>
	<a href="#dp-tab-groups" class="dp-tab <?php echo 'groups' === $tab ? 'active' : ''; ?>" data-tab="groups">گروه‌های دریافت‌کنندگان</a>
	<a href="#dp-tab-email" class="dp-tab <?php echo 'email' === $tab ? 'active' : ''; ?>" data-tab="email">قالب و تنظیمات ایمیل</a>
</div>

<div class="dp-tab-panel <?php echo 'schedules' === $tab ? 'active' : ''; ?>" data-panel="schedules" id="dp-tab-schedules">
	<div class="dp-card">
		<h2>زمان‌بند ارسال</h2>
		<div class="dp-alert dp-alert-info">
			<p><strong>نکته مهم درباره زمان‌بند وردپرس:</strong> وردپرس از WP-Cron استفاده می‌کند که زمان‌بندی آن تقریبی است و فقط وقتی سایت بازدید داشته باشد اجرا می‌شود. این افزونه یک رویداد هر دقیقه ثبت می‌کند و در هر اجرای cron، بازه‌های سررسیدشده را بررسی می‌کند. هر بازه با کلید زمانی خودش ثبت می‌شود تا دوباره ارسال نشود.</p>
			<p>برای ارسال دقیق‌تر، در هاست خود یک cron واقعی تنظیم کنید که هر دقیقه فایل <code dir="ltr">wp-cron.php</code> را اجرا کند. نمونه دستور:</p>
			<p><code dir="ltr">* * * * * /usr/bin/php /path/to/wordpress/wp-cron.php &gt;/dev/null 2&gt;&amp;1</code></p>
			<p>یا با استفاده از wget:</p>
			<p><code dir="ltr">* * * * * wget -q -O - "https://example.com/wp-cron.php?doing_wp_cron" &gt;/dev/null 2&gt;&amp;1</code></p>
			<p>اگر در فایل <code dir="ltr">wp-config.php</code> مقدار <code dir="ltr">DISABLE_WP_CRON</code> روی true باشد، باید cron واقعی سرور را تنظیم کنید. وضعیت فعلی رویداد: <?php echo $next_cron ? 'فعال، اجرای بعدی ' . esc_html( DP_Formatter::jalali_date( (int) $next_cron ) ) : 'غیرفعال'; ?></p>
		</div>

		<?php if ( empty( $schedules ) ) : ?>
			<p>هنوز بازه ارسالی ساخته نشده است. از فرم پایین یک بازه اضافه کنید.</p>
		<?php else : ?>
			<div class="dp-table-scroll">
				<table class="widefat striped">
					<thead>
						<tr><th>نام بازه</th><th>وضعیت</th><th>تکرار</th><th>قیمت‌ها</th><th>گیرندگان</th><th>آخرین ارسال</th><th>عملیات</th></tr>
					</thead>
					<tbody>
						<?php foreach ( $schedules as $schedule ) : ?>
							<?php
							$sid    = isset( $schedule['id'] ) ? (string) $schedule['id'] : '';
							$prices = isset( $schedule['prices'] ) ? (array) $schedule['prices'] : array();
							$names  = array();
							foreach ( $prices as $key ) {
								$names[] = isset( $price_options[ $key ] ) ? $price_options[ $key ] : $key;
							}
							?>
							<tr>
								<td><strong><?php echo esc_html( isset( $schedule['label'] ) ? (string) $schedule['label'] : '' ); ?></strong></td>
								<td>
									<?php if ( ! empty( $schedule['enabled'] ) ) : ?>
										<span class="dp-badge dp-badge-success">فعال</span>
									<?php else : ?>
										<span class="dp-badge dp-badge-muted">غیرفعال</span>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( DP_Cron::describe_schedule( $schedule ) ); ?></td>
								<td><?php echo esc_html( implode( '، ', $names ) ); ?></td>
								<td><?php echo esc_html( DP_Cron::receiver_label( isset( $schedule['receiver'] ) ? (string) $schedule['receiver'] : 'all' ) ); ?></td>
								<td>
									<?php if ( ! empty( $schedule['last_run'] ) ) : ?>
										<?php echo esc_html( DP_Formatter::jalali_date( (int) $schedule['last_run'] ) ); ?>
									<?php else : ?>
										هنوز اجرا نشده
									<?php endif; ?>
								</td>
								<td class="dp-row-actions">
									<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=dp-newsletter&edit=' . rawurlencode( $sid ) . '#dp-schedule-form' ) ); ?>">ویرایش</a>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="آیا از حذف این بازه مطمئن هستید؟">
										<?php DP_Admin::nonce_field(); ?>
										<input type="hidden" name="action" value="dp_schedule_delete">
										<input type="hidden" name="schedule_id" value="<?php echo esc_attr( $sid ); ?>">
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

	<div class="dp-card" id="dp-schedule-form">
		<h2><?php echo $edit ? 'ویرایش بازه ارسال' : 'افزودن بازه ارسال جدید'; ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-form" data-dp-schedule-form>
			<?php DP_Admin::nonce_field(); ?>
			<input type="hidden" name="action" value="dp_schedule_save">
			<input type="hidden" name="schedule_id" value="<?php echo esc_attr( $edit && isset( $edit['id'] ) ? (string) $edit['id'] : '' ); ?>">

			<div class="dp-number-grid">
				<div class="dp-field">
					<label for="dp-schedule-label">نام بازه</label>
					<input id="dp-schedule-label" type="text" name="label" class="regular-text" required value="<?php echo esc_attr( $edit && isset( $edit['label'] ) ? (string) $edit['label'] : '' ); ?>" placeholder="مثلا گزارش صبحگاهی">
				</div>
				<div class="dp-field">
					<label for="dp-schedule-frequency">تکرار ارسال</label>
					<select id="dp-schedule-frequency" name="frequency" data-dp-frequency>
						<?php foreach ( $labels as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $edit_freq, $slug ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>

			<div class="dp-number-grid">
				<div class="dp-field dp-field-daily">
					<label for="dp-schedule-time">ساعت ارسال روزانه</label>
					<input id="dp-schedule-time" type="time" name="time" value="<?php echo esc_attr( $edit_time ); ?>">
					<p class="description">برای تکرار «روزانه در ساعت مشخص» استفاده می‌شود.</p>
				</div>
				<div class="dp-field dp-field-custom">
					<label for="dp-schedule-times">ساعت‌های دلخواه روزانه</label>
					<input id="dp-schedule-times" type="text" name="custom_times" class="regular-text" dir="ltr" value="<?php echo esc_attr( $edit_times ); ?>" placeholder="09:00, 18:00">
					<p class="description">ساعت‌ها را با ویرگول جدا کنید. مثال: ۰۹:۰۰ و ۱۸:۰۰ برای هر روز.</p>
				</div>
			</div>

			<label class="dp-check"><input type="checkbox" name="enabled" value="1" <?php checked( $edit ? ! empty( $edit['enabled'] ) : true ); ?>> این بازه فعال باشد</label>

			<div class="dp-field">
				<label>قیمت‌های این بازه</label>
				<div class="dp-checkbox-list dp-checkbox-grid">
					<?php if ( empty( $price_options ) ) : ?>
						<p class="description">قیمتی از API دریافت نشده است. ابتدا کلید API را در تنظیمات اتصال بررسی کنید.</p>
					<?php endif; ?>
					<?php foreach ( $price_options as $key => $name ) : ?>
						<label class="dp-check"><input type="checkbox" name="prices[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $edit_prices, true ) ); ?>> <?php echo esc_html( $name ); ?></label>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="dp-field">
				<label for="dp-schedule-receiver">گروه دریافت‌کنندگان</label>
				<select id="dp-schedule-receiver" name="receiver">
					<option value="all" <?php selected( $edit_receiver, 'all' ); ?>>همه مشترکان فعال</option>
					<option value="group:0" <?php selected( $edit_receiver, 'group:0' ); ?>>گروه عمومی</option>
					<?php foreach ( $groups as $group ) : ?>
						<option value="group:<?php echo esc_attr( (string) $group->id ); ?>" <?php selected( $edit_receiver, 'group:' . $group->id ); ?>><?php echo esc_html( 'گروه ' . $group->name ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description">فقط مشترکان فعال انتخاب‌شده ایمیل دریافت می‌کنند.</p>
			</div>

			<button type="submit" class="button button-primary"><?php echo $edit ? 'ذخیره تغییرات بازه' : 'ذخیره بازه'; ?></button>
			<?php if ( $edit ) : ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=dp-newsletter' ) ); ?>">انصراف از ویرایش</a>
			<?php endif; ?>
		</form>
	</div>
</div>

<div class="dp-tab-panel <?php echo 'groups' === $tab ? 'active' : ''; ?>" data-panel="groups" id="dp-tab-groups">
	<div class="dp-settings-layout">
		<div class="dp-settings-main">
			<div class="dp-card">
				<h2>گروه‌های دریافت‌کنندگان</h2>
				<p class="description">هر مشترک در یک گروه قرار می‌گیرد. گروه «عمومی» همیشه وجود دارد و مشترکانی که گروهی ندارند در آن قرار می‌گیرند.</p>
				<table class="widefat striped">
					<thead><tr><th>نام گروه</th><th>تعداد مشترکان</th><th style="width:90px;">حذف</th></tr></thead>
					<tbody>
						<tr>
							<td><strong>عمومی</strong></td>
							<td><?php echo esc_html( DP_Formatter::to_persian_digits( (string) DP_Subscribers::count( array( 'group' => '0' ) ) ) ); ?></td>
							<td><span class="description">پیش‌فرض</span></td>
						</tr>
						<?php foreach ( $groups as $group ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $group->name ); ?></strong></td>
								<td><?php echo esc_html( DP_Formatter::to_persian_digits( (string) DP_Subscribers::count( array( 'group' => (string) $group->id ) ) ) ); ?></td>
								<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="با حذف گروه، مشترکان آن به گروه عمومی منتقل می‌شوند. ادامه می‌دهید؟">
										<?php DP_Admin::nonce_field(); ?>
										<input type="hidden" name="action" value="dp_group_delete">
										<input type="hidden" name="group_id" value="<?php echo esc_attr( (string) $group->id ); ?>">
										<button type="submit" class="button button-small dp-danger">حذف</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<div class="dp-settings-side">
			<div class="dp-card">
				<h2>افزودن گروه جدید</h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php DP_Admin::nonce_field(); ?>
					<input type="hidden" name="action" value="dp_group_add">
					<div class="dp-field">
						<label for="dp-group-name">نام گروه</label>
						<input id="dp-group-name" type="text" name="group_name" class="regular-text" required placeholder="مثلا مشتریان ویژه">
					</div>
					<button type="submit" class="button button-primary">افزودن گروه</button>
				</form>
			</div>
		</div>
	</div>
</div>

<div class="dp-tab-panel <?php echo 'email' === $tab ? 'active' : ''; ?>" data-panel="email" id="dp-tab-email">
	<div class="dp-settings-layout">
		<div class="dp-settings-main">
			<div class="dp-card">
				<h2>تنظیمات ایمیل خبرنامه</h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-form">
					<?php DP_Admin::nonce_field(); ?>
					<input type="hidden" name="action" value="dp_save_newsletter">
					<div class="dp-number-grid">
						<div class="dp-field">
							<label for="dp-newsletter-from-name">نام فرستنده</label>
							<input id="dp-newsletter-from-name" type="text" name="newsletter_from_name" class="regular-text" value="<?php echo esc_attr( (string) $settings['newsletter_from_name'] ); ?>">
						</div>
						<div class="dp-field">
							<label for="dp-newsletter-from-email">ایمیل فرستنده (اختیاری)</label>
							<input id="dp-newsletter-from-email" type="email" name="newsletter_from_email" class="regular-text" dir="ltr" value="<?php echo esc_attr( (string) $settings['newsletter_from_email'] ); ?>" placeholder="info@example.com">
							<p class="description">اگر خالی باشد، ایمیل پیش‌فرض سایت استفاده می‌شود.</p>
						</div>
					</div>
					<div class="dp-field">
						<label for="dp-newsletter-subject">موضوع ایمیل</label>
						<input id="dp-newsletter-subject" type="text" name="newsletter_subject" class="large-text" value="<?php echo esc_attr( (string) $settings['newsletter_subject'] ); ?>">
					</div>
					<div class="dp-field">
						<label for="dp-newsletter-intro">متن معرفی ابتدای ایمیل</label>
						<textarea id="dp-newsletter-intro" name="newsletter_intro" rows="3" class="large-text"><?php echo esc_textarea( (string) $settings['newsletter_intro'] ); ?></textarea>
					</div>
					<div class="dp-field">
						<label for="dp-test-email-save">ایمیل پیش‌فرض برای ارسال آزمایشی</label>
						<input id="dp-test-email-save" type="email" name="test_email" class="regular-text" dir="ltr" value="<?php echo esc_attr( (string) $settings['test_email'] ); ?>">
					</div>
					<button type="submit" class="button button-primary">ذخیره تنظیمات ایمیل</button>
				</form>
			</div>
		</div>
		<div class="dp-settings-side">
			<div class="dp-card">
				<h2>ارسال ایمیل آزمایشی</h2>
				<p class="description">ایمیل آزمایشی با قالب واقعی خبرنامه و قیمت‌های انتخاب‌شده ارسال می‌شود. ایمیل‌ها با تابع <code dir="ltr">wp_mail</code> و تنظیمات SMTP سایت ارسال می‌شوند.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-form">
					<?php DP_Admin::nonce_field(); ?>
					<input type="hidden" name="action" value="dp_send_test_email">
					<div class="dp-field">
						<label for="dp-test-email">ایمیل گیرنده آزمایشی</label>
						<input id="dp-test-email" type="email" name="test_email" class="regular-text" dir="ltr" required value="<?php echo esc_attr( (string) $settings['test_email'] ); ?>">
					</div>
					<div class="dp-field">
						<label>قیمت‌های داخل ایمیل آزمایشی</label>
						<div class="dp-checkbox-list dp-checkbox-grid">
							<?php foreach ( $active_prices_tab as $key ) : ?>
								<?php if ( isset( $price_options[ $key ] ) ) : ?>
									<label class="dp-check"><input type="checkbox" name="test_ids[]" value="<?php echo esc_attr( $key ); ?>" checked> <?php echo esc_html( $price_options[ $key ] ); ?></label>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
					</div>
					<button type="submit" class="button button-secondary">ارسال ایمیل آزمایشی</button>
				</form>
			</div>
		</div>
	</div>
</div>

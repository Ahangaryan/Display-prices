<?php
/**
 * Admin view: style and live preview.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$themes      = DP_Settings::themes();
$chart_colors = isset( $settings['chart_colors'] ) && is_array( $settings['chart_colors'] ) ? $settings['chart_colors'] : array();
$chart_colors = array_pad( array_values( $chart_colors ), 8, '#c9971c' );
$vars        = DP_Styles::css_vars( $settings );
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="dp-form">
	<?php DP_Admin::nonce_field(); ?>
	<input type="hidden" name="action" value="dp_save_style">

	<div class="dp-style-layout">
		<div class="dp-style-form">
			<div class="dp-card">
				<h2>تم و رنگ‌ها</h2>
				<div class="dp-field">
					<label for="dp-theme">تم آماده</label>
					<select id="dp-theme" name="theme" data-dp-theme data-presets="<?php echo esc_attr( wp_json_encode( $themes ) ); ?>">
						<?php foreach ( $themes as $slug => $theme ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $settings['theme'], $slug ); ?>><?php echo esc_html( $theme['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description">با انتخاب تم، رنگ‌های پیش‌فرض آن اعمال می‌شود و بعد می‌توانید هر رنگ را جداگانه تغییر دهید.</p>
				</div>

				<div class="dp-color-grid">
					<div class="dp-field">
						<label for="dp-primary-color">رنگ اصلی</label>
						<input id="dp-primary-color" type="color" name="primary_color" value="<?php echo esc_attr( (string) $settings['primary_color'] ); ?>" data-dp-var="--dp-primary">
					</div>
					<div class="dp-field">
						<label for="dp-text-color">رنگ متن</label>
						<input id="dp-text-color" type="color" name="text_color" value="<?php echo esc_attr( (string) $settings['text_color'] ); ?>" data-dp-var="--dp-text">
					</div>
					<div class="dp-field">
						<label for="dp-bg-color">رنگ پس‌زمینه</label>
						<input id="dp-bg-color" type="color" name="bg_color" value="<?php echo esc_attr( (string) $settings['bg_color'] ); ?>" data-dp-var="--dp-bg">
					</div>
					<div class="dp-field">
						<label for="dp-border-color">رنگ مرز</label>
						<input id="dp-border-color" type="color" name="border_color" value="<?php echo esc_attr( (string) $settings['border_color'] ); ?>" data-dp-var="--dp-border">
					</div>
					<div class="dp-field">
						<label for="dp-up-color">رنگ افزایش قیمت</label>
						<input id="dp-up-color" type="color" name="up_color" value="<?php echo esc_attr( (string) $settings['up_color'] ); ?>" data-dp-var="--dp-up">
					</div>
					<div class="dp-field">
						<label for="dp-down-color">رنگ کاهش قیمت</label>
						<input id="dp-down-color" type="color" name="down_color" value="<?php echo esc_attr( (string) $settings['down_color'] ); ?>" data-dp-var="--dp-down">
					</div>
					<div class="dp-field">
						<label for="dp-shadow-color">رنگ سایه</label>
						<input id="dp-shadow-color" type="color" name="shadow_color" value="<?php echo esc_attr( (string) $settings['shadow_color'] ); ?>" data-dp-shadow-color>
					</div>
					<div class="dp-field">
						<label for="dp-shadow-opacity">شفافیت سایه (٪)</label>
						<input id="dp-shadow-opacity" type="number" name="shadow_opacity" min="0" max="100" value="<?php echo esc_attr( (string) (int) $settings['shadow_opacity'] ); ?>" data-dp-opacity>
					</div>
				</div>
				<label class="dp-check"><input type="checkbox" name="shadow_enabled" value="1" <?php checked( ! empty( $settings['shadow_enabled'] ) ); ?> data-dp-shadow-toggle> نمایش سایه کارت‌ها</label>
			</div>

			<div class="dp-card">
				<h2>فونت و اندازه</h2>
				<div class="dp-field">
					<label for="dp-font-family">فونت فارسی</label>
					<select id="dp-font-family" name="font_family" data-dp-font>
						<option value="system" <?php selected( $settings['font_family'], 'system' ); ?>>فونت سیستمی فارسی</option>
						<option value="vazirmatn" <?php selected( $settings['font_family'], 'vazirmatn' ); ?>>وزیرمتن</option>
						<option value="iransans" <?php selected( $settings['font_family'], 'iransans' ); ?>>ایران‌سنس</option>
						<option value="yekan" <?php selected( $settings['font_family'], 'yekan' ); ?>>یکان</option>
						<option value="sahel" <?php selected( $settings['font_family'], 'sahel' ); ?>>ساحل</option>
						<option value="custom" <?php selected( $settings['font_family'], 'custom' ); ?>>فونت دلخواه</option>
					</select>
					<p class="description">فونت باید روی سایت شما یا دستگاه کاربر نصب باشد. برای فونت سیستمی، وزیرمتن و ایران‌سنس به‌صورت خودکار جایگزین می‌شوند.</p>
				</div>
				<div class="dp-field">
					<label for="dp-font-custom">نام فونت دلخواه</label>
					<input id="dp-font-custom" type="text" name="font_custom" class="regular-text" value="<?php echo esc_attr( (string) $settings['font_custom'] ); ?>" placeholder="مثلا Vazirmatn" data-dp-custom-font>
				</div>
				<div class="dp-number-grid">
					<div class="dp-field">
						<label for="dp-font-size">اندازه فونت (پیکسل)</label>
						<input id="dp-font-size" type="number" name="font_size" min="10" max="36" value="<?php echo esc_attr( (string) (int) $settings['font_size'] ); ?>" data-dp-var="--dp-font-size" data-unit="px">
					</div>
					<div class="dp-field">
						<label for="dp-border-radius">گردی گوشه (پیکسل)</label>
						<input id="dp-border-radius" type="number" name="border_radius" min="0" max="60" value="<?php echo esc_attr( (string) (int) $settings['border_radius'] ); ?>" data-dp-var="--dp-radius" data-unit="px">
					</div>
					<div class="dp-field">
						<label for="dp-padding">فاصله داخلی (پیکسل)</label>
						<input id="dp-padding" type="number" name="padding" min="4" max="80" value="<?php echo esc_attr( (string) (int) $settings['padding'] ); ?>" data-dp-var="--dp-padding" data-unit="px">
					</div>
				</div>
			</div>

			<div class="dp-card">
				<h2>کارت، جدول و نوار متحرک</h2>
				<div class="dp-number-grid">
					<div class="dp-field">
						<label for="dp-card-style">استایل کارت‌ها</label>
						<select id="dp-card-style" name="card_style">
							<option value="elevated" <?php selected( $settings['card_style'], 'elevated' ); ?>>سایه‌دار</option>
							<option value="outline" <?php selected( $settings['card_style'], 'outline' ); ?>>دورخط‌دار</option>
							<option value="flat" <?php selected( $settings['card_style'], 'flat' ); ?>>ساده</option>
							<option value="gradient" <?php selected( $settings['card_style'], 'gradient' ); ?>>رنگی و طیفی</option>
						</select>
					</div>
					<div class="dp-field">
						<label for="dp-table-style">استایل جدول</label>
						<select id="dp-table-style" name="table_style">
							<option value="striped" <?php selected( $settings['table_style'], 'striped' ); ?>>راه‌راه</option>
							<option value="bordered" <?php selected( $settings['table_style'], 'bordered' ); ?>>خانه‌دار</option>
							<option value="clean" <?php selected( $settings['table_style'], 'clean' ); ?>>تمیز و کم‌خط</option>
						</select>
					</div>
					<div class="dp-field">
						<label for="dp-marquee-speed">سرعت نوار متحرک (پیکسل در ثانیه)</label>
						<input id="dp-marquee-speed" type="number" name="marquee_speed" min="5" max="300" value="<?php echo esc_attr( (string) (int) $settings['marquee_speed'] ); ?>">
					</div>
					<div class="dp-field">
						<label for="dp-marquee-direction">جهت نوار متحرک</label>
						<select id="dp-marquee-direction" name="marquee_direction">
							<option value="rtl" <?php selected( $settings['marquee_direction'], 'rtl' ); ?>>راست به چپ</option>
							<option value="ltr" <?php selected( $settings['marquee_direction'], 'ltr' ); ?>>چپ به راست</option>
						</select>
					</div>
				</div>
				<label class="dp-check"><input type="checkbox" name="marquee_pause" value="1" <?php checked( ! empty( $settings['marquee_pause'] ) ); ?>> توقف نوار متحرک با هاور ماوس</label>
				<label class="dp-check"><input type="checkbox" name="rtl" value="1" <?php checked( ! empty( $settings['rtl'] ) ); ?>> چیدمان راست به چپ</label>
			</div>

			<div class="dp-card">
				<h2>رنگ‌های نمودار</h2>
				<p class="description">این رنگ‌ها به ترتیب برای میله‌ها و خطوط نمودار استفاده می‌شوند.</p>
				<div class="dp-color-grid">
					<?php foreach ( $chart_colors as $i => $color ) : ?>
						<div class="dp-field">
							<label for="dp-chart-color-<?php echo esc_attr( (string) $i ); ?>">رنگ <?php echo esc_html( DP_Formatter::to_persian_digits( (string) ( $i + 1 ) ) ); ?></label>
							<input id="dp-chart-color-<?php echo esc_attr( (string) $i ); ?>" type="color" name="chart_colors[]" value="<?php echo esc_attr( DP_Settings::sanitize_hex( $color, '#c9971c' ) ); ?>">
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<p><button type="submit" class="button button-primary button-hero">ذخیره تنظیمات استایل</button></p>
		</div>

		<div class="dp-style-preview">
			<div class="dp-card dp-preview-sticky">
				<h2>پیش‌نمایش زنده</h2>
				<div class="dp-admin-preview" data-dp-preview style="<?php echo esc_attr( DP_Styles::inline_style( $vars ) ); ?>">
					<div class="dpv-card">
						<div class="dpv-head">
							<span class="dpv-name">طلای ۱۸ عیار</span>
							<span class="dpv-change dpv-up">▲ ۲٫۵٪</span>
						</div>
						<div class="dpv-price"><span class="dpv-value">۲۴٬۹۸۵٬۰۰۰</span><span class="dpv-unit">تومان</span></div>
						<div class="dpv-time">آخرین به‌روزرسانی: ۲ دقیقه پیش</div>
					</div>
					<div class="dpv-table">
						<div class="dpv-row dpv-row-head"><span>نام</span><span>قیمت</span><span>تغییر</span></div>
						<div class="dpv-row"><span>دلار آمریکا</span><span class="dpv-value">۲۸۹٬۵۰۰</span><span class="dpv-change dpv-up">▲ ۱٫۵٪</span></div>
						<div class="dpv-row"><span>یورو</span><span class="dpv-value">۳۱۰٬۷۰۰</span><span class="dpv-change dpv-down">▼ ۰٫۸٪</span></div>
					</div>
					<div class="dpv-buttons">
						<span class="dpv-btn">ثبت عضویت</span>
						<span class="dpv-badge">داده تقریبی</span>
					</div>
				</div>
				<p class="description">این پیش‌نمایش با تغییر رنگ‌ها، فونت، اندازه و گردی گوشه به‌صورت زنده به‌روز می‌شود.</p>
			</div>
		</div>
	</div>
</form>

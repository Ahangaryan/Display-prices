<?php
/**
 * Newsletter subscription form, email template and unsubscribe handling.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Newsletter {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'handle_unsubscribe' ), 5 );
		add_action( 'wp_ajax_dp_newsletter_subscribe', array( __CLASS__, 'ajax_subscribe' ) );
		add_action( 'wp_ajax_nopriv_dp_newsletter_subscribe', array( __CLASS__, 'ajax_subscribe' ) );
	}

	/**
	 * Render the subscription form (shortcode or widget).
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public static function render_form( $atts = array() ) {
		$a = wp_parse_args(
			(array) $atts,
			array(
				'title'       => 'دریافت خبرنامه قیمت‌ها',
				'note'        => 'قیمت‌های به‌روز ارزداد را در ایمیل خود دریافت کنید.',
				'button'      => 'ثبت عضویت',
				'placeholder' => 'ایمیل شما',
				'group'       => 0,
				'class'       => '',
			)
		);

		DP_Styles::enqueue_frontend( false );

		$group      = (int) $a['group'];
		$class      = sanitize_html_class( (string) $a['class'] );
		$uid        = 'dp-nl-' . wp_rand( 1000, 999999 );
		$title      = DP_Formatter::normalize_persian( (string) $a['title'] );
		$note       = DP_Formatter::normalize_persian( (string) $a['note'] );
		$button     = DP_Formatter::normalize_persian( (string) $a['button'] );
		$style_vars = isset( $a['style_vars'] ) && is_array( $a['style_vars'] ) ? DP_Styles::sanitize_overrides( $a['style_vars'] ) : array();
		$style_attr = $style_vars ? DP_Styles::inline_style( $style_vars ) : '';

		ob_start();
		?>
		<div class="dp-wrap dp-newsletter <?php echo esc_attr( $class ); ?>" dir="rtl"<?php echo $style_attr ? ' style="' . esc_attr( $style_attr ) . '"' : ''; ?>>
			<div class="dp-newsletter-card">
				<?php if ( '' !== $title ) : ?>
					<h3 class="dp-newsletter-title"><?php echo esc_html( $title ); ?></h3>
				<?php endif; ?>
				<?php if ( '' !== $note ) : ?>
					<p class="dp-newsletter-note"><?php echo esc_html( $note ); ?></p>
				<?php endif; ?>
				<form class="dp-newsletter-form" data-dp-newsletter method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" novalidate>
					<label class="screen-reader-text" for="<?php echo esc_attr( $uid ); ?>"><?php echo esc_html( $note ? $note : 'ایمیل شما' ); ?></label>
					<input id="<?php echo esc_attr( $uid ); ?>" class="dp-newsletter-email" type="email" name="email" required autocomplete="email" placeholder="<?php echo esc_attr( (string) $a['placeholder'] ); ?>">
					<input type="hidden" name="action" value="dp_newsletter_subscribe">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'dp_frontend' ) ); ?>">
					<input type="hidden" name="group" value="<?php echo esc_attr( (string) $group ); ?>">
					<input class="dp-hp" type="text" name="dp_hp" value="" tabindex="-1" autocomplete="off" aria-hidden="true">
					<button type="submit" class="dp-newsletter-submit"><?php echo esc_html( $button ); ?></button>
				</form>
				<div class="dp-newsletter-msg" role="status" aria-live="polite"></div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * AJAX subscribe handler.
	 *
	 * @return void
	 */
	public static function ajax_subscribe() {
		if ( ! check_ajax_referer( 'dp_frontend', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.', 'display-prices' ) ) );
		}

		// Honeypot: pretend success for bots.
		if ( ! empty( $_POST['dp_hp'] ) ) {
			wp_send_json_success( array( 'message' => __( 'عضویت شما با موفقیت ثبت شد.', 'display-prices' ) ) );
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( '' === $email || ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'لطفا یک ایمیل معتبر وارد کنید.', 'display-prices' ) ) );
		}

		$ip_hash   = self::ip_hash();
		$throttle  = 'dp_nl_throttle_' . substr( $ip_hash, 0, 20 );
		if ( get_transient( $throttle ) ) {
			wp_send_json_error( array( 'message' => __( 'لطفا کمی صبر کنید و دوباره تلاش کنید.', 'display-prices' ) ) );
		}

		set_transient( $throttle, 1, 30 );

		$group  = isset( $_POST['group'] ) ? (int) $_POST['group'] : 0;
		$result = DP_Subscribers::add( $email, 1, $group, $ip_hash );

		if ( 'invalid' === $result['status'] ) {
			wp_send_json_error( array( 'message' => __( 'لطفا یک ایمیل معتبر وارد کنید.', 'display-prices' ) ) );
		}

		$messages = array(
			'created'     => __( 'عضویت شما با موفقیت ثبت شد.', 'display-prices' ),
			'reactivated' => __( 'عضویت شما دوباره فعال شد.', 'display-prices' ),
			'duplicate'   => __( 'این ایمیل قبلا در خبرنامه ثبت شده است.', 'display-prices' ),
			'exists'      => __( 'این ایمیل قبلا در خبرنامه ثبت شده است.', 'display-prices' ),
		);

		$message = isset( $messages[ $result['status'] ] ) ? $messages[ $result['status'] ] : 'عضویت شما ثبت شد.';
		DP_Log::add( 'info', 'عضویت خبرنامه', $message, array( 'email' => $email ) );

		wp_send_json_success( array( 'message' => $message ) );
	}

	/**
	 * Hashed client IP.
	 *
	 * @return string
	 */
	private static function ip_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';

		return hash( 'sha256', $ip . wp_salt( 'auth' ) );
	}

	/**
	 * Handle unsubscribe links.
	 *
	 * @return void
	 */
	public static function handle_unsubscribe() {
		if ( ! isset( $_GET['dp_unsub'] ) ) {
			return;
		}

		$token    = sanitize_text_field( wp_unslash( $_GET['dp_unsub'] ) );
		$row      = DP_Subscribers::get_by_token( $token );
		$success  = false;

		if ( $row ) {
			DP_Subscribers::set_status( (int) $row->id, 0 );
			DP_Log::add( 'info', 'لغو عضویت', 'عضویت کاربر لغو شد.', array( 'email' => $row->email ) );
			$success = true;
		}

		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );

		$title = $success ? __( 'لغو عضویت انجام شد', 'display-prices' ) : __( 'لینک نامعتبر است', 'display-prices' );
		$text  = $success ? __( 'عضویت شما در خبرنامه قیمت‌های ارزداد لغو شد.', 'display-prices' ) : __( 'لینک لغو عضویت معتبر نیست یا قبلا استفاده شده است.', 'display-prices' );
		$home  = home_url( '/' );

		echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html( $title ) . '</title><style>' . self::font_css() . 'body{margin:0;padding:24px;background:#f3f4f6;font-family:"Vazirmatn",Tahoma,Arial,sans-serif;color:#1f2937;display:flex;align-items:center;justify-content:center;min-height:80vh}.box{background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:28px 32px;max-width:460px;text-align:center;box-shadow:0 10px 30px rgba(17,24,39,.08)}.brand{color:#c9971c;font-weight:700;font-size:18px;line-height:1.6;margin-bottom:8px}h1{font-size:18px;line-height:1.7;margin:0 0 8px}p{font-size:14px;line-height:1.8;margin:0 0 18px;color:#4b5563}a{display:inline-block;background:#c9971c;color:#fff;font-size:14px;font-weight:700;text-decoration:none;padding:9px 22px;border-radius:10px}</style></head><body><div class="box"><div class="brand">ارزداد</div><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $text ) . '</p><a href="' . esc_url( $home ) . '">بازگشت به سایت</a></div></body></html>';
		exit;
	}

	/**
	 * Local Vazirmatn font face rules with absolute URLs for page and email use.
	 *
	 * @return string
	 */
	private static function font_css() {
		$regular = esc_url( DP_URL . 'assets/fonts/Vazirmatn-Regular.woff2' );
		$bold    = esc_url( DP_URL . 'assets/fonts/Vazirmatn-Bold.woff2' );

		return '@font-face{font-family:"Vazirmatn";src:url("' . $regular . '") format("woff2");font-weight:400;font-style:normal;font-display:swap;}'
			. '@font-face{font-family:"Vazirmatn";src:url("' . $bold . '") format("woff2");font-weight:700;font-style:normal;font-display:swap;}';
	}

	/**
	 * Build the price email HTML.
	 *
	 * @param array<string, mixed> $subscriber Subscriber data.
	 * @param array<int, array<string, mixed>> $items Normalized prices.
	 * @param array<string, mixed> $context Extra context.
	 * @return string
	 */
	public static function email_html( $subscriber, $items, $context = array() ) {
		$settings  = DP_Settings::get();
		$is_test   = ! empty( $context['test'] );
		$intro     = DP_Formatter::normalize_persian( (string) $settings['newsletter_intro'] );
		$site_name = get_bloginfo( 'name' );
		$unsub     = '';
		if ( ! empty( $subscriber['token'] ) ) {
			$unsub = add_query_arg( 'dp_unsub', rawurlencode( (string) $subscriber['token'] ), home_url( '/' ) );
		}

		$rows = '';
		foreach ( $items as $item ) {
			$name  = DP_Formatter::normalize_persian( (string) $item['name'] );
			$price = DP_Formatter::format_price( $item['toman'] ) . ' تومان';
			$change = isset( $item['change'] ) ? $item['change'] : array( 'direction' => 'none', 'text' => '' );
			$color  = '#4b5563';
			if ( 'up' === $change['direction'] ) {
				$color = '#15803d';
			} elseif ( 'down' === $change['direction'] ) {
				$color = '#dc2626';
			}
			$change_text = '' !== $change['text'] ? $change['text'] : 'بدون تغییر';
			$ts          = isset( $item['updated_ts'] ) ? (int) $item['updated_ts'] : 0;
			$updated     = $ts > 0 ? DP_Formatter::relative_time( $ts ) . ' (' . DP_Formatter::jalali_date( $ts ) . ')' : 'نامشخص';

			$rows .= '<tr>'
				. '<td style="padding:14px 12px;border-bottom:1px solid #e5e7eb;font-size:15px;color:#111827;font-weight:bold;">' . esc_html( $name ) . '</td>'
				. '<td style="padding:14px 12px;border-bottom:1px solid #e5e7eb;font-size:15px;color:#111827;font-weight:bold;white-space:nowrap;">' . esc_html( $price ) . '</td>'
				. '<td style="padding:14px 12px;border-bottom:1px solid #e5e7eb;font-size:13px;color:' . esc_attr( $color ) . ';direction:ltr;text-align:right;">' . esc_html( $change_text ) . '</td>'
				. '<td style="padding:14px 12px;border-bottom:1px solid #e5e7eb;font-size:12px;color:#6b7280;">' . esc_html( $updated ) . '</td>'
				. '</tr>';
		}

		$test_notice = '';
		if ( $is_test ) {
			$test_notice = '<p style="margin:0 0 14px;padding:9px 14px;background:#e0e7ff;border-radius:8px;color:#3730a3;font-family:\'Vazirmatn\',Tahoma,Arial,sans-serif;font-size:13px;font-weight:400;line-height:1.7;">این ایمیل آزمایشی است.</p>';
		}

		$footer_unsub = '';
		if ( '' !== $unsub ) {
			$footer_unsub = '<p style="margin:0 0 8px;font-size:12px;color:#6b7280;">اگر دیگر نمی‌خواهید این ایمیل‌ها را دریافت کنید، <a href="' . esc_url( $unsub ) . '" style="color:#92400e;text-decoration:underline;">لغو عضویت</a> کنید.</p>';
		} elseif ( $is_test ) {
			$footer_unsub = '<p style="margin:0 0 8px;font-size:12px;color:#6b7280;">این پیام آزمایشی است و لینک لغو عضویت ندارد.</p>';
		}

		$font = "font-family:'Vazirmatn',Tahoma,Arial,sans-serif;";

		$html = '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . esc_html( (string) $settings['newsletter_subject'] ) . '</title><style>' . self::font_css() . '</style></head>'
			. '<body style="margin:0;padding:0;background:#f3f4f6;' . $font . 'direction:rtl;">'
			. '<div style="max-width:640px;margin:0 auto;padding:24px 12px;' . $font . '">'
			. '<div style="background:#0f172a;border-radius:16px 16px 0 0;padding:26px 24px;text-align:right;' . $font . '">'
			. '<div style="color:#e3b341;font-size:24px;font-weight:700;line-height:1.6;letter-spacing:0;">ارزداد</div>'
			. '<div style="color:#cbd5e1;font-size:13px;line-height:1.7;margin-top:4px;">قیمت‌های لحظه‌ای بازار طلا و ارز</div>'
			. '</div>'
			. '<div style="background:#ffffff;padding:24px;border:1px solid #e5e7eb;border-top:0;' . $font . '">'
			. $test_notice
			. '<p style="margin:0 0 16px;' . $font . 'font-size:14px;font-weight:400;line-height:1.8;color:#374151;">' . esc_html( $intro ) . '</p>'
			. '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;">'
			. '<thead><tr style="background:#f9fafb;">'
			. '<th style="padding:12px;text-align:right;font-size:12px;color:#6b7280;border-bottom:1px solid #e5e7eb;">نام</th>'
			. '<th style="padding:12px;text-align:right;font-size:12px;color:#6b7280;border-bottom:1px solid #e5e7eb;">قیمت</th>'
			. '<th style="padding:12px;text-align:right;font-size:12px;color:#6b7280;border-bottom:1px solid #e5e7eb;">تغییر</th>'
			. '<th style="padding:12px;text-align:right;font-size:12px;color:#6b7280;border-bottom:1px solid #e5e7eb;">زمان به‌روزرسانی</th>'
			. '</tr></thead><tbody>' . $rows . '</tbody></table>'
			. '<p style="margin:18px 0 0;' . $font . 'font-size:13px;font-weight:400;line-height:1.8;color:#4b5563;">برای مشاهده قیمت‌های بیشتر به <a href="https://arzdad.ir" style="color:#92400e;text-decoration:underline;" target="_blank" rel="noopener">ارزداد</a> مراجعه کنید.</p>'
			. '</div>'
			. '<div style="background:#f9fafb;border:1px solid #e5e7eb;border-top:0;border-radius:0 0 16px 16px;padding:16px 24px;text-align:right;' . $font . '">'
			. $footer_unsub
			. '<p style="margin:0;' . $font . 'font-size:11px;line-height:1.7;color:#9ca3af;">این ایمیل از طرف ارزداد و سایت ' . esc_html( $site_name ) . ' ارسال شده است.</p>'
			. '</div>'
			. '</div></body></html>';

		return $html;
	}

	/**
	 * Send price email to one subscriber.
	 *
	 * @param array<string, mixed> $subscriber Subscriber data (email, token).
	 * @param array<int, array<string, mixed>> $items Normalized prices.
	 * @param array<string, mixed> $context Context: schedule_id, stale, test.
	 * @return bool
	 */
	public static function send_price_email( $subscriber, $items, $context = array() ) {
		$email = isset( $subscriber['email'] ) ? sanitize_email( (string) $subscriber['email'] ) : '';
		if ( ! is_email( $email ) || empty( $items ) ) {
			return false;
		}

		$settings = DP_Settings::get();
		$subject  = DP_Formatter::normalize_persian( (string) $settings['newsletter_subject'] );
		$from_mail = is_email( (string) $settings['newsletter_from_email'] ) ? (string) $settings['newsletter_from_email'] : '';
		$from_name = DP_Formatter::normalize_persian( (string) $settings['newsletter_from_name'] );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( '' !== $from_mail ) {
			$headers[] = 'From: ' . $from_name . ' <' . $from_mail . '>';
		}

		$body = self::email_html( $subscriber, $items, $context );
		$sent = wp_mail( $email, $subject, $body, $headers );

		$schedule_id = isset( $context['schedule_id'] ) ? (string) $context['schedule_id'] : '';
		if ( $sent ) {
			DP_Log::add( 'success', 'ارسال خبرنامه', 'ایمیل قیمت‌ها با موفقیت ارسال شد.', array( 'email' => $email, 'schedule_id' => $schedule_id ) );
		} else {
			DP_Log::add( 'error', 'ارسال خبرنامه', 'ارسال ایمیل ناموفق بود. تنظیمات SMTP سایت را بررسی کنید.', array( 'email' => $email, 'schedule_id' => $schedule_id ) );
		}

		return (bool) $sent;
	}

	/**
	 * Send a test email from the admin panel.
	 *
	 * @param string               $email Email address.
	 * @param array<int, string>   $ids   Optional price keys.
	 * @return true|WP_Error
	 */
	public static function send_test( $email, $ids = array() ) {
		$email = sanitize_email( (string) $email );
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'dp_bad_email', 'لطفا یک ایمیل معتبر وارد کنید.' );
		}

		$selected = DP_Prices::select( $ids, 0 );
		if ( empty( $selected['items'] ) ) {
			$message = ! empty( $selected['error'] ) ? DP_API_Client::error_message( $selected['error'] ) : 'قیمتی برای ارسال انتخاب نشده است.';
			return new WP_Error( 'dp_no_prices', $message );
		}

		$sent = self::send_price_email(
			array(
				'email' => $email,
				'token' => '',
			),
			$selected['items'],
			array(
				'test'  => true,
				'stale' => ! empty( $selected['stale'] ),
			)
		);

		if ( ! $sent ) {
			return new WP_Error( 'dp_mail_failed', 'ارسال ایمیل ناموفق بود. تنظیمات SMTP سایت را بررسی کنید.' );
		}

		return true;
	}
}

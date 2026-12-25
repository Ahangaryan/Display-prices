<?php
/**
 * Frontend markup renderer for all display modes.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Renderer {

	/**
	 * Welcome link base.
	 */
	const ARZDAD_URL = 'https://arzdad.ir';

	/**
	 * Parse truthy/falsy flags.
	 *
	 * @param mixed $value   Value.
	 * @param bool  $default Default.
	 * @return bool
	 */
	private static function flag( $value, $default = true ) {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_numeric( $value ) ) {
			return 0 !== (int) $value;
		}

		$value = strtolower( trim( (string) $value ) );
		if ( in_array( $value, array( '1', 'true', 'yes', 'on' ), true ) ) {
			return true;
		}
		if ( in_array( $value, array( '0', 'false', 'no', 'off' ), true ) ) {
			return false;
		}

		return $default;
	}

	/**
	 * Normalize raw attributes.
	 *
	 * @param array<string, mixed> $raw Raw attributes.
	 * @return array<string, mixed>
	 */
	public static function normalize_atts( $raw ) {
		$defaults = DP_Shortcodes::default_atts();
		$raw      = is_array( $raw ) ? $raw : array();
		$a        = array();

		foreach ( $defaults as $key => $default ) {
			$a[ $key ] = array_key_exists( $key, $raw ) ? $raw[ $key ] : $default;
		}

		$mode         = sanitize_key( (string) $a['mode'] );
		$a['mode']    = in_array( $mode, array( 'single', 'table', 'marquee', 'chart' ), true ) ? $mode : 'table';

		// ids can be a comma list or an array (Elementor select2).
		$ids = array();
		if ( is_array( $a['ids'] ) ) {
			$ids = array_map( 'sanitize_key', $a['ids'] );
		} elseif ( '' !== trim( (string) $a['ids'] ) ) {
			$ids = array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) $a['ids'] ) ) );
		}

		if ( empty( $ids ) && '' !== trim( (string) $a['id'] ) ) {
			$ids = array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) $a['id'] ) ) );
		}

		$a['ids']   = array_values( array_filter( $ids ) );
		$a['set']   = sanitize_title( (string) $a['set'] );
		$a['limit'] = max( 0, (int) $a['limit'] );

		$a['show_updated']  = self::flag( $a['show_updated'], true ) ? '1' : '0';
		$a['show_change']   = self::flag( $a['show_change'], true ) ? '1' : '0';
		$a['chart_legend']  = self::flag( $a['chart_legend'], true ) ? '1' : '0';

		$format              = (string) $a['update_format'];
		$a['update_format']  = in_array( $format, array( 'relative', 'jalali', 'both' ), true ) ? $format : '';

		$a['chart_type']     = in_array( (string) $a['chart_type'], array( 'bar', 'line' ), true ) ? (string) $a['chart_type'] : 'bar';
		$a['chart_height']   = max( 160, min( 900, (int) $a['chart_height'] ) );
		$a['chart_history']  = max( 2, min( 100, (int) $a['chart_history'] ) );

		$a['marquee_speed']     = max( 0, min( 300, (int) $a['marquee_speed'] ) );
		$direction              = (string) $a['marquee_direction'];
		$a['marquee_direction'] = in_array( $direction, array( 'rtl', 'ltr' ), true ) ? $direction : '';

		$promo             = (string) $a['show_promo'];
		$a['show_promo']   = in_array( $promo, array( '0', '1' ), true ) ? $promo : '';

		$a['title'] = DP_Formatter::normalize_persian( sanitize_text_field( (string) $a['title'] ) );
		$a['class'] = implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $a['class'] ) ) ) );

		$a['style_vars'] = isset( $raw['style_vars'] ) && is_array( $raw['style_vars'] ) ? DP_Styles::sanitize_overrides( $raw['style_vars'] ) : array();

		return $a;
	}

	/**
	 * Notice box markup.
	 *
	 * @param string $type        warning|error|info|success.
	 * @param string $message_html Safe HTML message.
	 * @param string $extra_class Extra class.
	 * @return string
	 */
	public static function notice_box( $type, $message_html, $extra_class = '' ) {
		return '<div class="dp-wrap dp-notice dp-notice-' . esc_attr( $type ) . ( $extra_class ? ' ' . esc_attr( $extra_class ) : '' ) . '" dir="rtl" role="alert"><div class="dp-notice-inner">' . $message_html . '</div></div>';
	}

	/**
	 * Message asking the user to get an API key.
	 *
	 * @param string $code Error code.
	 * @return string Safe HTML.
	 */
	public static function key_message_html( $code = 'dp_no_key' ) {
		$lead = 'dp_invalid_key' === $code
			? __( 'کلید API نامعتبر یا غیرفعال است یا دسترسی خواندن قیمت‌ها را ندارد.', 'display-prices' )
			: __( 'کلید API وارد نشده است.', 'display-prices' );

		return esc_html( $lead . ' ' ) . esc_html__( 'برای نمایش قیمت‌ها از ارزداد API تهیه کنید و به', 'display-prices' ) . ' <a href="' . esc_url( self::ARZDAD_URL ) . '" target="_blank" rel="noopener nofollow">arzdad.ir</a> ' . esc_html__( 'مراجعه کنید.', 'display-prices' );
	}

	/**
	 * Promotional box shown only when no valid API key connection exists.
	 * All text and colors come from admin settings.
	 *
	 * @return string
	 */
	public static function promo_box() {
		$settings    = DP_Settings::get();
		$title       = DP_Formatter::normalize_persian( (string) $settings['promo_title'] );
		$text        = DP_Formatter::normalize_persian( (string) $settings['promo_text'] );
		$button_text = DP_Formatter::normalize_persian( (string) $settings['promo_button_text'] );
		$url         = ! empty( $settings['promo_url'] ) ? (string) $settings['promo_url'] : self::ARZDAD_URL;
		$image       = ! empty( $settings['promo_image'] ) ? esc_url( (string) $settings['promo_image'] ) : '';

		if ( '' === trim( $title ) && '' === trim( $text ) ) {
			$title = __( 'برای نمایش قیمت‌ها از ارزداد API تهیه کنید', 'display-prices' );
		}

		$style = 'background-color:' . DP_Settings::sanitize_hex( $settings['promo_bg_color'], '#ffffff' ) . ';'
			. 'color:' . DP_Settings::sanitize_hex( $settings['promo_text_color'], '#1f2937' ) . ';'
			. '--dp-promo-btn:' . DP_Settings::sanitize_hex( $settings['promo_btn_color'], '#c9971c' ) . ';'
			. '--dp-promo-btn-text:' . DP_Settings::sanitize_hex( $settings['promo_btn_text_color'], '#ffffff' ) . ';';

		ob_start();
		?>
		<div class="dp-wrap dp-promo" dir="rtl">
			<div class="dp-promo-inner" style="<?php echo esc_attr( $style ); ?>">
				<?php if ( '' !== $image ) : ?>
					<div class="dp-promo-image"><img src="<?php echo esc_url( $image ); ?>" alt="" loading="lazy"></div>
				<?php else : ?>
					<div class="dp-promo-icon" aria-hidden="true">
						<svg width="34" height="34" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 17l5-5 4 3 7-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M15 7h4v4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</div>
				<?php endif; ?>
				<?php if ( '' !== trim( $title ) ) : ?>
					<h3 class="dp-promo-title"><?php echo esc_html( $title ); ?></h3>
				<?php endif; ?>
				<?php if ( '' !== trim( $text ) ) : ?>
					<p class="dp-promo-text"><?php echo nl2br( esc_html( $text ) ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== trim( $button_text ) ) : ?>
					<a class="dp-promo-btn" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener nofollow"><?php echo esc_html( $button_text ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render a price block.
	 *
	 * @param array<string, mixed> $raw_atts Attributes.
	 * @return string
	 */
	public static function render_price_block( $raw_atts ) {
		$a        = self::normalize_atts( $raw_atts );
		$settings = DP_Settings::get();
		$is_admin = current_user_can( 'manage_options' );

		$show_promo = '' !== $a['show_promo'] ? '1' === $a['show_promo'] : ! empty( $settings['promo_enabled'] );

		$ids = $a['ids'];
		if ( '' !== $a['set'] ) {
			$set_ids = self::resolve_set( $a['set'], $settings );
			if ( ! empty( $set_ids ) ) {
				$ids = $set_ids;
			}
		}

		$selected   = DP_Prices::select( $ids, $a['limit'] );
		$items      = $selected['items'];
		$error      = $selected['error'];
		$error_code = is_wp_error( $error ) ? $error->get_error_code() : '';
		$key_error  = DP_API_Client::is_key_error( $error_code );

		if ( empty( $items ) ) {
			if ( $key_error ) {
				if ( $is_admin ) {
					return self::notice_box( 'warning', self::key_message_html( $error_code ), 'dp-key-notice' );
				}
				return $show_promo ? self::promo_box() : self::notice_box( 'info', esc_html__( 'دریافت قیمت ممکن نیست.', 'display-prices' ) );
			}

			if ( is_wp_error( $error ) ) {
				if ( $is_admin ) {
					return self::notice_box( 'error', esc_html( DP_API_Client::error_message( $error ) ), 'dp-api-error' );
				}
				return self::notice_box( 'error', esc_html__( 'دریافت قیمت ممکن نیست. لطفا بعدا دوباره تلاش کنید.', 'display-prices' ) );
			}

			if ( $is_admin ) {
				return self::notice_box( 'warning', esc_html__( 'قیمتی برای نمایش از API دریافت نشد. کلید و اتصال API را بررسی کنید و در صفحه قیمت‌ها لیست را به‌روزرسانی کنید.', 'display-prices' ) );
			}

			return self::notice_box( 'info', esc_html__( 'دریافت قیمت ممکن نیست.', 'display-prices' ) );
		}

		$prefix_html = '';

		DP_Styles::enqueue_frontend( 'chart' === $a['mode'] );

		$rtl        = ! empty( $settings['rtl'] );
		$format     = '' !== $a['update_format'] ? $a['update_format'] : (string) $settings['update_format'];
		$show_time  = '1' === $a['show_updated'];
		$show_change = '1' === $a['show_change'];
		$instance   = wp_unique_id( 'dp-' . $a['mode'] . '-' );
		$classes    = array(
			'dp-wrap',
			'dp-mode-' . $a['mode'],
			'dp-theme-' . sanitize_html_class( (string) $settings['theme'] ),
			'dp-card-' . sanitize_html_class( (string) $settings['card_style'] ),
			'dp-table-' . sanitize_html_class( (string) $settings['table_style'] ),
			$rtl ? 'dp-rtl' : 'dp-ltr',
		);
		if ( '' !== $a['class'] ) {
			$classes[] = $a['class'];
		}

		$style_attr = $a['style_vars'] ? DP_Styles::inline_style( $a['style_vars'] ) : '';

		$html          = $prefix_html;
		$html         .= '<div id="' . esc_attr( $instance ) . '" class="' . esc_attr( implode( ' ', $classes ) ) . '" dir="' . ( $rtl ? 'rtl' : 'ltr' ) . '"' . ( $style_attr ? ' style="' . esc_attr( $style_attr ) . '"' : '' ) . ' data-dp-instance="' . esc_attr( $instance ) . '">';
		if ( '' !== $a['title'] ) {
			$html .= '<h3 class="dp-title">' . esc_html( $a['title'] ) . '</h3>';
		}

		switch ( $a['mode'] ) {
			case 'single':
				$html .= self::render_single( $items, $format, $show_time, $show_change );
				break;
			case 'marquee':
				$html .= self::render_marquee( $items, $a, $settings, $format, $show_time, $show_change );
				break;
			case 'chart':
				$html .= self::render_chart( $items, $a, $settings, $format, $show_time, $rtl );
				break;
			default:
				$html .= self::render_table( $items, $format, $show_time, $show_change );
				break;
		}

		$html .= '</div>';

		return $html;
	}

	/**
	 * Resolve a saved set slug into price keys.
	 *
	 * @param string               $slug     Set slug.
	 * @param array<string, mixed> $settings Settings.
	 * @return array<int, string>
	 */
	public static function resolve_set( $slug, $settings ) {
		$sets = isset( $settings['sets'] ) && is_array( $settings['sets'] ) ? $settings['sets'] : array();
		foreach ( $sets as $set ) {
			if ( ! is_array( $set ) || empty( $set['ids'] ) ) {
				continue;
			}
			if ( isset( $set['slug'] ) && sanitize_title( (string) $set['slug'] ) === $slug ) {
				return array_values( array_filter( array_map( 'sanitize_key', (array) $set['ids'] ) ) );
			}
		}

		return array();
	}

	/**
	 * Price unit markup: Toman plus the API unit when it adds information.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return string
	 */
	private static function unit_html( $item ) {
		$html = '<span class="dp-unit">' . esc_html__( 'تومان', 'display-prices' ) . '</span>';
		$sub  = isset( $item['unit_label'] ) ? (string) $item['unit_label'] : '';
		if ( '' !== $sub && 'تومان' !== $sub ) {
			$html .= ' <span class="dp-subunit">' . esc_html( '/ ' . $sub ) . '</span>';
		}

		return $html;
	}

	/**
	 * Change badge markup.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return string
	 */
	private static function change_html( $item ) {
		$change = isset( $item['change'] ) ? $item['change'] : array( 'direction' => 'none', 'text' => '' );
		if ( 'none' === $change['direction'] ) {
			return '<span class="dp-change dp-change-none">' . esc_html__( 'ثبت نشده', 'display-prices' ) . '</span>';
		}

		return '<span class="dp-change dp-change-' . esc_attr( $change['direction'] ) . '">' . esc_html( $change['text'] ) . '</span>';
	}

	/**
	 * Updated time markup.
	 *
	 * @param int    $ts         Timestamp.
	 * @param string $format     relative|jalali|both.
	 * @param bool   $with_label Add a prefix label.
	 * @return string
	 */
	public static function updated_html( $ts, $format = 'relative', $with_label = false ) {
		$ts = (int) $ts;
		if ( $ts <= 0 ) {
			return '';
		}

		$rel = DP_Formatter::relative_time( $ts );
		$jal = DP_Formatter::jalali_date( $ts );

		if ( 'jalali' === $format ) {
			$text = $jal;
		} elseif ( 'both' === $format ) {
			$text = $rel . ' (' . $jal . ')';
		} else {
			$text = $rel;
		}

		$label = $with_label ? __( 'آخرین به‌روزرسانی: ', 'display-prices' ) : '';

		return '<span class="dp-updated" data-ts="' . esc_attr( (string) $ts ) . '">' . esc_html( $label . $text ) . '</span>';
	}

	/**
	 * Single big card.
	 *
	 * @param array<int, array<string, mixed>> $items       Items.
	 * @param string                           $format      Time format.
	 * @param bool                             $show_time   Show updated time.
	 * @param bool                             $show_change Show change.
	 * @return string
	 */
	private static function render_single( $items, $format, $show_time, $show_change ) {
		$item = $items[0];
		$html = '<div class="dp-single-card">';
		$html .= '<div class="dp-single-head"><span class="dp-single-name">' . esc_html( $item['name'] ) . '</span>';
		if ( $show_change ) {
			$html .= self::change_html( $item );
		}
		$html .= '</div>';
		$html .= '<div class="dp-single-price"><span class="dp-value">' . esc_html( DP_Formatter::format_price( $item['toman'] ) ) . '</span>' . self::unit_html( $item ) . '</div>';
		if ( $show_time ) {
			$updated = self::updated_html( (int) $item['updated_ts'], $format, true );
			if ( '' !== $updated ) {
				$html .= '<div class="dp-single-time">' . $updated . '</div>';
			}
		}
		$html .= '</div>';

		return $html;
	}

	/**
	 * Price table.
	 *
	 * @param array<int, array<string, mixed>> $items       Items.
	 * @param string                           $format      Time format.
	 * @param bool                             $show_time   Show updated time.
	 * @param bool                             $show_change Show change.
	 * @return string
	 */
	private static function render_table( $items, $format, $show_time, $show_change ) {
		$html = '<div class="dp-table-wrap"><table class="dp-table"><thead><tr>';
		$html .= '<th class="dp-col-name">' . esc_html__( 'نام', 'display-prices' ) . '</th>';
		$html .= '<th class="dp-col-price">' . esc_html__( 'قیمت', 'display-prices' ) . '</th>';
		if ( $show_change ) {
			$html .= '<th class="dp-col-change">' . esc_html__( 'تغییر', 'display-prices' ) . '</th>';
		}
		if ( $show_time ) {
			$html .= '<th class="dp-col-time">' . esc_html__( 'زمان به‌روزرسانی', 'display-prices' ) . '</th>';
		}
		$html .= '</tr></thead><tbody>';

		foreach ( $items as $item ) {
			$html .= '<tr>';
			$html .= '<td class="dp-col-name" data-label="' . esc_attr__( 'نام', 'display-prices' ) . '"><span class="dp-row-name">' . esc_html( $item['name'] ) . '</span></td>';
			$html .= '<td class="dp-col-price" data-label="' . esc_attr__( 'قیمت', 'display-prices' ) . '"><span class="dp-value">' . esc_html( DP_Formatter::format_price( $item['toman'] ) ) . '</span> ' . self::unit_html( $item ) . '</td>';
			if ( $show_change ) {
				$html .= '<td class="dp-col-change" data-label="' . esc_attr__( 'تغییر', 'display-prices' ) . '">' . self::change_html( $item ) . '</td>';
			}
			if ( $show_time ) {
				$html .= '<td class="dp-col-time" data-label="' . esc_attr__( 'زمان به‌روزرسانی', 'display-prices' ) . '">' . self::updated_html( (int) $item['updated_ts'], $format ) . '</td>';
			}
			$html .= '</tr>';
		}

		$html .= '</tbody></table></div>';

		return $html;
	}

	/**
	 * Horizontal marquee.
	 *
	 * @param array<int, array<string, mixed>> $items       Items.
	 * @param array<string, mixed>             $a           Normalized atts.
	 * @param array<string, mixed>             $settings    Settings.
	 * @param string                           $format      Time format.
	 * @param bool                             $show_time   Show updated time.
	 * @param bool                             $show_change Show change.
	 * @return string
	 */
	private static function render_marquee( $items, $a, $settings, $format, $show_time, $show_change ) {
		$speed     = $a['marquee_speed'] > 0 ? $a['marquee_speed'] : max( 5, (int) $settings['marquee_speed'] );
		$direction = '' !== $a['marquee_direction'] ? $a['marquee_direction'] : (string) $settings['marquee_direction'];
		$direction = in_array( $direction, array( 'rtl', 'ltr' ), true ) ? $direction : 'rtl';
		$raw_pause = $a['marquee_pause'];
		if ( '' !== $raw_pause ) {
			$pause = self::flag( $raw_pause, true );
		} else {
			$pause = ! empty( $settings['marquee_pause'] );
		}

		$html = '<div class="dp-marquee' . ( $pause ? ' dp-marquee-pause' : '' ) . ' dp-marquee-' . esc_attr( $direction ) . '" data-dp-marquee data-speed="' . esc_attr( (string) $speed ) . '" data-direction="' . esc_attr( $direction ) . '">';
		$html .= '<div class="dp-marquee-track">';

		for ( $copy = 0; $copy < 2; $copy++ ) {
			$html .= '<div class="dp-marquee-group"' . ( $copy ? ' aria-hidden="true"' : '' ) . '>';
			foreach ( $items as $item ) {
				$html .= '<span class="dp-marquee-item">';
				$html .= '<span class="dp-marquee-name">' . esc_html( $item['name'] ) . '</span>';
				$html .= '<span class="dp-marquee-price"><span class="dp-value">' . esc_html( DP_Formatter::format_price( $item['toman'] ) ) . '</span>' . self::unit_html( $item ) . '</span>';
				if ( $show_change ) {
					$html .= self::change_html( $item );
				}
				if ( $show_time ) {
					$updated = self::updated_html( (int) $item['updated_ts'], $format, false );
					if ( '' !== $updated ) {
						$html .= '<span class="dp-marquee-time">به‌روزرسانی: ' . $updated . '</span>';
					}
				}
				$html .= '</span>';
			}
			$html .= '</div>';
		}

		$html .= '</div></div>';

		return $html;
	}

	/**
	 * Comparison chart (bar or line) using bundled Chart.js.
	 *
	 * @param array<int, array<string, mixed>> $items       Items.
	 * @param array<string, mixed>             $a           Normalized atts.
	 * @param array<string, mixed>             $settings    Settings.
	 * @param string                           $format      Time format.
	 * @param bool                             $show_time   Show updated time.
	 * @param bool                             $rtl         RTL flag.
	 * @return string
	 */
	private static function render_chart( $items, $a, $settings, $format, $show_time, $rtl ) {
		$palette = array_values( array_filter( array_map( array( 'DP_Settings', 'sanitize_hex' ), (array) $settings['chart_colors'], array_fill( 0, count( (array) $settings['chart_colors'] ), '#c9971c' ) ) ) );
		if ( empty( $palette ) ) {
			$palette = array( '#c9971c', '#2563eb', '#15803d', '#dc2626', '#7c3aed', '#0891b2', '#ea580c', '#4f46e5' );
		}

		$type   = $a['chart_type'];
		$labels = array();
		$sets   = array();
		$latest = 0;

		if ( 'bar' === $type ) {
			$values = array();
			$colors = array();
			foreach ( $items as $index => $item ) {
				$labels[] = $item['name'];
				$values[] = round( (float) $item['toman'], 2 );
				$colors[] = $palette[ $index % count( $palette ) ];
				$latest   = max( $latest, (int) $item['updated_ts'] );
			}
			$sets[] = array(
				'label'           => 'قیمت به تومان',
				'data'            => $values,
				'backgroundColor' => $colors,
				'borderColor'     => $colors,
				'borderWidth'     => 0,
				'borderRadius'    => 8,
				'maxBarThickness' => 72,
			);
		} else {
			$series = array();
			$all_ts = array();
			foreach ( $items as $item ) {
				$history = DP_Prices::history( $item['key'], $a['chart_history'] );
				$map     = array();
				if ( empty( $history ) ) {
					$ts         = (int) $item['updated_ts'] > 0 ? (int) $item['updated_ts'] : time();
					$map[ $ts ] = round( (float) $item['toman'], 2 );
				} else {
					foreach ( $history as $point ) {
						$map[ (int) $point['ts'] ] = round( (float) $point['toman'], 2 );
					}
				}
				foreach ( array_keys( $map ) as $ts ) {
					$all_ts[ $ts ] = true;
				}
				$series[] = array(
					'item' => $item,
					'map'  => $map,
				);
				$latest   = max( $latest, (int) $item['updated_ts'] );
			}

			$ts_list = array_keys( $all_ts );
			sort( $ts_list );
			if ( empty( $ts_list ) ) {
				$ts_list = array( time() );
			}
			foreach ( $ts_list as $ts ) {
				$labels[] = DP_Formatter::jalali_short( $ts );
			}

			foreach ( $series as $index => $row ) {
				$color = $palette[ $index % count( $palette ) ];
				$data  = array();
				foreach ( $ts_list as $ts ) {
					$data[] = isset( $row['map'][ $ts ] ) ? $row['map'][ $ts ] : null;
				}
				$sets[] = array(
					'label'           => $row['item']['name'],
					'data'            => $data,
					'borderColor'     => $color,
					'backgroundColor' => DP_Styles::hex_to_rgba( $color, 16 ),
					'borderWidth'     => 2,
					'pointRadius'     => 3,
					'pointHoverRadius' => 5,
					'pointBackgroundColor' => $color,
					'tension'         => 0.3,
					'fill'            => false,
					'spanGaps'        => true,
				);
			}
		}

		$config = array(
			'type'    => $type,
			'labels'  => $labels,
			'datasets' => $sets,
			'rtl'     => $rtl,
			'legend'  => '1' === $a['chart_legend'],
			'font'    => DP_Styles::font_stack( $settings ),
			'money'   => 'تومان',
		);

		$canvas_id = 'dp-canvas-' . wp_rand( 10000, 999999 );
		$json      = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );

		$html  = '<div class="dp-chart">';
		$html .= '<div class="dp-chart-canvas" style="height:' . esc_attr( (string) $a['chart_height'] ) . 'px">';
		$html .= '<canvas id="' . esc_attr( $canvas_id ) . '" role="img" aria-label="نمودار مقایسه قیمت‌ها"></canvas>';
		$html .= '</div>';
		$html .= '<script type="application/json" class="dp-chart-data" data-target="' . esc_attr( $canvas_id ) . '">' . $json . '</script>';
		$html .= '<noscript><p class="dp-chart-noscript">برای مشاهده نمودار، جاوااسکریپت مرورگر را فعال کنید.</p></noscript>';
		if ( $show_time && $latest > 0 ) {
			$html .= '<div class="dp-chart-meta">' . self::updated_html( $latest, $format, true ) . '</div>';
		}
		$html .= '</div>';

		return $html;
	}
}

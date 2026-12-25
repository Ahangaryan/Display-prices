<?php
/**
 * CSS variables and frontend asset loading.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Styles {

	/**
	 * Font stack for the selected font setting.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return string
	 */
	public static function font_stack( $settings ) {
		$custom = trim( (string) $settings['font_custom'] );
		$custom = str_replace( array( '"', "'", ';', '{', '}' ), '', $custom );

		$stacks = array(
			'system'    => '"Vazirmatn", system-ui, -apple-system, "Segoe UI", Tahoma, sans-serif',
			'vazirmatn' => '"Vazirmatn", Tahoma, Arial, sans-serif',
			'iransans'  => '"Vazirmatn", "IRANSans", "IRANSansX", Tahoma, sans-serif',
			'yekan'     => '"Vazirmatn", "Yekan Bakh", "Yekan", Tahoma, sans-serif',
			'sahel'     => '"Vazirmatn", "Sahel", Tahoma, sans-serif',
			'custom'    => '"Vazirmatn", ' . ( '' !== $custom ? '"' . $custom . '", ' : '' ) . 'Tahoma, sans-serif',
		);

		$key = isset( $stacks[ $settings['font_family'] ] ) ? $settings['font_family'] : 'system';

		return $stacks[ $key ];
	}

	/**
	 * Convert hex color + opacity percent to rgba().
	 *
	 * @param string $hex     Hex color.
	 * @param float  $percent Opacity 0-100.
	 * @return string
	 */
	public static function hex_to_rgba( $hex, $percent ) {
		$hex = ltrim( DP_Settings::sanitize_hex( $hex, '#111827' ), '#' );
		$r   = hexdec( substr( $hex, 0, 2 ) );
		$g   = hexdec( substr( $hex, 2, 2 ) );
		$b   = hexdec( substr( $hex, 4, 2 ) );
		$a   = max( 0, min( 100, (float) $percent ) ) / 100;

		return sprintf( 'rgba(%d, %d, %d, %s)', $r, $g, $b, rtrim( rtrim( number_format( $a, 2, '.', '' ), '0' ), '.' ) );
	}

	/**
	 * Build CSS variables from settings.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return array<string, string>
	 */
	public static function css_vars( $settings ) {
		$shadow = ! empty( $settings['shadow_enabled'] )
			? '0 10px 30px ' . self::hex_to_rgba( $settings['shadow_color'], $settings['shadow_opacity'] )
			: 'none';

		return array(
			'--dp-primary'      => DP_Settings::sanitize_hex( $settings['primary_color'], '#c9971c' ),
			'--dp-text'         => DP_Settings::sanitize_hex( $settings['text_color'], '#1f2937' ),
			'--dp-bg'           => DP_Settings::sanitize_hex( $settings['bg_color'], '#ffffff' ),
			'--dp-up'           => DP_Settings::sanitize_hex( $settings['up_color'], '#15803d' ),
			'--dp-down'         => DP_Settings::sanitize_hex( $settings['down_color'], '#dc2626' ),
			'--dp-border'       => DP_Settings::sanitize_hex( $settings['border_color'], '#e5e7eb' ),
			'--dp-shadow-color' => self::hex_to_rgba( $settings['shadow_color'], $settings['shadow_opacity'] ),
			'--dp-shadow'       => $shadow,
			'--dp-radius'       => max( 0, min( 60, (int) $settings['border_radius'] ) ) . 'px',
			'--dp-padding'      => max( 4, min( 80, (int) $settings['padding'] ) ) . 'px',
			'--dp-font-size'    => max( 10, min( 36, (int) $settings['font_size'] ) ) . 'px',
			'--dp-font-family'  => self::font_stack( $settings ),
			'--dp-primary-soft' => self::hex_to_rgba( $settings['primary_color'], 14 ),
			'--dp-primary-dark' => self::hex_to_rgba( $settings['primary_color'], 82 ),
		);
	}

	/**
	 * Whitelisted per-instance variable overrides.
	 *
	 * @param array<string, mixed> $vars Raw overrides.
	 * @return array<string, string>
	 */
	public static function sanitize_overrides( $vars ) {
		$allowed = array(
			'--dp-primary' => 'color',
			'--dp-text'    => 'color',
			'--dp-bg'      => 'color',
			'--dp-up'      => 'color',
			'--dp-down'    => 'color',
			'--dp-border'  => 'color',
			'--dp-radius'  => 'size',
			'--dp-padding' => 'size',
			'--dp-font-size' => 'size',
			'--dp-font-family' => 'font',
		);
		$clean = array();

		foreach ( (array) $vars as $key => $value ) {
			if ( ! isset( $allowed[ $key ] ) || '' === trim( (string) $value ) ) {
				continue;
			}

			$type = $allowed[ $key ];
			if ( 'color' === $type ) {
				$hex = sanitize_hex_color( (string) $value );
				if ( $hex ) {
					$clean[ $key ] = $hex;
				}
			} elseif ( 'size' === $type ) {
				$num = (int) preg_replace( '/[^0-9]/', '', (string) $value );
				$max = '--dp-radius' === $key ? 60 : ( '--dp-padding' === $key ? 80 : 36 );
				$min = '--dp-radius' === $key ? 0 : ( '--dp-padding' === $key ? 4 : 10 );
				$clean[ $key ] = max( $min, min( $max, $num ) ) . 'px';
			} elseif ( 'font' === $type ) {
				$font = str_replace( array( '"', "'", ';', '{', '}', '(', ')' ), '', (string) $value );
				if ( '' !== trim( $font ) ) {
					$clean[ $key ] = $font;
				}
			}
		}

		return $clean;
	}

	/**
	 * Build inline style string from CSS variables.
	 *
	 * @param array<string, string> $vars Variables.
	 * @return string
	 */
	public static function inline_style( $vars ) {
		$out = '';
		foreach ( $vars as $key => $value ) {
			$out .= $key . ':' . $value . ';';
		}

		return $out;
	}

	/**
	 * Global scoped CSS variables for wrappers.
	 *
	 * @return string
	 */
	public static function global_css() {
		$settings = DP_Settings::get();
		$vars     = self::css_vars( $settings );

		return '.dp-wrap{' . self::inline_style( $vars ) . '}';
	}

	/**
	 * Register and enqueue the shared Vazirmatn font face stylesheet once.
	 *
	 * @return void
	 */
	public static function enqueue_fonts() {
		if ( ! wp_style_is( 'display-prices-fonts', 'registered' ) ) {
			wp_register_style( 'display-prices-fonts', DP_URL . 'assets/css/fonts.css', array(), DP_VERSION );
		}

		if ( ! wp_style_is( 'display-prices-fonts', 'enqueued' ) ) {
			wp_enqueue_style( 'display-prices-fonts' );
		}
	}

	/**
	 * Enqueue frontend assets only when a shortcode or widget renders.
	 *
	 * @param bool $needs_chart Whether this instance needs Chart.js.
	 * @return void
	 */
	public static function enqueue_frontend( $needs_chart = false ) {
		self::enqueue_fonts();

		if ( ! wp_style_is( 'display-prices', 'registered' ) ) {
			wp_register_style( 'display-prices', DP_URL . 'assets/css/frontend.css', array( 'display-prices-fonts' ), DP_VERSION );
		}

		if ( ! wp_style_is( 'display-prices', 'enqueued' ) ) {
			wp_enqueue_style( 'display-prices' );
			wp_add_inline_style( 'display-prices', self::global_css() );
		}

		if ( $needs_chart ) {
			if ( ! wp_script_is( 'display-prices-chart', 'registered' ) ) {
				wp_register_script( 'display-prices-chart', DP_URL . 'assets/vendor/chart.umd.min.js', array(), '4.4.7', true );
			}
			wp_enqueue_script( 'display-prices-chart' );

			if ( wp_script_is( 'display-prices-frontend', 'enqueued' ) && ! wp_script_is( 'display-prices-frontend', 'done' ) ) {
				wp_deregister_script( 'display-prices-frontend' );
			}
		}

		if ( ! wp_script_is( 'display-prices-frontend', 'registered' ) ) {
			$deps = $needs_chart ? array( 'display-prices-chart' ) : array();
			wp_register_script( 'display-prices-frontend', DP_URL . 'assets/js/frontend.js', $deps, DP_VERSION, true );
		}

		if ( ! wp_script_is( 'display-prices-frontend', 'enqueued' ) ) {
			wp_enqueue_script( 'display-prices-frontend' );
		}

		wp_localize_script(
			'display-prices-frontend',
			'DP_Frontend',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'dp_frontend' ),
				'i18n'    => array(
					'sending' => 'در حال ثبت...',
					'network' => 'ارتباط با سرور برقرار نشد. لطفا دوباره تلاش کنید.',
				),
			)
		);
	}
}

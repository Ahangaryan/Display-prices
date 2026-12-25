<?php
/**
 * Plugin settings storage and defaults.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Settings {

	const OPTION = 'dp_settings';

	/**
	 * Default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'api_base'              => 'https://arzdad.ir',
			'api_key'               => '',
			'cache_ttl'             => 60,
			'promo_enabled'         => 1,
			'promo_title'           => 'برای نمایش قیمت‌ها از ارزداد API تهیه کنید',
			'promo_text'            => 'برای دریافت کلید API و خرید اشتراک، به سایت ارزداد مراجعه کنید.',
			'promo_button_text'     => 'تهیه API از ارزداد',
			'promo_url'             => 'https://arzdad.ir',
			'promo_image'           => '',
			'promo_bg_color'        => '#ffffff',
			'promo_text_color'      => '#1f2937',
			'promo_btn_color'       => '#c9971c',
			'promo_btn_text_color'  => '#ffffff',
			'update_format'         => 'relative',
			'selected_prices'       => array(),
			'price_order'           => array(),
			'sets'                  => array(),
			'theme'                 => 'light',
			'primary_color'         => '#c9971c',
			'text_color'            => '#1f2937',
			'bg_color'              => '#ffffff',
			'up_color'              => '#15803d',
			'down_color'            => '#dc2626',
			'border_color'          => '#e5e7eb',
			'shadow_color'          => '#111827',
			'shadow_opacity'        => 12,
			'shadow_enabled'        => 1,
			'font_family'           => 'system',
			'font_custom'           => '',
			'font_size'             => 16,
			'border_radius'         => 16,
			'padding'               => 20,
			'rtl'                   => 1,
			'card_style'            => 'elevated',
			'table_style'           => 'striped',
			'chart_colors'          => array( '#c9971c', '#2563eb', '#15803d', '#dc2626', '#7c3aed', '#0891b2', '#ea580c', '#4f46e5' ),
			'marquee_speed'         => 45,
			'marquee_direction'     => 'rtl',
			'marquee_pause'         => 1,
			'newsletter_from_name'  => 'ارزداد',
			'newsletter_from_email' => '',
			'newsletter_subject'    => 'گزارش قیمت لحظه‌ای ارزداد',
			'newsletter_intro'      => 'قیمت‌های انتخاب‌شده ارزداد را در ادامه ببینید.',
			'test_email'            => '',
			'schedules'             => array(),
		);
	}

	/**
	 * Available themes.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function themes() {
		return array(
			'light'    => array(
				'label'          => 'روشن',
				'primary_color'  => '#c9971c',
				'text_color'     => '#1f2937',
				'bg_color'       => '#ffffff',
				'up_color'       => '#15803d',
				'down_color'     => '#dc2626',
				'border_color'   => '#e5e7eb',
				'shadow_color'   => '#111827',
				'shadow_opacity' => 12,
				'card_style'     => 'elevated',
			),
			'dark'     => array(
				'label'          => 'تیره',
				'primary_color'  => '#e3b341',
				'text_color'     => '#f3f4f6',
				'bg_color'       => '#111827',
				'up_color'       => '#4ade80',
				'down_color'     => '#f87171',
				'border_color'   => '#374151',
				'shadow_color'   => '#000000',
				'shadow_opacity' => 40,
				'card_style'     => 'elevated',
			),
			'colorful' => array(
				'label'          => 'رنگی',
				'primary_color'  => '#fde68a',
				'text_color'     => '#ffffff',
				'bg_color'       => '#4338ca',
				'up_color'       => '#86efac',
				'down_color'     => '#fecaca',
				'border_color'   => '#6366f1',
				'shadow_color'   => '#312e81',
				'shadow_opacity' => 35,
				'card_style'     => 'gradient',
			),
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$settings = wp_parse_args( $stored, self::defaults() );

		$settings['selected_prices'] = is_array( $settings['selected_prices'] ) ? array_values( array_filter( array_map( 'sanitize_key', $settings['selected_prices'] ) ) ) : array();
		$settings['price_order']     = is_array( $settings['price_order'] ) ? $settings['price_order'] : array();
		$settings['sets']            = is_array( $settings['sets'] ) ? $settings['sets'] : array();
		$settings['schedules']       = is_array( $settings['schedules'] ) ? $settings['schedules'] : array();

		return $settings;
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public static function get_value( $key, $default = null ) {
		$settings = self::get();

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
	}

	/**
	 * Merge partial values into the stored option and clear cached API data.
	 *
	 * @param array<string, mixed> $values Values to merge.
	 * @return array<string, mixed>
	 */
	public static function update( $values ) {
		$settings = array_merge( self::get(), is_array( $values ) ? $values : array() );
		update_option( self::OPTION, $settings, true );

		if ( class_exists( 'DP_Prices' ) ) {
			DP_Prices::clear_cache();
		}

		return $settings;
	}

	/**
	 * Ordered selected price keys.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @return array<int, string>
	 */
	public static function selected_ordered( $settings ) {
		$selected = isset( $settings['selected_prices'] ) && is_array( $settings['selected_prices'] ) ? array_values( $settings['selected_prices'] ) : array();
		$order    = isset( $settings['price_order'] ) && is_array( $settings['price_order'] ) ? $settings['price_order'] : array();

		if ( empty( $order ) ) {
			return $selected;
		}

		usort(
			$selected,
			static function ( $a, $b ) use ( $order ) {
				$oa = isset( $order[ $a ] ) ? (int) $order[ $a ] : 9999;
				$ob = isset( $order[ $b ] ) ? (int) $order[ $b ] : 9999;
				return $oa <=> $ob;
			}
		);

		return $selected;
	}

	/**
	 * Sanitize a hex color with fallback.
	 *
	 * @param string $value    Input color.
	 * @param string $fallback Fallback color.
	 * @return string
	 */
	public static function sanitize_hex( $value, $fallback = '#000000' ) {
		$value = trim( (string) $value );
		if ( preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $value ) ) {
			if ( 4 === strlen( $value ) ) {
				$value = '#' . $value[1] . $value[1] . $value[2] . $value[2] . $value[3] . $value[3];
			}
			return strtolower( $value );
		}

		return $fallback;
	}
}

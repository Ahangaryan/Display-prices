<?php
/**
 * Shortcode registration.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Shortcodes {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'display_price_prices', array( __CLASS__, 'prices' ) );
		add_shortcode( 'display_price_single', array( __CLASS__, 'single' ) );
		add_shortcode( 'display_price_table', array( __CLASS__, 'table' ) );
		add_shortcode( 'display_price_marquee', array( __CLASS__, 'marquee' ) );
		add_shortcode( 'display_price_chart', array( __CLASS__, 'chart' ) );
		add_shortcode( 'display_price_newsletter', array( __CLASS__, 'newsletter' ) );
	}

	/**
	 * Default shortcode attributes.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_atts() {
		return array(
			'mode'              => 'table',
			'ids'               => '',
			'id'                => '',
			'set'               => '',
			'limit'             => 0,
			'show_updated'      => '1',
			'update_format'     => '',
			'show_change'       => '1',
			'title'             => '',
			'class'             => '',
			'show_promo'        => '',
			'chart_type'        => 'bar',
			'chart_height'      => 360,
			'chart_history'     => 20,
			'chart_legend'      => '1',
			'marquee_speed'     => 0,
			'marquee_direction' => '',
			'marquee_pause'     => '',
			'style_vars'        => array(),
		);
	}

	/**
	 * Generic shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public static function prices( $atts ) {
		$atts = shortcode_atts( self::default_atts(), (array) $atts, 'display_price_prices' );

		return DP_Renderer::render_price_block( $atts );
	}

	/**
	 * Single mode shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public static function single( $atts ) {
		return self::fixed_mode( 'single', (array) $atts );
	}

	/**
	 * Table mode shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public static function table( $atts ) {
		return self::fixed_mode( 'table', (array) $atts );
	}

	/**
	 * Marquee mode shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public static function marquee( $atts ) {
		return self::fixed_mode( 'marquee', (array) $atts );
	}

	/**
	 * Chart mode shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public static function chart( $atts ) {
		return self::fixed_mode( 'chart', (array) $atts );
	}

	/**
	 * Build a mode-fixed shortcode output.
	 *
	 * @param string               $mode Mode.
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	private static function fixed_mode( $mode, $atts ) {
		$defaults        = self::default_atts();
		$defaults['mode'] = $mode;
		$atts            = shortcode_atts( $defaults, $atts );

		return DP_Renderer::render_price_block( $atts );
	}

	/**
	 * Newsletter shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 * @return string
	 */
	public static function newsletter( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'       => 'دریافت خبرنامه قیمت‌ها',
				'note'        => 'قیمت‌های به‌روز ارزداد را در ایمیل خود دریافت کنید.',
				'button'      => 'ثبت عضویت',
				'placeholder' => 'ایمیل شما',
				'group'       => 0,
				'class'       => '',
				'style_vars'  => array(),
			),
			(array) $atts,
			'display_price_newsletter'
		);

		$atts['style_vars'] = is_array( $atts['style_vars'] ) ? $atts['style_vars'] : array();

		return DP_Newsletter::render_form( $atts );
	}
}

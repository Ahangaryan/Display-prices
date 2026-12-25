<?php
/**
 * Elementor integration bootstrap. Loads only when Elementor is active.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Elementor {

	/**
	 * Hook into Elementor when it is available.
	 *
	 * @return void
	 */
	public static function init() {
		if ( did_action( 'elementor/loaded' ) ) {
			self::register_hooks();
			return;
		}

		add_action( 'elementor/loaded', array( __CLASS__, 'register_hooks' ) );
	}

	/**
	 * Register Elementor hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
	}

	/**
	 * Add the ArzDad widget category.
	 *
	 * @param object $manager Elementor categories manager.
	 * @return void
	 */
	public static function register_category( $manager ) {
		if ( is_object( $manager ) && method_exists( $manager, 'add_category' ) ) {
			$manager->add_category(
				'dp-prices',
				array(
					'title' => 'ارزداد',
					'icon'  => 'eicon-price-list',
				)
			);
		}
	}

	/**
	 * Register the five widgets.
	 *
	 * @param object $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public static function register_widgets( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		require_once DP_PATH . 'includes/class-dp-elementor-widget.php';

		$classes = array(
			'DP_Elementor_Widget_Single',
			'DP_Elementor_Widget_Table',
			'DP_Elementor_Widget_Marquee',
			'DP_Elementor_Widget_Chart',
			'DP_Elementor_Widget_Newsletter',
		);

		foreach ( $classes as $class ) {
			if ( class_exists( $class ) ) {
				$widgets_manager->register( new $class() );
			}
		}
	}
}

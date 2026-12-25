<?php
/**
 * Main plugin bootstrap.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var DP_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return DP_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		DP_Cron::init();
		DP_Newsletter::init();
		DP_Shortcodes::init();
		DP_Elementor::init();

		add_action(
			'init',
			static function () {
				if ( ! wp_next_scheduled( DP_Cron::HOOK ) ) {
					DP_Cron::schedule();
				}
			},
			20
		);

		if ( is_admin() ) {
			require_once DP_PATH . 'includes/class-dp-admin.php';
			DP_Admin::init();
		}
	}
}

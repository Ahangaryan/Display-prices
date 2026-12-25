<?php
/**
 * Plugin Name: Display Prices
 * Plugin URI: https://ahangaryan.ir
 * Description: دریافت قیمت‌ها از ارزداد و نمایش آن‌ها با حالت‌های تکی، جدول، نوار متحرک و نمودار، همراه با خبرنامه ایمیلی.
 * Version: 1.0.0
 * Author: Hamid Ahangaryan
 * Author URI: https://ahangaryan.ir
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: display-prices
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DP_VERSION', '1.0.0' );
define( 'DP_FILE', __FILE__ );
define( 'DP_PATH', plugin_dir_path( __FILE__ ) );
define( 'DP_URL', plugin_dir_url( __FILE__ ) );
define( 'DP_API_BASE', 'https://api.arzdad.ir/' );

require_once DP_PATH . 'includes/class-dp-install.php';
require_once DP_PATH . 'includes/class-dp-settings.php';
require_once DP_PATH . 'includes/class-dp-formatter.php';
require_once DP_PATH . 'includes/class-dp-log.php';
require_once DP_PATH . 'includes/class-dp-api-client.php';
require_once DP_PATH . 'includes/class-dp-prices.php';
require_once DP_PATH . 'includes/class-dp-styles.php';
require_once DP_PATH . 'includes/class-dp-subscribers.php';
require_once DP_PATH . 'includes/class-dp-newsletter.php';
require_once DP_PATH . 'includes/class-dp-cron.php';
require_once DP_PATH . 'includes/class-dp-renderer.php';
require_once DP_PATH . 'includes/class-dp-shortcodes.php';
require_once DP_PATH . 'includes/class-dp-elementor.php';
require_once DP_PATH . 'includes/class-dp-plugin.php';

register_activation_hook( __FILE__, array( 'DP_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'DP_Cron', 'unschedule' ) );

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'display-prices', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
		DP_Plugin::instance()->init();
	},
	5
);

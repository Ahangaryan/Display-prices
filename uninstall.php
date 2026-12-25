<?php
/**
 * Uninstall cleanup for Display Prices.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

wp_clear_scheduled_hook( 'dp_cron_tick' );

$options = array( 'dp_settings', 'dp_api_status', 'dp_prices_last_good', 'dp_catalog', 'dp_last_fetch', 'dp_cache_version', 'dp_db_version' );
foreach ( $options as $option ) {
	delete_option( $option );
	delete_site_option( $option );
}

$like_patterns = array( '%dp_prices_cache%', '%dp_prices_lock%', '%dp_hist_%', '%dp_nl_throttle_%', '%dp_notice_%', '%dp_cron_lock%' );
foreach ( $like_patterns as $pattern ) {
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $pattern ) );
}

$tables = array(
	$wpdb->prefix . 'dp_subscribers',
	$wpdb->prefix . 'dp_groups',
	$wpdb->prefix . 'dp_logs',
);
foreach ( $tables as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}

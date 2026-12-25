<?php
/**
 * Activation, database tables, and defaults.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Install {

	/**
	 * Run activation tasks.
	 *
	 * @return void
	 */
	public static function activate() {
		self::create_tables();

		if ( false === get_option( 'dp_settings', false ) ) {
			add_option( 'dp_settings', DP_Settings::defaults() );
		}

		update_option( 'dp_db_version', DP_VERSION, false );
		DP_Cron::schedule();
	}

	/**
	 * Create plugin tables with dbDelta.
	 *
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$prefix  = $wpdb->prefix;

		$subscribers = "CREATE TABLE {$prefix}dp_subscribers (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL,
			status tinyint(1) NOT NULL DEFAULT 1,
			group_id bigint(20) unsigned NOT NULL DEFAULT 0,
			token varchar(64) NOT NULL DEFAULT '',
			ip_hash varchar(64) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			KEY status (status),
			KEY group_id (group_id),
			KEY token (token)
		) {$charset};";

		$groups = "CREATE TABLE {$prefix}dp_groups (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id)
		) {$charset};";

		$logs = "CREATE TABLE {$prefix}dp_logs (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			level varchar(20) NOT NULL DEFAULT 'info',
			context varchar(190) NOT NULL DEFAULT '',
			message text NULL,
			schedule_id varchar(64) NOT NULL DEFAULT '',
			email varchar(190) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY level (level),
			KEY created_at (created_at),
			KEY schedule_id (schedule_id)
		) {$charset};";

		dbDelta( $subscribers );
		dbDelta( $groups );
		dbDelta( $logs );
	}
}

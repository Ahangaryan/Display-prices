<?php
/**
 * Simple database logger for newsletter and API events.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Log {

	/**
	 * Logs table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;

		return $wpdb->prefix . 'dp_logs';
	}

	/**
	 * Add a log row.
	 *
	 * @param string               $level   success|error|info|warning.
	 * @param string               $context Short context label.
	 * @param string               $message Persian message.
	 * @param array<string, mixed> $extra   Optional schedule_id and email.
	 * @return void
	 */
	public static function add( $level, $context, $message, $extra = array() ) {
		global $wpdb;

		$level = in_array( $level, array( 'success', 'error', 'info', 'warning' ), true ) ? $level : 'info';

		$wpdb->insert(
			self::table(),
			array(
				'created_at'  => gmdate( 'Y-m-d H:i:s' ),
				'level'       => $level,
				'context'     => mb_substr( (string) $context, 0, 180 ),
				'message'     => (string) $message,
				'schedule_id' => isset( $extra['schedule_id'] ) ? (string) $extra['schedule_id'] : '',
				'email'       => isset( $extra['email'] ) ? (string) $extra['email'] : '',
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( wp_rand( 1, 50 ) === 1 ) {
			self::trim();
		}
	}

	/**
	 * Keep the log table small.
	 *
	 * @return void
	 */
	public static function trim() {
		global $wpdb;

		$table = self::table();
		$max   = 3000;
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		if ( $count > $max ) {
			$excess = $count - $max;
			$ids    = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} ORDER BY id ASC LIMIT %d", $excess ) );
			if ( ! empty( $ids ) ) {
				$in = implode( ',', array_map( 'intval', $ids ) );
				$wpdb->query( "DELETE FROM {$table} WHERE id IN ({$in})" );
			}
		}
	}

	/**
	 * Query logs.
	 *
	 * @param array<string, mixed> $args Filter args.
	 * @return array<int, object>
	 */
	public static function get_logs( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'level'    => '',
			'per_page' => 30,
			'page'     => 1,
		);
		$args     = wp_parse_args( $args, $defaults );
		$table    = self::table();
		$where    = '1=1';
		$params   = array();

		if ( in_array( $args['level'], array( 'success', 'error', 'info', 'warning' ), true ) ) {
			$where   .= ' AND level = %s';
			$params[] = $args['level'];
		}

		$per_page = max( 1, (int) $args['per_page'] );
		$offset   = max( 0, ( (int) $args['page'] - 1 ) * $per_page );
		$params[] = $per_page;
		$params[] = $offset;
		$sql      = "SELECT * FROM {$table} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d";

		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	}

	/**
	 * Count logs.
	 *
	 * @param string $level Optional level filter.
	 * @return int
	 */
	public static function count( $level = '' ) {
		global $wpdb;

		$table = self::table();
		if ( in_array( $level, array( 'success', 'error', 'info', 'warning' ), true ) ) {
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE level = %s", $level ) );
		}

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * Clear all logs.
	 *
	 * @return void
	 */
	public static function clear() {
		global $wpdb;

		$table = self::table();
		$wpdb->query( "TRUNCATE TABLE {$table}" );
	}
}

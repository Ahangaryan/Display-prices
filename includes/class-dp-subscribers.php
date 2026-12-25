<?php
/**
 * Newsletter subscribers and groups repository.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Subscribers {

	/**
	 * Subscribers table.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;

		return $wpdb->prefix . 'dp_subscribers';
	}

	/**
	 * Groups table.
	 *
	 * @return string
	 */
	public static function groups_table() {
		global $wpdb;

		return $wpdb->prefix . 'dp_groups';
	}

	/**
	 * Generate a secure token.
	 *
	 * @return string
	 */
	public static function make_token() {
		try {
			return bin2hex( random_bytes( 16 ) );
		} catch ( Exception $e ) {
			return wp_generate_password( 32, false, false );
		}
	}

	/**
	 * Find a subscriber by ID.
	 *
	 * @param int $id Subscriber ID.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;

		$table = self::table();

		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ) );
	}

	/**
	 * Find a subscriber by email.
	 *
	 * @param string $email Email.
	 * @return object|null
	 */
	public static function get_by_email( $email ) {
		global $wpdb;

		$table = self::table();

		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s", strtolower( trim( (string) $email ) ) ) );
	}

	/**
	 * Find a subscriber by token.
	 *
	 * @param string $token Token.
	 * @return object|null
	 */
	public static function get_by_token( $token ) {
		global $wpdb;

		$token = preg_replace( '/[^a-zA-Z0-9]/', '', (string) $token );
		if ( '' === $token ) {
			return null;
		}

		$table = self::table();

		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE token = %s", $token ) );
	}

	/**
	 * Add or update a subscriber.
	 *
	 * @param string $email    Email.
	 * @param int    $status   Active flag.
	 * @param int    $group_id Group ID.
	 * @param string $ip_hash  Hashed IP.
	 * @return array{id:int,created:bool,status:string}
	 */
	public static function add( $email, $status = 1, $group_id = 0, $ip_hash = '' ) {
		global $wpdb;

		$email = strtolower( sanitize_email( $email ) );
		if ( ! is_email( $email ) ) {
			return array(
				'id'     => 0,
				'created' => false,
				'status' => 'invalid',
			);
		}

		$group_id = (int) $group_id;
		if ( $group_id > 0 && ! self::group_exists( $group_id ) ) {
			$group_id = 0;
		}

		$existing = self::get_by_email( $email );
		$now      = gmdate( 'Y-m-d H:i:s' );
		$table    = self::table();

		if ( $existing ) {
			$new_status = (int) $status ? 1 : 0;
			$new_group  = $group_id > 0 ? $group_id : (int) $existing->group_id;
			$was_active = (int) $existing->status === 1;

			$wpdb->update(
				$table,
				array(
					'status'     => $new_status,
					'group_id'   => $new_group,
					'updated_at' => $now,
				),
				array( 'id' => (int) $existing->id ),
				array( '%d', '%d', '%s' ),
				array( '%d' )
			);

			$state = 'exists';
			if ( ! $was_active && $new_status ) {
				$state = 'reactivated';
			} elseif ( $was_active && $new_status ) {
				$state = 'duplicate';
			}

			return array(
				'id'      => (int) $existing->id,
				'created' => false,
				'status'  => $state,
			);
		}

		$wpdb->insert(
			$table,
			array(
				'email'      => $email,
				'status'     => $status ? 1 : 0,
				'group_id'   => $group_id,
				'token'      => self::make_token(),
				'ip_hash'    => (string) $ip_hash,
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%s', '%d', '%d', '%s', '%s', '%s', '%s' )
		);

		return array(
			'id'      => (int) $wpdb->insert_id,
			'created' => true,
			'status'  => 'created',
		);
	}

	/**
	 * Update a subscriber row.
	 *
	 * @param int                  $id   Subscriber ID.
	 * @param array<string, mixed> $data Fields.
	 * @return bool
	 */
	public static function update( $id, $data ) {
		global $wpdb;

		$data['updated_at'] = gmdate( 'Y-m-d H:i:s' );

		return false !== $wpdb->update( self::table(), $data, array( 'id' => (int) $id ) );
	}

	/**
	 * Delete a subscriber.
	 *
	 * @param int $id Subscriber ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;

		return (bool) $wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/**
	 * Search subscribers with pagination.
	 *
	 * @param array<string, mixed> $args Args: search, status, group, per_page, page.
	 * @return array<int, object>
	 */
	public static function search( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'search'   => '',
				'status'   => '',
				'group'    => '',
				'per_page' => 20,
				'page'     => 1,
			)
		);

		$table    = self::table();
		$where    = '1=1';
		$params   = array();
		$search   = trim( (string) $args['search'] );
		$per_page = max( 1, (int) $args['per_page'] );
		$offset   = max( 0, ( (int) $args['page'] - 1 ) * $per_page );

		if ( '' !== $search ) {
			$where   .= ' AND email LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		if ( '' !== (string) $args['status'] && in_array( (string) $args['status'], array( '0', '1' ), true ) ) {
			$where   .= ' AND status = %d';
			$params[] = (int) $args['status'];
		}

		if ( '' !== (string) $args['group'] && is_numeric( $args['group'] ) ) {
			$where   .= ' AND group_id = %d';
			$params[] = (int) $args['group'];
		}

		$params[] = $per_page;
		$params[] = $offset;

		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d", $params ) );
	}

	/**
	 * Count subscribers.
	 *
	 * @param array<string, mixed> $args Args: search, status, group.
	 * @return int
	 */
	public static function count( $args = array() ) {
		global $wpdb;

		$args   = wp_parse_args(
			$args,
			array(
				'search' => '',
				'status' => '',
				'group'  => '',
			)
		);
		$table  = self::table();
		$where  = '1=1';
		$params = array();
		$search = trim( (string) $args['search'] );

		if ( '' !== $search ) {
			$where   .= ' AND email LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		if ( '' !== (string) $args['status'] && in_array( (string) $args['status'], array( '0', '1' ), true ) ) {
			$where   .= ' AND status = %d';
			$params[] = (int) $args['status'];
		}

		if ( '' !== (string) $args['group'] && is_numeric( $args['group'] ) ) {
			$where   .= ' AND group_id = %d';
			$params[] = (int) $args['group'];
		}

		$sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
		if ( $params ) {
			$sql = $wpdb->prepare( $sql, $params );
		}

		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * Active recipients for a receiver selector.
	 *
	 * @param string $receiver all or group:{id}.
	 * @return array<int, object>
	 */
	public static function recipients( $receiver = 'all' ) {
		global $wpdb;

		$table = self::table();
		$receiver = (string) $receiver;

		if ( 0 === strpos( $receiver, 'group:' ) ) {
			$group_id = (int) substr( $receiver, 6 );

			return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 1 AND group_id = %d ORDER BY id ASC", $group_id ) );
		}

		return $wpdb->get_results( "SELECT * FROM {$table} WHERE status = 1 ORDER BY id ASC" );
	}

	/**
	 * All rows for CSV export.
	 *
	 * @param array<string, mixed> $args Filter args.
	 * @return array<int, object>
	 */
	public static function export_rows( $args = array() ) {
		global $wpdb;

		$args   = wp_parse_args( $args, array( 'search' => '', 'status' => '', 'group' => '' ) );
		$table  = self::table();
		$where  = '1=1';
		$params = array();
		$search = trim( (string) $args['search'] );

		if ( '' !== $search ) {
			$where   .= ' AND email LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		if ( '' !== (string) $args['status'] && in_array( (string) $args['status'], array( '0', '1' ), true ) ) {
			$where   .= ' AND status = %d';
			$params[] = (int) $args['status'];
		}

		if ( '' !== (string) $args['group'] && is_numeric( $args['group'] ) ) {
			$where   .= ' AND group_id = %d';
			$params[] = (int) $args['group'];
		}

		$sql = "SELECT * FROM {$table} WHERE {$where} ORDER BY id DESC";
		if ( $params ) {
			$sql = $wpdb->prepare( $sql, $params );
		}

		return $wpdb->get_results( $sql );
	}

	/**
	 * Custom groups.
	 *
	 * @return array<int, object>
	 */
	public static function groups() {
		global $wpdb;

		$table = self::groups_table();

		return $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id ASC" );
	}

	/**
	 * Check if a custom group exists.
	 *
	 * @param int $id Group ID.
	 * @return bool
	 */
	public static function group_exists( $id ) {
		global $wpdb;

		$table = self::groups_table();

		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE id = %d", (int) $id ) );
	}

	/**
	 * Group name by ID. Group 0 is the default public group.
	 *
	 * @param int $id Group ID.
	 * @return string
	 */
	public static function group_name( $id ) {
		global $wpdb;

		$id = (int) $id;
		if ( $id <= 0 ) {
			return 'عمومی';
		}

		$table = self::groups_table();
		$name  = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$table} WHERE id = %d", $id ) );

		return $name ? (string) $name : 'عمومی';
	}

	/**
	 * Add a custom group.
	 *
	 * @param string $name Group name.
	 * @return int|WP_Error
	 */
	public static function add_group( $name ) {
		global $wpdb;

		$name = sanitize_text_field( (string) $name );
		if ( '' === trim( $name ) ) {
			return new WP_Error( 'dp_group_empty', 'نام گروه را وارد کنید.' );
		}

		$wpdb->insert(
			self::groups_table(),
			array(
				'name'       => $name,
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete a custom group and move its subscribers to the default group.
	 *
	 * @param int $id Group ID.
	 * @return void
	 */
	public static function delete_group( $id ) {
		global $wpdb;

		$id = (int) $id;
		if ( $id <= 0 ) {
			return;
		}

		$subscribers = self::table();
		$wpdb->update( $subscribers, array( 'group_id' => 0 ), array( 'group_id' => $id ), array( '%d' ), array( '%d' ) );
		$wpdb->delete( self::groups_table(), array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * Change a subscriber's status.
	 *
	 * @param int $id     Subscriber ID.
	 * @param int $status Status.
	 * @return bool
	 */
	public static function set_status( $id, $status ) {
		return self::update( $id, array( 'status' => $status ? 1 : 0 ) );
	}
}

<?php
/**
 * Price cache, normalization, catalog and selection.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Prices {

	const CACHE_KEY      = 'dp_prices_cache';
	const LOCK_KEY       = 'dp_prices_lock';
	const LAST_GOOD      = 'dp_prices_last_good';
	const CATALOG_OPTION = 'dp_catalog';

	/**
	 * Fallback Persian names for known entities.
	 *
	 * @return array<string, string>
	 */
	public static function fallback_names() {
		return array(
			'gold_18k'  => 'طلای ۱۸ عیار',
			'gold_24k'  => 'طلای ۲۴ عیار',
			'gold_mesghal' => 'مثقال طلا',
			'usd'       => 'دلار آمریکا',
			'eur'       => 'یورو',
			'cny'       => 'یوان چین',
			'btc'       => 'بیت کوین',
			'usdt'      => 'تتر',
			'silver'    => 'نقره (هر گرم)',
			'coin_new'  => 'سکه طرح جدید (امامی)',
			'coin_1g'   => 'سکه یک گرمی',
			'coin_old'  => 'سکه طرح قدیم (بهار آزادی)',
			'coin_half' => 'نیم سکه',
			'coin_quarter' => 'ربع سکه',
		);
	}

	/**
	 * Fetch all prices, using transient cache and last-good fallback.
	 *
	 * @param bool $force Bypass cache.
	 * @return array{items:array<int, array<string, mixed>>,fetched_at:int,stale:bool,error:WP_Error|null}
	 */
	public static function get_all( $force = false ) {
		if ( ! $force ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( is_array( $cached ) && ! empty( $cached['items'] ) ) {
				$cached['stale'] = false;
				$cached['error'] = null;
				return $cached;
			}
		}

		$settings = DP_Settings::get();
		if ( '' === trim( (string) $settings['api_key'] ) ) {
			return array(
				'items'      => array(),
				'fetched_at' => 0,
				'stale'      => false,
				'error'      => new WP_Error( 'dp_no_key', 'کلید API وارد نشده است.' ),
			);
		}

		if ( get_transient( self::LOCK_KEY ) ) {
			$last = self::last_good();
			if ( $last ) {
				$last['stale'] = true;
				$last['error'] = new WP_Error( 'dp_locked', 'درخواست همزمان در حال انجام است.' );
				return $last;
			}
		} else {
			set_transient( self::LOCK_KEY, 1, 15 );
		}

		$client = new DP_API_Client();
		$result = $client->get_prices();
		delete_transient( self::LOCK_KEY );

		if ( is_wp_error( $result ) ) {
			$last = self::last_good();
			if ( $last ) {
				$last['stale'] = true;
				$last['error'] = $result;
				return $last;
			}

			DP_Log::add( 'error', 'دریافت قیمت', DP_API_Client::error_message( $result ) );

			return array(
				'items'      => array(),
				'fetched_at' => 0,
				'stale'      => false,
				'error'      => $result,
			);
		}

		$items = self::normalize_items( $result );
		if ( empty( $items ) ) {
			$error = new WP_Error( 'dp_api_error', 'هیچ قیمتی از ارزداد دریافت نشد.' );
			$last  = self::last_good();
			if ( $last ) {
				$last['stale'] = true;
				$last['error'] = $error;
				return $last;
			}

			return array(
				'items'      => array(),
				'fetched_at' => 0,
				'stale'      => false,
				'error'      => $error,
			);
		}

		$data = array(
			'items'      => $items,
			'fetched_at' => time(),
			'stale'      => false,
			'error'      => null,
		);

		$ttl = max( 5, (int) $settings['cache_ttl'] );
		set_transient( self::CACHE_KEY, $data, $ttl );
		update_option(
			self::LAST_GOOD,
			array(
				'items'      => $items,
				'fetched_at' => time(),
			),
			false
		);

		return $data;
	}

	/**
	 * Last valid stored data.
	 *
	 * @return array{items:array<int, array<string, mixed>>,fetched_at:int,stale:bool,error:WP_Error|null}|null
	 */
	public static function last_good() {
		$stored = get_option( self::LAST_GOOD, array() );
		if ( ! is_array( $stored ) || empty( $stored['items'] ) || ! is_array( $stored['items'] ) ) {
			return null;
		}

		return array(
			'items'      => $stored['items'],
			'fetched_at' => isset( $stored['fetched_at'] ) ? (int) $stored['fetched_at'] : 0,
			'stale'      => true,
			'error'      => null,
		);
	}

	/**
	 * Normalize raw API price rows.
	 *
	 * @param array<int, array<string, mixed>> $rows Raw rows.
	 * @return array<int, array<string, mixed>>
	 */
	public static function normalize_items( $rows ) {
		$fallbacks = self::fallback_names();
		$items     = array();

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || empty( $row['entity_key'] ) || ! isset( $row['price'] ) || ! is_numeric( $row['price'] ) ) {
				continue;
			}

			$key      = sanitize_key( (string) $row['entity_key'] );
			$name     = isset( $row['entity_name'] ) ? DP_Formatter::normalize_persian( (string) $row['entity_name'] ) : '';
			if ( '' === $name ) {
				$name = isset( $fallbacks[ $key ] ) ? $fallbacks[ $key ] : $key;
			}

			$currency = isset( $row['currency'] ) ? strtoupper( (string) $row['currency'] ) : 'TOMAN';
			$precision = isset( $row['precision'] ) ? max( 0, (int) $row['precision'] ) : 0;
			$toman     = DP_Formatter::to_toman( $row['price'], $precision, $currency );
			$previous  = null;
			if ( isset( $row['previous_price'] ) && null !== $row['previous_price'] && is_numeric( $row['previous_price'] ) ) {
				$previous = DP_Formatter::to_toman( $row['previous_price'], $precision, $currency );
			}

			$updated_raw = isset( $row['updated_at'] ) ? (string) $row['updated_at'] : ( isset( $row['fetched_at'] ) ? (string) $row['fetched_at'] : '' );
			$updated_ts  = DP_Formatter::parse_time( $updated_raw );

			$items[] = array(
				'key'          => $key,
				'name'         => $name,
				'price'        => (float) $row['price'],
				'precision'    => $precision,
				'currency'     => $currency,
				'toman'        => $toman,
				'previous'     => $previous,
				'change'       => DP_Formatter::change_info( $toman, $previous ),
				'status'       => isset( $row['status'] ) ? (string) $row['status'] : '',
				'unit'         => isset( $row['unit'] ) ? (string) $row['unit'] : '',
				'updated_raw'  => $updated_raw,
				'updated_ts'   => $updated_ts,
				'fetched_at'   => isset( $row['fetched_at'] ) ? (string) $row['fetched_at'] : '',
			);
		}

		return $items;
	}

	/**
	 * Fetch fresh prices from API and update catalog.
	 *
	 * @return int|WP_Error Number of prices.
	 */
	public static function refresh_catalog() {
		$settings = DP_Settings::get();
		if ( '' === trim( (string) $settings['api_key'] ) ) {
			return new WP_Error( 'dp_no_key', 'کلید API وارد نشده است.' );
		}

		$client = new DP_API_Client();
		$rows   = $client->get_prices();
		if ( is_wp_error( $rows ) ) {
			DP_API_Client::test_connection();
			return $rows;
		}

		$items = self::normalize_items( $rows );
		if ( empty( $items ) ) {
			return new WP_Error( 'dp_api_error', 'هیچ قیمتی از ارزداد دریافت نشد.' );
		}

		$catalog = array();
		foreach ( $items as $item ) {
			$catalog[] = array(
				'key'   => $item['key'],
				'name'  => $item['name'],
				'toman' => $item['toman'],
			);
		}

		update_option( self::CATALOG_OPTION, $catalog, false );

		$ttl = max( 5, (int) $settings['cache_ttl'] );
		set_transient(
			self::CACHE_KEY,
			array(
				'items'      => $items,
				'fetched_at' => time(),
				'stale'      => false,
				'error'      => null,
			),
			$ttl
		);
		update_option(
			self::LAST_GOOD,
			array(
				'items'      => $items,
				'fetched_at' => time(),
			),
			false
		);
		update_option(
			'dp_api_status',
			array(
				'ok'      => true,
				'code'    => 'ok',
				'message' => 'اتصال به ارزداد برقرار است. ' . DP_Formatter::to_persian_digits( (string) count( $items ) ) . ' قیمت از API دریافت شد.',
				'time'    => time(),
			),
			false
		);

		return count( $items );
	}

	/**
	 * Stored catalog rows.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_catalog() {
		$catalog = get_option( self::CATALOG_OPTION, array() );
		if ( ! is_array( $catalog ) ) {
			return array();
		}

		return array_values( array_filter( $catalog, static function ( $row ) {
			return is_array( $row ) && ! empty( $row['key'] );
		} ) );
	}

	/**
	 * Select items in requested order.
	 *
	 * @param array<int, string> $ids   Requested keys.
	 * @param int                $limit Max items (0 = all).
	 * @return array{items:array<int, array<string, mixed>>,fetched_at:int,stale:bool,error:WP_Error|null}
	 */
	public static function select( $ids = array(), $limit = 0 ) {
		$data = self::get_all();

		if ( ! empty( $data['error'] ) && empty( $data['items'] ) ) {
			return $data;
		}

		$settings = DP_Settings::get();
		if ( empty( $ids ) ) {
			$ids = DP_Settings::selected_ordered( $settings );
		}

		$by_key = array();
		foreach ( $data['items'] as $item ) {
			$by_key[ $item['key'] ] = $item;
		}

		$selected = array();
		foreach ( $ids as $id ) {
			$id = sanitize_key( (string) $id );
			if ( isset( $by_key[ $id ] ) ) {
				$selected[] = $by_key[ $id ];
			}
		}

		$limit = (int) $limit;
		if ( $limit > 0 ) {
			$selected = array_slice( $selected, 0, $limit );
		}

		$data['items'] = $selected;

		return $data;
	}

	/**
	 * Get one normalized item from current data.
	 *
	 * @param string $key Entity key.
	 * @return array<string, mixed>|null
	 */
	public static function get_item( $key ) {
		$data = self::get_all();
		foreach ( $data['items'] as $item ) {
			if ( $item['key'] === $key ) {
				return $item;
			}
		}

		return null;
	}

	/**
	 * Price history for chart lines.
	 *
	 * @param string $key   Entity key.
	 * @param int    $limit Max points.
	 * @return array<int, array{ts:int,toman:float}>
	 */
	public static function history( $key, $limit = 20 ) {
		$key      = sanitize_key( (string) $key );
		$limit    = max( 2, min( 100, (int) $limit ) );
		$settings = DP_Settings::get();
		$cache    = 'dp_hist_' . md5( $key . '|' . $limit . '|' . $settings['api_base'] );

		$cached = get_transient( $cache );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$item = self::get_item( $key );
		if ( ! $item ) {
			$item = array(
				'precision' => 0,
				'currency'  => 'TOMAN',
			);
		}

		$client = new DP_API_Client();
		$rows   = $client->get_history( $key, $limit );
		if ( is_wp_error( $rows ) || ! is_array( $rows ) ) {
			return array();
		}

		$points = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['price'] ) || ! is_numeric( $row['price'] ) ) {
				continue;
			}

			$ts = DP_Formatter::parse_time( isset( $row['recorded_at'] ) ? $row['recorded_at'] : '' );
			if ( $ts <= 0 ) {
				continue;
			}

			$points[ $ts ] = array(
				'ts'    => $ts,
				'toman' => DP_Formatter::to_toman( $row['price'], $item['precision'], $item['currency'] ),
			);
		}

		ksort( $points );
		$points = array_values( $points );

		set_transient( $cache, $points, 300 );

		return $points;
	}

	/**
	 * Clear cached prices.
	 *
	 * @return void
	 */
	public static function clear_cache() {
		delete_transient( self::CACHE_KEY );
		delete_transient( self::LOCK_KEY );

		$keys = DP_Settings::get();
		$all  = array_unique( array_merge( (array) $keys['selected_prices'], wp_list_pluck( self::get_catalog(), 'key' ) ) );
		foreach ( $all as $key ) {
			foreach ( array( 5, 10, 20, 30, 50, 100 ) as $limit ) {
				delete_transient( 'dp_hist_' . md5( sanitize_key( (string) $key ) . '|' . $limit . '|' . $keys['api_base'] ) );
			}
		}
	}
}

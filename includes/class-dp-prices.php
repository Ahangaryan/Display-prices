<?php
/**
 * Live price fetching, short cache, normalization, catalog and selection.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Prices {

	const CACHE_KEY      = 'dp_prices_cache';
	const LOCK_KEY       = 'dp_prices_lock';
	const CACHE_VERSION  = 'dp_cache_version';
	const LAST_FETCH     = 'dp_last_fetch';

	/**
	 * Cache namespace for the current settings. Changes after every settings update.
	 *
	 * @return string
	 */
	private static function cache_suffix() {
		$settings = DP_Settings::get();
		$version  = (int) get_option( self::CACHE_VERSION, 1 );
		$scope    = substr( md5( $settings['api_base'] . '|' . $settings['api_key'] ), 0, 10 );

		return $version . '_' . $scope;
	}

	/**
	 * Cache key for price list.
	 *
	 * @return string
	 */
	private static function cache_key() {
		return self::CACHE_KEY . '_' . self::cache_suffix();
	}

	/**
	 * Map an API unit value to a Persian label. Returns empty for Toman.
	 *
	 * @param string $unit Raw API unit.
	 * @return string
	 */
	public static function unit_label( $unit ) {
		$unit = strtolower( trim( (string) $unit ) );
		$map  = array(
			'toman' => '',
			'irr'   => '',
			'rial'  => '',
			'gram'  => 'گرم',
			'coin'  => 'عدد',
			'usd'   => 'دلار',
			'eur'   => 'یورو',
			'cny'   => 'یوان',
			'btc'   => 'بیت کوین',
			'usdt'  => 'تتر',
			'silver' => 'نقره',
		);

		if ( '' === $unit ) {
			return '';
		}
		if ( array_key_exists( $unit, $map ) ) {
			return $map[ $unit ];
		}

		return DP_Formatter::normalize_persian( (string) $unit );
	}

	/**
	 * Fetch all prices for the configured key. Uses a short-lived cache only for
	 * successful API responses. Any API error clears the cache and returns no data.
	 *
	 * @param bool $force Bypass cache.
	 * @return array{items:array<int, array<string, mixed>>,fetched_at:int,stale:bool,error:WP_Error|null}
	 */
	public static function get_all( $force = false ) {
		$key = self::cache_key();

		if ( ! $force ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) && ! empty( $cached['items'] ) ) {
				$cached['stale'] = false;
				$cached['error'] = null;
				return $cached;
			}
		}

		$settings = DP_Settings::get();
		$base     = DP_API_Client::normalize_base( $settings['api_base'] );

		if ( '' === trim( (string) $settings['api_key'] ) ) {
			return self::empty_result( new WP_Error( 'dp_no_key', 'کلید API وارد نشده است.' ) );
		}

		if ( '' === $base ) {
			return self::empty_result( new WP_Error( 'dp_no_base', 'آدرس API ارزداد تنظیم نشده است.' ) );
		}

		if ( get_transient( self::LOCK_KEY ) ) {
			return self::empty_result( new WP_Error( 'dp_locked', 'درخواست همزمان در حال انجام است.' ) );
		}

		set_transient( self::LOCK_KEY, 1, 15 );

		$client = new DP_API_Client();
		$result = $client->get_prices();
		delete_transient( self::LOCK_KEY );

		if ( is_wp_error( $result ) ) {
			delete_transient( $key );
			DP_Log::add( 'error', 'دریافت قیمت', DP_API_Client::error_message( $result ) );
			self::record_status( false, $result->get_error_code(), DP_API_Client::error_message( $result ) );

			return self::empty_result( $result );
		}

		$items = self::normalize_items( $result );
		if ( empty( $items ) ) {
			$error = new WP_Error( 'dp_empty_response', 'هیچ قیمتی از ارزداد دریافت نشد.' );
			delete_transient( $key );
			self::record_status( false, $error->get_error_code(), DP_API_Client::error_message( $error ) );

			return self::empty_result( $error );
		}

		$data = array(
			'items'      => $items,
			'fetched_at' => time(),
			'stale'      => false,
			'error'      => null,
		);

		$ttl = max( 5, min( 300, (int) $settings['cache_ttl'] ) );
		set_transient( $key, $data, $ttl );
		update_option( self::LAST_FETCH, time(), false );
		self::record_status( true, 'ok', 'اتصال برقرار است. ' . DP_Formatter::to_persian_digits( (string) count( $items ) ) . ' قیمت از API دریافت شد.' );

		return $data;
	}

	/**
	 * Empty result with an error.
	 *
	 * @param WP_Error $error Error.
	 * @return array{items:array<int, mixed>,fetched_at:int,stale:bool,error:WP_Error}
	 */
	private static function empty_result( $error ) {
		return array(
			'items'      => array(),
			'fetched_at' => 0,
			'stale'      => false,
			'error'      => $error,
		);
	}

	/**
	 * Store the last API status for the admin panel.
	 *
	 * @param bool   $ok      Success flag.
	 * @param string $code    Status code.
	 * @param string $message Persian message.
	 * @return void
	 */
	private static function record_status( $ok, $code, $message ) {
		update_option(
			'dp_api_status',
			array(
				'ok'      => (bool) $ok,
				'code'    => (string) $code,
				'message' => (string) $message,
				'time'    => time(),
			),
			false
		);
	}

	/**
	 * Normalize raw API price rows.
	 *
	 * @param array<int, array<string, mixed>> $rows Raw rows.
	 * @return array<int, array<string, mixed>>
	 */
	public static function normalize_items( $rows ) {
		$items = array();

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || empty( $row['entity_key'] ) || ! isset( $row['price'] ) || ! is_numeric( $row['price'] ) ) {
				continue;
			}

			$key      = sanitize_key( (string) $row['entity_key'] );
			$name     = isset( $row['entity_name'] ) ? DP_Formatter::normalize_persian( (string) $row['entity_name'] ) : '';
			if ( '' === $name ) {
				$name = $key;
			}

			$currency  = isset( $row['currency'] ) ? strtoupper( (string) $row['currency'] ) : 'TOMAN';
			$precision = isset( $row['precision'] ) ? max( 0, (int) $row['precision'] ) : 0;
			$toman     = DP_Formatter::to_toman( $row['price'], $precision, $currency );
			$previous  = null;
			if ( isset( $row['previous_price'] ) && null !== $row['previous_price'] && is_numeric( $row['previous_price'] ) ) {
				$previous = DP_Formatter::to_toman( $row['previous_price'], $precision, $currency );
			}

			$updated_raw = isset( $row['updated_at'] ) ? (string) $row['updated_at'] : ( isset( $row['fetched_at'] ) ? (string) $row['fetched_at'] : '' );
			$updated_ts  = DP_Formatter::parse_time( $updated_raw );
			$unit_raw    = isset( $row['unit'] ) ? (string) $row['unit'] : '';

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
				'unit'         => $unit_raw,
				'unit_label'   => self::unit_label( $unit_raw ),
				'updated_raw'  => $updated_raw,
				'updated_ts'   => $updated_ts,
				'fetched_at'   => isset( $row['fetched_at'] ) ? (string) $row['fetched_at'] : '',
			);
		}

		return $items;
	}

	/**
	 * Fetch fresh prices from the API and update status. No local fallback is used.
	 *
	 * @return int|WP_Error Number of prices.
	 */
	public static function refresh_catalog() {
		self::clear_cache();
		$data = self::get_all( true );

		if ( is_wp_error( $data['error'] ) || empty( $data['items'] ) ) {
			return is_wp_error( $data['error'] ) ? $data['error'] : new WP_Error( 'dp_empty_response', 'هیچ قیمتی از ارزداد دریافت نشد.' );
		}

		return count( $data['items'] );
	}

	/**
	 * Live catalog directly from the API response for the configured key.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_catalog() {
		$data = self::get_all();
		if ( ! empty( $data['error'] ) || empty( $data['items'] ) ) {
			return array();
		}

		$catalog = array();
		foreach ( $data['items'] as $item ) {
			$catalog[] = $item;
		}

		return $catalog;
	}

	/**
	 * Allowed keys from the current API response.
	 *
	 * @return array<int, string>
	 */
	public static function allowed_keys() {
		return array_map(
			static function ( $row ) {
				return $row['key'];
			},
			self::get_catalog()
		);
	}

	/**
	 * Select items in requested order. Only keys returned by the API can appear.
	 *
	 * @param array<int, string> $ids   Requested keys.
	 * @param int                $limit Max items (0 = all).
	 * @return array{items:array<int, array<string, mixed>>,fetched_at:int,stale:bool,error:WP_Error|null}
	 */
	public static function select( $ids = array(), $limit = 0 ) {
		$data = self::get_all();

		if ( ! empty( $data['error'] ) || empty( $data['items'] ) ) {
			return $data;
		}

		$settings = DP_Settings::get();
		$ids      = array_map( 'sanitize_key', array_filter( (array) $ids ) );

		if ( empty( $ids ) ) {
			$ids = DP_Settings::selected_ordered( $settings );
		}

		$by_key = array();
		foreach ( $data['items'] as $item ) {
			$by_key[ $item['key'] ] = $item;
		}

		if ( empty( $ids ) ) {
			$ids = array_keys( $by_key );
		}

		$selected = array();
		foreach ( $ids as $id ) {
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
		$cache    = 'dp_hist_' . md5( $key . '|' . $limit . '|' . self::cache_suffix() );

		$cached = get_transient( $cache );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$item = self::get_item( $key );
		if ( ! $item ) {
			return array();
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

		$ttl = max( 5, min( 300, (int) $settings['cache_ttl'] ) );
		set_transient( $cache, $points, $ttl );

		return $points;
	}

	/**
	 * Clear all cached API data immediately by rotating the cache version.
	 *
	 * @return void
	 */
	public static function clear_cache() {
		$version = (int) get_option( self::CACHE_VERSION, 1 );
		update_option( self::CACHE_VERSION, $version + 1, false );
		delete_transient( self::LOCK_KEY );
		delete_transient( self::CACHE_KEY );
	}
}

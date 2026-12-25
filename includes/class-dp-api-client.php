<?php
/**
 * ArzDad Price Engine API client.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_API_Client {

	/**
	 * Base URL without trailing slash and without /api/v1.
	 *
	 * @var string
	 */
	private $base;

	/**
	 * API key.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * Constructor.
	 *
	 * @param string|null $base Base URL override.
	 * @param string|null $key  API key override.
	 */
	public function __construct( $base = null, $key = null ) {
		$settings   = DP_Settings::get();
		$this->base = self::normalize_base( null === $base ? $settings['api_base'] : $base );
		$this->key  = trim( (string) ( null === $key ? $settings['api_key'] : $key ) );
	}

	/**
	 * Normalize a base URL.
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	public static function normalize_base( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}

		if ( ! preg_match( '#^https?://#i', $url ) ) {
			$url = 'https://' . $url;
		}

		$url = preg_replace( '#/api/v1/?$#i', '', $url );

		return untrailingslashit( $url );
	}

	/**
	 * Full endpoint URL.
	 *
	 * @param string $path Endpoint path after /api/v1.
	 * @return string
	 */
	private function endpoint( $path ) {
		return $this->base . '/api/v1/' . ltrim( $path, '/' );
	}

	/**
	 * Perform a GET request.
	 *
	 * @param string               $path  Endpoint path.
	 * @param array<string, mixed> $query Query args.
	 * @return array<mixed>|WP_Error
	 */
	public function request( $path, $query = array() ) {
		if ( '' === $this->base ) {
			return new WP_Error( 'dp_no_base', 'آدرس API ارزداد تنظیم نشده است.' );
		}

		if ( '' === $this->key ) {
			return new WP_Error( 'dp_no_key', 'کلید API وارد نشده است.' );
		}

		$url = $this->endpoint( $path );
		if ( ! empty( $query ) ) {
			$url = add_query_arg( $query, $url );
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 3,
				'headers'     => array(
					'Accept'     => 'application/json',
					'X-API-Key'  => $this->key,
					'User-Agent' => 'DisplayPrices/' . DP_VERSION,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'dp_unreachable', 'اتصال به سرور ارزداد برقرار نشد.' );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( in_array( $code, array( 401, 403 ), true ) ) {
			return new WP_Error( 'dp_invalid_key', 'کلید API نامعتبر است یا دسترسی لازم را ندارد.' );
		}

		if ( 429 === $code ) {
			return new WP_Error( 'dp_rate_limited', 'سهمیه یا محدودیت درخواست API تکمیل شده است.' );
		}

		if ( is_array( $body ) && isset( $body['status'] ) && 'error' === $body['status'] ) {
			$error_code = isset( $body['error']['code'] ) ? (string) $body['error']['code'] : '';
			if ( in_array( $error_code, array( 'missing_api_key', 'invalid_api_key', 'forbidden', 'expired_api_key', 'key_disabled', 'key_expired', 'insufficient_scope', 'ip_not_allowed', 'domain_not_allowed' ), true ) ) {
				return new WP_Error( 'dp_invalid_key', 'کلید API نامعتبر است یا دسترسی لازم را ندارد.' );
			}
			if ( in_array( $error_code, array( 'rate_limited', 'quota_exceeded' ), true ) ) {
				return new WP_Error( 'dp_rate_limited', 'سهمیه یا محدودیت درخواست API تکمیل شده است.' );
			}
			return new WP_Error( 'dp_api_error', 'پاسخ خطا از سرور ارزداد دریافت شد.' );
		}

		if ( 200 !== $code || ! is_array( $body ) || ! isset( $body['status'] ) || 'ok' !== $body['status'] || ! array_key_exists( 'data', $body ) ) {
			return new WP_Error( 'dp_api_error', 'پاسخ نامعتبر از سرور ارزداد دریافت شد.' );
		}

		if ( empty( $body['data'] ) || ! is_array( $body['data'] ) ) {
			return new WP_Error( 'dp_empty_response', 'پاسخ خالی از سرور ارزداد دریافت شد.' );
		}

		return $body['data'];
	}

	/**
	 * Fetch all current prices allowed for the configured key.
	 *
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public function get_prices() {
		$data = $this->request( 'prices' );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		if ( ! is_array( $data ) || empty( $data ) ) {
			return new WP_Error( 'dp_empty_response', 'هیچ قیمتی از ارزداد دریافت نشد.' );
		}

		return array_values( $data );
	}

	/**
	 * Fetch history for one price.
	 *
	 * @param string $key   Entity key.
	 * @param int    $limit Max records.
	 * @return array<int, array<string, mixed>>|WP_Error
	 */
	public function get_history( $key, $limit = 20 ) {
		$data = $this->request( 'prices/' . rawurlencode( (string) $key ) . '/history', array( 'limit' => max( 1, (int) $limit ) ) );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		return is_array( $data ) ? array_values( $data ) : array();
	}

	/**
	 * Test the connection using the given or stored credentials.
	 *
	 * @param string|null $base Base override.
	 * @param string|null $key  Key override.
	 * @return array{ok:bool,code:string,message:string,count:int,time:int}
	 */
	public static function test_connection( $base = null, $key = null ) {
		$client = new self( $base, $key );

		if ( '' === $client->base ) {
			$result = array(
				'ok'      => false,
				'code'    => 'dp_no_base',
				'message' => self::error_message( new WP_Error( 'dp_no_base', '' ) ),
				'count'   => 0,
			);
		} elseif ( '' === $client->key ) {
			$result = array(
				'ok'      => false,
				'code'    => 'dp_no_key',
				'message' => self::error_message( new WP_Error( 'dp_no_key', '' ) ),
				'count'   => 0,
			);
		} else {
			$prices = $client->get_prices();
			if ( is_wp_error( $prices ) ) {
				$result = array(
					'ok'      => false,
					'code'    => $prices->get_error_code(),
					'message' => self::error_message( $prices ),
					'count'   => 0,
				);
			} else {
				$result = array(
					'ok'      => true,
					'code'    => 'ok',
					'message' => 'اتصال برقرار است. ' . DP_Formatter::to_persian_digits( (string) count( $prices ) ) . ' قیمت از API دریافت شد.',
					'count'   => count( $prices ),
				);
			}
		}

		$result['time'] = time();
		update_option(
			'dp_api_status',
			array(
				'ok'      => ! empty( $result['ok'] ),
				'code'    => $result['code'],
				'message' => $result['message'],
				'time'    => time(),
			),
			false
		);

		if ( ! empty( $result['ok'] ) ) {
			DP_Prices::clear_cache();
		}

		return $result;
	}

	/**
	 * Persian error message for an API error. Safe for admins.
	 *
	 * @param WP_Error $error Error object.
	 * @return string
	 */
	public static function error_message( $error ) {
		$code = is_wp_error( $error ) ? $error->get_error_code() : '';

		switch ( $code ) {
			case 'dp_no_key':
				return 'کلید API وارد نشده است. برای نمایش قیمت‌ها از ارزداد API تهیه کنید و به arzdad.ir مراجعه کنید.';
			case 'dp_invalid_key':
				return 'کلید API نامعتبر یا غیرفعال است و دسترسی خواندن قیمت‌ها را ندارد. برای دریافت کلید معتبر از ارزداد API تهیه کنید و به arzdad.ir مراجعه کنید.';
			case 'dp_no_base':
				return 'آدرس API ارزداد در تنظیمات وارد نشده است.';
			case 'dp_unreachable':
				return 'اتصال به سرور ارزداد برقرار نشد. آدرس API و اتصال اینترنت را بررسی کنید.';
			case 'dp_rate_limited':
				return 'سهمیه یا محدودیت درخواست API تکمیل شده است. لطفا بعدا دوباره تلاش کنید.';
			case 'dp_empty_response':
				return 'پاسخ خالی از سرور ارزداد دریافت شد.';
			case 'dp_api_error':
				return 'پاسخ نامعتبر از سرور ارزداد دریافت شد. لطفا بعدا دوباره تلاش کنید.';
			default:
				return 'دریافت قیمت‌ها از ارزداد ممکن نشد. لطفا بعدا دوباره تلاش کنید.';
		}
	}

	/**
	 * Whether an error means the key is missing or rejected.
	 *
	 * @param WP_Error|string $error Error or code.
	 * @return bool
	 */
	public static function is_key_error( $error ) {
		$code = $error instanceof WP_Error ? $error->get_error_code() : (string) $error;

		return in_array( $code, array( 'dp_no_key', 'dp_invalid_key', 'dp_no_base' ), true );
	}
}

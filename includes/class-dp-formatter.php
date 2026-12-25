<?php
/**
 * Persian formatting helpers: digits, prices, Jalali dates, relative times.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Formatter {

	/**
	 * Normalize Arabic characters to Persian and remove diacritics.
	 *
	 * @param string $text Input text.
	 * @return string
	 */
	public static function normalize_persian( $text ) {
		$text = (string) $text;
		$text = str_replace(
			array( "\u{064A}", "\u{0643}", "\u{06C0}", "\u{0629}", "\u{0649}", "\u{0640}", "\u{2014}", "\u{2013}" ),
			array( "\u{06CC}", "\u{06A9}", "\u{0647}", "\u{0647}", "\u{06CC}", '', '-', '-' ),
			$text
		);
		$text = preg_replace( '/[\x{064B}-\x{0652}\x{0670}\x{0654}]/u', '', $text );

		return trim( (string) $text );
	}

	/**
	 * Convert Latin digits to Persian digits.
	 *
	 * @param string $text Input text.
	 * @return string
	 */
	public static function to_persian_digits( $text ) {
		return strtr( (string) $text, array(
			'0' => '۰',
			'1' => '۱',
			'2' => '۲',
			'3' => '۳',
			'4' => '۴',
			'5' => '۵',
			'6' => '۶',
			'7' => '۷',
			'8' => '۸',
			'9' => '۹',
		) );
	}

	/**
	 * Format a number with Persian digits and separators.
	 *
	 * @param float $number   Number.
	 * @param int   $decimals Decimal places.
	 * @return string
	 */
	public static function format_number( $number, $decimals = 0 ) {
		$decimals = max( 0, min( 4, (int) $decimals ) );
		$str      = number_format( (float) $number, $decimals, '٫', '٬' );

		if ( $decimals > 0 ) {
			$str = rtrim( $str, '0' );
			$str = rtrim( $str, '٫' );
		}

		return self::to_persian_digits( $str );
	}

	/**
	 * Format a Toman amount.
	 *
	 * @param float $toman Toman value.
	 * @return string
	 */
	public static function format_price( $toman ) {
		$toman    = (float) $toman;
		$decimals = abs( $toman - round( $toman ) ) > 0.004 ? 2 : 0;

		return self::format_number( $toman, $decimals );
	}

	/**
	 * Convert API raw price to Toman.
	 *
	 * @param float  $price     Raw price value.
	 * @param int    $precision Decimal precision.
	 * @param string $currency  Currency code.
	 * @return float
	 */
	public static function to_toman( $price, $precision, $currency ) {
		$value = (float) $price / pow( 10, max( 0, (int) $precision ) );
		$code  = strtoupper( (string) $currency );

		if ( 'IRR' === $code || 'RIAL' === $code ) {
			$value = $value / 10;
		}

		return $value;
	}

	/**
	 * Parse an API date string as UTC.
	 *
	 * @param string $value Date string.
	 * @return int Timestamp or 0.
	 */
	public static function parse_time( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return 0;
		}

		try {
			$date = new DateTimeImmutable( $value, new DateTimeZone( 'UTC' ) );
			return $date->getTimestamp();
		} catch ( Exception $e ) {
			$ts = strtotime( $value );
			return $ts ? (int) $ts : 0;
		}
	}

	/**
	 * Convert stored UTC MySQL date to timestamp.
	 *
	 * @param string $value MySQL datetime in UTC.
	 * @return int
	 */
	public static function mysql_utc_to_ts( $value ) {
		$ts = strtotime( (string) $value . ' UTC' );

		return $ts ? (int) $ts : 0;
	}

	/**
	 * Relative time in Persian.
	 *
	 * @param int $timestamp Unix timestamp.
	 * @return string
	 */
	public static function relative_time( $timestamp ) {
		$timestamp = (int) $timestamp;
		if ( $timestamp <= 0 ) {
			return '';
		}

		$diff = time() - $timestamp;
		if ( $diff < 0 ) {
			$diff = 0;
		}

		if ( $diff < 60 ) {
			return 'کمتر از یک دقیقه پیش';
		}

		if ( $diff < 3600 ) {
			return self::to_persian_digits( (string) floor( $diff / 60 ) ) . ' دقیقه پیش';
		}

		if ( $diff < 86400 ) {
			return self::to_persian_digits( (string) floor( $diff / 3600 ) ) . ' ساعت پیش';
		}

		if ( $diff < 2592000 ) {
			return self::to_persian_digits( (string) floor( $diff / 86400 ) ) . ' روز پیش';
		}

		return self::jalali_date( $timestamp, false );
	}

	/**
	 * Convert Gregorian date to Jalali.
	 *
	 * @param int $gy Gregorian year.
	 * @param int $gm Gregorian month.
	 * @param int $gd Gregorian day.
	 * @return array{0:int,1:int,2:int}
	 */
	public static function gregorian_to_jalali( $gy, $gm, $gd ) {
		$g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );
		$gy2   = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;
		$days  = 355666 + ( 365 * $gy ) + intdiv( $gy2 + 3, 4 ) - intdiv( $gy2 + 99, 100 ) + intdiv( $gy2 + 399, 400 ) + $gd + $g_d_m[ $gm - 1 ];

		$jy   = -1595 + ( 33 * intdiv( $days, 12053 ) );
		$days %= 12053;
		$jy  += 4 * intdiv( $days, 1461 );
		$days %= 1461;

		if ( $days > 365 ) {
			$jy  += intdiv( $days - 1, 365 );
			$days = ( $days - 1 ) % 365;
		}

		if ( $days < 186 ) {
			$jm = 1 + intdiv( $days, 31 );
			$jd = 1 + ( $days % 31 );
		} else {
			$jm = 7 + intdiv( $days - 186, 30 );
			$jd = 1 + ( ( $days - 186 ) % 30 );
		}

		return array( $jy, $jm, $jd );
	}

	/**
	 * Jalali date string.
	 *
	 * @param int  $timestamp Timestamp.
	 * @param bool $with_time Include time.
	 * @return string
	 */
	public static function jalali_date( $timestamp, $with_time = true ) {
		$timestamp = (int) $timestamp;
		if ( $timestamp <= 0 ) {
			return '';
		}

		try {
			$date = ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( wp_timezone() );
		} catch ( Exception $e ) {
			return '';
		}

		list( $jy, $jm, $jd ) = self::gregorian_to_jalali( (int) $date->format( 'Y' ), (int) $date->format( 'n' ), (int) $date->format( 'j' ) );

		$months = array( 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );
		$text   = self::to_persian_digits( (string) $jd ) . ' ' . $months[ max( 0, min( 11, $jm - 1 ) ) ] . ' ' . self::to_persian_digits( (string) $jy );

		if ( $with_time ) {
			$text .= '، ساعت ' . self::to_persian_digits( $date->format( 'H:i' ) );
		}

		return $text;
	}

	/**
	 * Short Jalali date for chart axes.
	 *
	 * @param int $timestamp Timestamp.
	 * @return string
	 */
	public static function jalali_short( $timestamp ) {
		$timestamp = (int) $timestamp;
		if ( $timestamp <= 0 ) {
			return '';
		}

		try {
			$date = ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( wp_timezone() );
		} catch ( Exception $e ) {
			return '';
		}

		list( $jy, $jm, $jd ) = self::gregorian_to_jalali( (int) $date->format( 'Y' ), (int) $date->format( 'n' ), (int) $date->format( 'j' ) );
		$months               = array( 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );

		return self::to_persian_digits( (string) $jd ) . ' ' . $months[ max( 0, min( 11, $jm - 1 ) ) ];
	}

	/**
	 * Compute price change info.
	 *
	 * @param float      $current  Current Toman price.
	 * @param float|null $previous Previous Toman price.
	 * @return array{direction:string,percent:float|null,amount:float,text:string}
	 */
	public static function change_info( $current, $previous ) {
		if ( null === $previous || $previous <= 0 ) {
			return array(
				'direction' => 'none',
				'percent'   => null,
				'amount'    => 0.0,
				'text'      => '',
			);
		}

		$amount = (float) $current - (float) $previous;
		$pct    = ( $amount / (float) $previous ) * 100;

		if ( abs( $amount ) < 0.0001 ) {
			return array(
				'direction' => 'flat',
				'percent'   => 0.0,
				'amount'    => 0.0,
				'text'      => 'بدون تغییر',
			);
		}

		$direction = $amount > 0 ? 'up' : 'down';
		$arrow     = $amount > 0 ? '▲' : '▼';
		$sign      = $amount > 0 ? '+' : '-';
		$pct_text  = self::format_number( abs( $pct ), abs( $pct ) < 10 ? 2 : 1 );
		$amt_text  = self::format_price( abs( $amount ) );

		return array(
			'direction' => $direction,
			'percent'   => $pct,
			'amount'    => $amount,
			'text'      => $arrow . ' ' . self::to_persian_digits( $sign ) . $pct_text . '٪ (' . self::to_persian_digits( $sign ) . $amt_text . ' تومان)',
		);
	}
}

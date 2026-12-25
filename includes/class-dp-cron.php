<?php
/**
 * WP-Cron scheduling and due-slot processing.
 *
 * @package DisplayPrices
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DP_Cron {

	const HOOK = 'dp_cron_tick';

	/**
	 * Register cron hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) );
		add_action( self::HOOK, array( __CLASS__, 'tick' ) );
	}

	/**
	 * Add an every-minute cron schedule.
	 *
	 * @param array<string, array<string, mixed>> $schedules Existing schedules.
	 * @return array<string, array<string, mixed>>
	 */
	public static function schedules( $schedules ) {
		if ( ! isset( $schedules['dp_every_minute'] ) ) {
			$schedules['dp_every_minute'] = array(
				'interval' => 60,
				'display'  => 'هر دقیقه (ارزداد)',
			);
		}

		return $schedules;
	}

	/**
	 * Schedule the every-minute event.
	 *
	 * @return void
	 */
	public static function schedule() {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) );
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + 10, 'dp_every_minute', self::HOOK );
		}
	}

	/**
	 * Remove the event.
	 *
	 * @return void
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Cron callback.
	 *
	 * @return void
	 */
	public static function tick() {
		self::process_due();
	}

	/**
	 * Frequency labels.
	 *
	 * @return array<string, string>
	 */
	public static function frequency_labels() {
		return array(
			'every_minute' => 'هر دقیقه',
			'every_5'      => 'هر ۵ دقیقه',
			'every_15'     => 'هر ۱۵ دقیقه',
			'every_30'     => 'هر ۳۰ دقیقه',
			'hourly'       => 'هر ساعت',
			'daily'        => 'روزانه در ساعت مشخص',
			'custom'       => 'بازه‌های دلخواه روزانه',
		);
	}

	/**
	 * Parse HH:MM into [hour, minute].
	 *
	 * @param string $value Time string.
	 * @return array{0:int,1:int}
	 */
	public static function parse_hhmm( $value ) {
		if ( preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', trim( (string) $value ), $m ) ) {
			return array( (int) $m[1], (int) $m[2] );
		}

		return array( 9, 0 );
	}

	/**
	 * Due slots for one schedule at a given time.
	 *
	 * @param array<string, mixed> $schedule Schedule row.
	 * @param int                  $now      UTC timestamp.
	 * @return array<int, array{ts:int,key:string}>
	 */
	public static function due_slots( $schedule, $now ) {
		$frequency   = isset( $schedule['frequency'] ) ? (string) $schedule['frequency'] : 'daily';
		$last_slot_ts = isset( $schedule['last_slot_ts'] ) ? (int) $schedule['last_slot_ts'] : 0;
		$intervals   = array(
			'every_minute' => 60,
			'every_5'      => 300,
			'every_15'     => 900,
			'every_30'     => 1800,
			'hourly'       => 3600,
		);

		if ( isset( $intervals[ $frequency ] ) ) {
			$interval = $intervals[ $frequency ];
			$slot_ts  = intdiv( (int) $now, $interval ) * $interval;
			if ( $slot_ts > $last_slot_ts ) {
				return array(
					array(
						'ts'  => $slot_ts,
						'key' => $frequency . ':' . $slot_ts,
					),
				);
			}

			return array();
		}

		$tz  = wp_timezone();
		$day = ( new DateTimeImmutable( '@' . (int) $now ) )->setTimezone( $tz );
		$due = array();

		if ( 'daily' === $frequency ) {
			$times = array( isset( $schedule['time'] ) ? (string) $schedule['time'] : '09:00' );
		} else {
			$times = isset( $schedule['times'] ) ? $schedule['times'] : array();
			if ( is_string( $times ) ) {
				$times = explode( ',', $times );
			}
			$times = array_filter( array_map( 'trim', (array) $times ) );
		}

		foreach ( $times as $time ) {
			list( $hour, $minute ) = self::parse_hhmm( $time );
			$slot = $day->setTime( $hour, $minute, 0 );
			$ts   = $slot->getTimestamp();
			if ( $ts <= (int) $now && $ts > $last_slot_ts ) {
				$due[ $ts ] = array(
					'ts'  => $ts,
					'key' => 'daily:' . $slot->format( 'Y-m-d H:i' ),
				);
			}
		}

		ksort( $due );

		return array_values( $due );
	}

	/**
	 * Process all due schedules.
	 *
	 * @param int|null $now Simulated current time.
	 * @return array<int, string> Log of processed slot keys.
	 */
	public static function process_due( $now = null ) {
		$now = null === $now ? time() : (int) $now;
		if ( get_transient( 'dp_cron_lock' ) ) {
			return array();
		}

		set_transient( 'dp_cron_lock', 1, 120 );

		$settings   = DP_Settings::get();
		$schedules  = isset( $settings['schedules'] ) && is_array( $settings['schedules'] ) ? $settings['schedules'] : array();
		$processed  = array();
		$changed    = false;

		foreach ( $schedules as $index => $schedule ) {
			if ( empty( $schedule['enabled'] ) ) {
				continue;
			}

			$due = self::due_slots( $schedule, $now );
			if ( empty( $due ) ) {
				continue;
			}

			$prices = DP_Prices::select( isset( $schedule['prices'] ) ? (array) $schedule['prices'] : array(), 0 );

			foreach ( $due as $slot ) {
				$last_ts = isset( $schedule['last_slot_ts'] ) ? (int) $schedule['last_slot_ts'] : 0;
				if ( $slot['ts'] <= $last_ts ) {
					continue;
				}

				self::dispatch( $schedule, $prices, $slot, $now );

				$schedules[ $index ]['last_slot']    = $slot['key'];
				$schedules[ $index ]['last_slot_ts'] = $slot['ts'];
				$schedules[ $index ]['last_run']     = $now;
				$schedule['last_slot_ts']            = $slot['ts'];
				$changed                             = true;
				$processed[]                         = $slot['key'];
			}
		}

		delete_transient( 'dp_cron_lock' );

		if ( $changed ) {
			DP_Settings::update( array( 'schedules' => $schedules ) );
		}

		return $processed;
	}

	/**
	 * Send one due slot to its receivers.
	 *
	 * @param array<string, mixed>             $schedule Schedule row.
	 * @param array<string, mixed>             $prices   Price selection result.
	 * @param array{ts:int,key:string}         $slot     Due slot.
	 * @param int                              $now      Current timestamp.
	 * @return void
	 */
	private static function dispatch( $schedule, $prices, $slot, $now ) {
		$schedule_id = isset( $schedule['id'] ) ? (string) $schedule['id'] : '';
		$label       = isset( $schedule['label'] ) ? (string) $schedule['label'] : 'بازه ارسال';
		$extra       = array( 'schedule_id' => $schedule_id );

		if ( empty( $prices['items'] ) ) {
			if ( ! empty( $prices['error'] ) ) {
				DP_Log::add( 'error', 'ارسال بازه', 'ارسال بازه «' . $label . '» انجام نشد: ' . DP_API_Client::error_message( $prices['error'] ), $extra );
			} else {
				DP_Log::add( 'warning', 'ارسال بازه', 'قیمتی برای ارسال در بازه «' . $label . '» انتخاب نشده است.', $extra );
			}
			return;
		}

		$receiver   = isset( $schedule['receiver'] ) ? (string) $schedule['receiver'] : 'all';
		$recipients = DP_Subscribers::recipients( $receiver );

		if ( empty( $recipients ) ) {
			DP_Log::add( 'info', 'ارسال بازه', 'گیرنده فعالی برای بازه «' . $label . '» پیدا نشد.', $extra );
			return;
		}

		foreach ( $recipients as $subscriber ) {
			DP_Newsletter::send_price_email(
				array(
					'email' => $subscriber->email,
					'token' => $subscriber->token,
					'id'    => (int) $subscriber->id,
				),
				$prices['items'],
				array(
					'schedule_id' => $schedule_id,
					'slot'        => $slot['key'],
					'stale'       => ! empty( $prices['stale'] ),
					'now'         => $now,
				)
			);
		}

		DP_Log::add( 'info', 'ارسال بازه', 'بازه «' . $label . '» برای ' . DP_Formatter::to_persian_digits( (string) count( $recipients ) ) . ' گیرنده پردازش شد.', $extra );
	}

	/**
	 * Human description of the next due time for admin.
	 *
	 * @param array<string, mixed> $schedule Schedule row.
	 * @return string
	 */
	public static function describe_schedule( $schedule ) {
		$frequency = isset( $schedule['frequency'] ) ? (string) $schedule['frequency'] : 'daily';
		$labels    = self::frequency_labels();

		if ( 'every_minute' === $frequency ) {
			return 'هر دقیقه';
		}

		if ( isset( $labels[ $frequency ] ) && ! in_array( $frequency, array( 'daily', 'custom' ), true ) ) {
			return $labels[ $frequency ];
		}

		if ( 'daily' === $frequency ) {
			return 'هر روز ساعت ' . DP_Formatter::to_persian_digits( isset( $schedule['time'] ) ? (string) $schedule['time'] : '09:00' );
		}

		$times = isset( $schedule['times'] ) ? $schedule['times'] : array();
		if ( is_string( $times ) ) {
			$times = array_filter( array_map( 'trim', explode( ',', $times ) ) );
		}
		$times = array_map( array( 'DP_Formatter', 'to_persian_digits' ), (array) $times );

		return 'هر روز ساعت ' . implode(' و ', $times );
	}

	/**
	 * Receiver labels.
	 *
	 * @param string $receiver Receiver key.
	 * @return string
	 */
	public static function receiver_label( $receiver ) {
		if ( 0 === strpos( (string) $receiver, 'group:' ) ) {
			return 'گروه ' . DP_Subscribers::group_name( (int) substr( (string) $receiver, 6 ) );
		}

		return 'همه مشترکان فعال';
	}

	/**
	 * Slots pending now for a schedule (for admin display).
	 *
	 * @param array<string, mixed> $schedule Schedule row.
	 * @return array<int, array{ts:int,key:string}>
	 */
	public static function pending_slots( $schedule ) {
		return self::due_slots( $schedule, time() );
	}
}

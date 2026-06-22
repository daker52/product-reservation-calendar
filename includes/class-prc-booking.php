<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PRC_Booking {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'prc_bookings';
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ),
			ARRAY_A
		);
	}

	public static function get_by_google_event_id( $event_id ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE google_event_id = %s LIMIT 1',
				$event_id
			),
			ARRAY_A
		);
	}

	public static function get_confirmed_with_google_events() {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . '
				WHERE status = %s AND google_event_id IS NOT NULL AND google_event_id != %s
				ORDER BY booking_date ASC, time_start ASC',
				'confirmed',
				''
			),
			ARRAY_A
		);
	}

	public static function get_by_calendar( $calendar_id, $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status' => '',
			'limit'  => 50,
			'offset' => 0,
		);
		$args = wp_parse_args( $args, $defaults );

		$sql    = 'SELECT * FROM ' . self::table() . ' WHERE calendar_id = %d';
		$params = array( $calendar_id );

		if ( ! empty( $args['status'] ) ) {
			$sql     .= ' AND status = %s';
			$params[] = $args['status'];
		}

		$sql     .= ' ORDER BY booking_date DESC, time_start DESC LIMIT %d OFFSET %d';
		$params[] = (int) $args['limit'];
		$params[] = (int) $args['offset'];

		return $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
	}

	public static function get_all( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'limit'  => 100,
			'offset' => 0,
		);
		$args = wp_parse_args( $args, $defaults );

		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT b.*, c.name as calendar_name FROM ' . self::table() . ' b
				LEFT JOIN ' . PRC_Calendar::table() . ' c ON b.calendar_id = c.id
				ORDER BY b.booking_date DESC, b.time_start DESC
				LIMIT %d OFFSET %d',
				(int) $args['limit'],
				(int) $args['offset']
			),
			ARRAY_A
		);
	}

	public static function get_booked_slots( $calendar_id, $date ) {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT time_start, time_end FROM ' . self::table() . '
				WHERE calendar_id = %d AND booking_date = %s AND status != %s',
				$calendar_id,
				$date,
				'cancelled'
			),
			ARRAY_A
		);

		$slots = array();
		foreach ( $rows as $row ) {
			$slots[] = array(
				'start' => self::normalize_time( $row['time_start'] ),
				'end'   => self::normalize_time( $row['time_end'] ),
			);
		}

		return $slots;
	}

	/**
	 * Dny v měsíci, které mají alespoň jednu aktivní rezervaci.
	 */
	public static function get_booked_dates_for_month( $calendar_id, $year, $month ) {
		global $wpdb;

		$calendar_id = (int) $calendar_id;
		$year        = (int) $year;
		$month       = (int) $month;

		if ( $calendar_id < 1 || $year < 2000 || $month < 1 || $month > 12 ) {
			return array();
		}

		$start = sprintf( '%04d-%02d-01', $year, $month );
		$end   = sprintf( '%04d-%02d-%02d', $year, $month, (int) wp_date( 't', mktime( 0, 0, 0, $month, 1, $year ) ) );

		$rows = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT DISTINCT booking_date FROM ' . self::table() . '
				WHERE calendar_id = %d AND booking_date BETWEEN %s AND %s AND status != %s
				ORDER BY booking_date ASC',
				$calendar_id,
				$start,
				$end,
				'cancelled'
			)
		);

		return array_values( array_filter( array_map( 'strval', $rows ) ) );
	}

	private static function normalize_time( $time ) {
		$time  = trim( (string) $time );
		$parts = explode( ':', $time );
		$hour  = isset( $parts[0] ) ? (int) $parts[0] : 0;
		$min   = isset( $parts[1] ) ? (int) $parts[1] : 0;

		return sprintf( '%02d:%02d', $hour, $min );
	}

	public static function is_slot_available( $calendar_id, $date, $time_start, $time_end ) {
		$booked = self::get_booked_slots( $calendar_id, $date );

		foreach ( $booked as $slot ) {
			if ( $time_start < $slot['end'] && $time_end > $slot['start'] ) {
				return false;
			}
		}

		$calendar = PRC_Calendar::get( $calendar_id );
		if ( $calendar && PRC_Google_Calendar::is_enabled() ) {
			$google_busy = PRC_Google_Calendar::get_busy_slots( $calendar, $date );
			foreach ( $google_busy as $slot ) {
				if ( $time_start < $slot['end'] && $time_end > $slot['start'] ) {
					return false;
				}
			}
		}

		return true;
	}

	public static function create( $data ) {
		global $wpdb;

		if ( ! PRC_Database::tables_exist() ) {
			PRC_Database::create_tables();
		}

		$inserted = $wpdb->insert(
			self::table(),
			array(
				'calendar_id'    => (int) $data['calendar_id'],
				'customer_name'  => sanitize_text_field( $data['customer_name'] ),
				'customer_email' => sanitize_email( $data['customer_email'] ),
				'customer_phone' => sanitize_text_field( $data['customer_phone'] ?? '' ),
				'booking_date'   => $data['booking_date'],
				'time_start'     => $data['time_start'],
				'time_end'       => $data['time_end'],
				'notes'          => sanitize_textarea_field( $data['notes'] ?? '' ),
				'status'         => 'confirmed',
				'created_at'     => current_time( 'mysql' ),
			)
		);

		if ( ! $inserted ) {
			return null;
		}

		$booking_id = (int) $wpdb->insert_id;
		$booking    = self::get( $booking_id );

		self::send_notifications( $booking );
		PRC_Google_Calendar::sync_booking( $booking );

		return $booking;
	}

	public static function update_status( $id, $status, $args = array() ) {
		global $wpdb;

		$defaults = array(
			'sync_google' => true,
			'source'      => 'manual',
		);
		$args    = wp_parse_args( $args, $defaults );
		$booking = self::get( $id );

		if ( ! $booking ) {
			return false;
		}

		$updated = false !== $wpdb->update(
			self::table(),
			array( 'status' => $status ),
			array( 'id' => $id )
		);

		if ( ! $updated ) {
			return false;
		}

		if ( 'cancelled' === $status && $args['sync_google'] && 'google' !== $args['source'] ) {
			PRC_Google_Calendar::delete_event( $booking );
		}

		return true;
	}

	public static function cancel( $id, $source = 'manual' ) {
		return self::update_status(
			$id,
			'cancelled',
			array(
				'sync_google' => 'google' !== $source,
				'source'      => $source,
			)
		);
	}

	public static function delete( $id ) {
		$booking = self::get( $id );
		if ( $booking && ! empty( $booking['google_event_id'] ) ) {
			PRC_Google_Calendar::delete_event( $booking );
		}

		global $wpdb;
		return false !== $wpdb->delete( self::table(), array( 'id' => $id ) );
	}

	public static function delete_by_calendar( $calendar_id ) {
		global $wpdb;
		return false !== $wpdb->delete( self::table(), array( 'calendar_id' => $calendar_id ) );
	}

	private static function send_notifications( $booking ) {
		if ( ! $booking ) {
			return;
		}

		$settings = PRC_Database::get_settings();
		$calendar = PRC_Calendar::get( $booking['calendar_id'] );

		$date_formatted = date_i18n( get_option( 'date_format' ), strtotime( $booking['booking_date'] ) );

		$subject_customer = sprintf(
			/* translators: %s: product/calendar name */
			__( 'Potvrzení rezervace – %s', 'product-reservation-calendar' ),
			$calendar['name'] ?? ''
		);

		$message_customer = sprintf(
			"%s\n\n%s: %s\n%s: %s – %s\n\n%s",
			__( 'Děkujeme za vaši rezervaci.', 'product-reservation-calendar' ),
			__( 'Produkt', 'product-reservation-calendar' ),
			$calendar['name'] ?? '',
			__( 'Termín', 'product-reservation-calendar' ),
			$date_formatted,
			substr( $booking['time_start'], 0, 5 ) . ' – ' . substr( $booking['time_end'], 0, 5 ),
			$booking['notes'] ? __( 'Poznámka', 'product-reservation-calendar' ) . ': ' . $booking['notes'] : ''
		);

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

		if ( ! empty( $settings['send_customer_email'] ) && is_email( $booking['customer_email'] ) ) {
			wp_mail( $booking['customer_email'], $subject_customer, $message_customer, $headers );
		}

		if ( ! empty( $settings['send_admin_email'] ) && is_email( $settings['admin_email'] ) ) {
			$subject_admin = sprintf(
				/* translators: %s: customer name */
				__( 'Nová rezervace od %s', 'product-reservation-calendar' ),
				$booking['customer_name']
			);

			$message_admin = sprintf(
				"%s\n\n%s: %s\n%s: %s\n%s: %s\n%s: %s – %s\n%s: %s",
				__( 'Byla vytvořena nová rezervace.', 'product-reservation-calendar' ),
				__( 'Kalendář', 'product-reservation-calendar' ),
				$calendar['name'] ?? '',
				__( 'Jméno', 'product-reservation-calendar' ),
				$booking['customer_name'],
				__( 'E-mail', 'product-reservation-calendar' ),
				$booking['customer_email'],
				__( 'Termín', 'product-reservation-calendar' ),
				$date_formatted,
				substr( $booking['time_start'], 0, 5 ) . ' – ' . substr( $booking['time_end'], 0, 5 ),
				__( 'Telefon', 'product-reservation-calendar' ),
				$booking['customer_phone'] ?: '—'
			);

			wp_mail( $settings['admin_email'], $subject_admin, $message_admin, $headers );
		}
	}
}

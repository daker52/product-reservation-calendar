<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PRC_Ajax {

	public static function init() {
		add_action( 'wp_ajax_prc_get_slots', array( __CLASS__, 'get_slots' ) );
		add_action( 'wp_ajax_nopriv_prc_get_slots', array( __CLASS__, 'get_slots' ) );

		add_action( 'wp_ajax_prc_get_month_availability', array( __CLASS__, 'get_month_availability' ) );
		add_action( 'wp_ajax_nopriv_prc_get_month_availability', array( __CLASS__, 'get_month_availability' ) );

		add_action( 'wp_ajax_prc_create_booking', array( __CLASS__, 'create_booking' ) );
		add_action( 'wp_ajax_nopriv_prc_create_booking', array( __CLASS__, 'create_booking' ) );
	}

	public static function get_slots() {
		check_ajax_referer( 'prc_booking_nonce', 'nonce' );

		$calendar_id = isset( $_POST['calendar_id'] ) ? (int) $_POST['calendar_id'] : 0;
		$date        = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';

		if ( ! $calendar_id || ! self::is_valid_date( $date ) ) {
			wp_send_json_error( array( 'message' => __( 'Neplatný požadavek.', 'product-reservation-calendar' ) ) );
		}

		$calendar = PRC_Calendar::get( $calendar_id );
		if ( ! $calendar ) {
			wp_send_json_error( array( 'message' => __( 'Kalendář nenalezen.', 'product-reservation-calendar' ) ) );
		}

		$max_date = wp_date( 'Y-m-d', strtotime( '+' . $calendar['advance_days'] . ' days' ) );
		if ( $date > $max_date || $date < current_time( 'Y-m-d' ) ) {
			wp_send_json_success( array( 'slots' => array() ) );
		}

		$slots = PRC_Calendar::get_available_slots( $calendar_id, $date );

		wp_send_json_success( array( 'slots' => $slots ) );
	}

	public static function get_month_availability() {
		check_ajax_referer( 'prc_booking_nonce', 'nonce' );

		$calendar_id = isset( $_POST['calendar_id'] ) ? (int) $_POST['calendar_id'] : 0;
		$year        = isset( $_POST['year'] ) ? (int) $_POST['year'] : 0;
		$month       = isset( $_POST['month'] ) ? (int) $_POST['month'] : 0;

		if ( ! $calendar_id || $year < 2000 || $month < 1 || $month > 12 ) {
			wp_send_json_error( array( 'message' => __( 'Neplatný požadavek.', 'product-reservation-calendar' ) ) );
		}

		$calendar = PRC_Calendar::get( $calendar_id );
		if ( ! $calendar ) {
			wp_send_json_error( array( 'message' => __( 'Kalendář nenalezen.', 'product-reservation-calendar' ) ) );
		}

		$full_dates   = PRC_Calendar::get_full_dates_for_month( $calendar_id, $year, $month );
		$booked_dates = PRC_Booking::get_booked_dates_for_month( $calendar_id, $year, $month );

		wp_send_json_success(
			array(
				'full_dates'   => $full_dates,
				'booked_dates' => $booked_dates,
			)
		);
	}

	public static function create_booking() {
		check_ajax_referer( 'prc_booking_nonce', 'nonce' );

		$calendar_id = isset( $_POST['calendar_id'] ) ? (int) $_POST['calendar_id'] : 0;
		$date        = isset( $_POST['booking_date'] ) ? sanitize_text_field( wp_unslash( $_POST['booking_date'] ) ) : '';
		$time_start  = isset( $_POST['time_start'] ) ? sanitize_text_field( wp_unslash( $_POST['time_start'] ) ) : '';
		$time_end    = isset( $_POST['time_end'] ) ? sanitize_text_field( wp_unslash( $_POST['time_end'] ) ) : '';

		if ( ! $calendar_id || ! self::is_valid_date( $date ) || ! self::is_valid_time( $time_start ) || ! self::is_valid_time( $time_end ) ) {
			wp_send_json_error( array( 'message' => __( 'Neplatný požadavek.', 'product-reservation-calendar' ) ) );
		}

		$calendar = PRC_Calendar::get( $calendar_id );
		if ( ! $calendar ) {
			wp_send_json_error( array( 'message' => __( 'Kalendář nenalezen.', 'product-reservation-calendar' ) ) );
		}

		$name  = isset( $_POST['customer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_name'] ) ) : '';
		$email = isset( $_POST['customer_email'] ) ? sanitize_email( wp_unslash( $_POST['customer_email'] ) ) : '';

		if ( empty( $name ) || ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Vyplňte prosím jméno a platný e-mail.', 'product-reservation-calendar' ) ) );
		}

		if ( ! PRC_Booking::is_slot_available( $calendar_id, $date, $time_start, $time_end ) ) {
			wp_send_json_error( array( 'message' => __( 'Tento termín již není k dispozici. Vyberte prosím jiný.', 'product-reservation-calendar' ) ) );
		}

		$booking = PRC_Booking::create(
			array(
				'calendar_id'    => $calendar_id,
				'customer_name'  => $name,
				'customer_email' => $email,
				'customer_phone' => isset( $_POST['customer_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_phone'] ) ) : '',
				'booking_date'   => $date,
				'time_start'     => $time_start . ':00',
				'time_end'       => $time_end . ':00',
				'notes'          => isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '',
			)
		);

		if ( ! $booking ) {
			wp_send_json_error( array( 'message' => __( 'Rezervaci se nepodařilo vytvořit.', 'product-reservation-calendar' ) ) );
		}

		wp_send_json_success(
			array(
				'message'    => PRC_Database::get_settings()['booking_success'],
				'booking_id' => $booking['id'],
			)
		);
	}

	private static function is_valid_date( $date ) {
		$d = DateTime::createFromFormat( 'Y-m-d', $date );
		return $d && $d->format( 'Y-m-d' ) === $date;
	}

	private static function is_valid_time( $time ) {
		return (bool) preg_match( '/^\d{2}:\d{2}$/', $time );
	}
}

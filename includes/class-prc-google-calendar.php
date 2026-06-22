<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PRC_Google_Calendar {

	public static function is_enabled() {
		$settings = PRC_Database::get_settings();
		return ! empty( $settings['google_enabled'] )
			&& ! empty( $settings['google_client_id'] )
			&& ! empty( $settings['google_client_secret'] )
			&& ! empty( $settings['google_refresh_token'] );
	}

	public static function get_auth_url() {
		$settings = PRC_Database::get_settings();

		if ( empty( $settings['google_client_id'] ) ) {
			return '';
		}

		$params = array(
			'client_id'     => $settings['google_client_id'],
			'redirect_uri'  => self::get_redirect_uri(),
			'response_type' => 'code',
			'scope'         => 'https://www.googleapis.com/auth/calendar',
			'access_type'   => 'offline',
			'prompt'        => 'consent',
		);

		return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query( $params );
	}

	public static function get_redirect_uri() {
		return admin_url( 'admin.php?page=prc-settings&prc_google_callback=1' );
	}

	public static function handle_oauth_callback() {
		if ( ! isset( $_GET['prc_google_callback'], $_GET['code'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = PRC_Database::get_settings();
		$code     = sanitize_text_field( wp_unslash( $_GET['code'] ) );

		$response = wp_remote_post(
			'https://oauth2.googleapis.com/token',
			array(
				'body' => array(
					'code'          => $code,
					'client_id'     => $settings['google_client_id'],
					'client_secret' => $settings['google_client_secret'],
					'redirect_uri'  => self::get_redirect_uri(),
					'grant_type'    => 'authorization_code',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! empty( $body['refresh_token'] ) ) {
			$settings['google_refresh_token'] = sanitize_text_field( $body['refresh_token'] );
			PRC_Database::update_settings( $settings );
			PRC_Google_Calendar::schedule_sync();
		}

		wp_safe_redirect( admin_url( 'admin.php?page=prc-settings&google_connected=1' ) );
		exit;
	}

	public static function get_calendar_id_for_booking( $booking ) {
		$settings = PRC_Database::get_settings();
		$calendar = PRC_Calendar::get( $booking['calendar_id'] );

		if ( ! empty( $calendar['google_calendar_id'] ) ) {
			return $calendar['google_calendar_id'];
		}

		return $settings['google_calendar_id'] ?: 'primary';
	}

	private static function get_access_token() {
		$settings = PRC_Database::get_settings();

		if ( empty( $settings['google_refresh_token'] ) ) {
			return null;
		}

		$response = wp_remote_post(
			'https://oauth2.googleapis.com/token',
			array(
				'body' => array(
					'client_id'     => $settings['google_client_id'],
					'client_secret' => $settings['google_client_secret'],
					'refresh_token' => $settings['google_refresh_token'],
					'grant_type'    => 'refresh_token',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return null;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		return $body['access_token'] ?? null;
	}

	public static function get_busy_slots( $calendar, $date ) {
		$token = self::get_access_token();
		if ( ! $token ) {
			return array();
		}

		$settings    = PRC_Database::get_settings();
		$calendar_id = ! empty( $calendar['google_calendar_id'] ) ? $calendar['google_calendar_id'] : $settings['google_calendar_id'];

		$time_min = $date . 'T00:00:00' . self::get_timezone_offset();
		$time_max = $date . 'T23:59:59' . self::get_timezone_offset();

		$response = wp_remote_post(
			'https://www.googleapis.com/calendar/v3/freeBusy',
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'timeMin'  => $time_min,
						'timeMax'  => $time_max,
						'items'    => array( array( 'id' => $calendar_id ) ),
						'timeZone' => wp_timezone_string(),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array();
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		$busy = $body['calendars'][ $calendar_id ]['busy'] ?? array();

		$slots = array();
		foreach ( $busy as $period ) {
			$start = new DateTime( $period['start'] );
			$end   = new DateTime( $period['end'] );
			$slots[] = array(
				'start' => $start->format( 'H:i' ),
				'end'   => $end->format( 'H:i' ),
			);
		}

		return $slots;
	}

	public static function get_event_state( $calendar_id, $event_id ) {
		$token = self::get_access_token();
		if ( ! $token || empty( $event_id ) ) {
			return 'unknown';
		}

		$response = wp_remote_get(
			'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode( $calendar_id ) . '/events/' . rawurlencode( $event_id ),
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
				),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return 'unknown';
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( 404 === $code ) {
			return 'not_found';
		}

		if ( $code < 200 || $code >= 300 ) {
			return 'unknown';
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! empty( $body['status'] ) && 'cancelled' === $body['status'] ) {
			return 'cancelled';
		}

		return 'exists';
	}

	public static function delete_event( $booking ) {
		if ( ! self::is_enabled() || empty( $booking['google_event_id'] ) ) {
			return false;
		}

		$token = self::get_access_token();
		if ( ! $token ) {
			return false;
		}

		$calendar_id = self::get_calendar_id_for_booking( $booking );

		$response = wp_remote_request(
			'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode( $calendar_id ) . '/events/' . rawurlencode( $booking['google_event_id'] ),
			array(
				'method'  => 'DELETE',
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
				),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$code = wp_remote_retrieve_response_code( $response );

		return in_array( $code, array( 200, 204, 404 ), true );
	}

	public static function sync_cancellations_from_google() {
		if ( ! self::is_enabled() ) {
			return 0;
		}

		$settings = PRC_Database::get_settings();
		if ( empty( $settings['google_sync_cancellations'] ) ) {
			return 0;
		}

		$bookings  = PRC_Booking::get_confirmed_with_google_events();
		$cancelled = 0;

		foreach ( $bookings as $booking ) {
			$calendar_id = self::get_calendar_id_for_booking( $booking );
			$state       = self::get_event_state( $calendar_id, $booking['google_event_id'] );

			if ( in_array( $state, array( 'not_found', 'cancelled' ), true ) ) {
				if ( PRC_Booking::cancel( (int) $booking['id'], 'google' ) ) {
					$cancelled++;
				}
			}
		}

		update_option( 'prc_google_last_sync', current_time( 'mysql' ) );

		return $cancelled;
	}

	public static function schedule_sync() {
		$settings = PRC_Database::get_settings();
		$allowed  = array( 5, 10, 15, 30 );
		$minutes  = (int) ( $settings['google_sync_interval'] ?? 5 );

		if ( ! in_array( $minutes, $allowed, true ) ) {
			$minutes = 5;
		}

		self::unschedule_sync();

		if ( ! self::is_enabled() || empty( $settings['google_sync_cancellations'] ) ) {
			return;
		}

		wp_schedule_event( time() + MINUTE_IN_SECONDS, 'prc_every_' . $minutes . '_minutes', 'prc_sync_google_cancellations' );
	}

	public static function unschedule_sync() {
		wp_clear_scheduled_hook( 'prc_sync_google_cancellations' );
	}

	public static function register_cron_intervals( $schedules ) {
		$options = array( 5, 10, 15, 30 );

		foreach ( $options as $minutes ) {
			$key = 'prc_every_' . $minutes . '_minutes';
			$schedules[ $key ] = array(
				'interval' => $minutes * MINUTE_IN_SECONDS,
				'display'  => sprintf(
					/* translators: %d: number of minutes */
					__( 'Každých %d minut (PRC)', 'product-reservation-calendar' ),
					$minutes
				),
			);
		}

		return $schedules;
	}

	public static function sync_booking( $booking ) {
		if ( ! self::is_enabled() || ! $booking ) {
			return false;
		}

		$token = self::get_access_token();
		if ( ! $token ) {
			return false;
		}

		$calendar     = PRC_Calendar::get( $booking['calendar_id'] );
		$calendar_id  = self::get_calendar_id_for_booking( $booking );
		$tz           = wp_timezone_string();
		$date_formatted = date_i18n( get_option( 'date_format' ), strtotime( $booking['booking_date'] ) );

		$event = array(
			'summary'     => sprintf(
				/* translators: 1: customer name, 2: product name */
				__( 'Rezervace: %1$s – %2$s', 'product-reservation-calendar' ),
				$booking['customer_name'],
				$calendar['name'] ?? ''
			),
			'description' => sprintf(
				"%s: %s\n%s: %s\n%s: %s\n%s: %s",
				__( 'E-mail', 'product-reservation-calendar' ),
				$booking['customer_email'],
				__( 'Telefon', 'product-reservation-calendar' ),
				$booking['customer_phone'] ?: '—',
				__( 'Poznámka', 'product-reservation-calendar' ),
				$booking['notes'] ?: '—',
				__( 'Produkt', 'product-reservation-calendar' ),
				$calendar['name'] ?? ''
			),
			'start'       => array(
				'dateTime' => $booking['booking_date'] . 'T' . substr( $booking['time_start'], 0, 8 ) . self::get_timezone_offset(),
				'timeZone' => $tz,
			),
			'end'         => array(
				'dateTime' => $booking['booking_date'] . 'T' . substr( $booking['time_end'], 0, 8 ) . self::get_timezone_offset(),
				'timeZone' => $tz,
			),
		);

		$response = wp_remote_post(
			'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode( $calendar_id ) . '/events',
			array(
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $event ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! empty( $body['id'] ) ) {
			global $wpdb;
			$wpdb->update(
				PRC_Booking::table(),
				array( 'google_event_id' => sanitize_text_field( $body['id'] ) ),
				array( 'id' => $booking['id'] )
			);
			return true;
		}

		return false;
	}

	private static function get_timezone_offset() {
		$tz   = wp_timezone();
		$now  = new DateTime( 'now', $tz );
		return $now->format( 'P' );
	}
}

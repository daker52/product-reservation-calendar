<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PRC_Database {

	public static function activate() {
		self::install( true );
	}

	/**
	 * Vytvoří / aktualizuje tabulky a nastavení pluginu.
	 *
	 * @param bool $is_activation Běží z register_activation_hook.
	 * @return bool
	 */
	public static function install( $is_activation = false ) {
		self::create_tables();

		if ( ! self::tables_exist() ) {
			update_option( 'prc_db_install_failed', 1 );
			return false;
		}

		delete_option( 'prc_db_install_failed' );

		if ( false === get_option( 'prc_settings' ) ) {
			add_option( 'prc_settings', self::default_settings() );
		}

		self::migrate_settings();
		update_option( 'prc_db_version', PRC_VERSION );
		PRC_Google_Calendar::schedule_sync();

		if ( $is_activation ) {
			PRC_Welcome::flag_on_activation();
		}

		return true;
	}

	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$calendars_table = $wpdb->prefix . 'prc_calendars';
		$bookings_table  = $wpdb->prefix . 'prc_bookings';

		// dbDelta vyžaduje přesný formát – bez CURRENT_TIMESTAMP a bez typu TIME.
		$sql_calendars = "CREATE TABLE {$calendars_table} (
			id bigint(20) unsigned NOT NULL auto_increment,
			name varchar(255) NOT NULL DEFAULT '',
			post_id bigint(20) unsigned DEFAULT NULL,
			post_url varchar(500) DEFAULT NULL,
			google_calendar_id varchar(255) DEFAULT NULL,
			slot_duration int(11) NOT NULL DEFAULT 60,
			advance_days int(11) NOT NULL DEFAULT 30,
			reservation_from varchar(5) NOT NULL DEFAULT '09:00',
			reservation_to varchar(5) NOT NULL DEFAULT '17:00',
			working_hours longtext,
			settings longtext,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY post_id (post_id)
		) {$charset_collate};";

		$sql_bookings = "CREATE TABLE {$bookings_table} (
			id bigint(20) unsigned NOT NULL auto_increment,
			calendar_id bigint(20) unsigned NOT NULL,
			customer_name varchar(255) NOT NULL DEFAULT '',
			customer_email varchar(255) NOT NULL DEFAULT '',
			customer_phone varchar(50) DEFAULT NULL,
			booking_date date NOT NULL,
			time_start varchar(8) NOT NULL DEFAULT '00:00:00',
			time_end varchar(8) NOT NULL DEFAULT '00:00:00',
			notes text,
			status varchar(20) NOT NULL DEFAULT 'confirmed',
			google_event_id varchar(255) DEFAULT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY calendar_id (calendar_id),
			KEY booking_date (booking_date),
			KEY status (status),
			KEY google_event_id (google_event_id)
		) {$charset_collate};";

		dbDelta( $sql_calendars );
		dbDelta( $sql_bookings );
	}

	public static function tables_exist() {
		global $wpdb;

		$calendars = $wpdb->get_var(
			$wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'prc_calendars' )
		);
		$bookings = $wpdb->get_var(
			$wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'prc_bookings' )
		);

		return ! empty( $calendars ) && ! empty( $bookings );
	}

	public static function maybe_upgrade() {
		if ( version_compare( get_option( 'prc_db_version', '0' ), PRC_VERSION, '<' ) ) {
			self::install( false );
			return;
		}

		if ( ! self::tables_exist() ) {
			self::create_tables();
			if ( self::tables_exist() ) {
				delete_option( 'prc_db_install_failed' );
			}
		}
	}

	public static function deactivate() {
		PRC_Google_Calendar::unschedule_sync();
	}

	public static function default_reservation_times() {
		return array(
			'from' => '09:00',
			'to'   => '17:00',
		);
	}

	public static function default_settings() {
		$times = self::default_reservation_times();

		return array(
			'admin_email'               => get_option( 'admin_email' ),
			'send_customer_email'       => true,
			'send_admin_email'          => true,
			'default_slot_duration'     => 60,
			'default_advance_days'      => 30,
			'default_reservation_from'    => $times['from'],
			'default_reservation_to'      => $times['to'],
			'default_allow_whole_day'     => false,
			'default_whole_day_only'      => false,
			'default_use_global_settings' => true,
			'google_enabled'            => false,
			'google_client_id'          => '',
			'google_client_secret'      => '',
			'google_refresh_token'      => '',
			'google_calendar_id'        => 'primary',
			'google_sync_cancellations' => true,
			'google_sync_interval'      => 5,
			'form_fields'               => array( 'name', 'email', 'phone', 'notes' ),
			'button_text'               => __( 'Rezervovat termín', 'product-reservation-calendar' ),
			'booking_success'           => __( 'Rezervace byla úspěšně odeslána. Brzy vás budeme kontaktovat.', 'product-reservation-calendar' ),
		);
	}

	public static function migrate_settings() {
		$settings = get_option( 'prc_settings', array() );
		$changed  = false;

		if ( empty( $settings['default_reservation_from'] ) || empty( $settings['default_reservation_to'] ) ) {
			$legacy = $settings['default_working_hours'] ?? array();
			$times  = self::times_from_legacy_hours( $legacy );
			$settings['default_reservation_from'] = $times['from'];
			$settings['default_reservation_to']   = $times['to'];
			$changed = true;
		}

		if ( $changed ) {
			update_option( 'prc_settings', wp_parse_args( $settings, self::default_settings() ) );
		}
	}

	public static function times_from_legacy_hours( $legacy ) {
		$defaults = self::default_reservation_times();

		if ( ! is_array( $legacy ) || empty( $legacy ) ) {
			return $defaults;
		}

		foreach ( $legacy as $day ) {
			if ( ! empty( $day['enabled'] ) && ! empty( $day['start'] ) && ! empty( $day['end'] ) ) {
				return array(
					'from' => sanitize_text_field( $day['start'] ),
					'to'   => sanitize_text_field( $day['end'] ),
				);
			}
		}

		return $defaults;
	}

	public static function sanitize_time( $time, $fallback = '09:00' ) {
		$time = sanitize_text_field( $time );
		return preg_match( '/^\d{2}:\d{2}$/', $time ) ? $time : $fallback;
	}

	public static function get_settings() {
		$settings = get_option( 'prc_settings', array() );
		return wp_parse_args( $settings, self::default_settings() );
	}

	public static function update_settings( $settings ) {
		$current = self::get_settings();
		$merged  = wp_parse_args( $settings, $current );
		return update_option( 'prc_settings', $merged );
	}
}

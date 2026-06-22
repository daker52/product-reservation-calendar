<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PRC_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_action( 'admin_notices', array( __CLASS__, 'database_notices' ) );
		add_filter( 'plugin_action_links_' . PRC_PLUGIN_BASENAME, array( __CLASS__, 'plugin_links' ) );
	}

	public static function database_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( PRC_Database::tables_exist() ) {
			return;
		}

		$repair_url = wp_nonce_url(
			admin_url( 'admin.php?page=prc-calendars&prc_repair_db=1' ),
			'prc_repair_db'
		);

		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'Rezervační kalendář: databázové tabulky pluginu nebyly vytvořeny. Plugin nemůže fungovat.', 'product-reservation-calendar' );
		echo ' <a href="' . esc_url( $repair_url ) . '">' . esc_html__( 'Vytvořit tabulky nyní', 'product-reservation-calendar' ) . '</a>';
		echo '</p></div>';
	}

	public static function plugin_links( $links ) {
		$links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=prc-settings' ) ) . '">' . esc_html__( 'Nastavení', 'product-reservation-calendar' ) . '</a>';
		$links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=prc-calendars' ) ) . '">' . esc_html__( 'Kalendáře', 'product-reservation-calendar' ) . '</a>';
		return $links;
	}

	public static function add_menu() {
		add_menu_page(
			__( 'Rezervace', 'product-reservation-calendar' ),
			__( 'Rezervace', 'product-reservation-calendar' ),
			'manage_options',
			'prc-calendars',
			array( __CLASS__, 'render_calendars_page' ),
			'dashicons-calendar-alt',
			56
		);

		add_submenu_page(
			'prc-calendars',
			__( 'Kalendáře', 'product-reservation-calendar' ),
			__( 'Kalendáře', 'product-reservation-calendar' ),
			'manage_options',
			'prc-calendars',
			array( __CLASS__, 'render_calendars_page' )
		);

		add_submenu_page(
			'prc-calendars',
			__( 'Rezervace', 'product-reservation-calendar' ),
			__( 'Přehled rezervací', 'product-reservation-calendar' ),
			'manage_options',
			'prc-bookings',
			array( __CLASS__, 'render_bookings_page' )
		);

		add_submenu_page(
			'prc-calendars',
			__( 'Nastavení', 'product-reservation-calendar' ),
			__( 'Nastavení', 'product-reservation-calendar' ),
			'manage_options',
			'prc-settings',
			array( __CLASS__, 'render_settings_page' )
		);

		add_submenu_page(
			'prc-calendars',
			__( 'Návod', 'product-reservation-calendar' ),
			__( 'Návod', 'product-reservation-calendar' ),
			'manage_options',
			'prc-help',
			array( __CLASS__, 'render_help_page' )
		);

		add_submenu_page(
			'prc-calendars',
			__( 'O pluginu', 'product-reservation-calendar' ),
			__( 'O pluginu', 'product-reservation-calendar' ),
			'manage_options',
			'prc-about',
			array( __CLASS__, 'render_about_page' )
		);
	}

	public static function enqueue_assets( $hook ) {
		if ( strpos( $hook, 'prc-' ) === false ) {
			return;
		}

		wp_enqueue_style( 'prc-admin', PRC_PLUGIN_URL . 'admin/css/admin.css', array(), PRC_VERSION );
	}

	public static function handle_actions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_GET['prc_repair_db'] ) && check_admin_referer( 'prc_repair_db' ) ) {
			PRC_Database::install( false );
			wp_safe_redirect(
				admin_url(
					'admin.php?page=prc-calendars&' . ( PRC_Database::tables_exist() ? 'db_repaired=1' : 'db_repair_failed=1' )
				)
			);
			exit;
		}

		if ( isset( $_POST['prc_save_settings'] ) && check_admin_referer( 'prc_save_settings' ) ) {
			self::save_settings();
		}

		if ( isset( $_POST['prc_sync_google_now'] ) && check_admin_referer( 'prc_save_settings' ) ) {
			$count = PRC_Google_Calendar::sync_cancellations_from_google();
			add_settings_error(
				'prc_settings',
				'synced',
				sprintf(
					/* translators: %d: number of cancelled bookings */
					__( 'Synchronizace dokončena. Zrušeno rezervací: %d', 'product-reservation-calendar' ),
					$count
				),
				'success'
			);
		}

		if ( isset( $_POST['prc_save_calendar'] ) && check_admin_referer( 'prc_save_calendar' ) ) {
			self::save_calendar();
		}

		if ( isset( $_POST['prc_create_calendar'] ) && check_admin_referer( 'prc_create_calendar' ) ) {
			self::create_calendar();
		}

		if ( isset( $_GET['prc_action'], $_GET['calendar_id'], $_GET['_wpnonce'] ) ) {
			$action      = sanitize_text_field( wp_unslash( $_GET['prc_action'] ) );
			$calendar_id = (int) $_GET['calendar_id'];

			if ( 'delete' === $action && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'prc_delete_calendar_' . $calendar_id ) ) {
				$result = PRC_Calendar::delete( $calendar_id );
				$args   = array( 'deleted' => 1 );
				if ( ! empty( $result['shortcode_removed'] ) ) {
					$args['shortcode_removed'] = 1;
				}
				wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=prc-calendars' ) ) );
				exit;
			}
		}

		if ( isset( $_GET['prc_booking_action'], $_GET['booking_id'], $_GET['_wpnonce'] ) ) {
			$action     = sanitize_text_field( wp_unslash( $_GET['prc_booking_action'] ) );
			$booking_id = (int) $_GET['booking_id'];

			if ( 'cancel' === $action && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'prc_cancel_booking_' . $booking_id ) ) {
				PRC_Booking::cancel( $booking_id, 'admin' );
				wp_safe_redirect( admin_url( 'admin.php?page=prc-bookings&cancelled=1' ) );
				exit;
			}

			if ( 'delete' === $action && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'prc_delete_booking_' . $booking_id ) ) {
				PRC_Booking::delete( $booking_id );
				wp_safe_redirect( admin_url( 'admin.php?page=prc-bookings&deleted=1' ) );
				exit;
			}
		}
	}

	private static function save_settings() {
		$settings = PRC_Database::get_settings();

		$settings['admin_email']           = sanitize_email( wp_unslash( $_POST['admin_email'] ?? '' ) );
		$settings['send_customer_email']     = ! empty( $_POST['send_customer_email'] );
		$settings['send_admin_email']        = ! empty( $_POST['send_admin_email'] );
		$settings['default_slot_duration']   = max( 1, (int) ( $_POST['default_slot_duration'] ?? 60 ) );
		$settings['default_advance_days']    = max( 1, (int) ( $_POST['default_advance_days'] ?? 30 ) );
		$settings['default_reservation_from'] = PRC_Database::sanitize_time( wp_unslash( $_POST['default_reservation_from'] ?? '09:00' ) );
		$settings['default_reservation_to']   = PRC_Database::sanitize_time( wp_unslash( $_POST['default_reservation_to'] ?? '17:00' ), '17:00' );
		$settings['default_allow_whole_day']  = ! empty( $_POST['default_allow_whole_day'] );
		$settings['default_whole_day_only']   = ! empty( $_POST['default_whole_day_only'] );
		$settings['google_enabled']          = ! empty( $_POST['google_enabled'] );
		$settings['google_client_id']        = sanitize_text_field( wp_unslash( $_POST['google_client_id'] ?? '' ) );
		$settings['google_client_secret']    = sanitize_text_field( wp_unslash( $_POST['google_client_secret'] ?? '' ) );
		$settings['google_calendar_id']      = sanitize_text_field( wp_unslash( $_POST['google_calendar_id'] ?? 'primary' ) );
		$settings['google_sync_cancellations'] = ! empty( $_POST['google_sync_cancellations'] );
		$interval = (int) ( $_POST['google_sync_interval'] ?? 5 );
		$settings['google_sync_interval']    = in_array( $interval, array( 5, 10, 15, 30 ), true ) ? $interval : 5;
		$settings['button_text']             = sanitize_text_field( wp_unslash( $_POST['button_text'] ?? '' ) );
		$settings['booking_success']         = sanitize_textarea_field( wp_unslash( $_POST['booking_success'] ?? '' ) );

		$form_fields = array();
		foreach ( array( 'name', 'email', 'phone', 'notes' ) as $field ) {
			if ( ! empty( $_POST[ 'field_' . $field ] ) ) {
				$form_fields[] = $field;
			}
		}
		$settings['form_fields'] = $form_fields;

		PRC_Database::update_settings( $settings );
		PRC_Google_Calendar::schedule_sync();

		add_settings_error( 'prc_settings', 'saved', __( 'Nastavení uloženo.', 'product-reservation-calendar' ), 'success' );
	}

	private static function save_calendar() {
		$calendar_id = (int) ( $_POST['calendar_id'] ?? 0 );
		$use_global  = ! empty( $_POST['use_global_settings'] );

		$data = array(
			'name'               => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'post_url'           => esc_url_raw( wp_unslash( $_POST['post_url'] ?? '' ) ),
			'google_calendar_id' => sanitize_text_field( wp_unslash( $_POST['google_calendar_id'] ?? '' ) ),
			'advance_days'       => max( 1, (int) ( $_POST['advance_days'] ?? 30 ) ),
			'settings'           => wp_json_encode(
				array(
					'use_global_settings' => $use_global,
					'allow_whole_day'     => ! empty( $_POST['allow_whole_day'] ),
					'whole_day_only'      => ! empty( $_POST['whole_day_only'] ),
				)
			),
		);

		if ( ! $use_global ) {
			$data['slot_duration']    = max( 1, (int) ( $_POST['slot_duration'] ?? 60 ) );
			$data['reservation_from'] = PRC_Database::sanitize_time( wp_unslash( $_POST['reservation_from'] ?? '09:00' ) );
			$data['reservation_to']   = PRC_Database::sanitize_time( wp_unslash( $_POST['reservation_to'] ?? '17:00' ), '17:00' );
		}

		if ( ! empty( $_POST['post_url'] ) ) {
			$post_id = url_to_postid( $data['post_url'] );
			$data['post_id'] = $post_id ? $post_id : null;
		}

		if ( $calendar_id ) {
			PRC_Calendar::update( $calendar_id, $data );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=prc-calendars&saved=1' ) );
		exit;
	}

	private static function create_calendar() {
		$post_url     = esc_url_raw( wp_unslash( $_POST['new_post_url'] ?? '' ) );
		$name         = sanitize_text_field( wp_unslash( $_POST['new_calendar_name'] ?? '' ) );
		$requested_id = max( 0, (int) ( $_POST['new_calendar_id'] ?? 0 ) );

		if ( empty( $post_url ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=prc-calendars&error=url' ) );
			exit;
		}

		$post_id = url_to_postid( $post_url );

		$calendar = PRC_Calendar::create_new(
			array(
				'name'         => $name,
				'post_id'      => $post_id ? $post_id : null,
				'post_url'     => $post_url,
				'requested_id' => $requested_id,
			)
		);

		if ( ! $calendar ) {
			wp_safe_redirect( admin_url( 'admin.php?page=prc-calendars&error=create' ) );
			exit;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=prc-calendars&created=1' ) );
		exit;
	}

	public static function render_calendars_page() {
		$edit_id  = isset( $_GET['edit'] ) ? (int) $_GET['edit'] : 0;
		$calendar = $edit_id ? PRC_Calendar::get( $edit_id ) : null;
		$calendars = PRC_Calendar::get_all();

		include PRC_PLUGIN_DIR . 'admin/views/calendars.php';
	}

	public static function render_bookings_page() {
		$bookings = PRC_Booking::get_all();
		include PRC_PLUGIN_DIR . 'admin/views/bookings.php';
	}

	public static function render_settings_page() {
		$settings = PRC_Database::get_settings();
		include PRC_PLUGIN_DIR . 'admin/views/settings.php';
	}

	public static function render_help_page() {
		include PRC_PLUGIN_DIR . 'admin/views/help.php';
	}

	public static function render_about_page() {
		include PRC_PLUGIN_DIR . 'admin/views/about.php';
	}
}

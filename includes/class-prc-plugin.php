<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PRC_Plugin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'admin_init', array( 'PRC_Google_Calendar', 'handle_oauth_callback' ) );
		add_filter( 'cron_schedules', array( 'PRC_Google_Calendar', 'register_cron_intervals' ) );
		add_action( 'prc_sync_google_cancellations', array( 'PRC_Google_Calendar', 'sync_cancellations_from_google' ) );
	}

	public function load_textdomain() {
		load_plugin_textdomain(
			'product-reservation-calendar',
			false,
			dirname( PRC_PLUGIN_BASENAME ) . '/languages'
		);
		PRC_Database::maybe_upgrade();
	}

	public function init() {
		PRC_Shortcode::init();
		PRC_Ajax::init();
		PRC_Admin::init();
		PRC_Welcome::init();
		PRC_Google_Calendar::schedule_sync();
	}
}

<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PRC_Welcome {

	const TRANSIENT_KEY = 'prc_show_welcome_modal';
	const DISMISSED_KEY = 'prc_welcome_dismissed';

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_footer', array( __CLASS__, 'render_modal' ) );
		add_action( 'wp_ajax_prc_dismiss_welcome', array( __CLASS__, 'dismiss' ) );
	}

	public static function flag_on_activation() {
		if ( get_option( self::DISMISSED_KEY ) ) {
			return;
		}
		set_transient( self::TRANSIENT_KEY, 1, DAY_IN_SECONDS );
	}

	public static function should_show() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		if ( get_option( self::DISMISSED_KEY ) ) {
			return false;
		}
		return (bool) get_transient( self::TRANSIENT_KEY );
	}

	public static function enqueue_assets() {
		if ( ! self::should_show() ) {
			return;
		}

		wp_enqueue_style(
			'prc-welcome',
			PRC_PLUGIN_URL . 'admin/css/welcome.css',
			array(),
			PRC_VERSION
		);

		wp_enqueue_script(
			'prc-welcome',
			PRC_PLUGIN_URL . 'admin/js/welcome.js',
			array(),
			PRC_VERSION,
			true
		);

		wp_localize_script(
			'prc-welcome',
			'prcWelcome',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'prc_dismiss_welcome' ),
			)
		);
	}

	public static function render_modal() {
		if ( ! self::should_show() ) {
			return;
		}
		?>
		<div id="prc-welcome-overlay" class="prc-welcome-overlay" role="dialog" aria-modal="true" aria-labelledby="prc-welcome-title">
			<div class="prc-welcome-modal">
				<button type="button" class="prc-welcome-close" aria-label="<? esc_attr_e( 'Zavřít', 'product-reservation-calendar' ); ?>">&times;</button>

				<div class="prc-welcome-badge">PRO</div>

				<h2 id="prc-welcome-title"><?php esc_html_e( 'Děkujeme za instalaci!', 'product-reservation-calendar' ); ?></h2>
				<p class="prc-welcome-plugin-name">Embed Reservation Calendar Pro</p>

				<p class="prc-welcome-lead">
					<?php esc_html_e( 'Máte aktivní verzi PRO – kompletní rezervační systém pro WordPress a WooCommerce.', 'product-reservation-calendar' ); ?>
				</p>

				<ul class="prc-welcome-features">
					<li><?php esc_html_e( 'Automatický kalendář ke každému produktu – stačí shortcode [prc_calendar]', 'product-reservation-calendar' ); ?></li>
					<li><?php esc_html_e( 'Online rezervace bez platební brány', 'product-reservation-calendar' ); ?></li>
					<li><?php esc_html_e( 'E-mailové notifikace a synchronizace Google Kalendáře', 'product-reservation-calendar' ); ?></li>
					<li><?php esc_html_e( 'Obousměrná sync – zrušení v Google = zrušení ve WordPressu', 'product-reservation-calendar' ); ?></li>
					<li><?php esc_html_e( 'Rezervace od/do, celý den, červené obsazené dny', 'product-reservation-calendar' ); ?></li>
				</ul>

				<p class="prc-welcome-author">
					<?php
					printf(
						/* translators: %s: author name and website */
						esc_html__( 'Vytvořil %s', 'product-reservation-calendar' ),
						'<a href="https://kkcode.cz" target="_blank" rel="noopener"><strong>Ondřej Hak</strong> | KKCODE.CZ</a>'
					);
					?>
				</p>

				<div class="prc-welcome-actions">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=prc-settings' ) ); ?>" class="button button-primary button-hero">
						<?php esc_html_e( 'Přejít do nastavení', 'product-reservation-calendar' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=prc-help' ) ); ?>" class="button button-secondary">
						<?php esc_html_e( 'Zobrazit návod', 'product-reservation-calendar' ); ?>
					</a>
					<button type="button" class="button button-link prc-welcome-dismiss">
						<?php esc_html_e( 'Zavřít', 'product-reservation-calendar' ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	public static function dismiss() {
		check_ajax_referer( 'prc_dismiss_welcome', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}

		delete_transient( self::TRANSIENT_KEY );
		update_option( self::DISMISSED_KEY, PRC_VERSION );

		wp_send_json_success();
	}
}

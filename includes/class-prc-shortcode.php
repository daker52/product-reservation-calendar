<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PRC_Shortcode {

	public static function init() {
		add_shortcode( 'prc_calendar', array( __CLASS__, 'render' ) );
		add_shortcode( 'rezervacni_kalendar', array( __CLASS__, 'render' ) );
	}

	/**
	 * Shortcode: [prc_calendar] nebo [rezervacni_kalendar]
	 *
	 * Bez parametru: automaticky vytvoří/přiřadí kalendář k aktuální stránce.
	 * S id: zobrazí kalendář a pokud neexistuje, automaticky ho vytvoří s daným číslem.
	 */
	public static function render( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'prc_calendar'
		);

		$calendar = null;

		if ( ! empty( $atts['id'] ) ) {
			$calendar_id = (int) $atts['id'];
			$post_id     = PRC_Calendar::resolve_post_id();
			$calendar    = PRC_Calendar::get_or_create_by_id( $calendar_id, $post_id );
		} else {
			$post_id = PRC_Calendar::resolve_post_id();
			if ( $post_id ) {
				$calendar = PRC_Calendar::get_or_create_for_post( $post_id );
			}
		}

		if ( ! $calendar ) {
			if ( current_user_can( 'manage_options' ) ) {
				if ( ! empty( $atts['id'] ) ) {
					return '<p class="prc-error">' . sprintf(
						/* translators: %d: calendar id */
						esc_html__( 'Kalendář #%d se nepodařilo vytvořit nebo načíst.', 'product-reservation-calendar' ),
						(int) $atts['id']
					) . '</p>';
				}
				return '<p class="prc-error">' . esc_html__( 'Kalendář rezervací: nelze přiřadit ke stránce. Ujistěte se, že shortcode je na stránce produktu.', 'product-reservation-calendar' ) . '</p>';
			}
			return '';
		}

		self::enqueue_assets();

		$settings = PRC_Database::get_settings();
		$nonce    = wp_create_nonce( 'prc_booking_nonce' );

		ob_start();
		?>
		<div class="prc-calendar-widget"
			data-calendar-id="<?php echo esc_attr( $calendar['id'] ); ?>"
			data-nonce="<?php echo esc_attr( $nonce ); ?>"
			data-advance-days="<?php echo esc_attr( $calendar['advance_days'] ); ?>"
			data-success-message="<?php echo esc_attr( $settings['booking_success'] ); ?>">
			<div class="prc-calendar-header">
				<h3 class="prc-calendar-title"><?php echo esc_html( $calendar['name'] ); ?></h3>
				<p class="prc-calendar-subtitle"><?php esc_html_e( 'Vyberte datum a volný termín', 'product-reservation-calendar' ); ?></p>
			</div>

			<div class="prc-calendar-body">
				<div class="prc-date-nav">
					<button type="button" class="prc-btn prc-btn-nav prc-prev-month" aria-label="<?php esc_attr_e( 'Předchozí měsíc', 'product-reservation-calendar' ); ?>">‹</button>
					<span class="prc-current-month"></span>
					<button type="button" class="prc-btn prc-btn-nav prc-next-month" aria-label="<?php esc_attr_e( 'Další měsíc', 'product-reservation-calendar' ); ?>">›</button>
				</div>

				<div class="prc-weekdays">
					<span><?php esc_html_e( 'Po', 'product-reservation-calendar' ); ?></span>
					<span><?php esc_html_e( 'Út', 'product-reservation-calendar' ); ?></span>
					<span><?php esc_html_e( 'St', 'product-reservation-calendar' ); ?></span>
					<span><?php esc_html_e( 'Čt', 'product-reservation-calendar' ); ?></span>
					<span><?php esc_html_e( 'Pá', 'product-reservation-calendar' ); ?></span>
					<span><?php esc_html_e( 'So', 'product-reservation-calendar' ); ?></span>
					<span><?php esc_html_e( 'Ne', 'product-reservation-calendar' ); ?></span>
				</div>

				<div class="prc-days-grid"></div>

				<div class="prc-slots-section" style="display:none;">
					<h4 class="prc-slots-title"><?php esc_html_e( 'Volné termíny', 'product-reservation-calendar' ); ?></h4>
					<div class="prc-slots-grid"></div>
				</div>
			</div>

			<div class="prc-booking-form" style="display:none;">
				<h4><?php esc_html_e( 'Rezervační formulář', 'product-reservation-calendar' ); ?></h4>
				<p class="prc-selected-slot"></p>

				<form class="prc-form">
					<?php if ( in_array( 'name', $settings['form_fields'], true ) ) : ?>
					<div class="prc-field">
						<label for="prc-name-<?php echo esc_attr( $calendar['id'] ); ?>"><?php esc_html_e( 'Jméno a příjmení', 'product-reservation-calendar' ); ?> *</label>
						<input type="text" id="prc-name-<?php echo esc_attr( $calendar['id'] ); ?>" name="customer_name" required>
					</div>
					<?php endif; ?>

					<?php if ( in_array( 'email', $settings['form_fields'], true ) ) : ?>
					<div class="prc-field">
						<label for="prc-email-<?php echo esc_attr( $calendar['id'] ); ?>"><?php esc_html_e( 'E-mail', 'product-reservation-calendar' ); ?> *</label>
						<input type="email" id="prc-email-<?php echo esc_attr( $calendar['id'] ); ?>" name="customer_email" required>
					</div>
					<?php endif; ?>

					<?php if ( in_array( 'phone', $settings['form_fields'], true ) ) : ?>
					<div class="prc-field">
						<label for="prc-phone-<?php echo esc_attr( $calendar['id'] ); ?>"><?php esc_html_e( 'Telefon', 'product-reservation-calendar' ); ?></label>
						<input type="tel" id="prc-phone-<?php echo esc_attr( $calendar['id'] ); ?>" name="customer_phone">
					</div>
					<?php endif; ?>

					<?php if ( in_array( 'notes', $settings['form_fields'], true ) ) : ?>
					<div class="prc-field">
						<label for="prc-notes-<?php echo esc_attr( $calendar['id'] ); ?>"><?php esc_html_e( 'Poznámka', 'product-reservation-calendar' ); ?></label>
						<textarea id="prc-notes-<?php echo esc_attr( $calendar['id'] ); ?>" name="notes" rows="3"></textarea>
					</div>
					<?php endif; ?>

					<input type="hidden" name="booking_date" value="">
					<input type="hidden" name="time_start" value="">
					<input type="hidden" name="time_end" value="">

					<div class="prc-form-actions">
						<button type="button" class="prc-btn prc-btn-secondary prc-back-to-slots"><?php esc_html_e( 'Zpět', 'product-reservation-calendar' ); ?></button>
						<button type="submit" class="prc-btn prc-btn-primary"><?php echo esc_html( $settings['button_text'] ); ?></button>
					</div>
				</form>
			</div>

			<div class="prc-message" style="display:none;"></div>
			<div class="prc-loading" style="display:none;"><?php esc_html_e( 'Načítám…', 'product-reservation-calendar' ); ?></div>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function enqueue_assets() {
		static $enqueued = false;
		if ( $enqueued ) {
			return;
		}

		wp_enqueue_style(
			'prc-calendar',
			PRC_PLUGIN_URL . 'public/css/calendar.css',
			array(),
			PRC_VERSION
		);

		wp_enqueue_script(
			'prc-calendar',
			PRC_PLUGIN_URL . 'public/js/calendar.js',
			array(),
			PRC_VERSION,
			true
		);

		wp_localize_script(
			'prc-calendar',
			'prcData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'i18n'    => array(
					'noSlots'      => __( 'Pro tento den nejsou volné termíny.', 'product-reservation-calendar' ),
					'error'        => __( 'Něco se pokazilo. Zkuste to prosím znovu.', 'product-reservation-calendar' ),
					'selectDate'   => __( 'Vyberte datum', 'product-reservation-calendar' ),
					'selectedSlot' => __( 'Vybraný termín', 'product-reservation-calendar' ),
					'dayFull'      => __( 'Obsazeno – žádné volné termíny', 'product-reservation-calendar' ),
					'dayBooked'    => __( 'Částečně obsazeno – volné termíny k dispozici', 'product-reservation-calendar' ),
					'months'       => array(
						__( 'Leden', 'product-reservation-calendar' ),
						__( 'Únor', 'product-reservation-calendar' ),
						__( 'Březen', 'product-reservation-calendar' ),
						__( 'Duben', 'product-reservation-calendar' ),
						__( 'Květen', 'product-reservation-calendar' ),
						__( 'Červen', 'product-reservation-calendar' ),
						__( 'Červenec', 'product-reservation-calendar' ),
						__( 'Srpen', 'product-reservation-calendar' ),
						__( 'Září', 'product-reservation-calendar' ),
						__( 'Říjen', 'product-reservation-calendar' ),
						__( 'Listopad', 'product-reservation-calendar' ),
						__( 'Prosinec', 'product-reservation-calendar' ),
					),
				),
			)
		);

		$enqueued = true;
	}

	public static function get_embed_code( $calendar_id ) {
		return sprintf( '[prc_calendar id="%d"]', (int) $calendar_id );
	}

	public static function get_auto_embed_code() {
		return '[prc_calendar]';
	}

	/**
	 * Odstraní shortcode kalendáře ze stránky/produktu propojeného s kalendářem.
	 */
	public static function remove_from_linked_post( $calendar ) {
		if ( ! $calendar || empty( $calendar['id'] ) ) {
			return false;
		}

		$post_id = ! empty( $calendar['post_id'] ) ? (int) $calendar['post_id'] : 0;

		if ( ! $post_id && ! empty( $calendar['post_url'] ) ) {
			$post_id = url_to_postid( $calendar['post_url'] );
		}

		if ( ! $post_id ) {
			return false;
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return false;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) && ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		$calendar_id = (int) $calendar['id'];
		$update      = array( 'ID' => $post_id );
		$changed     = false;

		foreach ( array( 'post_content', 'post_excerpt' ) as $field ) {
			$content = $post->$field;
			if ( '' === $content ) {
				continue;
			}

			$new_content = self::strip_calendar_shortcodes( $content, $calendar_id );
			if ( $new_content !== $content ) {
				$update[ $field ] = $new_content;
				$changed          = true;
			}
		}

		if ( ! $changed ) {
			return false;
		}

		$result = wp_update_post( wp_slash( $update ), true );

		return ! is_wp_error( $result );
	}

	/**
	 * Odstraní všechny varianty shortcodu kalendáře z textu.
	 */
	public static function strip_calendar_shortcodes( $content, $calendar_id ) {
		$id = (int) $calendar_id;

		$patterns = array(
			'/<!-- wp:shortcode -->[\s\r\n]*\[prc_calendar\s+id\s*=\s*[\'"]?' . $id . '[\'"]?\s*\][\s\r\n]*<!-- \/wp:shortcode -->/is',
			'/<!-- wp:shortcode -->[\s\r\n]*\[rezervacni_kalendar\s+id\s*=\s*[\'"]?' . $id . '[\'"]?\s*\][\s\r\n]*<!-- \/wp:shortcode -->/is',
			'/\[prc_calendar\s+id\s*=\s*[\'"]?' . $id . '[\'"]?\s*\]/i',
			'/\[rezervacni_kalendar\s+id\s*=\s*[\'"]?' . $id . '[\'"]?\s*\]/i',
		);

		foreach ( $patterns as $pattern ) {
			$content = preg_replace( $pattern, '', $content );
		}

		$content = preg_replace( "/(\r\n|\r|\n){3,}/", "\n\n", $content );

		return trim( $content );
	}
}

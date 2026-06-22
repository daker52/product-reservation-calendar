<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
settings_errors( 'prc_settings' );
?>
<div class="wrap prc-admin">
	<h1><?php esc_html_e( 'Nastavení rezervací', 'product-reservation-calendar' ); ?></h1>

	<?php if ( isset( $_GET['google_connected'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Google Calendar úspěšně připojen.', 'product-reservation-calendar' ); ?></p></div>
	<?php endif; ?>

	<form method="post">
		<?php wp_nonce_field( 'prc_save_settings' ); ?>

		<h2><?php esc_html_e( 'Obecné', 'product-reservation-calendar' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><label for="admin_email"><?php esc_html_e( 'E-mail pro notifikace', 'product-reservation-calendar' ); ?></label></th>
				<td>
					<input type="email" id="admin_email" name="admin_email" value="<?php echo esc_attr( $settings['admin_email'] ); ?>" class="regular-text">
					<p class="description"><?php esc_html_e( 'Na tuto adresu chodí upozornění o nových rezervacích. Odesílání e-mailů probíhá přes WordPress (wp_mail) – tedy přes váš SMTP plugin nebo výchozí mail server hostingu. Odesílatele (From) nastavujete ve WordPressu / SMTP pluginu.', 'product-reservation-calendar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Odesílat e-maily', 'product-reservation-calendar' ); ?></th>
				<td>
					<label><input type="checkbox" name="send_admin_email" value="1" <?php checked( $settings['send_admin_email'] ); ?>> <?php esc_html_e( 'Notifikace adminovi', 'product-reservation-calendar' ); ?></label><br>
					<label><input type="checkbox" name="send_customer_email" value="1" <?php checked( $settings['send_customer_email'] ); ?>> <?php esc_html_e( 'Potvrzení zákazníkovi', 'product-reservation-calendar' ); ?></label>
				</td>
			</tr>
			<tr>
				<th><label for="default_slot_duration"><?php esc_html_e( 'Výchozí délka termínu (min)', 'product-reservation-calendar' ); ?></label></th>
				<td><input type="number" id="default_slot_duration" name="default_slot_duration" value="<?php echo esc_attr( $settings['default_slot_duration'] ); ?>" min="1" step="1">
					<p class="description"><?php esc_html_e( 'Délka jednoho termínu v minutách (např. 60, 90, 120). Pokud je delší než časové okno, nabídne se jeden termín na celé období.', 'product-reservation-calendar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="default_advance_days"><?php esc_html_e( 'Výchozí rezervace dopředu (dny)', 'product-reservation-calendar' ); ?></label></th>
				<td><input type="number" id="default_advance_days" name="default_advance_days" value="<?php echo esc_attr( $settings['default_advance_days'] ); ?>" min="1"></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Rezervace od:', 'product-reservation-calendar' ); ?></th>
				<td><input type="time" id="default_reservation_from" name="default_reservation_from" value="<?php echo esc_attr( $settings['default_reservation_from'] ); ?>"></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Rezervace do:', 'product-reservation-calendar' ); ?></th>
				<td>
					<input type="time" id="default_reservation_to" name="default_reservation_to" value="<?php echo esc_attr( $settings['default_reservation_to'] ); ?>">
					<p class="description"><?php esc_html_e( 'Výchozí časové rozmezí pro nově vytvořené kalendáře. Platí pro všechny kalendáře s globálním nastavením.', 'product-reservation-calendar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Celý den', 'product-reservation-calendar' ); ?></th>
				<td>
					<label><input type="checkbox" name="default_allow_whole_day" value="1" <?php checked( ! empty( $settings['default_allow_whole_day'] ) ); ?>> <?php esc_html_e( 'Povolit rezervaci celého dne', 'product-reservation-calendar' ); ?></label><br>
					<label><input type="checkbox" name="default_whole_day_only" value="1" <?php checked( ! empty( $settings['default_whole_day_only'] ) ); ?>> <?php esc_html_e( 'Pouze celý den (skrýt hodinové termíny)', 'product-reservation-calendar' ); ?></label>
					<p class="description"><?php esc_html_e( 'Tato nastavení se okamžitě projeví u všech kalendářů, které používají globální nastavení.', 'product-reservation-calendar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="button_text"><?php esc_html_e( 'Text tlačítka', 'product-reservation-calendar' ); ?></label></th>
				<td><input type="text" id="button_text" name="button_text" value="<?php echo esc_attr( $settings['button_text'] ); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="booking_success"><?php esc_html_e( 'Zpráva po úspěšné rezervaci', 'product-reservation-calendar' ); ?></label></th>
				<td><textarea id="booking_success" name="booking_success" rows="3" class="large-text"><?php echo esc_textarea( $settings['booking_success'] ); ?></textarea></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Pole formuláře', 'product-reservation-calendar' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Zobrazit pole', 'product-reservation-calendar' ); ?></th>
				<td>
					<label><input type="checkbox" name="field_name" value="1" <?php checked( in_array( 'name', $settings['form_fields'], true ) ); ?>> <?php esc_html_e( 'Jméno', 'product-reservation-calendar' ); ?></label><br>
					<label><input type="checkbox" name="field_email" value="1" <?php checked( in_array( 'email', $settings['form_fields'], true ) ); ?>> <?php esc_html_e( 'E-mail', 'product-reservation-calendar' ); ?></label><br>
					<label><input type="checkbox" name="field_phone" value="1" <?php checked( in_array( 'phone', $settings['form_fields'], true ) ); ?>> <?php esc_html_e( 'Telefon', 'product-reservation-calendar' ); ?></label><br>
					<label><input type="checkbox" name="field_notes" value="1" <?php checked( in_array( 'notes', $settings['form_fields'], true ) ); ?>> <?php esc_html_e( 'Poznámka', 'product-reservation-calendar' ); ?></label>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Google Calendar', 'product-reservation-calendar' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Povolit synchronizaci', 'product-reservation-calendar' ); ?></th>
				<td><label><input type="checkbox" name="google_enabled" value="1" <?php checked( $settings['google_enabled'] ); ?>> <?php esc_html_e( 'Synchronizovat rezervace do Google Kalendáře', 'product-reservation-calendar' ); ?></label></td>
			</tr>
			<tr>
				<th><label for="google_client_id"><?php esc_html_e( 'Google Client ID', 'product-reservation-calendar' ); ?></label></th>
				<td><input type="text" id="google_client_id" name="google_client_id" value="<?php echo esc_attr( $settings['google_client_id'] ); ?>" class="large-text"></td>
			</tr>
			<tr>
				<th><label for="google_client_secret"><?php esc_html_e( 'Google Client Secret', 'product-reservation-calendar' ); ?></label></th>
				<td><input type="password" id="google_client_secret" name="google_client_secret" value="<?php echo esc_attr( $settings['google_client_secret'] ); ?>" class="large-text"></td>
			</tr>
			<tr>
				<th><label for="google_calendar_id"><?php esc_html_e( 'Výchozí Calendar ID', 'product-reservation-calendar' ); ?></label></th>
				<td>
					<input type="text" id="google_calendar_id" name="google_calendar_id" value="<?php echo esc_attr( $settings['google_calendar_id'] ); ?>" class="regular-text" placeholder="primary">
					<p class="description"><?php esc_html_e( 'Obvykle "primary" nebo e-mail kalendáře. Každý produkt může mít vlastní ID v nastavení kalendáře.', 'product-reservation-calendar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Obousměrná synchronizace', 'product-reservation-calendar' ); ?></th>
				<td>
					<label><input type="checkbox" name="google_sync_cancellations" value="1" <?php checked( ! empty( $settings['google_sync_cancellations'] ) ); ?>> <?php esc_html_e( 'Když zruším rezervaci v Google Kalendáři, zrušit ji i ve WordPressu', 'product-reservation-calendar' ); ?></label>
					<p class="description"><?php esc_html_e( 'Plugin pravidelně kontroluje Google Kalendář a synchronizuje zrušené nebo smazané události.', 'product-reservation-calendar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="google_sync_interval"><?php esc_html_e( 'Interval kontroly (minuty)', 'product-reservation-calendar' ); ?></label></th>
				<td>
					<select id="google_sync_interval" name="google_sync_interval">
						<?php foreach ( array( 5, 10, 15, 30 ) as $minutes ) : ?>
							<option value="<?php echo esc_attr( $minutes ); ?>" <?php selected( (int) ( $settings['google_sync_interval'] ?? 5 ), $minutes ); ?>><?php echo esc_html( $minutes ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php
					$last_sync = get_option( 'prc_google_last_sync' );
					if ( $last_sync ) :
					?>
						<p class="description"><?php printf( esc_html__( 'Poslední synchronizace: %s', 'product-reservation-calendar' ), esc_html( $last_sync ) ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Ruční synchronizace', 'product-reservation-calendar' ); ?></th>
				<td>
					<button type="submit" name="prc_sync_google_now" class="button"><?php esc_html_e( 'Synchronizovat nyní', 'product-reservation-calendar' ); ?></button>
					<p class="description"><?php esc_html_e( 'Zrušení z Google Kalendáře se projeví ve WordPressu do několika minut automaticky, nebo ihned po kliknutí na toto tlačítko.', 'product-reservation-calendar' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Připojení', 'product-reservation-calendar' ); ?></th>
				<td>
					<?php if ( ! empty( $settings['google_refresh_token'] ) ) : ?>
						<span class="prc-connected">✓ <?php esc_html_e( 'Google účet připojen', 'product-reservation-calendar' ); ?></span>
					<?php else : ?>
						<p><?php esc_html_e( 'Nejdříve uložte Client ID a Secret, poté klikněte na připojení.', 'product-reservation-calendar' ); ?></p>
					<?php endif; ?>
					<?php
					$auth_url = PRC_Google_Calendar::get_auth_url();
					if ( $auth_url ) :
					?>
						<p><a href="<?php echo esc_url( $auth_url ); ?>" class="button"><?php esc_html_e( 'Připojit Google účet', 'product-reservation-calendar' ); ?></a></p>
					<?php endif; ?>
					<p class="description">
						<?php esc_html_e( 'Vytvořte OAuth 2.0 credentials v Google Cloud Console. Redirect URI:', 'product-reservation-calendar' ); ?>
						<code><?php echo esc_html( PRC_Google_Calendar::get_redirect_uri() ); ?></code>
					</p>
				</td>
			</tr>
		</table>

		<p class="submit">
			<button type="submit" name="prc_save_settings" class="button button-primary"><?php esc_html_e( 'Uložit nastavení', 'product-reservation-calendar' ); ?></button>
		</p>
	</form>
</div>

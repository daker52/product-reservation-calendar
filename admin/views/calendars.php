<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap prc-admin">
	<h1><?php esc_html_e( 'Kalendáře rezervací', 'product-reservation-calendar' ); ?></h1>

	<?php if ( isset( $_GET['saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Kalendář uložen.', 'product-reservation-calendar' ); ?></p></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['deleted'] ) ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php esc_html_e( 'Kalendář smazán.', 'product-reservation-calendar' ); ?>
				<?php if ( isset( $_GET['shortcode_removed'] ) ) : ?>
					<?php esc_html_e( 'Embed kód byl odstraněn ze stránky produktu.', 'product-reservation-calendar' ); ?>
				<?php endif; ?>
			</p>
		</div>
	<?php endif; ?>
	<?php if ( isset( $_GET['created'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Kalendář vytvořen.', 'product-reservation-calendar' ); ?></p></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['db_repaired'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Databázové tabulky pluginu byly úspěšně vytvořeny.', 'product-reservation-calendar' ); ?></p></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['db_repair_failed'] ) ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Tabulky se nepodařilo vytvořit. Kontaktujte správce hostingu – může chybět oprávnění CREATE TABLE.', 'product-reservation-calendar' ); ?></p></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['error'] ) && 'create' === $_GET['error'] ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Kalendář se nepodařilo vytvořit. Zkontrolujte URL nebo obnovte plugin.', 'product-reservation-calendar' ); ?></p></div>
	<?php endif; ?>

	<div class="prc-admin-grid">
		<div class="prc-admin-main">
			<?php if ( $calendar ) :
				$config = PRC_Calendar::get_booking_config( $calendar );
				$use_global = ! empty( $config['use_global_settings'] );
			?>
				<h2><?php printf( esc_html__( 'Upravit kalendář #%d', 'product-reservation-calendar' ), $calendar['id'] ); ?></h2>
				<form method="post">
					<?php wp_nonce_field( 'prc_save_calendar' ); ?>
					<input type="hidden" name="calendar_id" value="<?php echo esc_attr( $calendar['id'] ); ?>">

					<table class="form-table">
						<tr>
							<th><label for="name"><?php esc_html_e( 'Název', 'product-reservation-calendar' ); ?></label></th>
							<td><input type="text" id="name" name="name" value="<?php echo esc_attr( $calendar['name'] ); ?>" class="regular-text"></td>
						</tr>
						<tr>
							<th><label for="post_url"><?php esc_html_e( 'URL produktu / stránky', 'product-reservation-calendar' ); ?></label></th>
							<td>
								<input type="url" id="post_url" name="post_url" value="<?php echo esc_attr( $calendar['post_url'] ); ?>" class="large-text">
								<p class="description"><?php esc_html_e( 'Odkaz na stránku, kde je kalendář vložený.', 'product-reservation-calendar' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Nastavení termínů', 'product-reservation-calendar' ); ?></th>
							<td>
								<label><input type="checkbox" name="use_global_settings" value="1" <?php checked( $use_global ); ?>> <?php esc_html_e( 'Použít globální nastavení z Rezervace → Nastavení', 'product-reservation-calendar' ); ?></label>
								<?php if ( $use_global ) : ?>
									<p class="description">
										<?php
										printf(
											esc_html__( 'Aktuálně: %1$d min, %2$s – %3$s', 'product-reservation-calendar' ),
											(int) $config['slot_duration'],
											esc_html( $config['reservation_from'] ),
											esc_html( $config['reservation_to'] )
										);
										?>
									</p>
								<?php endif; ?>
							</td>
						</tr>
						<tr class="prc-custom-slot-row">
							<th><label for="slot_duration"><?php esc_html_e( 'Délka termínu (min)', 'product-reservation-calendar' ); ?></label></th>
							<td><input type="number" id="slot_duration" name="slot_duration" value="<?php echo esc_attr( $use_global ? $config['slot_duration'] : $calendar['slot_duration'] ); ?>" min="1" step="1" <?php disabled( $use_global ); ?>></td>
						</tr>
						<tr class="prc-custom-slot-row">
							<th><label for="advance_days"><?php esc_html_e( 'Rezervace dopředu (dny)', 'product-reservation-calendar' ); ?></label></th>
							<td><input type="number" id="advance_days" name="advance_days" value="<?php echo esc_attr( $calendar['advance_days'] ); ?>" min="1"></td>
						</tr>
						<tr class="prc-custom-slot-row">
							<th><?php esc_html_e( 'Rezervace od:', 'product-reservation-calendar' ); ?></th>
							<td><input type="time" id="reservation_from" name="reservation_from" value="<?php echo esc_attr( $use_global ? $config['reservation_from'] : $calendar['reservation_from'] ); ?>" <?php disabled( $use_global ); ?>></td>
						</tr>
						<tr class="prc-custom-slot-row">
							<th><?php esc_html_e( 'Rezervace do:', 'product-reservation-calendar' ); ?></th>
							<td><input type="time" id="reservation_to" name="reservation_to" value="<?php echo esc_attr( $use_global ? $config['reservation_to'] : $calendar['reservation_to'] ); ?>" <?php disabled( $use_global ); ?>></td>
						</tr>
						<tr class="prc-custom-slot-row">
							<th><?php esc_html_e( 'Celý den', 'product-reservation-calendar' ); ?></th>
							<td>
								<label><input type="checkbox" name="allow_whole_day" value="1" <?php checked( ! empty( $config['allow_whole_day'] ) ); ?> <?php disabled( $use_global ); ?>> <?php esc_html_e( 'Povolit rezervaci celého dne', 'product-reservation-calendar' ); ?></label><br>
								<label><input type="checkbox" name="whole_day_only" value="1" <?php checked( ! empty( $config['whole_day_only'] ) ); ?> <?php disabled( $use_global ); ?>> <?php esc_html_e( 'Pouze celý den', 'product-reservation-calendar' ); ?></label>
							</td>
						</tr>
						<tr>
							<th><label for="google_calendar_id"><?php esc_html_e( 'Google Calendar ID', 'product-reservation-calendar' ); ?></label></th>
							<td>
								<input type="text" id="google_calendar_id" name="google_calendar_id" value="<?php echo esc_attr( $calendar['google_calendar_id'] ?? '' ); ?>" class="regular-text" placeholder="primary">
								<p class="description"><?php esc_html_e( 'Volitelné – vlastní Google kalendář pro tento produkt.', 'product-reservation-calendar' ); ?></p>
							</td>
						</tr>
					</table>

					<p class="submit">
						<button type="submit" name="prc_save_calendar" class="button button-primary"><?php esc_html_e( 'Uložit kalendář', 'product-reservation-calendar' ); ?></button>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=prc-calendars' ) ); ?>" class="button"><?php esc_html_e( 'Zpět', 'product-reservation-calendar' ); ?></a>
					</p>
				</form>
			<?php else : ?>
				<h2><?php esc_html_e( 'Všechny kalendáře', 'product-reservation-calendar' ); ?></h2>
				<?php if ( empty( $calendars ) ) : ?>
					<div class="prc-empty-state">
						<p><?php esc_html_e( 'Zatím nemáte žádný kalendář. Vložte shortcode na stránku produktu a kalendář se vytvoří automaticky.', 'product-reservation-calendar' ); ?></p>
						<code>[prc_calendar]</code>
						<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=prc-help' ) ); ?>"><?php esc_html_e( 'Zobrazit návod →', 'product-reservation-calendar' ); ?></a></p>
					</div>
				<?php else : ?>
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Č.', 'product-reservation-calendar' ); ?></th>
								<th><?php esc_html_e( 'Název', 'product-reservation-calendar' ); ?></th>
								<th><?php esc_html_e( 'Stránka / produkt', 'product-reservation-calendar' ); ?></th>
								<th><?php esc_html_e( 'Embed kód', 'product-reservation-calendar' ); ?></th>
								<th><?php esc_html_e( 'Akce', 'product-reservation-calendar' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $calendars as $cal ) : ?>
							<tr>
								<td><strong>#<?php echo esc_html( $cal['id'] ); ?></strong></td>
								<td><?php echo esc_html( $cal['name'] ); ?></td>
								<td>
									<?php if ( ! empty( $cal['post_url'] ) ) : ?>
										<a href="<?php echo esc_url( $cal['post_url'] ); ?>" target="_blank"><?php echo esc_html( $cal['post_url'] ); ?></a>
									<?php elseif ( $cal['post_id'] ) : ?>
										<a href="<?php echo esc_url( get_permalink( $cal['post_id'] ) ); ?>" target="_blank"><?php echo esc_html( get_the_title( $cal['post_id'] ) ); ?></a>
									<?php else : ?>
										—
									<?php endif; ?>
								</td>
								<td>
									<input type="text" readonly value="<?php echo esc_attr( PRC_Shortcode::get_embed_code( $cal['id'] ) ); ?>" class="prc-copy-input" onclick="this.select();">
								</td>
								<td>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=prc-calendars&edit=' . $cal['id'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Upravit', 'product-reservation-calendar' ); ?></a>
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=prc-calendars&prc_action=delete&calendar_id=' . $cal['id'] ), 'prc_delete_calendar_' . $cal['id'] ) ); ?>" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Opravdu smazat tento kalendář?', 'product-reservation-calendar' ); ?>');"><?php esc_html_e( 'Smazat', 'product-reservation-calendar' ); ?></a>
								</td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			<?php endif; ?>
		</div>

		<div class="prc-admin-sidebar">
			<div class="prc-card">
				<h3><?php esc_html_e( 'Ručně vytvořit kalendář', 'product-reservation-calendar' ); ?></h3>
				<form method="post">
					<?php wp_nonce_field( 'prc_create_calendar' ); ?>
					<p>
						<label for="new_calendar_name"><?php esc_html_e( 'Název', 'product-reservation-calendar' ); ?></label><br>
						<input type="text" id="new_calendar_name" name="new_calendar_name" class="widefat">
					</p>
					<p>
						<label for="new_calendar_id"><?php esc_html_e( 'Číslo kalendáře (volitelné)', 'product-reservation-calendar' ); ?></label><br>
						<input type="number" id="new_calendar_id" name="new_calendar_id" class="widefat" min="1" placeholder="<?php echo esc_attr( PRC_Calendar::get_next_id() ); ?>">
						<span class="description"><?php esc_html_e( 'Prázdné = další volné číslo. Stejnou URL lze použít vícekrát.', 'product-reservation-calendar' ); ?></span>
					</p>
					<p>
						<label for="new_post_url"><?php esc_html_e( 'URL stránky / produktu', 'product-reservation-calendar' ); ?> *</label><br>
						<input type="url" id="new_post_url" name="new_post_url" class="widefat" required placeholder="https://">
					</p>
					<button type="submit" name="prc_create_calendar" class="button button-primary"><?php esc_html_e( 'Vytvořit kalendář', 'product-reservation-calendar' ); ?></button>
				</form>
			</div>
			<div class="prc-card">
				<h3><?php esc_html_e( 'Více kalendářů na jedné stránce', 'product-reservation-calendar' ); ?></h3>
				<p><?php esc_html_e( 'Vložte shortcody s ID – kalendář se vytvoří automaticky, pokud ještě neexistuje:', 'product-reservation-calendar' ); ?></p>
				<code>[prc_calendar id="1"]</code><br><br>
				<code>[prc_calendar id="2"]</code>
			</div>
			<div class="prc-card">
				<h3><?php esc_html_e( 'Jak to funguje', 'product-reservation-calendar' ); ?></h3>
				<ol>
					<li><?php esc_html_e( 'Vložte [prc_calendar id="1"] na stránku – vytvoří Kalendář #1', 'product-reservation-calendar' ); ?></li>
					<li><?php esc_html_e( 'Vložte [prc_calendar id="2"] – vytvoří Kalendář #2 (i se stejnou URL)', 'product-reservation-calendar' ); ?></li>
					<li><?php esc_html_e( 'Nebo použijte [prc_calendar] bez ID pro jeden auto-kalendář na stránku', 'product-reservation-calendar' ); ?></li>
				</ol>
			</div>
		</div>
	</div>
</div>

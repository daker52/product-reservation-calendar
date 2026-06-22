<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap prc-admin">
	<h1><?php esc_html_e( 'Přehled rezervací', 'product-reservation-calendar' ); ?></h1>

	<?php if ( isset( $_GET['cancelled'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rezervace zrušena.', 'product-reservation-calendar' ); ?></p></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['deleted'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rezervace smazána.', 'product-reservation-calendar' ); ?></p></div>
	<?php endif; ?>

	<?php if ( empty( $bookings ) ) : ?>
		<p><?php esc_html_e( 'Zatím žádné rezervace.', 'product-reservation-calendar' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Datum', 'product-reservation-calendar' ); ?></th>
					<th><?php esc_html_e( 'Čas', 'product-reservation-calendar' ); ?></th>
					<th><?php esc_html_e( 'Kalendář', 'product-reservation-calendar' ); ?></th>
					<th><?php esc_html_e( 'Zákazník', 'product-reservation-calendar' ); ?></th>
					<th><?php esc_html_e( 'E-mail', 'product-reservation-calendar' ); ?></th>
					<th><?php esc_html_e( 'Telefon', 'product-reservation-calendar' ); ?></th>
					<th><?php esc_html_e( 'Stav', 'product-reservation-calendar' ); ?></th>
					<th><?php esc_html_e( 'Akce', 'product-reservation-calendar' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $bookings as $booking ) : ?>
				<tr>
					<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $booking['booking_date'] ) ) ); ?></td>
					<td><?php echo esc_html( substr( $booking['time_start'], 0, 5 ) . ' – ' . substr( $booking['time_end'], 0, 5 ) ); ?></td>
					<td><?php echo esc_html( $booking['calendar_name'] ?? '#' . $booking['calendar_id'] ); ?></td>
					<td><?php echo esc_html( $booking['customer_name'] ); ?></td>
					<td><a href="mailto:<?php echo esc_attr( $booking['customer_email'] ); ?>"><?php echo esc_html( $booking['customer_email'] ); ?></a></td>
					<td><?php echo esc_html( $booking['customer_phone'] ?: '—' ); ?></td>
					<td>
						<span class="prc-status prc-status-<?php echo esc_attr( $booking['status'] ); ?>">
							<?php echo esc_html( $booking['status'] === 'cancelled' ? __( 'Zrušeno', 'product-reservation-calendar' ) : __( 'Potvrzeno', 'product-reservation-calendar' ) ); ?>
						</span>
					</td>
					<td>
						<?php if ( $booking['status'] !== 'cancelled' ) : ?>
						<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=prc-bookings&prc_booking_action=cancel&booking_id=' . $booking['id'] ), 'prc_cancel_booking_' . $booking['id'] ) ); ?>" class="button button-small"><?php esc_html_e( 'Zrušit', 'product-reservation-calendar' ); ?></a>
						<?php endif; ?>
						<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=prc-bookings&prc_booking_action=delete&booking_id=' . $booking['id'] ), 'prc_delete_booking_' . $booking['id'] ) ); ?>" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Opravdu smazat?', 'product-reservation-calendar' ); ?>');"><?php esc_html_e( 'Smazat', 'product-reservation-calendar' ); ?></a>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>

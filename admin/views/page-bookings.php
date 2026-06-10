<?php
/**
 * Admin Bookings Page.
 *
 * @package AdvancedAppointmentBooking
 *
 * Variables: $bookings array, $status string
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap aab-admin-wrap">
	<h1 class="aab-admin-heading"><?php esc_html_e( 'All Bookings', 'advanced-appointment-booking' ); ?></h1>

	<!-- Filter tabs -->
	<div class="aab-filter-tabs">
		<?php
		$statuses = array(
			''          => __( 'All', 'advanced-appointment-booking' ),
			'pending'   => __( 'Pending', 'advanced-appointment-booking' ),
			'confirmed' => __( 'Confirmed', 'advanced-appointment-booking' ),
			'completed' => __( 'Completed', 'advanced-appointment-booking' ),
			'cancelled' => __( 'Cancelled', 'advanced-appointment-booking' ),
		);
		foreach ( $statuses as $s => $label ) :
			$active = ( $status === $s ) ? 'aab-tab-active' : '';
			$url    = add_query_arg( array( 'page' => 'aab-bookings', 'status' => $s ), admin_url( 'admin.php' ) );
			?>
			<a class="aab-tab <?php echo esc_attr( $active ); ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</div>

	<?php if ( empty( $bookings ) ) : ?>
		<div class="aab-card"><p><?php esc_html_e( 'No bookings found.', 'advanced-appointment-booking' ); ?></p></div>
	<?php else : ?>
		<table class="wp-list-table widefat striped aab-bookings-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Ref', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Service', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Date', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Time', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Customer', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Status', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'advanced-appointment-booking' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $bookings as $booking ) :
					$customer = $booking['customer_data'];
					$name     = $customer['full_name'] ?? $customer['name'] ?? '—';
					$email    = $customer['email'] ?? '—';
					?>
					<tr data-booking-id="<?php echo esc_attr( $booking['id'] ); ?>">
						<td><code><?php echo esc_html( $booking['booking_ref'] ); ?></code></td>
						<td><?php echo esc_html( $booking['service_name'] ); ?></td>
						<td><?php echo esc_html( AAB_Helpers::format_date( $booking['appointment_date'] ) ); ?></td>
						<td><?php echo esc_html( AAB_Helpers::format_time( $booking['appointment_time'] ) ); ?></td>
						<td>
							<?php echo esc_html( $name ); ?><br>
							<small><?php echo esc_html( $email ); ?></small>
						</td>
						<td>
							<select class="aab-status-select" data-id="<?php echo esc_attr( $booking['id'] ); ?>">
								<?php foreach ( array( 'pending', 'confirmed', 'completed', 'cancelled' ) as $s ) : ?>
									<option value="<?php echo esc_attr( $s ); ?>" <?php selected( $booking['status'], $s ); ?>>
										<?php echo esc_html( ucfirst( $s ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
						<td>
							<button class="button button-small aab-view-booking"
								data-booking="<?php echo esc_attr( wp_json_encode( $booking ) ); ?>">
								<?php esc_html_e( 'View', 'advanced-appointment-booking' ); ?>
							</button>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<!-- Booking Detail Modal -->
	<div id="aab-booking-modal" class="aab-modal" style="display:none;">
		<div class="aab-modal-overlay"></div>
		<div class="aab-modal-content">
			<button class="aab-modal-close" aria-label="<?php esc_attr_e( 'Close', 'advanced-appointment-booking' ); ?>">×</button>
			<h2><?php esc_html_e( 'Booking Details', 'advanced-appointment-booking' ); ?></h2>
			<div id="aab-booking-detail"></div>
		</div>
	</div>
</div>

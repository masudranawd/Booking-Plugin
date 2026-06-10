<?php
/**
 * Admin Dashboard Page.
 *
 * @package AdvancedAppointmentBooking
 *
 * Variables available:
 *   $total   int  – total bookings
 *   $pending int  – pending bookings
 *   $today   int  – today's bookings
 *   $recent  array – last 10 bookings
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap aab-admin-wrap">
	<h1 class="aab-admin-heading">
		<?php esc_html_e( '📅 Appointment Booking — Dashboard', 'advanced-appointment-booking' ); ?>
	</h1>

	<!-- Stats -->
	<div class="aab-stats-grid">
		<div class="aab-stat-card">
			<span class="aab-stat-number"><?php echo esc_html( $total ); ?></span>
			<span class="aab-stat-label"><?php esc_html_e( 'Total Bookings', 'advanced-appointment-booking' ); ?></span>
		</div>
		<div class="aab-stat-card aab-stat-pending">
			<span class="aab-stat-number"><?php echo esc_html( $pending ); ?></span>
			<span class="aab-stat-label"><?php esc_html_e( 'Pending', 'advanced-appointment-booking' ); ?></span>
		</div>
		<div class="aab-stat-card aab-stat-today">
			<span class="aab-stat-number"><?php echo esc_html( $today ); ?></span>
			<span class="aab-stat-label"><?php esc_html_e( "Today's Bookings", 'advanced-appointment-booking' ); ?></span>
		</div>
	</div>

	<!-- Recent Bookings -->
	<div class="aab-card">
		<h2><?php esc_html_e( 'Recent Bookings', 'advanced-appointment-booking' ); ?></h2>
		<?php if ( empty( $recent ) ) : ?>
			<p><?php esc_html_e( 'No bookings yet. Share your booking widget to get started!', 'advanced-appointment-booking' ); ?></p>
		<?php else : ?>
			<table class="wp-list-table widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Ref', 'advanced-appointment-booking' ); ?></th>
						<th><?php esc_html_e( 'Service', 'advanced-appointment-booking' ); ?></th>
						<th><?php esc_html_e( 'Date', 'advanced-appointment-booking' ); ?></th>
						<th><?php esc_html_e( 'Time', 'advanced-appointment-booking' ); ?></th>
						<th><?php esc_html_e( 'Status', 'advanced-appointment-booking' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $recent as $booking ) : ?>
						<tr>
							<td><code><?php echo esc_html( $booking['booking_ref'] ); ?></code></td>
							<td><?php echo esc_html( $booking['service_name'] ); ?></td>
							<td><?php echo esc_html( AAB_Helpers::format_date( $booking['appointment_date'] ) ); ?></td>
							<td><?php echo esc_html( AAB_Helpers::format_time( $booking['appointment_time'] ) ); ?></td>
							<td><span class="aab-status-badge aab-status-<?php echo esc_attr( $booking['status'] ); ?>"><?php echo esc_html( ucfirst( $booking['status'] ) ); ?></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=aab-bookings' ) ); ?>"><?php esc_html_e( 'View all bookings →', 'advanced-appointment-booking' ); ?></a></p>
		<?php endif; ?>
	</div>

	<!-- Quick Start -->
	<div class="aab-card">
		<h2><?php esc_html_e( 'Quick Start', 'advanced-appointment-booking' ); ?></h2>
		<ol>
			<li><?php printf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=aab-services' ) ), esc_html__( '1. Add your services', 'advanced-appointment-booking' ) ); ?></li>
			<li><?php printf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=aab-form-fields' ) ), esc_html__( '2. Configure your booking form fields', 'advanced-appointment-booking' ) ); ?></li>
			<li><?php printf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=aab-settings' ) ), esc_html__( '3. Configure your settings', 'advanced-appointment-booking' ) ); ?></li>
			<li><?php esc_html_e( '4. Add the "Advanced Appointment Booking" widget in Elementor to any page', 'advanced-appointment-booking' ); ?></li>
		</ol>
	</div>
</div>

<?php
/**
 * Admin Services Page.
 *
 * @package AdvancedAppointmentBooking
 *
 * Variables: $services array
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap aab-admin-wrap">
	<h1 class="aab-admin-heading">
		<?php esc_html_e( 'Services', 'advanced-appointment-booking' ); ?>
		<button class="button button-primary aab-open-service-modal" data-id="0">
			<?php esc_html_e( '+ Add Service', 'advanced-appointment-booking' ); ?>
		</button>
	</h1>

	<?php if ( empty( $services ) ) : ?>
		<div class="aab-card">
			<p><?php esc_html_e( 'No services yet. Add your first service to get started.', 'advanced-appointment-booking' ); ?></p>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Name', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Category', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Duration', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Price', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Status', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'advanced-appointment-booking' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $services as $service ) : ?>
					<tr>
						<td>
							<span class="aab-color-dot" style="background:<?php echo esc_attr( $service['color'] ); ?>"></span>
							<strong><?php echo esc_html( $service['name'] ); ?></strong>
							<?php if ( $service['description'] ) : ?>
								<br><small><?php echo esc_html( wp_trim_words( $service['description'], 10 ) ); ?></small>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $service['category'] ); ?></td>
						<td><?php echo esc_html( AAB_Helpers::format_duration( (int) $service['duration'] ) ); ?></td>
						<td><?php echo esc_html( AAB_Helpers::format_price( (float) $service['price'] ) ); ?></td>
						<td>
							<span class="aab-status-badge <?php echo $service['is_active'] ? 'aab-status-confirmed' : 'aab-status-cancelled'; ?>">
								<?php echo $service['is_active'] ? esc_html__( 'Active', 'advanced-appointment-booking' ) : esc_html__( 'Inactive', 'advanced-appointment-booking' ); ?>
							</span>
						</td>
						<td>
							<button class="button button-small aab-open-service-modal"
								data-id="<?php echo esc_attr( $service['id'] ); ?>"
								data-service="<?php echo esc_attr( wp_json_encode( $service ) ); ?>">
								<?php esc_html_e( 'Edit', 'advanced-appointment-booking' ); ?>
							</button>
							<button class="button button-small aab-delete-service"
								data-id="<?php echo esc_attr( $service['id'] ); ?>">
								<?php esc_html_e( 'Delete', 'advanced-appointment-booking' ); ?>
							</button>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<!-- Service Modal -->
	<div id="aab-service-modal" class="aab-modal" style="display:none;">
		<div class="aab-modal-overlay"></div>
		<div class="aab-modal-content">
			<button class="aab-modal-close">×</button>
			<h2 id="aab-service-modal-title"><?php esc_html_e( 'Add Service', 'advanced-appointment-booking' ); ?></h2>
			<form id="aab-service-form">
				<input type="hidden" name="id" id="aab-service-id" value="0">
				<div class="aab-form-row">
					<label for="aab-svc-name"><?php esc_html_e( 'Service Name *', 'advanced-appointment-booking' ); ?></label>
					<input type="text" id="aab-svc-name" name="name" required>
				</div>
				<div class="aab-form-row">
					<label for="aab-svc-category"><?php esc_html_e( 'Category', 'advanced-appointment-booking' ); ?></label>
					<input type="text" id="aab-svc-category" name="category">
				</div>
				<div class="aab-form-row">
					<label for="aab-svc-description"><?php esc_html_e( 'Description', 'advanced-appointment-booking' ); ?></label>
					<textarea id="aab-svc-description" name="description" rows="3"></textarea>
				</div>
				<div class="aab-form-row aab-form-row-2col">
					<div>
						<label for="aab-svc-duration"><?php esc_html_e( 'Duration (minutes)', 'advanced-appointment-booking' ); ?></label>
						<input type="number" id="aab-svc-duration" name="duration" value="60" min="5" step="5">
					</div>
					<div>
						<label for="aab-svc-price"><?php esc_html_e( 'Price', 'advanced-appointment-booking' ); ?></label>
						<input type="number" id="aab-svc-price" name="price" value="0" min="0" step="0.01">
					</div>
				</div>
				<div class="aab-form-row">
					<label for="aab-svc-color"><?php esc_html_e( 'Color', 'advanced-appointment-booking' ); ?></label>
					<input type="color" id="aab-svc-color" name="color" value="#4F46E5">
				</div>
				<div class="aab-form-actions">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Service', 'advanced-appointment-booking' ); ?></button>
					<button type="button" class="button aab-modal-close"><?php esc_html_e( 'Cancel', 'advanced-appointment-booking' ); ?></button>
				</div>
			</form>
		</div>
	</div>
</div>

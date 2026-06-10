<?php
/**
 * Admin Form Fields Page.
 *
 * @package AdvancedAppointmentBooking
 *
 * Variables: $fields array
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap aab-admin-wrap">
	<h1 class="aab-admin-heading">
		<?php esc_html_e( 'Form Fields', 'advanced-appointment-booking' ); ?>
		<button class="button button-primary aab-open-field-modal" data-id="0">
			<?php esc_html_e( '+ Add Field', 'advanced-appointment-booking' ); ?>
		</button>
	</h1>

	<p class="description">
		<?php esc_html_e( 'Drag rows to reorder fields. All changes are applied to the frontend booking form immediately.', 'advanced-appointment-booking' ); ?>
	</p>

	<?php if ( empty( $fields ) ) : ?>
		<div class="aab-card">
			<p><?php esc_html_e( 'No form fields configured yet.', 'advanced-appointment-booking' ); ?></p>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat striped" id="aab-fields-table">
			<thead>
				<tr>
					<th style="width:30px;"></th>
					<th><?php esc_html_e( 'Label', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Key', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Type', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Required', 'advanced-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'advanced-appointment-booking' ); ?></th>
				</tr>
			</thead>
			<tbody id="aab-fields-sortable">
				<?php foreach ( $fields as $field ) : ?>
					<tr data-id="<?php echo esc_attr( $field['id'] ); ?>">
						<td class="aab-drag-handle" title="<?php esc_attr_e( 'Drag to reorder', 'advanced-appointment-booking' ); ?>">⠿</td>
						<td><strong><?php echo esc_html( $field['label'] ); ?></strong></td>
						<td><code><?php echo esc_html( $field['field_key'] ); ?></code></td>
						<td><?php echo esc_html( ucfirst( $field['field_type'] ) ); ?></td>
						<td>
							<?php echo $field['is_required']
								? '<span class="aab-badge aab-badge-yes">' . esc_html__( 'Yes', 'advanced-appointment-booking' ) . '</span>'
								: '<span class="aab-badge aab-badge-no">' . esc_html__( 'No', 'advanced-appointment-booking' ) . '</span>';
							?>
						</td>
						<td>
							<button class="button button-small aab-open-field-modal"
								data-id="<?php echo esc_attr( $field['id'] ); ?>"
								data-field="<?php echo esc_attr( wp_json_encode( $field ) ); ?>">
								<?php esc_html_e( 'Edit', 'advanced-appointment-booking' ); ?>
							</button>
							<button class="button button-small aab-delete-field"
								data-id="<?php echo esc_attr( $field['id'] ); ?>">
								<?php esc_html_e( 'Delete', 'advanced-appointment-booking' ); ?>
							</button>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<!-- Field Modal -->
	<div id="aab-field-modal" class="aab-modal" style="display:none;">
		<div class="aab-modal-overlay"></div>
		<div class="aab-modal-content">
			<button class="aab-modal-close">×</button>
			<h2 id="aab-field-modal-title"><?php esc_html_e( 'Add Form Field', 'advanced-appointment-booking' ); ?></h2>
			<form id="aab-field-form">
				<input type="hidden" name="id" id="aab-field-id" value="0">

				<div class="aab-form-row">
					<label for="aab-fld-label"><?php esc_html_e( 'Field Label *', 'advanced-appointment-booking' ); ?></label>
					<input type="text" id="aab-fld-label" name="label" required>
				</div>

				<div class="aab-form-row">
					<label for="aab-fld-key"><?php esc_html_e( 'Field Key *', 'advanced-appointment-booking' ); ?></label>
					<input type="text" id="aab-fld-key" name="field_key" required pattern="[a-z0-9_]+" placeholder="e.g. phone_number">
					<p class="description"><?php esc_html_e( 'Lowercase letters, numbers, underscores only. Auto-generated from label if left blank.', 'advanced-appointment-booking' ); ?></p>
				</div>

				<div class="aab-form-row aab-form-row-2col">
					<div>
						<label for="aab-fld-type"><?php esc_html_e( 'Field Type', 'advanced-appointment-booking' ); ?></label>
						<select id="aab-fld-type" name="field_type">
							<option value="text"><?php esc_html_e( 'Text', 'advanced-appointment-booking' ); ?></option>
							<option value="email"><?php esc_html_e( 'Email', 'advanced-appointment-booking' ); ?></option>
							<option value="tel"><?php esc_html_e( 'Phone', 'advanced-appointment-booking' ); ?></option>
							<option value="number"><?php esc_html_e( 'Number', 'advanced-appointment-booking' ); ?></option>
							<option value="textarea"><?php esc_html_e( 'Textarea', 'advanced-appointment-booking' ); ?></option>
							<option value="select"><?php esc_html_e( 'Select / Dropdown', 'advanced-appointment-booking' ); ?></option>
							<option value="radio"><?php esc_html_e( 'Radio Buttons', 'advanced-appointment-booking' ); ?></option>
							<option value="checkbox"><?php esc_html_e( 'Checkboxes', 'advanced-appointment-booking' ); ?></option>
							<option value="date"><?php esc_html_e( 'Date', 'advanced-appointment-booking' ); ?></option>
						</select>
					</div>
					<div>
						<label for="aab-fld-sort"><?php esc_html_e( 'Sort Order', 'advanced-appointment-booking' ); ?></label>
						<input type="number" id="aab-fld-sort" name="sort_order" value="0" min="0">
					</div>
				</div>

				<div class="aab-form-row">
					<label for="aab-fld-placeholder"><?php esc_html_e( 'Placeholder', 'advanced-appointment-booking' ); ?></label>
					<input type="text" id="aab-fld-placeholder" name="placeholder">
				</div>

				<div class="aab-form-row aab-field-options-row" style="display:none;">
					<label for="aab-fld-options"><?php esc_html_e( 'Options (one per line)', 'advanced-appointment-booking' ); ?></label>
					<textarea id="aab-fld-options" name="options" rows="5" placeholder="<?php esc_attr_e( "Option 1\nOption 2\nOption 3", 'advanced-appointment-booking' ); ?>"></textarea>
				</div>

				<div class="aab-form-row">
					<label>
						<input type="checkbox" id="aab-fld-required" name="is_required" value="1">
						<?php esc_html_e( 'This field is required', 'advanced-appointment-booking' ); ?>
					</label>
				</div>

				<div class="aab-form-actions">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Field', 'advanced-appointment-booking' ); ?></button>
					<button type="button" class="button aab-modal-close"><?php esc_html_e( 'Cancel', 'advanced-appointment-booking' ); ?></button>
				</div>
			</form>
		</div>
	</div>
</div>

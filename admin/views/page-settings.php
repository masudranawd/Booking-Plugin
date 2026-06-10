<?php
/**
 * Admin Settings Page.
 *
 * @package AdvancedAppointmentBooking
 *
 * Variables: $flags array, $style array, $general array, $email array
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap aab-admin-wrap">
	<h1 class="aab-admin-heading"><?php esc_html_e( 'Settings', 'advanced-appointment-booking' ); ?></h1>

	<div class="aab-settings-tabs">
		<button class="aab-settings-tab is-active" data-tab="general"><?php esc_html_e( 'General', 'advanced-appointment-booking' ); ?></button>
		<button class="aab-settings-tab" data-tab="style"><?php esc_html_e( 'Default Style', 'advanced-appointment-booking' ); ?></button>
		<button class="aab-settings-tab" data-tab="flags"><?php esc_html_e( 'Feature Flags', 'advanced-appointment-booking' ); ?></button>
		<button class="aab-settings-tab" data-tab="email"><?php esc_html_e( 'Email', 'advanced-appointment-booking' ); ?></button>
	</div>

	<!-- General -->
	<div class="aab-settings-panel is-active" data-panel="general">
		<div class="aab-card">
			<form class="aab-settings-form" data-section="general">
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Time Slot Interval', 'advanced-appointment-booking' ); ?></th>
						<td>
							<select name="time_slot_interval">
								<?php foreach ( array( 15, 30, 45, 60 ) as $interval ) : ?>
									<option value="<?php echo esc_attr( $interval ); ?>" <?php selected( $general['time_slot_interval'] ?? 30, $interval ); ?>>
										<?php echo esc_html( $interval ); ?> <?php esc_html_e( 'minutes', 'advanced-appointment-booking' ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Currency', 'advanced-appointment-booking' ); ?></th>
						<td>
							<input type="text" name="currency" value="<?php echo esc_attr( $general['currency'] ?? 'USD' ); ?>" style="width:80px;">
							<input type="text" name="currency_symbol" value="<?php echo esc_attr( $general['currency_symbol'] ?? '$' ); ?>" style="width:50px;" placeholder="$">
							<p class="description"><?php esc_html_e( 'Currency code (e.g. USD) and symbol (e.g. $).', 'advanced-appointment-booking' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Admin Email', 'advanced-appointment-booking' ); ?></th>
						<td>
							<input type="email" name="admin_email" value="<?php echo esc_attr( $general['admin_email'] ?? get_option( 'admin_email' ) ); ?>" class="regular-text">
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Success Message', 'advanced-appointment-booking' ); ?></th>
						<td>
							<textarea name="success_message" rows="3" class="large-text"><?php echo esc_textarea( $general['success_message'] ?? '' ); ?></textarea>
						</td>
					</tr>
				</table>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save General Settings', 'advanced-appointment-booking' ); ?></button></p>
				<div class="aab-save-status"></div>
			</form>
		</div>
	</div>

	<!-- Style -->
	<div class="aab-settings-panel" data-panel="style">
		<div class="aab-card">
			<p class="description"><?php esc_html_e( 'These are the default styles used when the widget is embedded outside Elementor, or as fallback values inside Elementor.', 'advanced-appointment-booking' ); ?></p>
			<form class="aab-settings-form" data-section="style">
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Theme', 'advanced-appointment-booking' ); ?></th>
						<td>
							<select name="theme">
								<option value="modern_blue" <?php selected( $style['theme'] ?? '', 'modern_blue' ); ?>><?php esc_html_e( 'Modern Blue (SaaS)', 'advanced-appointment-booking' ); ?></option>
								<option value="minimal_white" <?php selected( $style['theme'] ?? '', 'minimal_white' ); ?>><?php esc_html_e( 'Minimal White', 'advanced-appointment-booking' ); ?></option>
								<option value="green_clinic" <?php selected( $style['theme'] ?? '', 'green_clinic' ); ?>><?php esc_html_e( 'Green Clinic', 'advanced-appointment-booking' ); ?></option>
								<option value="dark_mode" <?php selected( $style['theme'] ?? '', 'dark_mode' ); ?>><?php esc_html_e( 'Dark Mode Pro', 'advanced-appointment-booking' ); ?></option>
								<option value="custom" <?php selected( $style['theme'] ?? '', 'custom' ); ?>><?php esc_html_e( 'Custom Brand', 'advanced-appointment-booking' ); ?></option>
							</select>
						</td>
					</tr>
					<?php
					$color_fields = array(
						'primary_color'    => __( 'Primary Color', 'advanced-appointment-booking' ),
						'secondary_color'  => __( 'Secondary Color', 'advanced-appointment-booking' ),
						'background_color' => __( 'Background Color', 'advanced-appointment-booking' ),
						'text_color'       => __( 'Text Color', 'advanced-appointment-booking' ),
					);
					foreach ( $color_fields as $key => $label ) : ?>
						<tr>
							<th><?php echo esc_html( $label ); ?></th>
							<td><input type="color" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $style[ $key ] ?? '#000000' ); ?>"></td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<th><?php esc_html_e( 'Border Radius', 'advanced-appointment-booking' ); ?></th>
						<td><input type="text" name="border_radius" value="<?php echo esc_attr( $style['border_radius'] ?? '12px' ); ?>" style="width:80px;"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Button Style', 'advanced-appointment-booking' ); ?></th>
						<td>
							<select name="button_style">
								<option value="rounded" <?php selected( $style['button_style'] ?? '', 'rounded' ); ?>><?php esc_html_e( 'Rounded', 'advanced-appointment-booking' ); ?></option>
								<option value="square" <?php selected( $style['button_style'] ?? '', 'square' ); ?>><?php esc_html_e( 'Square', 'advanced-appointment-booking' ); ?></option>
								<option value="pill" <?php selected( $style['button_style'] ?? '', 'pill' ); ?>><?php esc_html_e( 'Pill', 'advanced-appointment-booking' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Font Family', 'advanced-appointment-booking' ); ?></th>
						<td><input type="text" name="font_family" value="<?php echo esc_attr( $style['font_family'] ?? 'Inter' ); ?>" class="regular-text"></td>
					</tr>
				</table>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save Style Settings', 'advanced-appointment-booking' ); ?></button></p>
				<div class="aab-save-status"></div>
			</form>
		</div>
	</div>

	<!-- Feature Flags -->
	<div class="aab-settings-panel" data-panel="flags">
		<div class="aab-card">
			<form class="aab-settings-form" data-section="flags">
				<table class="form-table">
					<?php
					$flag_labels = array(
						'service_filter'      => array( __( 'Service Filter / Search', 'advanced-appointment-booking' ), __( 'Show a search box on the service selection step.', 'advanced-appointment-booking' ) ),
						'email_notification'  => array( __( 'Email Notifications', 'advanced-appointment-booking' ), __( 'Send confirmation emails to admin and customer.', 'advanced-appointment-booking' ) ),
						'sms_notification'    => array( __( 'SMS Notifications', 'advanced-appointment-booking' ), __( 'Send SMS notifications (requires additional integration).', 'advanced-appointment-booking' ) ),
						'multi_service'       => array( __( 'Multi-Service Booking', 'advanced-appointment-booking' ), __( 'Allow customers to book multiple services at once.', 'advanced-appointment-booking' ) ),
						'payment_integration' => array( __( 'Payment Integration', 'advanced-appointment-booking' ), __( 'Enable payment collection at booking (requires payment gateway).', 'advanced-appointment-booking' ) ),
					);
					foreach ( $flag_labels as $key => list( $label, $desc ) ) : ?>
						<tr>
							<th><?php echo esc_html( $label ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $key ); ?>" value="1" <?php checked( ! empty( $flags[ $key ] ) ); ?>>
									<?php esc_html_e( 'Enabled', 'advanced-appointment-booking' ); ?>
								</label>
								<p class="description"><?php echo esc_html( $desc ); ?></p>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save Feature Flags', 'advanced-appointment-booking' ); ?></button></p>
				<div class="aab-save-status"></div>
			</form>
		</div>
	</div>

	<!-- Email -->
	<div class="aab-settings-panel" data-panel="email">
		<div class="aab-card">
			<p class="description">
				<?php esc_html_e( 'Available placeholders: {service_name}, {date}, {time}, {duration}, {price}, {booking_ref}, {customer_name}, {site_name}', 'advanced-appointment-booking' ); ?>
			</p>
			<form class="aab-settings-form" data-section="email">
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'From Name', 'advanced-appointment-booking' ); ?></th>
						<td><input type="text" name="from_name" value="<?php echo esc_attr( $email['from_name'] ?? get_bloginfo( 'name' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'From Email', 'advanced-appointment-booking' ); ?></th>
						<td><input type="email" name="from_email" value="<?php echo esc_attr( $email['from_email'] ?? get_option( 'admin_email' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Admin Email Subject', 'advanced-appointment-booking' ); ?></th>
						<td><input type="text" name="admin_subject" value="<?php echo esc_attr( $email['admin_subject'] ?? '[New Booking] {service_name} on {date}' ); ?>" class="large-text"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Customer Email Subject', 'advanced-appointment-booking' ); ?></th>
						<td><input type="text" name="customer_subject" value="<?php echo esc_attr( $email['customer_subject'] ?? 'Your Booking Confirmation – {service_name}' ); ?>" class="large-text"></td>
					</tr>
				</table>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save Email Settings', 'advanced-appointment-booking' ); ?></button></p>
				<div class="aab-save-status"></div>
			</form>
		</div>
	</div>
</div>

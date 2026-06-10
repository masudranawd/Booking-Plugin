<?php
/**
 * Email notification handler.
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends HTML email notifications to both the admin and the customer
 * when a new booking is created.
 */
class AAB_Email_Notification {

	/** @var AAB_Settings_Manager */
	private AAB_Settings_Manager $settings;

	/** @var AAB_Services_Manager */
	private AAB_Services_Manager $services;

	public function __construct() {
		$this->settings = new AAB_Settings_Manager();
		$this->services = new AAB_Services_Manager();
	}

	/**
	 * Send admin + customer emails for a new booking.
	 *
	 * @param array $booking Booking row with customer_data decoded.
	 */
	public function send_booking_notifications( array $booking ): void {
		$service = $this->services->get_service( (int) $booking['service_id'] );
		if ( ! $service ) {
			return;
		}

		$placeholders = $this->build_placeholders( $booking, $service );

		$this->send_admin_email( $placeholders, $booking );
		$this->send_customer_email( $placeholders, $booking );
	}

	// -------------------------------------------------------------------------
	// Admin email
	// -------------------------------------------------------------------------

	private function send_admin_email( array $placeholders, array $booking ): void {
		$cfg          = $this->settings->get( 'email', array() );
		$admin_email  = $this->settings->get_value( 'general', 'admin_email', get_option( 'admin_email' ) );
		$subject      = AAB_Helpers::interpolate( $cfg['admin_subject'] ?? '[New Booking] {service_name} on {date}', $placeholders );
		$body         = $this->build_admin_body( $placeholders, $booking );

		$this->send( $admin_email, $subject, $body, $cfg );
	}

	private function build_admin_body( array $p, array $booking ): string {
		$customer_rows = '';
		if ( is_array( $booking['customer_data'] ) ) {
			foreach ( $booking['customer_data'] as $key => $value ) {
				$label         = ucwords( str_replace( '_', ' ', $key ) );
				$display_value = is_array( $value ) ? implode( ', ', $value ) : $value;
				$customer_rows .= "<tr><td style='padding:6px 12px;color:#6B7280;'>{$label}</td><td style='padding:6px 12px;font-weight:600;'>" . esc_html( $display_value ) . '</td></tr>';
			}
		}

		return $this->wrap_email(
			'<h2 style="margin:0 0 16px;color:#111827;">📅 New Appointment Booking</h2>
			<p>A new booking has been submitted. Reference: <strong>' . esc_html( $p['booking_ref'] ) . '</strong></p>
			<table style="width:100%;border-collapse:collapse;">
			<tr><td style="padding:6px 12px;color:#6B7280;">Service</td><td style="padding:6px 12px;font-weight:600;">' . esc_html( $p['service_name'] ) . '</td></tr>
			<tr><td style="padding:6px 12px;color:#6B7280;">Date &amp; Time</td><td style="padding:6px 12px;font-weight:600;">' . esc_html( $p['date'] ) . ' at ' . esc_html( $p['time'] ) . '</td></tr>
			<tr><td style="padding:6px 12px;color:#6B7280;">Duration</td><td style="padding:6px 12px;">' . esc_html( $p['duration'] ) . '</td></tr>
			<tr><td style="padding:6px 12px;color:#6B7280;">Price</td><td style="padding:6px 12px;">' . esc_html( $p['price'] ) . '</td></tr>
			' . $customer_rows . '
			</table>'
		);
	}

	// -------------------------------------------------------------------------
	// Customer email
	// -------------------------------------------------------------------------

	private function send_customer_email( array $placeholders, array $booking ): void {
		$cfg            = $this->settings->get( 'email', array() );
		$customer_email = $booking['customer_data']['email'] ?? '';

		if ( ! is_email( $customer_email ) ) {
			return;
		}

		$subject = AAB_Helpers::interpolate( $cfg['customer_subject'] ?? 'Your Booking Confirmation – {service_name}', $placeholders );
		$body    = $this->build_customer_body( $placeholders );

		$this->send( $customer_email, $subject, $body, $cfg );
	}

	private function build_customer_body( array $p ): string {
		$name = $p['customer_name'] ?? __( 'there', 'advanced-appointment-booking' );

		return $this->wrap_email(
			'<h2 style="margin:0 0 16px;color:#111827;">✅ Booking Confirmed!</h2>
			<p>Hi ' . esc_html( $name ) . ', your appointment has been booked successfully.</p>
			<div style="background:#F9FAFB;border-radius:12px;padding:20px;margin:20px 0;">
			<p style="margin:0 0 8px;"><strong>Service:</strong> ' . esc_html( $p['service_name'] ) . '</p>
			<p style="margin:0 0 8px;"><strong>Date:</strong> ' . esc_html( $p['date'] ) . '</p>
			<p style="margin:0 0 8px;"><strong>Time:</strong> ' . esc_html( $p['time'] ) . '</p>
			<p style="margin:0 0 8px;"><strong>Duration:</strong> ' . esc_html( $p['duration'] ) . '</p>
			<p style="margin:0;"><strong>Reference:</strong> ' . esc_html( $p['booking_ref'] ) . '</p>
			</div>
			<p>Please arrive a few minutes early. If you need to reschedule or cancel, please contact us.</p>'
		);
	}

	// -------------------------------------------------------------------------
	// Shared helpers
	// -------------------------------------------------------------------------

	private function build_placeholders( array $booking, array $service ): array {
		return array(
			'service_name' => $service['name'],
			'date'         => AAB_Helpers::format_date( $booking['appointment_date'] ),
			'time'         => AAB_Helpers::format_time( $booking['appointment_time'] ),
			'duration'     => AAB_Helpers::format_duration( (int) $service['duration'] ),
			'price'        => AAB_Helpers::format_price( (float) $service['price'] ),
			'booking_ref'  => $booking['booking_ref'],
			'customer_name'=> $booking['customer_data']['full_name'] ?? ( $booking['customer_data']['name'] ?? '' ),
			'site_name'    => get_bloginfo( 'name' ),
		);
	}

	private function send( string $to, string $subject, string $body, array $cfg ): void {
		$from_name  = $cfg['from_name'] ?? get_bloginfo( 'name' );
		$from_email = $cfg['from_email'] ?? get_option( 'admin_email' );

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			"From: {$from_name} <{$from_email}>",
		);

		wp_mail( $to, $subject, $body, $headers );
	}

	private function wrap_email( string $content ): string {
		$site    = get_bloginfo( 'name' );
		$site_url = home_url();
		return '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:Arial,sans-serif;background:#F3F4F6;margin:0;padding:20px;">
		<div style="max-width:600px;margin:0 auto;background:#FFFFFF;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.08);">
		<div style="background:#4F46E5;padding:24px 32px;">
		<h1 style="margin:0;color:#FFFFFF;font-size:20px;">' . esc_html( $site ) . '</h1>
		</div>
		<div style="padding:32px;">' . $content . '</div>
		<div style="background:#F9FAFB;padding:16px 32px;text-align:center;color:#9CA3AF;font-size:13px;">
		<a href="' . esc_url( $site_url ) . '" style="color:#4F46E5;">' . esc_html( $site ) . '</a>
		</div>
		</div></body></html>';
	}
}

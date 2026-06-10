<?php
/**
 * REST API controller.
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and handles all REST API routes for the plugin.
 *
 * Namespace: aab/v1
 *
 * Routes:
 *   GET  /services                  – list active services
 *   GET  /slots?service_id=&date=   – get available slots
 *   POST /bookings                  – create a booking
 *   GET  /form-fields               – get dynamic form fields
 *   GET  /settings/style            – get style config (for frontend)
 */
class AAB_REST_API {

	private const NAMESPACE = 'aab/v1';

	/** @var AAB_Services_Manager */
	private static AAB_Services_Manager $services;

	/** @var AAB_Bookings_Manager */
	private static AAB_Bookings_Manager $bookings;

	/** @var AAB_Form_Engine */
	private static AAB_Form_Engine $form_engine;

	/** @var AAB_Settings_Manager */
	private static AAB_Settings_Manager $settings;

	/**
	 * Register all REST routes.
	 */
	public static function register_routes(): void {
		// Lazy-init managers.
		self::$services    = new AAB_Services_Manager();
		self::$bookings    = new AAB_Bookings_Manager();
		self::$form_engine = new AAB_Form_Engine();
		self::$settings    = new AAB_Settings_Manager();

		// Services.
		register_rest_route(
			self::NAMESPACE,
			'/services',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( static::class, 'get_services' ),
				'permission_callback' => '__return_true',
			)
		);

		// Available slots.
		register_rest_route(
			self::NAMESPACE,
			'/slots',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( static::class, 'get_slots' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'service_id' => array(
						'required'          => true,
						'validate_callback' => fn( $v ) => is_numeric( $v ) && $v > 0,
						'sanitize_callback' => 'absint',
					),
					'date'       => array(
						'required'          => true,
						'validate_callback' => fn( $v ) => (bool) \DateTime::createFromFormat( 'Y-m-d', $v ),
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// Form fields.
		register_rest_route(
			self::NAMESPACE,
			'/form-fields',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( static::class, 'get_form_fields' ),
				'permission_callback' => '__return_true',
			)
		);

		// Create booking.
		register_rest_route(
			self::NAMESPACE,
			'/bookings',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( static::class, 'create_booking' ),
				'permission_callback' => '__return_true',
			)
		);

		// Style settings (public – no sensitive data).
		register_rest_route(
			self::NAMESPACE,
			'/settings/style',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( static::class, 'get_style' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	// -------------------------------------------------------------------------
	// Handlers
	// -------------------------------------------------------------------------

	/**
	 * GET /services
	 */
	public static function get_services( WP_REST_Request $request ): WP_REST_Response {
		$category = sanitize_text_field( $request->get_param( 'category' ) ?? '' );
		$grouped  = (bool) $request->get_param( 'grouped' );

		if ( $grouped ) {
			$data = self::$services->get_services_grouped();
		} else {
			$data = self::$services->get_services( $category );
		}

		return AAB_Helpers::rest_success( $data );
	}

	/**
	 * GET /slots?service_id=&date=
	 */
	public static function get_slots( WP_REST_Request $request ): WP_REST_Response {
		$service_id = (int) $request->get_param( 'service_id' );
		$date       = $request->get_param( 'date' );

		$slots = self::$bookings->get_available_slots( $service_id, $date );

		return AAB_Helpers::rest_success(
			array(
				'date'  => $date,
				'slots' => $slots,
			)
		);
	}

	/**
	 * GET /form-fields
	 */
	public static function get_form_fields( WP_REST_Request $request ): WP_REST_Response {
		$step   = (int) ( $request->get_param( 'step' ) ?? 3 );
		$fields = self::$form_engine->get_fields( $step );

		// Strip internal DB fields before exposing.
		$public = array_map(
			static function ( $f ) {
				return array(
					'id'          => (int) $f['id'],
					'field_key'   => $f['field_key'],
					'label'       => $f['label'],
					'field_type'  => $f['field_type'],
					'placeholder' => $f['placeholder'],
					'options'     => json_decode( $f['options'] ?? '[]', true ),
					'is_required' => (bool) $f['is_required'],
					'sort_order'  => (int) $f['sort_order'],
				);
			},
			$fields
		);

		return AAB_Helpers::rest_success( $public );
	}

	/**
	 * POST /bookings
	 */
	public static function create_booking( WP_REST_Request $request ): WP_REST_Response {
		// Rate-limit: 1 booking per IP per minute (basic).
		if ( ! self::check_rate_limit() ) {
			return new WP_REST_Response(
				array( 'success' => false, 'message' => __( 'Too many requests. Please wait a moment.', 'advanced-appointment-booking' ) ),
				429
			);
		}

		$params = $request->get_json_params();

		// Validate form fields server-side.
		$customer_data = $params['customer_data'] ?? array();
		if ( ! is_array( $customer_data ) ) {
			return AAB_Helpers::rest_error( new WP_Error( 'invalid', __( 'Invalid customer data.', 'advanced-appointment-booking' ) ) );
		}

		$field_validation = self::$form_engine->validate( $customer_data );
		if ( is_wp_error( $field_validation ) ) {
			return AAB_Helpers::rest_error( $field_validation );
		}

		$result = self::$bookings->create_booking(
			array(
				'service_id'       => absint( $params['service_id'] ?? 0 ),
				'appointment_date' => sanitize_text_field( $params['appointment_date'] ?? '' ),
				'appointment_time' => sanitize_text_field( $params['appointment_time'] ?? '' ),
				'customer_data'    => self::$form_engine->sanitize( $customer_data ),
				'notes'            => sanitize_textarea_field( $params['notes'] ?? '' ),
			)
		);

		if ( is_wp_error( $result ) ) {
			return AAB_Helpers::rest_error( $result );
		}

		// Trigger notifications.
		$booking_id = $result['id'];
		$booking    = self::$bookings->get_booking( $booking_id );

		do_action( 'aab_booking_created', $booking );

		$flags = self::$settings->get_feature_flags();
		if ( $flags['email_notification'] ) {
			$notifier = new AAB_Email_Notification();
			$notifier->send_booking_notifications( $booking );
		}

		$success_msg = self::$settings->get_value(
			'general',
			'success_message',
			__( 'Your appointment has been successfully booked!', 'advanced-appointment-booking' )
		);

		return AAB_Helpers::rest_success(
			array(
				'booking_id'  => $booking_id,
				'booking_ref' => $result['booking_ref'],
			),
			$success_msg,
			201
		);
	}

	/**
	 * GET /settings/style
	 */
	public static function get_style( WP_REST_Request $request ): WP_REST_Response {
		$style = self::$settings->get_default_style();
		return AAB_Helpers::rest_success( $style );
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Primitive IP-based rate limiting using transients.
	 * Allows max 10 submission attempts per IP per minute.
	 */
	private static function check_rate_limit(): bool {
		$ip  = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) );
		$key = 'aab_rl_' . md5( $ip );
		$count = (int) get_transient( $key );

		if ( $count >= 10 ) {
			return false;
		}

		if ( 0 === $count ) {
			set_transient( $key, 1, 60 );
		} else {
			set_transient( $key, $count + 1, 60 );
		}

		return true;
	}
}

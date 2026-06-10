<?php
/**
 * Bookings manager.
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles booking creation, retrieval, slot availability, and status management.
 */
class AAB_Bookings_Manager extends AAB_Database {

	/** @var AAB_Settings_Manager */
	private AAB_Settings_Manager $settings;

	public function __construct() {
		parent::__construct();
		$this->settings = new AAB_Settings_Manager();
	}

	// -------------------------------------------------------------------------
	// Slot availability
	// -------------------------------------------------------------------------

	/**
	 * Get available time slots for a given service and date.
	 *
	 * @param int    $service_id Service ID.
	 * @param string $date       Date string YYYY-MM-DD.
	 * @return array Array of available slot strings (e.g. ['09:00','09:30',...]).
	 */
	public function get_available_slots( int $service_id, string $date ): array {
		// Validate date.
		$date_obj = \DateTime::createFromFormat( 'Y-m-d', $date );
		if ( ! $date_obj || $date_obj->format( 'Y-m-d' ) !== $date ) {
			return array();
		}

		// Block past dates.
		$today = new \DateTime( 'today' );
		if ( $date_obj < $today ) {
			return array();
		}

		// Get service duration.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$service = $this->get_row_by_id( $this->table_services, $service_id );
		if ( ! $service ) {
			return array();
		}
		$duration = (int) $service['duration']; // minutes.

		// Get working hours for the day of week.
		$day_of_week = (int) $date_obj->format( 'w' ); // 0=Sun.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$working = $this->wpdb->get_row(
			$this->wpdb->prepare(
				"SELECT * FROM {$this->table_working_hours} WHERE day_of_week = %d AND is_active = 1",
				$day_of_week
			),
			ARRAY_A
		);

		if ( ! $working ) {
			return array(); // Day is not a working day.
		}

		// Generate all potential slots.
		$interval = (int) $this->settings->get_value( 'general', 'time_slot_interval', 30 );
		$slots    = $this->generate_slots( $working['start_time'], $working['end_time'], $duration, $interval );

		// Remove already-booked slots.
		$booked = $this->get_booked_slots( $service_id, $date );
		$slots  = array_values( array_diff( $slots, $booked ) );

		return $slots;
	}

	/**
	 * Generate time slots between start and end, each `$duration` minutes long,
	 * spaced by `$interval` minutes.
	 */
	private function generate_slots( string $start, string $end, int $duration, int $interval ): array {
		$slots      = array();
		$start_ts   = strtotime( $start );
		$end_ts     = strtotime( $end );

		// The last slot must end by or at $end_ts.
		$slot_ts = $start_ts;
		while ( ( $slot_ts + $duration * 60 ) <= $end_ts ) {
			$slots[] = gmdate( 'H:i', $slot_ts );
			$slot_ts += $interval * 60;
		}

		return $slots;
	}

	/**
	 * Return booked time values for a service on a date.
	 *
	 * @param int    $service_id Service ID.
	 * @param string $date       Date YYYY-MM-DD.
	 * @return string[]
	 */
	private function get_booked_slots( int $service_id, string $date ): array {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$results = $this->wpdb->get_col(
			$this->wpdb->prepare(
				"SELECT TIME_FORMAT(appointment_time,'%%H:%%i')
				 FROM {$this->table_bookings}
				 WHERE service_id = %d
				   AND appointment_date = %s
				   AND status NOT IN ('cancelled')",
				$service_id,
				$date
			)
		);
		return $results ?: array();
	}

	// -------------------------------------------------------------------------
	// CRUD
	// -------------------------------------------------------------------------

	/**
	 * Create a new booking.
	 *
	 * @param array $data {
	 *   @type int    $service_id       Service ID.
	 *   @type string $appointment_date YYYY-MM-DD.
	 *   @type string $appointment_time HH:MM.
	 *   @type array  $customer_data    Dynamic form field values.
	 *   @type string $notes            Optional notes.
	 * }
	 * @return array|WP_Error Array with 'id' and 'booking_ref' on success.
	 */
	public function create_booking( array $data ) {
		$validated = $this->validate_booking( $data );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		// Check double-booking.
		if ( $this->slot_is_taken( $data['service_id'], $data['appointment_date'], $data['appointment_time'] ) ) {
			return new WP_Error(
				'slot_taken',
				__( 'Sorry, that time slot has just been booked. Please choose another.', 'advanced-appointment-booking' )
			);
		}

		$ref = $this->generate_booking_ref();

		$row = array(
			'booking_ref'      => $ref,
			'service_id'       => (int) $data['service_id'],
			'appointment_date' => sanitize_text_field( $data['appointment_date'] ),
			'appointment_time' => sanitize_text_field( $data['appointment_time'] ),
			'status'           => 'pending',
			'customer_data'    => wp_json_encode( $data['customer_data'] ),
			'notes'            => isset( $data['notes'] ) ? sanitize_textarea_field( $data['notes'] ) : '',
		);

		$id = $this->insert( $this->table_bookings, $row );

		if ( false === $id ) {
			return new WP_Error( 'db_error', $this->last_error() );
		}

		return array(
			'id'          => $id,
			'booking_ref' => $ref,
		);
	}

	/**
	 * Get a single booking by ID.
	 *
	 * @param int $id Booking ID.
	 * @return array|null
	 */
	public function get_booking( int $id ): ?array {
		$row = $this->get_row_by_id( $this->table_bookings, $id );
		if ( $row && is_string( $row['customer_data'] ) ) {
			$row['customer_data'] = json_decode( $row['customer_data'], true ) ?? array();
		}
		return $row;
	}

	/**
	 * Get all bookings with optional filters.
	 *
	 * @param array $args {
	 *   @type string $status  Filter by status.
	 *   @type string $date    Filter by date YYYY-MM-DD.
	 *   @type int    $service Filter by service ID.
	 *   @type int    $limit   Max rows (default 50).
	 *   @type int    $offset  Offset for pagination.
	 * }
	 * @return array
	 */
	public function get_bookings( array $args = array() ): array {
		$where  = array();
		$params = array();

		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'b.status = %s';
			$params[] = $args['status'];
		}
		if ( ! empty( $args['date'] ) ) {
			$where[]  = 'b.appointment_date = %s';
			$params[] = $args['date'];
		}
		if ( ! empty( $args['service'] ) ) {
			$where[]  = 'b.service_id = %d';
			$params[] = (int) $args['service'];
		}

		$limit  = isset( $args['limit'] ) ? (int) $args['limit'] : 50;
		$offset = isset( $args['offset'] ) ? (int) $args['offset'] : 0;

		$sql = "SELECT b.*, s.name AS service_name, s.duration, s.price
				FROM {$this->table_bookings} b
				LEFT JOIN {$this->table_services} s ON b.service_id = s.id";

		if ( $where ) {
			$sql .= ' WHERE ' . implode( ' AND ', $where );
		}

		$sql .= " ORDER BY b.appointment_date DESC, b.appointment_time DESC LIMIT %d OFFSET %d";

		$params[] = $limit;
		$params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		$rows = $this->wpdb->get_results( $this->wpdb->prepare( $sql, $params ), ARRAY_A );

		foreach ( $rows as &$row ) {
			if ( is_string( $row['customer_data'] ) ) {
				$row['customer_data'] = json_decode( $row['customer_data'], true ) ?? array();
			}
		}

		return $rows ?: array();
	}

	/**
	 * Update booking status.
	 *
	 * @param int    $id     Booking ID.
	 * @param string $status New status.
	 * @return true|WP_Error
	 */
	public function update_status( int $id, string $status ) {
		$allowed = array( 'pending', 'confirmed', 'cancelled', 'completed' );
		if ( ! in_array( $status, $allowed, true ) ) {
			return new WP_Error( 'invalid_status', __( 'Invalid booking status.', 'advanced-appointment-booking' ) );
		}

		$result = $this->update( $this->table_bookings, array( 'status' => $status ), array( 'id' => $id ) );
		return $result !== false ? true : new WP_Error( 'db_error', $this->last_error() );
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Check whether a slot is already taken.
	 */
	private function slot_is_taken( int $service_id, string $date, string $time ): bool {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$count = (int) $this->wpdb->get_var(
			$this->wpdb->prepare(
				"SELECT COUNT(*) FROM {$this->table_bookings}
				 WHERE service_id = %d
				   AND appointment_date = %s
				   AND appointment_time = %s
				   AND status NOT IN ('cancelled')",
				$service_id,
				$date,
				$time
			)
		);
		return $count > 0;
	}

	/**
	 * Validate incoming booking data.
	 *
	 * @param array $data Raw data.
	 * @return true|WP_Error
	 */
	private function validate_booking( array $data ) {
		if ( empty( $data['service_id'] ) || ! is_numeric( $data['service_id'] ) ) {
			return new WP_Error( 'validation', __( 'A service must be selected.', 'advanced-appointment-booking' ) );
		}
		if ( empty( $data['appointment_date'] ) ) {
			return new WP_Error( 'validation', __( 'An appointment date is required.', 'advanced-appointment-booking' ) );
		}
		if ( empty( $data['appointment_time'] ) ) {
			return new WP_Error( 'validation', __( 'An appointment time is required.', 'advanced-appointment-booking' ) );
		}
		if ( empty( $data['customer_data'] ) || ! is_array( $data['customer_data'] ) ) {
			return new WP_Error( 'validation', __( 'Customer information is required.', 'advanced-appointment-booking' ) );
		}
		return true;
	}

	/**
	 * Generate a unique booking reference like AAB-A3F9X2.
	 */
	private function generate_booking_ref(): string {
		do {
			$ref = 'AAB-' . strtoupper( wp_generate_password( 6, false ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$exists = $this->wpdb->get_var(
				$this->wpdb->prepare(
					"SELECT id FROM {$this->table_bookings} WHERE booking_ref = %s",
					$ref
				)
			);
		} while ( $exists );

		return $ref;
	}
}

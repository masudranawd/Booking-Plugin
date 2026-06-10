<?php
/**
 * Services manager.
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CRUD for appointment services.
 */
class AAB_Services_Manager extends AAB_Database {

	/**
	 * Get all active services, optionally filtered by category.
	 *
	 * @param string $category Optional category filter.
	 * @return array
	 */
	public function get_services( string $category = '' ): array {
		$where = array( 'is_active' => 1 );
		if ( $category ) {
			$where['category'] = sanitize_text_field( $category );
		}
		return $this->get_rows( $this->table_services, $where, 'sort_order ASC, name ASC' );
	}

	/**
	 * Get services grouped by category.
	 *
	 * @return array<string, array>
	 */
	public function get_services_grouped(): array {
		$services = $this->get_services();
		$grouped  = array();

		foreach ( $services as $service ) {
			$cat = $service['category'] ?: __( 'General', 'advanced-appointment-booking' );
			$grouped[ $cat ][] = $service;
		}

		return $grouped;
	}

	/**
	 * Get all distinct service categories.
	 *
	 * @return string[]
	 */
	public function get_categories(): array {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$results = $this->wpdb->get_col(
			"SELECT DISTINCT category FROM {$this->table_services} WHERE is_active = 1 ORDER BY category ASC"
		);
		return array_filter( $results );
	}

	/**
	 * Get single service by ID.
	 *
	 * @param int $id Service ID.
	 * @return array|null
	 */
	public function get_service( int $id ): ?array {
		return $this->get_row_by_id( $this->table_services, $id );
	}

	/**
	 * Create a new service.
	 *
	 * @param array $data Service data.
	 * @return int|WP_Error New service ID or error.
	 */
	public function create_service( array $data ) {
		$sanitized = $this->sanitize_service_data( $data );

		if ( is_wp_error( $sanitized ) ) {
			return $sanitized;
		}

		$id = $this->insert( $this->table_services, $sanitized );

		if ( false === $id ) {
			return new WP_Error( 'db_error', $this->last_error() );
		}

		return $id;
	}

	/**
	 * Update an existing service.
	 *
	 * @param int   $id   Service ID.
	 * @param array $data Data to update.
	 * @return true|WP_Error
	 */
	public function update_service( int $id, array $data ) {
		$sanitized = $this->sanitize_service_data( $data, false );

		if ( is_wp_error( $sanitized ) ) {
			return $sanitized;
		}

		$result = $this->update( $this->table_services, $sanitized, array( 'id' => $id ) );

		if ( false === $result ) {
			return new WP_Error( 'db_error', $this->last_error() );
		}

		return true;
	}

	/**
	 * Soft-delete a service (set is_active = 0).
	 *
	 * @param int $id Service ID.
	 * @return true|WP_Error
	 */
	public function delete_service( int $id ) {
		$result = $this->update( $this->table_services, array( 'is_active' => 0 ), array( 'id' => $id ) );
		return $result !== false ? true : new WP_Error( 'db_error', $this->last_error() );
	}

	/**
	 * Sanitize and validate service data.
	 *
	 * @param array $data       Raw data.
	 * @param bool  $require_name Whether name is required.
	 * @return array|WP_Error
	 */
	private function sanitize_service_data( array $data, bool $require_name = true ) {
		if ( $require_name && empty( $data['name'] ) ) {
			return new WP_Error( 'validation_error', __( 'Service name is required.', 'advanced-appointment-booking' ) );
		}

		$sanitized = array();

		if ( ! empty( $data['name'] ) ) {
			$sanitized['name'] = sanitize_text_field( $data['name'] );
		}
		if ( isset( $data['category'] ) ) {
			$sanitized['category'] = sanitize_text_field( $data['category'] );
		}
		if ( isset( $data['description'] ) ) {
			$sanitized['description'] = sanitize_textarea_field( $data['description'] );
		}
		if ( isset( $data['duration'] ) ) {
			$sanitized['duration'] = absint( $data['duration'] );
		}
		if ( isset( $data['price'] ) ) {
			$sanitized['price'] = round( (float) $data['price'], 2 );
		}
		if ( isset( $data['currency'] ) ) {
			$sanitized['currency'] = sanitize_text_field( $data['currency'] );
		}
		if ( isset( $data['color'] ) ) {
			$sanitized['color'] = sanitize_hex_color( $data['color'] ) ?? '#4F46E5';
		}
		if ( isset( $data['sort_order'] ) ) {
			$sanitized['sort_order'] = absint( $data['sort_order'] );
		}
		if ( isset( $data['is_active'] ) ) {
			$sanitized['is_active'] = (int) (bool) $data['is_active'];
		}

		return $sanitized;
	}
}

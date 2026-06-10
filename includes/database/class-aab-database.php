<?php
/**
 * Database abstraction layer.
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin $wpdb wrapper used by all manager classes.
 */
class AAB_Database {

	/** @var wpdb */
	protected $wpdb;

	// Table name shortcuts.
	protected string $table_services;
	protected string $table_bookings;
	protected string $table_form_fields;
	protected string $table_working_hours;
	protected string $table_settings;

	public function __construct() {
		global $wpdb;
		$this->wpdb               = $wpdb;
		$this->table_services     = $wpdb->prefix . 'aab_services';
		$this->table_bookings     = $wpdb->prefix . 'aab_bookings';
		$this->table_form_fields  = $wpdb->prefix . 'aab_form_fields';
		$this->table_working_hours = $wpdb->prefix . 'aab_working_hours';
		$this->table_settings     = $wpdb->prefix . 'aab_settings';
	}

	/**
	 * Generic SELECT helper.
	 *
	 * @param string $table   Table name (already prefixed).
	 * @param array  $where   Associative array of column => value conditions.
	 * @param string $orderby Optional ORDER BY clause (e.g. 'sort_order ASC').
	 * @return array
	 */
	public function get_rows( string $table, array $where = array(), string $orderby = '' ): array {
		$sql    = "SELECT * FROM `{$table}`";
		$params = array();

		if ( ! empty( $where ) ) {
			$clauses = array();
			foreach ( $where as $col => $val ) {
				$clauses[] = "`{$col}` = %s";
				$params[]  = $val;
			}
			$sql .= ' WHERE ' . implode( ' AND ', $clauses );
		}

		if ( $orderby ) {
			$sql .= ' ORDER BY ' . $orderby;
		}

		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql = $this->wpdb->prepare( $sql, $params );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		return $this->wpdb->get_results( $sql, ARRAY_A ) ?: array();
	}

	/**
	 * Generic single-row SELECT.
	 *
	 * @param string $table Table name.
	 * @param int    $id    Row primary-key ID.
	 * @return array|null
	 */
	public function get_row_by_id( string $table, int $id ): ?array {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare( "SELECT * FROM `{$table}` WHERE id = %d", $id ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		return $row ?: null;
	}

	/**
	 * Generic INSERT.
	 *
	 * @param string $table  Table name.
	 * @param array  $data   Associative array column => value.
	 * @return int|false Inserted ID or false on failure.
	 */
	public function insert( string $table, array $data ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$result = $this->wpdb->insert( $table, $data );
		return $result ? (int) $this->wpdb->insert_id : false;
	}

	/**
	 * Generic UPDATE.
	 *
	 * @param string $table Table name.
	 * @param array  $data  Data to update.
	 * @param array  $where WHERE conditions.
	 * @return int|false Number of rows updated or false.
	 */
	public function update( string $table, array $data, array $where ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $this->wpdb->update( $table, $data, $where );
	}

	/**
	 * Generic DELETE.
	 *
	 * @param string $table Table name.
	 * @param array  $where WHERE conditions.
	 * @return int|false Number of rows deleted or false.
	 */
	public function delete( string $table, array $where ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $this->wpdb->delete( $table, $where );
	}

	/**
	 * Return the last DB error.
	 */
	public function last_error(): string {
		return $this->wpdb->last_error;
	}
}

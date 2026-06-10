<?php
/**
 * Plugin uninstall handler.
 *
 * Runs when the plugin is deleted (not just deactivated).
 * Removes all plugin tables and options from the database.
 *
 * @package AdvancedAppointmentBooking
 */

// Only run when WordPress triggers this file.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Drop all custom tables.
$tables = array(
	$wpdb->prefix . 'aab_services',
	$wpdb->prefix . 'aab_bookings',
	$wpdb->prefix . 'aab_form_fields',
	$wpdb->prefix . 'aab_working_hours',
	$wpdb->prefix . 'aab_settings',
);

foreach ( $tables as $table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
}

// Remove plugin options.
delete_option( 'aab_db_version' );
delete_option( 'aab_activated_at' );

// Clear any rate-limit transients.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query(
	"DELETE FROM {$wpdb->options}
	 WHERE option_name LIKE '_transient_aab_rl_%'
	    OR option_name LIKE '_transient_timeout_aab_rl_%'"
);

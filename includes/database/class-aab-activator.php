<?php
/**
 * Plugin activator & deactivator.
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin activation and deactivation.
 */
class AAB_Activator {

	/**
	 * Run on plugin activation.
	 */
	public static function activate(): void {
		self::create_tables();
		self::seed_default_settings();
		self::seed_sample_service();

		update_option( 'aab_db_version', AAB_DB_VERSION );
		update_option( 'aab_activated_at', current_time( 'mysql' ) );

		// Flush rewrite rules so REST routes register cleanly.
		flush_rewrite_rules();
	}

	/**
	 * Run on plugin deactivation.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Create all custom database tables.
	 */
	private static function create_tables(): void {
		global $wpdb;

		$charset = $wpdb->get_charset_collate();

		// Services table.
		$sql_services = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aab_services (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			name          VARCHAR(255) NOT NULL,
			category      VARCHAR(255) NOT NULL DEFAULT '',
			description   TEXT,
			duration      SMALLINT(5) UNSIGNED NOT NULL DEFAULT 60 COMMENT 'Duration in minutes',
			price         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			currency      VARCHAR(10) NOT NULL DEFAULT 'USD',
			color         VARCHAR(20) NOT NULL DEFAULT '#4F46E5',
			is_active     TINYINT(1) NOT NULL DEFAULT 1,
			sort_order    SMALLINT(5) UNSIGNED NOT NULL DEFAULT 0,
			created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY   (id),
			KEY           idx_category (category),
			KEY           idx_active (is_active)
		) $charset;";

		// Working hours table.
		$sql_hours = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aab_working_hours (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			day_of_week   TINYINT(1) NOT NULL COMMENT '0=Sunday … 6=Saturday',
			start_time    TIME NOT NULL,
			end_time      TIME NOT NULL,
			is_active     TINYINT(1) NOT NULL DEFAULT 1,
			PRIMARY KEY   (id),
			KEY           idx_day (day_of_week)
		) $charset;";

		// Bookings table.
		$sql_bookings = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aab_bookings (
			id              BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			booking_ref     VARCHAR(20) NOT NULL,
			service_id      BIGINT(20) UNSIGNED NOT NULL,
			appointment_date DATE NOT NULL,
			appointment_time TIME NOT NULL,
			status          ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
			customer_data   LONGTEXT NOT NULL COMMENT 'JSON blob of dynamic form fields',
			notes           TEXT,
			created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY     (id),
			UNIQUE KEY      uk_booking_ref (booking_ref),
			KEY             idx_service (service_id),
			KEY             idx_date_time (appointment_date, appointment_time),
			KEY             idx_status (status)
		) $charset;";

		// Form fields table.
		$sql_fields = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aab_form_fields (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			field_key     VARCHAR(100) NOT NULL,
			label         VARCHAR(255) NOT NULL,
			field_type    VARCHAR(50) NOT NULL DEFAULT 'text',
			placeholder   VARCHAR(255) NOT NULL DEFAULT '',
			options       TEXT COMMENT 'JSON array for select/radio/checkbox',
			is_required   TINYINT(1) NOT NULL DEFAULT 0,
			is_active     TINYINT(1) NOT NULL DEFAULT 1,
			step          TINYINT(1) NOT NULL DEFAULT 3,
			sort_order    SMALLINT(5) UNSIGNED NOT NULL DEFAULT 0,
			validation    VARCHAR(255) NOT NULL DEFAULT '',
			created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY   (id),
			UNIQUE KEY    uk_field_key (field_key),
			KEY           idx_step (step),
			KEY           idx_active (is_active)
		) $charset;";

		// Settings table.
		$sql_settings = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aab_settings (
			setting_key   VARCHAR(100) NOT NULL,
			setting_value LONGTEXT NOT NULL,
			autoload      TINYINT(1) NOT NULL DEFAULT 1,
			PRIMARY KEY   (setting_key)
		) $charset;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql_services );
		dbDelta( $sql_hours );
		dbDelta( $sql_bookings );
		dbDelta( $sql_fields );
		dbDelta( $sql_settings );
	}

	/**
	 * Insert default plugin settings.
	 */
	private static function seed_default_settings(): void {
		global $wpdb;

		$table = $wpdb->prefix . 'aab_settings';

		$defaults = array(
			// Feature flags.
			'feature_flags' => wp_json_encode(
				array(
					'service_filter'      => true,
					'email_notification'  => true,
					'sms_notification'    => false,
					'multi_service'       => false,
					'payment_integration' => false,
				)
			),
			// Style.
			'default_style'  => wp_json_encode(
				array(
					'primary_color'    => '#4F46E5',
					'secondary_color'  => '#22C55E',
					'background_color' => '#FFFFFF',
					'text_color'       => '#111827',
					'border_radius'    => '12px',
					'button_style'     => 'rounded',
					'font_family'      => 'Inter',
					'shadow'           => 'soft',
					'theme'            => 'modern_blue',
				)
			),
			// General.
			'general'        => wp_json_encode(
				array(
					'time_slot_interval' => 30,
					'date_format'        => 'Y-m-d',
					'time_format'        => 'H:i',
					'currency'           => 'USD',
					'currency_symbol'    => '$',
					'admin_email'        => get_option( 'admin_email' ),
					'success_message'    => __( 'Your appointment has been successfully booked! We will contact you shortly.', 'advanced-appointment-booking' ),
				)
			),
			// Email.
			'email'          => wp_json_encode(
				array(
					'admin_subject'    => '[New Booking] {service_name} on {date}',
					'customer_subject' => 'Your Booking Confirmation – {service_name}',
					'from_name'        => get_bloginfo( 'name' ),
					'from_email'       => get_option( 'admin_email' ),
				)
			),
		);

		foreach ( $defaults as $key => $value ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->replace(
				$table,
				array(
					'setting_key'   => $key,
					'setting_value' => $value,
					'autoload'      => 1,
				),
				array( '%s', '%s', '%d' )
			);
		}

		// Default working hours: Mon–Fri 09:00–17:00.
		$hours_table = $wpdb->prefix . 'aab_working_hours';
		$work_days   = array( 1, 2, 3, 4, 5 ); // Mon–Fri.
		foreach ( $work_days as $day ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->replace(
				$hours_table,
				array(
					'day_of_week' => $day,
					'start_time'  => '09:00:00',
					'end_time'    => '17:00:00',
					'is_active'   => 1,
				),
				array( '%d', '%s', '%s', '%d' )
			);
		}
	}

	/**
	 * Insert sample service and form fields on fresh install.
	 */
	private static function seed_sample_service(): void {
		global $wpdb;

		// Sample service.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$wpdb->prefix . 'aab_services',
			array(
				'name'        => __( 'General Consultation', 'advanced-appointment-booking' ),
				'category'    => __( 'Consultation', 'advanced-appointment-booking' ),
				'description' => __( 'A 60-minute general consultation session.', 'advanced-appointment-booking' ),
				'duration'    => 60,
				'price'       => 50.00,
				'currency'    => 'USD',
				'color'       => '#4F46E5',
				'is_active'   => 1,
				'sort_order'  => 1,
			),
			array( '%s', '%s', '%s', '%d', '%f', '%s', '%s', '%d', '%d' )
		);

		// Default form fields.
		$fields = array(
			array(
				'field_key'   => 'full_name',
				'label'       => __( 'Full Name', 'advanced-appointment-booking' ),
				'field_type'  => 'text',
				'placeholder' => __( 'Enter your full name', 'advanced-appointment-booking' ),
				'is_required' => 1,
				'sort_order'  => 1,
			),
			array(
				'field_key'   => 'email',
				'label'       => __( 'Email Address', 'advanced-appointment-booking' ),
				'field_type'  => 'email',
				'placeholder' => __( 'you@example.com', 'advanced-appointment-booking' ),
				'is_required' => 1,
				'sort_order'  => 2,
			),
			array(
				'field_key'   => 'phone',
				'label'       => __( 'Phone Number', 'advanced-appointment-booking' ),
				'field_type'  => 'tel',
				'placeholder' => __( '+1 (555) 000-0000', 'advanced-appointment-booking' ),
				'is_required' => 1,
				'sort_order'  => 3,
			),
			array(
				'field_key'   => 'notes',
				'label'       => __( 'Additional Notes', 'advanced-appointment-booking' ),
				'field_type'  => 'textarea',
				'placeholder' => __( 'Any special requests or information…', 'advanced-appointment-booking' ),
				'is_required' => 0,
				'sort_order'  => 4,
			),
		);

		foreach ( $fields as $field ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->insert(
				$wpdb->prefix . 'aab_form_fields',
				$field,
				array( '%s', '%s', '%s', '%s', '%d', '%d' )
			);
		}
	}
}

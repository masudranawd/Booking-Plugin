<?php
/**
 * Admin controller.
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers admin menus, enqueues admin assets, and handles
 * all admin-side AJAX actions.
 */
class AAB_Admin {

	/** @var AAB_Services_Manager */
	private AAB_Services_Manager $services;

	/** @var AAB_Bookings_Manager */
	private AAB_Bookings_Manager $bookings;

	/** @var AAB_Form_Engine */
	private AAB_Form_Engine $form_engine;

	/** @var AAB_Settings_Manager */
	private AAB_Settings_Manager $settings;

	public function __construct() {
		$this->services    = new AAB_Services_Manager();
		$this->bookings    = new AAB_Bookings_Manager();
		$this->form_engine = new AAB_Form_Engine();
		$this->settings    = new AAB_Settings_Manager();

		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// AJAX handlers — services.
		add_action( 'wp_ajax_aab_save_service', array( $this, 'ajax_save_service' ) );
		add_action( 'wp_ajax_aab_delete_service', array( $this, 'ajax_delete_service' ) );

		// AJAX handlers — bookings.
		add_action( 'wp_ajax_aab_update_booking_status', array( $this, 'ajax_update_booking_status' ) );

		// AJAX handlers — form fields.
		add_action( 'wp_ajax_aab_save_field', array( $this, 'ajax_save_field' ) );
		add_action( 'wp_ajax_aab_delete_field', array( $this, 'ajax_delete_field' ) );
		add_action( 'wp_ajax_aab_reorder_fields', array( $this, 'ajax_reorder_fields' ) );

		// AJAX handlers — settings.
		add_action( 'wp_ajax_aab_save_settings', array( $this, 'ajax_save_settings' ) );
	}

	/**
	 * Register admin menu pages.
	 */
	public function register_menus(): void {
		add_menu_page(
			__( 'Appointment Booking', 'advanced-appointment-booking' ),
			__( 'Appointments', 'advanced-appointment-booking' ),
			'manage_options',
			'aab-dashboard',
			array( $this, 'page_dashboard' ),
			'dashicons-calendar-alt',
			30
		);

		add_submenu_page(
			'aab-dashboard',
			__( 'Dashboard', 'advanced-appointment-booking' ),
			__( 'Dashboard', 'advanced-appointment-booking' ),
			'manage_options',
			'aab-dashboard',
			array( $this, 'page_dashboard' )
		);

		add_submenu_page(
			'aab-dashboard',
			__( 'All Bookings', 'advanced-appointment-booking' ),
			__( 'All Bookings', 'advanced-appointment-booking' ),
			'manage_options',
			'aab-bookings',
			array( $this, 'page_bookings' )
		);

		add_submenu_page(
			'aab-dashboard',
			__( 'Services', 'advanced-appointment-booking' ),
			__( 'Services', 'advanced-appointment-booking' ),
			'manage_options',
			'aab-services',
			array( $this, 'page_services' )
		);

		add_submenu_page(
			'aab-dashboard',
			__( 'Form Fields', 'advanced-appointment-booking' ),
			__( 'Form Fields', 'advanced-appointment-booking' ),
			'manage_options',
			'aab-form-fields',
			array( $this, 'page_form_fields' )
		);

		add_submenu_page(
			'aab-dashboard',
			__( 'Settings', 'advanced-appointment-booking' ),
			__( 'Settings', 'advanced-appointment-booking' ),
			'manage_options',
			'aab-settings',
			array( $this, 'page_settings' )
		);
	}

	/**
	 * Enqueue admin scripts and styles only on our pages.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( string $hook ): void {
		$our_pages = array(
			'toplevel_page_aab-dashboard',
			'appointments_page_aab-bookings',
			'appointments_page_aab-services',
			'appointments_page_aab-form-fields',
			'appointments_page_aab-settings',
		);

		if ( ! in_array( $hook, $our_pages, true ) ) {
			return;
		}

		wp_enqueue_style(
			'aab-admin',
			AAB_PLUGIN_URL . 'admin/css/aab-admin.css',
			array(),
			AAB_VERSION
		);

		wp_enqueue_script(
			'aab-admin',
			AAB_PLUGIN_URL . 'admin/js/aab-admin.js',
			array( 'jquery', 'jquery-ui-sortable' ),
			AAB_VERSION,
			true
		);

		wp_localize_script(
			'aab-admin',
			'aabAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'aab_admin_nonce' ),
				'i18n'    => array(
					'confirmDelete'  => __( 'Are you sure you want to delete this item?', 'advanced-appointment-booking' ),
					'saving'         => __( 'Saving…', 'advanced-appointment-booking' ),
					'saved'          => __( 'Saved!', 'advanced-appointment-booking' ),
					'error'          => __( 'An error occurred. Please try again.', 'advanced-appointment-booking' ),
				),
			)
		);
	}

	// -------------------------------------------------------------------------
	// Admin pages
	// -------------------------------------------------------------------------

	public function page_dashboard(): void {
		$total    = count( $this->bookings->get_bookings( array( 'limit' => 9999 ) ) );
		$pending  = count( $this->bookings->get_bookings( array( 'status' => 'pending', 'limit' => 9999 ) ) );
		$today    = count( $this->bookings->get_bookings( array( 'date' => current_time( 'Y-m-d' ), 'limit' => 9999 ) ) );
		$recent   = $this->bookings->get_bookings( array( 'limit' => 10 ) );
		require_once AAB_PLUGIN_DIR . 'admin/views/page-dashboard.php';
	}

	public function page_bookings(): void {
		$status   = sanitize_text_field( $_GET['status'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
		$bookings = $this->bookings->get_bookings( array( 'status' => $status, 'limit' => 50 ) );
		require_once AAB_PLUGIN_DIR . 'admin/views/page-bookings.php';
	}

	public function page_services(): void {
		$services = $this->services->get_services();
		require_once AAB_PLUGIN_DIR . 'admin/views/page-services.php';
	}

	public function page_form_fields(): void {
		$fields = $this->form_engine->get_fields();
		require_once AAB_PLUGIN_DIR . 'admin/views/page-form-fields.php';
	}

	public function page_settings(): void {
		$flags   = $this->settings->get_feature_flags();
		$style   = $this->settings->get_default_style();
		$general = $this->settings->get( 'general', array() );
		$email   = $this->settings->get( 'email', array() );
		require_once AAB_PLUGIN_DIR . 'admin/views/page-settings.php';
	}

	// -------------------------------------------------------------------------
	// AJAX handlers
	// -------------------------------------------------------------------------

	/**
	 * Save (create or update) a service.
	 */
	public function ajax_save_service(): void {
		$this->verify_nonce();

		$data = array(
			'name'        => sanitize_text_field( $_POST['name'] ?? '' ),
			'category'    => sanitize_text_field( $_POST['category'] ?? '' ),
			'description' => sanitize_textarea_field( $_POST['description'] ?? '' ),
			'duration'    => absint( $_POST['duration'] ?? 60 ),
			'price'       => (float) ( $_POST['price'] ?? 0 ),
			'color'       => sanitize_hex_color( $_POST['color'] ?? '' ) ?? '#4F46E5',
			'is_active'   => 1,
		);

		$id = absint( $_POST['id'] ?? 0 );

		if ( $id ) {
			$result = $this->services->update_service( $id, $data );
		} else {
			$result = $this->services->create_service( $data );
		}

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array( 'id' => $id ?: $result ) );
	}

	/**
	 * Delete (soft-delete) a service.
	 */
	public function ajax_delete_service(): void {
		$this->verify_nonce();
		$id     = absint( $_POST['id'] ?? 0 );
		$result = $this->services->delete_service( $id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success();
	}

	/**
	 * Update booking status.
	 */
	public function ajax_update_booking_status(): void {
		$this->verify_nonce();
		$id     = absint( $_POST['id'] ?? 0 );
		$status = sanitize_text_field( $_POST['status'] ?? '' );
		$result = $this->bookings->update_status( $id, $status );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success();
	}

	/**
	 * Save a form field.
	 */
	public function ajax_save_field(): void {
		$this->verify_nonce();

		$options_raw = sanitize_textarea_field( $_POST['options'] ?? '' );
		$options     = array();
		if ( $options_raw ) {
			$lines   = array_filter( array_map( 'trim', explode( "\n", $options_raw ) ) );
			$options = array_values( $lines );
		}

		$data = array(
			'field_key'   => sanitize_key( $_POST['field_key'] ?? '' ),
			'label'       => sanitize_text_field( $_POST['label'] ?? '' ),
			'field_type'  => sanitize_key( $_POST['field_type'] ?? 'text' ),
			'placeholder' => sanitize_text_field( $_POST['placeholder'] ?? '' ),
			'options'     => $options,
			'is_required' => (bool) ( $_POST['is_required'] ?? false ),
			'sort_order'  => absint( $_POST['sort_order'] ?? 0 ),
			'step'        => absint( $_POST['step'] ?? 3 ),
		);

		$id     = absint( $_POST['id'] ?? 0 );
		$result = $id
			? $this->form_engine->update( $this->form_engine->table_form_fields, $data, array( 'id' => $id ) )
			: $this->form_engine->create_field( $data );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( array( 'id' => $id ?: $result ) );
	}

	/**
	 * Delete a form field.
	 */
	public function ajax_delete_field(): void {
		$this->verify_nonce();
		$id     = absint( $_POST['id'] ?? 0 );
		$result = $this->form_engine->delete_field( $id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success();
	}

	/**
	 * Reorder form fields via drag-and-drop.
	 */
	public function ajax_reorder_fields(): void {
		$this->verify_nonce();
		$order = array_map( 'absint', (array) ( $_POST['order'] ?? array() ) );

		foreach ( $order as $position => $field_id ) {
			$this->form_engine->update(
				$this->form_engine->table_form_fields,
				array( 'sort_order' => $position ),
				array( 'id' => $field_id )
			);
		}

		wp_send_json_success();
	}

	/**
	 * Save plugin settings.
	 */
	public function ajax_save_settings(): void {
		$this->verify_nonce();

		$section = sanitize_key( $_POST['section'] ?? '' );

		switch ( $section ) {
			case 'general':
				$this->settings->set(
					'general',
					array(
						'time_slot_interval' => absint( $_POST['time_slot_interval'] ?? 30 ),
						'currency'           => sanitize_text_field( $_POST['currency'] ?? 'USD' ),
						'currency_symbol'    => sanitize_text_field( $_POST['currency_symbol'] ?? '$' ),
						'admin_email'        => sanitize_email( $_POST['admin_email'] ?? get_option( 'admin_email' ) ),
						'success_message'    => sanitize_textarea_field( $_POST['success_message'] ?? '' ),
					)
				);
				break;

			case 'style':
				$this->settings->set(
					'default_style',
					array(
						'primary_color'    => sanitize_hex_color( $_POST['primary_color'] ?? '' ) ?? '#4F46E5',
						'secondary_color'  => sanitize_hex_color( $_POST['secondary_color'] ?? '' ) ?? '#22C55E',
						'background_color' => sanitize_hex_color( $_POST['background_color'] ?? '' ) ?? '#FFFFFF',
						'text_color'       => sanitize_hex_color( $_POST['text_color'] ?? '' ) ?? '#111827',
						'border_radius'    => sanitize_text_field( $_POST['border_radius'] ?? '12px' ),
						'button_style'     => sanitize_key( $_POST['button_style'] ?? 'rounded' ),
						'font_family'      => sanitize_text_field( $_POST['font_family'] ?? 'Inter' ),
						'theme'            => sanitize_key( $_POST['theme'] ?? 'modern_blue' ),
					)
				);
				break;

			case 'flags':
				$this->settings->set(
					'feature_flags',
					array(
						'service_filter'      => ! empty( $_POST['service_filter'] ),
						'email_notification'  => ! empty( $_POST['email_notification'] ),
						'sms_notification'    => ! empty( $_POST['sms_notification'] ),
						'multi_service'       => ! empty( $_POST['multi_service'] ),
						'payment_integration' => ! empty( $_POST['payment_integration'] ),
					)
				);
				break;

			case 'email':
				$this->settings->set(
					'email',
					array(
						'from_name'        => sanitize_text_field( $_POST['from_name'] ?? '' ),
						'from_email'       => sanitize_email( $_POST['from_email'] ?? '' ),
						'admin_subject'    => sanitize_text_field( $_POST['admin_subject'] ?? '' ),
						'customer_subject' => sanitize_text_field( $_POST['customer_subject'] ?? '' ),
					)
				);
				break;

			default:
				wp_send_json_error( array( 'message' => __( 'Unknown settings section.', 'advanced-appointment-booking' ) ) );
				return;
		}

		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'advanced-appointment-booking' ) ) );
	}

	// -------------------------------------------------------------------------
	// Security helper
	// -------------------------------------------------------------------------

	/**
	 * Verify admin nonce and capability.
	 */
	private function verify_nonce(): void {
		if (
			! isset( $_POST['nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'aab_admin_nonce' )
		) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'advanced-appointment-booking' ) ), 403 );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'advanced-appointment-booking' ) ), 403 );
		}
	}
}

// Boot admin.
new AAB_Admin();

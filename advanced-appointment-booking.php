<?php
/**
 * Plugin Name:       Advanced Appointment Booking
 * Plugin URI:        https://yourwebsite.com/advanced-appointment-booking
 * Description:       A fully dynamic, Elementor-based appointment booking system with backend-driven form engine, multi-step flow, and advanced style controls.
 * Version:           1.0.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Your Name
 * Author URI:        https://yourwebsite.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       advanced-appointment-booking
 * Domain Path:       /languages
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'AAB_VERSION', '1.0.0' );
define( 'AAB_PLUGIN_FILE', __FILE__ );
define( 'AAB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AAB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AAB_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'AAB_DB_VERSION', '1.0.0' );

/**
 * Main plugin class — singleton pattern.
 */
final class Advanced_Appointment_Booking {

	/** @var Advanced_Appointment_Booking|null */
	private static $instance = null;

	/**
	 * Returns the single instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor — private to enforce singleton.
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Load all required files.
	 */
	private function load_dependencies(): void {
		// Helpers & utilities.
		require_once AAB_PLUGIN_DIR . 'includes/helpers/class-aab-helpers.php';

		// Database layer.
		require_once AAB_PLUGIN_DIR . 'includes/database/class-aab-database.php';
		require_once AAB_PLUGIN_DIR . 'includes/database/class-aab-activator.php';

		// Core managers.
		require_once AAB_PLUGIN_DIR . 'includes/class-aab-services-manager.php';
		require_once AAB_PLUGIN_DIR . 'includes/class-aab-bookings-manager.php';
		require_once AAB_PLUGIN_DIR . 'includes/class-aab-settings-manager.php';
		require_once AAB_PLUGIN_DIR . 'includes/class-aab-form-engine.php';

		// Notifications.
		require_once AAB_PLUGIN_DIR . 'includes/notifications/class-aab-email-notification.php';

		// REST API.
		require_once AAB_PLUGIN_DIR . 'includes/api/class-aab-rest-api.php';

		// Admin.
		if ( is_admin() ) {
			require_once AAB_PLUGIN_DIR . 'admin/class-aab-admin.php';
		}

		// Elementor widget (loaded after Elementor is ready).
		// See: aab_register_elementor_widgets().
	}

	/**
	 * Register WordPress hooks.
	 */
	private function init_hooks(): void {
		register_activation_hook( AAB_PLUGIN_FILE, array( 'AAB_Activator', 'activate' ) );
		register_deactivation_hook( AAB_PLUGIN_FILE, array( 'AAB_Activator', 'deactivate' ) );

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_assets' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_elementor_widgets' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_elementor_category' ) );

		// Boot REST API.
		add_action( 'rest_api_init', array( 'AAB_REST_API', 'register_routes' ) );
	}

	/**
	 * Load plugin text domain for i18n.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'advanced-appointment-booking',
			false,
			dirname( AAB_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Enqueue frontend scripts and styles.
	 */
	public function enqueue_public_assets(): void {
		// Only load when our widget/shortcode is on the page.
		if ( ! $this->page_has_booking() ) {
			return;
		}

		wp_enqueue_style(
			'aab-public',
			AAB_PLUGIN_URL . 'public/css/aab-public.css',
			array(),
			AAB_VERSION
		);

		wp_enqueue_style(
			'aab-flatpickr',
			'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css',
			array(),
			'4.6.13'
		);

		wp_enqueue_script(
			'aab-flatpickr',
			'https://cdn.jsdelivr.net/npm/flatpickr',
			array(),
			'4.6.13',
			true
		);

		wp_enqueue_script(
			'aab-public',
			AAB_PLUGIN_URL . 'public/js/aab-public.js',
			array( 'jquery', 'aab-flatpickr' ),
			AAB_VERSION,
			true
		);

		wp_localize_script(
			'aab-public',
			'aabData',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'restUrl'  => esc_url_raw( rest_url( 'aab/v1' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'i18n'     => array(
					'selectService'  => __( 'Please select a service.', 'advanced-appointment-booking' ),
					'selectDateTime' => __( 'Please select a date and time.', 'advanced-appointment-booking' ),
					'fillRequired'   => __( 'Please fill all required fields.', 'advanced-appointment-booking' ),
					'bookingSuccess' => __( 'Your appointment has been booked!', 'advanced-appointment-booking' ),
					'bookingError'   => __( 'Something went wrong. Please try again.', 'advanced-appointment-booking' ),
					'next'           => __( 'Next', 'advanced-appointment-booking' ),
					'back'           => __( 'Back', 'advanced-appointment-booking' ),
					'confirm'        => __( 'Confirm Booking', 'advanced-appointment-booking' ),
					'edit'           => __( 'Edit', 'advanced-appointment-booking' ),
					'loading'        => __( 'Loading…', 'advanced-appointment-booking' ),
				),
			)
		);
	}

	/**
	 * Register the Elementor widget category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 */
	public function register_elementor_category( $elements_manager ): void {
		$elements_manager->add_category(
			'aab-widgets',
			array(
				'title' => __( 'Appointment Booking', 'advanced-appointment-booking' ),
				'icon'  => 'fa fa-calendar',
			)
		);
	}

	/**
	 * Register the Elementor widget.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 */
	public function register_elementor_widgets( $widgets_manager ): void {
		require_once AAB_PLUGIN_DIR . 'elementor/class-aab-elementor-widget.php';
		$widgets_manager->register( new AAB_Elementor_Widget() );
	}

	/**
	 * Determine whether the current page contains our booking widget or shortcode.
	 */
	private function page_has_booking(): bool {
		global $post;
		if ( ! $post ) {
			return false;
		}
		// Always load on Elementor-edited pages or pages containing our shortcode.
		return (
			has_shortcode( $post->post_content, 'advanced_booking' ) ||
			( defined( 'ELEMENTOR_VERSION' ) && \Elementor\Plugin::$instance->documents->get( $post->ID )->is_built_with_elementor() )
		);
	}
}

/**
 * Returns the main plugin instance.
 */
function aab(): Advanced_Appointment_Booking {
	return Advanced_Appointment_Booking::instance();
}

// Boot the plugin.
aab();

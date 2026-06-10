<?php
/**
 * Elementor Widget: Advanced Appointment Booking.
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

/**
 * The Elementor widget that embeds the multi-step booking UI.
 * Provides Content, Style, and Advanced control sections.
 */
class AAB_Elementor_Widget extends Widget_Base {

	public function get_name(): string {
		return 'aab_booking_widget';
	}

	public function get_title(): string {
		return __( 'Advanced Appointment Booking', 'advanced-appointment-booking' );
	}

	public function get_icon(): string {
		return 'eicon-calendar';
	}

	public function get_categories(): array {
		return array( 'aab-widgets' );
	}

	public function get_keywords(): array {
		return array( 'booking', 'appointment', 'schedule', 'calendar', 'reservation' );
	}

	public function get_script_depends(): array {
		return array( 'aab-public', 'aab-flatpickr' );
	}

	public function get_style_depends(): array {
		return array( 'aab-public', 'aab-flatpickr' );
	}

	// -------------------------------------------------------------------------
	// Controls
	// -------------------------------------------------------------------------

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
		$this->register_advanced_controls();
	}

	/**
	 * Content Section.
	 */
	private function register_content_controls(): void {

		// --- General Settings ---
		$this->start_controls_section(
			'section_general',
			array(
				'label' => __( 'General Settings', 'advanced-appointment-booking' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'widget_title',
			array(
				'label'       => __( 'Widget Title', 'advanced-appointment-booking' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Book an Appointment', 'advanced-appointment-booking' ),
				'placeholder' => __( 'Enter widget title', 'advanced-appointment-booking' ),
			)
		);

		$this->add_control(
			'show_title',
			array(
				'label'        => __( 'Show Title', 'advanced-appointment-booking' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'advanced-appointment-booking' ),
				'label_off'    => __( 'Hide', 'advanced-appointment-booking' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_progress_bar',
			array(
				'label'        => __( 'Show Step Progress Bar', 'advanced-appointment-booking' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'advanced-appointment-booking' ),
				'label_off'    => __( 'Hide', 'advanced-appointment-booking' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'compact_mode',
			array(
				'label'        => __( 'Compact Mode', 'advanced-appointment-booking' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'description'  => __( 'Reduces padding and font sizes for smaller containers.', 'advanced-appointment-booking' ),
			)
		);

		$this->end_controls_section();

		// --- Theme ---
		$this->start_controls_section(
			'section_theme',
			array(
				'label' => __( 'Theme Preset', 'advanced-appointment-booking' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'theme_preset',
			array(
				'label'   => __( 'Theme', 'advanced-appointment-booking' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'modern_blue',
				'options' => array(
					'modern_blue'   => __( 'Modern Blue (SaaS)', 'advanced-appointment-booking' ),
					'minimal_white' => __( 'Minimal White', 'advanced-appointment-booking' ),
					'green_clinic'  => __( 'Green Clinic', 'advanced-appointment-booking' ),
					'dark_mode'     => __( 'Dark Mode Pro', 'advanced-appointment-booking' ),
					'custom'        => __( 'Custom Brand', 'advanced-appointment-booking' ),
				),
			)
		);

		$this->add_control(
			'theme_preset_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( '<small>⚠️ Custom color controls below override the selected theme.</small>', 'advanced-appointment-booking' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->end_controls_section();

		// --- Layout ---
		$this->start_controls_section(
			'section_layout',
			array(
				'label' => __( 'Layout', 'advanced-appointment-booking' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'step_layout',
			array(
				'label'   => __( 'Step Navigation Layout', 'advanced-appointment-booking' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'horizontal',
				'options' => array(
					'horizontal' => __( 'Horizontal', 'advanced-appointment-booking' ),
					'vertical'   => __( 'Vertical', 'advanced-appointment-booking' ),
				),
			)
		);

		$this->add_control(
			'services_columns',
			array(
				'label'   => __( 'Service Cards per Row', 'advanced-appointment-booking' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '2',
				'options' => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style Section.
	 */
	private function register_style_controls(): void {

		// --- Colors ---
		$this->start_controls_section(
			'section_style_colors',
			array(
				'label' => __( 'Colors', 'advanced-appointment-booking' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'primary_color',
			array(
				'label'     => __( 'Primary Color', 'advanced-appointment-booking' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .aab-wrapper' => '--aab-primary: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'secondary_color',
			array(
				'label'     => __( 'Secondary / Accent Color', 'advanced-appointment-booking' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .aab-wrapper' => '--aab-secondary: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'background_color',
			array(
				'label'     => __( 'Widget Background', 'advanced-appointment-booking' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .aab-wrapper' => '--aab-bg: {{VALUE}}; background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => __( 'Text Color', 'advanced-appointment-booking' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .aab-wrapper' => '--aab-text: {{VALUE}}; color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		// --- Typography ---
		$this->start_controls_section(
			'section_style_typography',
			array(
				'label' => __( 'Typography', 'advanced-appointment-booking' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'label'    => __( 'Heading Typography', 'advanced-appointment-booking' ),
				'selector' => '{{WRAPPER}} .aab-step-title, {{WRAPPER}} .aab-widget-title',
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'body_typography',
				'label'    => __( 'Body Typography', 'advanced-appointment-booking' ),
				'selector' => '{{WRAPPER}} .aab-wrapper',
			)
		);

		$this->end_controls_section();

		// --- Container ---
		$this->start_controls_section(
			'section_style_container',
			array(
				'label' => __( 'Container', 'advanced-appointment-booking' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'border_radius',
			array(
				'label'      => __( 'Border Radius', 'advanced-appointment-booking' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 40 ),
				),
				'default'    => array( 'unit' => 'px', 'size' => 12 ),
				'selectors'  => array(
					'{{WRAPPER}} .aab-wrapper'      => '--aab-radius: {{SIZE}}{{UNIT}}; border-radius: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .aab-service-card' => 'border-radius: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .aab-btn'          => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'widget_shadow',
				'label'    => __( 'Widget Shadow', 'advanced-appointment-booking' ),
				'selector' => '{{WRAPPER}} .aab-wrapper',
			)
		);

		$this->add_control(
			'card_style',
			array(
				'label'   => __( 'Card Style', 'advanced-appointment-booking' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'shadow',
				'options' => array(
					'flat'   => __( 'Flat', 'advanced-appointment-booking' ),
					'shadow' => __( 'Shadow', 'advanced-appointment-booking' ),
					'glass'  => __( 'Glass', 'advanced-appointment-booking' ),
					'border' => __( 'Border Only', 'advanced-appointment-booking' ),
				),
			)
		);

		$this->end_controls_section();

		// --- Buttons ---
		$this->start_controls_section(
			'section_style_buttons',
			array(
				'label' => __( 'Buttons', 'advanced-appointment-booking' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'button_style',
			array(
				'label'   => __( 'Button Shape', 'advanced-appointment-booking' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'rounded',
				'options' => array(
					'square'  => __( 'Square', 'advanced-appointment-booking' ),
					'rounded' => __( 'Rounded', 'advanced-appointment-booking' ),
					'pill'    => __( 'Pill', 'advanced-appointment-booking' ),
				),
			)
		);

		$this->add_control(
			'button_bg_color',
			array(
				'label'     => __( 'Button Background', 'advanced-appointment-booking' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aab-btn-primary' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_text_color',
			array(
				'label'     => __( 'Button Text', 'advanced-appointment-booking' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .aab-btn-primary' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Advanced Section.
	 */
	private function register_advanced_controls(): void {

		$this->start_controls_section(
			'section_advanced_hooks',
			array(
				'label' => __( 'API Hooks & Custom CSS', 'advanced-appointment-booking' ),
				'tab'   => Controls_Manager::TAB_ADVANCED,
			)
		);

		$this->add_control(
			'custom_success_message',
			array(
				'label'       => __( 'Custom Success Message', 'advanced-appointment-booking' ),
				'type'        => Controls_Manager::TEXTAREA,
				'default'     => '',
				'placeholder' => __( 'Leave blank to use the global setting.', 'advanced-appointment-booking' ),
				'rows'        => 3,
			)
		);

		$this->add_control(
			'redirect_url',
			array(
				'label'       => __( 'Redirect After Booking', 'advanced-appointment-booking' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://example.com/thank-you',
				'description' => __( 'Optional. Leave blank to show the success message in-widget.', 'advanced-appointment-booking' ),
			)
		);

		$this->end_controls_section();
	}

	// -------------------------------------------------------------------------
	// Render
	// -------------------------------------------------------------------------

	protected function render(): void {
		$settings = $this->get_settings_for_display();

		// Build config array to pass to the JS booking engine.
		$config = array(
			'theme'           => $settings['theme_preset'],
			'showTitle'       => 'yes' === $settings['show_title'],
			'showProgressBar' => 'yes' === $settings['show_progress_bar'],
			'compactMode'     => 'yes' === $settings['compact_mode'],
			'stepLayout'      => $settings['step_layout'],
			'servicesColumns' => (int) $settings['services_columns'],
			'cardStyle'       => $settings['card_style'],
			'buttonStyle'     => $settings['button_style'],
			'successMessage'  => ! empty( $settings['custom_success_message'] ) ? $settings['custom_success_message'] : null,
			'redirectUrl'     => ! empty( $settings['redirect_url']['url'] ) ? esc_url( $settings['redirect_url']['url'] ) : null,
			'restUrl'         => esc_url_raw( rest_url( 'aab/v1' ) ),
			'nonce'           => wp_create_nonce( 'wp_rest' ),
		);

		$wrapper_classes = array( 'aab-wrapper' );
		$wrapper_classes[] = 'aab-theme-' . sanitize_html_class( $settings['theme_preset'] );
		$wrapper_classes[] = 'aab-btn-' . sanitize_html_class( $settings['button_style'] );
		$wrapper_classes[] = 'aab-card-' . sanitize_html_class( $settings['card_style'] );
		$wrapper_classes[] = 'aab-layout-' . sanitize_html_class( $settings['step_layout'] );
		if ( 'yes' === $settings['compact_mode'] ) {
			$wrapper_classes[] = 'aab-compact';
		}
		?>
		<div class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>"
		     data-aab-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">

			<?php if ( 'yes' === $settings['show_title'] && ! empty( $settings['widget_title'] ) ) : ?>
				<h2 class="aab-widget-title"><?php echo esc_html( $settings['widget_title'] ); ?></h2>
			<?php endif; ?>

			<?php if ( 'yes' === $settings['show_progress_bar'] ) : ?>
				<div class="aab-progress-bar" role="progressbar" aria-valuemin="1" aria-valuemax="4" aria-valuenow="1">
					<?php
					$steps = array(
						1 => __( 'Service', 'advanced-appointment-booking' ),
						2 => __( 'Date & Time', 'advanced-appointment-booking' ),
						3 => __( 'Your Info', 'advanced-appointment-booking' ),
						4 => __( 'Confirm', 'advanced-appointment-booking' ),
					);
					foreach ( $steps as $n => $label ) :
						?>
						<div class="aab-progress-step <?php echo 1 === $n ? 'is-active' : ''; ?>" data-step="<?php echo esc_attr( $n ); ?>">
							<span class="aab-progress-dot"><?php echo esc_html( $n ); ?></span>
							<span class="aab-progress-label"><?php echo esc_html( $label ); ?></span>
						</div>
						<?php if ( $n < 4 ) : ?>
							<div class="aab-progress-line"></div>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<!-- Step 1: Service Selection -->
			<div class="aab-step aab-step-1 is-active" data-step="1">
				<h3 class="aab-step-title"><?php esc_html_e( 'Select a Service', 'advanced-appointment-booking' ); ?></h3>
				<div class="aab-services-search" style="display:none;">
					<input type="search" class="aab-search-input" placeholder="<?php esc_attr_e( 'Search services…', 'advanced-appointment-booking' ); ?>" aria-label="<?php esc_attr_e( 'Search services', 'advanced-appointment-booking' ); ?>">
				</div>
				<div class="aab-services-grid" data-columns="<?php echo esc_attr( $settings['services_columns'] ); ?>">
					<div class="aab-loading"><?php esc_html_e( 'Loading services…', 'advanced-appointment-booking' ); ?></div>
				</div>
			</div>

			<!-- Step 2: Date & Time -->
			<div class="aab-step aab-step-2" data-step="2">
				<h3 class="aab-step-title"><?php esc_html_e( 'Choose Date & Time', 'advanced-appointment-booking' ); ?></h3>
				<div class="aab-datetime-wrapper">
					<div class="aab-calendar-container">
						<input type="text" class="aab-date-picker" readonly placeholder="<?php esc_attr_e( 'Select a date', 'advanced-appointment-booking' ); ?>" aria-label="<?php esc_attr_e( 'Appointment date', 'advanced-appointment-booking' ); ?>">
					</div>
					<div class="aab-slots-container">
						<div class="aab-slots-grid">
							<p class="aab-slots-placeholder"><?php esc_html_e( 'Select a date to see available slots.', 'advanced-appointment-booking' ); ?></p>
						</div>
					</div>
				</div>
			</div>

			<!-- Step 3: Customer Form -->
			<div class="aab-step aab-step-3" data-step="3">
				<h3 class="aab-step-title"><?php esc_html_e( 'Your Information', 'advanced-appointment-booking' ); ?></h3>
				<div class="aab-form-fields">
					<div class="aab-loading"><?php esc_html_e( 'Loading form…', 'advanced-appointment-booking' ); ?></div>
				</div>
			</div>

			<!-- Step 4: Summary -->
			<div class="aab-step aab-step-4" data-step="4">
				<h3 class="aab-step-title"><?php esc_html_e( 'Confirm Your Booking', 'advanced-appointment-booking' ); ?></h3>
				<div class="aab-summary">
					<div class="aab-summary-service"></div>
					<div class="aab-summary-datetime"></div>
					<div class="aab-summary-customer"></div>
				</div>
			</div>

			<!-- Success Screen -->
			<div class="aab-step aab-step-success" data-step="success" style="display:none;">
				<div class="aab-success-icon">✅</div>
				<h3 class="aab-success-title"><?php esc_html_e( 'Booking Confirmed!', 'advanced-appointment-booking' ); ?></h3>
				<p class="aab-success-message"></p>
				<p class="aab-success-ref"></p>
			</div>

			<!-- Navigation -->
			<div class="aab-navigation">
				<button class="aab-btn aab-btn-secondary aab-btn-back" style="display:none;">
					← <?php esc_html_e( 'Back', 'advanced-appointment-booking' ); ?>
				</button>
				<button class="aab-btn aab-btn-primary aab-btn-next">
					<?php esc_html_e( 'Next', 'advanced-appointment-booking' ); ?> →
				</button>
			</div>

			<!-- Global status messages -->
			<div class="aab-status-message" role="alert" aria-live="polite" style="display:none;"></div>

		</div>
		<?php
	}

	/**
	 * Render plain text for Elementor's Copy/Paste feature.
	 */
	protected function content_template(): void {
		?>
		<div class="aab-wrapper aab-theme-{{ settings.theme_preset }} aab-preview-placeholder">
			<# if ( settings.show_title === 'yes' && settings.widget_title ) { #>
				<h2 class="aab-widget-title">{{ settings.widget_title }}</h2>
			<# } #>
			<div class="aab-preview-steps">
				<div class="aab-preview-step">1 Service</div>
				<div class="aab-preview-step">2 Date & Time</div>
				<div class="aab-preview-step">3 Your Info</div>
				<div class="aab-preview-step">4 Confirm</div>
			</div>
			<p class="aab-preview-note">
				<?php esc_html_e( 'Advanced Appointment Booking widget — full preview available on the frontend.', 'advanced-appointment-booking' ); ?>
			</p>
		</div>
		<?php
	}
}

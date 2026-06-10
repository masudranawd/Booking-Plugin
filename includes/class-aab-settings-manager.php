<?php
/**
 * Settings manager.
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes plugin settings stored in the aab_settings table.
 * Uses a static in-memory cache so each setting group is fetched once per request.
 */
class AAB_Settings_Manager extends AAB_Database {

	/** @var array<string,mixed> In-memory cache. */
	private static array $cache = array();

	/**
	 * Retrieve a setting group (decoded JSON).
	 *
	 * @param string $key     Setting key (e.g. 'feature_flags', 'general', 'default_style').
	 * @param mixed  $default Default value if the key doesn't exist.
	 * @return mixed
	 */
	public function get( string $key, $default = null ) {
		if ( isset( self::$cache[ $key ] ) ) {
			return self::$cache[ $key ];
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare(
				"SELECT setting_value FROM {$this->table_settings} WHERE setting_key = %s",
				$key
			),
			ARRAY_A
		);

		if ( ! $row ) {
			return $default;
		}

		$decoded               = json_decode( $row['setting_value'], true );
		$value                 = ( JSON_ERROR_NONE === json_last_error() ) ? $decoded : $row['setting_value'];
		self::$cache[ $key ]   = $value;

		return $value;
	}

	/**
	 * Save a setting group (encodes as JSON automatically).
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Value (will be JSON-encoded if array/object).
	 * @return bool
	 */
	public function set( string $key, $value ): bool {
		$encoded = is_array( $value ) || is_object( $value ) ? wp_json_encode( $value ) : $value;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$result = $this->wpdb->replace(
			$this->table_settings,
			array(
				'setting_key'   => $key,
				'setting_value' => $encoded,
				'autoload'      => 1,
			),
			array( '%s', '%s', '%d' )
		);

		if ( false !== $result ) {
			self::$cache[ $key ] = $value;
			return true;
		}

		return false;
	}

	/**
	 * Retrieve a specific value inside a setting group.
	 *
	 * @param string $group   Setting group key.
	 * @param string $setting Key within the group.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public function get_value( string $group, string $setting, $default = null ) {
		$data = $this->get( $group, array() );
		return is_array( $data ) && isset( $data[ $setting ] ) ? $data[ $setting ] : $default;
	}

	/**
	 * Return all feature flags.
	 *
	 * @return array<string,bool>
	 */
	public function get_feature_flags(): array {
		$defaults = array(
			'service_filter'      => true,
			'email_notification'  => true,
			'sms_notification'    => false,
			'multi_service'       => false,
			'payment_integration' => false,
		);

		$flags = $this->get( 'feature_flags', $defaults );
		return wp_parse_args( $flags, $defaults );
	}

	/**
	 * Return the default style configuration.
	 *
	 * @return array<string,string>
	 */
	public function get_default_style(): array {
		$defaults = array(
			'primary_color'    => '#4F46E5',
			'secondary_color'  => '#22C55E',
			'background_color' => '#FFFFFF',
			'text_color'       => '#111827',
			'border_radius'    => '12px',
			'button_style'     => 'rounded',
			'font_family'      => 'Inter',
			'shadow'           => 'soft',
			'theme'            => 'modern_blue',
		);

		$style = $this->get( 'default_style', $defaults );
		return wp_parse_args( $style, $defaults );
	}

	/**
	 * Flush the in-memory cache (useful after saving).
	 */
	public function flush_cache(): void {
		self::$cache = array();
	}
}

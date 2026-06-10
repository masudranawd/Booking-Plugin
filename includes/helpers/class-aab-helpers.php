<?php
/**
 * General helper utilities.
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Static utility methods used throughout the plugin.
 */
class AAB_Helpers {

	/**
	 * Format a price with currency symbol.
	 *
	 * @param float  $price    Price value.
	 * @param string $symbol   Currency symbol.
	 * @param string $currency Currency code (fallback).
	 * @return string
	 */
	public static function format_price( float $price, string $symbol = '$', string $currency = 'USD' ): string {
		if ( 0.0 === $price ) {
			return __( 'Free', 'advanced-appointment-booking' );
		}
		return $symbol . number_format( $price, 2 );
	}

	/**
	 * Format a duration in minutes to a human-readable string.
	 *
	 * @param int $minutes Duration in minutes.
	 * @return string e.g. "1 h 30 min".
	 */
	public static function format_duration( int $minutes ): string {
		if ( $minutes < 60 ) {
			/* translators: %d: number of minutes */
			return sprintf( _n( '%d min', '%d min', $minutes, 'advanced-appointment-booking' ), $minutes );
		}
		$h   = intdiv( $minutes, 60 );
		$min = $minutes % 60;
		if ( 0 === $min ) {
			/* translators: %d: number of hours */
			return sprintf( _n( '%d h', '%d h', $h, 'advanced-appointment-booking' ), $h );
		}
		return sprintf(
			/* translators: 1: hours, 2: minutes */
			__( '%1$d h %2$d min', 'advanced-appointment-booking' ),
			$h,
			$min
		);
	}

	/**
	 * Format a date string to the WordPress date format.
	 *
	 * @param string $date_str Date string YYYY-MM-DD.
	 * @return string Formatted date.
	 */
	public static function format_date( string $date_str ): string {
		$ts = strtotime( $date_str );
		return $ts ? date_i18n( get_option( 'date_format' ), $ts ) : $date_str;
	}

	/**
	 * Format a time string to the WordPress time format.
	 *
	 * @param string $time_str Time string HH:MM or HH:MM:SS.
	 * @return string Formatted time.
	 */
	public static function format_time( string $time_str ): string {
		$ts = strtotime( $time_str );
		return $ts ? date_i18n( get_option( 'time_format' ), $ts ) : $time_str;
	}

	/**
	 * Interpolate template placeholders in a string.
	 *
	 * Replaces {key} with corresponding values from $data.
	 *
	 * @param string $template Template string.
	 * @param array  $data     Key-value pairs.
	 * @return string
	 */
	public static function interpolate( string $template, array $data ): string {
		$search  = array_map( static fn( $k ) => '{' . $k . '}', array_keys( $data ) );
		$replace = array_values( $data );
		return str_replace( $search, $replace, $template );
	}

	/**
	 * Generate CSS custom properties from a style configuration array.
	 *
	 * @param array  $style  Style config.
	 * @param string $selector CSS selector to scope variables (default ':root').
	 * @return string CSS block.
	 */
	public static function generate_css_vars( array $style, string $selector = ':root' ): string {
		$map = array(
			'primary_color'    => '--aab-primary',
			'secondary_color'  => '--aab-secondary',
			'background_color' => '--aab-bg',
			'text_color'       => '--aab-text',
			'border_radius'    => '--aab-radius',
			'font_family'      => '--aab-font',
		);

		$vars = '';
		foreach ( $map as $key => $var ) {
			if ( ! empty( $style[ $key ] ) ) {
				$vars .= sprintf( '%s:%s;', esc_attr( $var ), esc_attr( $style[ $key ] ) );
			}
		}

		return $vars ? "{$selector}{{$vars}}" : '';
	}

	/**
	 * Sanitize a hex color, returning a fallback if invalid.
	 *
	 * @param string $color    Input color string.
	 * @param string $fallback Fallback color.
	 * @return string
	 */
	public static function sanitize_color( string $color, string $fallback = '#4F46E5' ): string {
		$sanitized = sanitize_hex_color( $color );
		return $sanitized ?: $fallback;
	}

	/**
	 * Return a WordPress-style REST error response.
	 *
	 * @param WP_Error $error The error object.
	 * @return WP_REST_Response
	 */
	public static function rest_error( WP_Error $error ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => $error->get_error_message(),
				'code'    => $error->get_error_code(),
			),
			400
		);
	}

	/**
	 * Return a successful REST response.
	 *
	 * @param mixed  $data    Response data.
	 * @param string $message Optional success message.
	 * @param int    $status  HTTP status code (default 200).
	 * @return WP_REST_Response
	 */
	public static function rest_success( $data = null, string $message = '', int $status = 200 ): WP_REST_Response {
		$body = array( 'success' => true );
		if ( $message ) {
			$body['message'] = $message;
		}
		if ( null !== $data ) {
			$body['data'] = $data;
		}
		return new WP_REST_Response( $body, $status );
	}
}

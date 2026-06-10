<?php
/**
 * Dynamic form engine.
 *
 * @package AdvancedAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads form field configuration from the database and renders HTML fields dynamically.
 * No frontend code changes are needed when new fields are added via the admin.
 */
class AAB_Form_Engine extends AAB_Database {

	/**
	 * Retrieve all active form fields for a given step, ordered by sort_order.
	 *
	 * @param int $step Step number (default 3 = customer info step).
	 * @return array
	 */
	public function get_fields( int $step = 3 ): array {
		return $this->get_rows(
			$this->table_form_fields,
			array(
				'step'      => $step,
				'is_active' => 1,
			),
			'sort_order ASC, id ASC'
		);
	}

	/**
	 * Get a single field by its key.
	 *
	 * @param string $key Field key.
	 * @return array|null
	 */
	public function get_field_by_key( string $key ): ?array {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare(
				"SELECT * FROM {$this->table_form_fields} WHERE field_key = %s AND is_active = 1",
				$key
			),
			ARRAY_A
		);
		return $row ?: null;
	}

	/**
	 * Render all form fields for a step as HTML.
	 *
	 * @param int   $step   Step number.
	 * @param array $values Pre-filled values (field_key => value).
	 * @return string HTML output.
	 */
	public function render_fields( int $step = 3, array $values = array() ): string {
		$fields = $this->get_fields( $step );
		$html   = '';

		foreach ( $fields as $field ) {
			$html .= $this->render_field( $field, $values[ $field['field_key'] ] ?? '' );
		}

		return $html;
	}

	/**
	 * Render a single field.
	 *
	 * @param array  $field Field configuration row.
	 * @param mixed  $value Current value.
	 * @return string HTML.
	 */
	public function render_field( array $field, $value = '' ): string {
		$id          = 'aab_field_' . esc_attr( $field['field_key'] );
		$name        = 'aab_fields[' . esc_attr( $field['field_key'] ) . ']';
		$required    = $field['is_required'] ? ' required' : '';
		$req_mark    = $field['is_required'] ? ' <span class="aab-required" aria-hidden="true">*</span>' : '';
		$placeholder = esc_attr( $field['placeholder'] ?? '' );
		$label_html  = sprintf(
			'<label class="aab-field-label" for="%s">%s%s</label>',
			esc_attr( $id ),
			esc_html( $field['label'] ),
			$req_mark
		);

		$input_html = '';

		switch ( $field['field_type'] ) {
			case 'textarea':
				$input_html = sprintf(
					'<textarea id="%s" name="%s" class="aab-field-input aab-textarea" placeholder="%s" rows="4"%s data-field="%s">%s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					$placeholder,
					$required,
					esc_attr( $field['field_key'] ),
					esc_textarea( $value )
				);
				break;

			case 'select':
				$options     = $this->parse_options( $field['options'] ?? '' );
				$options_html = sprintf( '<option value="">%s</option>', esc_html__( '— Select —', 'advanced-appointment-booking' ) );
				foreach ( $options as $opt ) {
					$selected     = selected( $value, $opt['value'], false );
					$options_html .= sprintf(
						'<option value="%s"%s>%s</option>',
						esc_attr( $opt['value'] ),
						$selected,
						esc_html( $opt['label'] )
					);
				}
				$input_html = sprintf(
					'<select id="%s" name="%s" class="aab-field-input aab-select"%s data-field="%s">%s</select>',
					esc_attr( $id ),
					esc_attr( $name ),
					$required,
					esc_attr( $field['field_key'] ),
					$options_html
				);
				break;

			case 'radio':
				$options    = $this->parse_options( $field['options'] ?? '' );
				$input_html = '<div class="aab-radio-group">';
				foreach ( $options as $i => $opt ) {
					$checked     = checked( $value, $opt['value'], false );
					$input_html .= sprintf(
						'<label class="aab-radio-label"><input type="radio" id="%s_%d" name="%s" value="%s" class="aab-radio"%s%s data-field="%s"> %s</label>',
						esc_attr( $id ),
						$i,
						esc_attr( $name ),
						esc_attr( $opt['value'] ),
						$checked,
						$required,
						esc_attr( $field['field_key'] ),
						esc_html( $opt['label'] )
					);
				}
				$input_html .= '</div>';
				break;

			case 'checkbox':
				$options    = $this->parse_options( $field['options'] ?? '' );
				$values_arr = is_array( $value ) ? $value : array();
				$input_html = '<div class="aab-checkbox-group">';
				foreach ( $options as $i => $opt ) {
					$checked     = in_array( $opt['value'], $values_arr, true ) ? ' checked' : '';
					$input_html .= sprintf(
						'<label class="aab-checkbox-label"><input type="checkbox" id="%s_%d" name="%s[]" value="%s" class="aab-checkbox"%s data-field="%s"> %s</label>',
						esc_attr( $id ),
						$i,
						esc_attr( $name ),
						esc_attr( $opt['value'] ),
						$checked,
						esc_attr( $field['field_key'] ),
						esc_html( $opt['label'] )
					);
				}
				$input_html .= '</div>';
				break;

			default:
				// text, email, tel, number, date, file, etc.
				$type       = in_array( $field['field_type'], array( 'text','email','tel','number','date','file' ), true )
					? $field['field_type'] : 'text';
				$input_html = sprintf(
					'<input type="%s" id="%s" name="%s" class="aab-field-input" placeholder="%s" value="%s"%s data-field="%s">',
					esc_attr( $type ),
					esc_attr( $id ),
					esc_attr( $name ),
					$placeholder,
					esc_attr( $value ),
					$required,
					esc_attr( $field['field_key'] )
				);
				break;
		}

		return sprintf(
			'<div class="aab-form-field aab-field-type-%s" data-required="%s">%s%s</div>',
			esc_attr( $field['field_type'] ),
			$field['is_required'] ? '1' : '0',
			$label_html,
			$input_html
		);
	}

	/**
	 * Validate submitted form data against the field configuration.
	 *
	 * @param array $submitted Submitted values (field_key => value).
	 * @param int   $step      Form step.
	 * @return true|WP_Error
	 */
	public function validate( array $submitted, int $step = 3 ) {
		$fields = $this->get_fields( $step );
		$errors = array();

		foreach ( $fields as $field ) {
			$key   = $field['field_key'];
			$value = $submitted[ $key ] ?? '';

			if ( $field['is_required'] && ( '' === $value || array() === $value || null === $value ) ) {
				/* translators: %s: field label */
				$errors[] = sprintf( __( '%s is required.', 'advanced-appointment-booking' ), $field['label'] );
				continue;
			}

			// Type-specific validation.
			if ( $value ) {
				switch ( $field['field_type'] ) {
					case 'email':
						if ( ! is_email( $value ) ) {
							/* translators: %s: field label */
							$errors[] = sprintf( __( '%s must be a valid email address.', 'advanced-appointment-booking' ), $field['label'] );
						}
						break;
					case 'number':
						if ( ! is_numeric( $value ) ) {
							/* translators: %s: field label */
							$errors[] = sprintf( __( '%s must be a number.', 'advanced-appointment-booking' ), $field['label'] );
						}
						break;
				}
			}
		}

		if ( ! empty( $errors ) ) {
			return new WP_Error( 'validation', implode( ' ', $errors ) );
		}

		return true;
	}

	/**
	 * Sanitize a set of submitted field values.
	 *
	 * @param array $data Raw submitted data (field_key => value).
	 * @return array Sanitized data.
	 */
	public function sanitize( array $data ): array {
		$clean = array();
		foreach ( $data as $key => $value ) {
			$key = sanitize_key( $key );
			if ( is_array( $value ) ) {
				$clean[ $key ] = array_map( 'sanitize_text_field', $value );
			} else {
				$clean[ $key ] = sanitize_textarea_field( $value );
			}
		}
		return $clean;
	}

	/**
	 * Create a new form field.
	 *
	 * @param array $data Field data.
	 * @return int|WP_Error New field ID or error.
	 */
	public function create_field( array $data ) {
		if ( empty( $data['field_key'] ) || empty( $data['label'] ) ) {
			return new WP_Error( 'validation', __( 'Field key and label are required.', 'advanced-appointment-booking' ) );
		}

		$existing = $this->get_field_by_key( sanitize_key( $data['field_key'] ) );
		if ( $existing ) {
			return new WP_Error( 'duplicate', __( 'A field with this key already exists.', 'advanced-appointment-booking' ) );
		}

		$row = array(
			'field_key'   => sanitize_key( $data['field_key'] ),
			'label'       => sanitize_text_field( $data['label'] ),
			'field_type'  => sanitize_key( $data['field_type'] ?? 'text' ),
			'placeholder' => sanitize_text_field( $data['placeholder'] ?? '' ),
			'options'     => wp_json_encode( $data['options'] ?? array() ),
			'is_required' => (int) (bool) ( $data['is_required'] ?? false ),
			'is_active'   => 1,
			'step'        => (int) ( $data['step'] ?? 3 ),
			'sort_order'  => (int) ( $data['sort_order'] ?? 0 ),
		);

		$id = $this->insert( $this->table_form_fields, $row );
		return $id !== false ? $id : new WP_Error( 'db_error', $this->last_error() );
	}

	/**
	 * Delete a form field by ID.
	 *
	 * @param int $id Field ID.
	 * @return true|WP_Error
	 */
	public function delete_field( int $id ) {
		$result = $this->delete( $this->table_form_fields, array( 'id' => $id ) );
		return $result !== false ? true : new WP_Error( 'db_error', $this->last_error() );
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Parse a JSON options string into [ ['value'=>…, 'label'=>…] ].
	 *
	 * @param string $raw JSON or newline-separated string.
	 * @return array
	 */
	private function parse_options( string $raw ): array {
		if ( ! $raw ) {
			return array();
		}
		$decoded = json_decode( $raw, true );
		if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
			// Normalize to {value, label}.
			return array_map(
				static function ( $item ) {
					if ( is_string( $item ) ) {
						return array( 'value' => $item, 'label' => $item );
					}
					return array(
						'value' => $item['value'] ?? $item[0] ?? '',
						'label' => $item['label'] ?? $item['value'] ?? $item[0] ?? '',
					);
				},
				$decoded
			);
		}
		// Fallback: newline-separated.
		$lines = array_filter( array_map( 'trim', explode( "\n", $raw ) ) );
		return array_map( static fn( $l ) => array( 'value' => $l, 'label' => $l ), $lines );
	}
}

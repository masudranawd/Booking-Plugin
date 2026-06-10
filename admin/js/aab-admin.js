/**
 * Advanced Appointment Booking — Admin JavaScript
 *
 * Handles: modals, AJAX saves, drag-and-drop reordering,
 * settings tabs, booking status updates, field auto-key generation.
 */
/* global jQuery, aabAdmin */

( function ( $ ) {
	'use strict';

	const { ajaxUrl, nonce, i18n } = aabAdmin;

	// =========================================================================
	// Utility helpers
	// =========================================================================

	function ajax( action, data, onSuccess, onError ) {
		$.post( ajaxUrl, Object.assign( { action, nonce }, data ) )
			.done( function ( res ) {
				if ( res.success ) {
					onSuccess && onSuccess( res.data );
				} else {
					const msg = res.data && res.data.message ? res.data.message : i18n.error;
					onError ? onError( msg ) : alert( msg );
				}
			} )
			.fail( function () {
				onError ? onError( i18n.error ) : alert( i18n.error );
			} );
	}

	function openModal( $modal ) {
		$modal.show();
		$( 'body' ).css( 'overflow', 'hidden' );
	}

	function closeModal( $modal ) {
		$modal.hide();
		$( 'body' ).css( 'overflow', '' );
	}

	function setSaveStatus( $el, type, msg ) {
		$el.removeClass( 'success error' ).addClass( type ).text( msg );
		if ( type === 'success' ) {
			setTimeout( () => $el.text( '' ), 3000 );
		}
	}

	// =========================================================================
	// Settings Tabs
	// =========================================================================

	$( document ).on( 'click', '.aab-settings-tab', function () {
		const tab = $( this ).data( 'tab' );
		$( '.aab-settings-tab' ).removeClass( 'is-active' );
		$( this ).addClass( 'is-active' );
		$( '.aab-settings-panel' ).removeClass( 'is-active' );
		$( `.aab-settings-panel[data-panel="${ tab }"]` ).addClass( 'is-active' );
	} );

	// =========================================================================
	// Settings Forms (AJAX save)
	// =========================================================================

	$( document ).on( 'submit', '.aab-settings-form', function ( e ) {
		e.preventDefault();
		const $form    = $( this );
		const $btn     = $form.find( '[type="submit"]' );
		const $status  = $form.find( '.aab-save-status' );
		const section  = $form.data( 'section' );
		const formData = $form.serializeArray().reduce( ( acc, { name, value } ) => {
			acc[ name ] = value;
			return acc;
		}, {} );

		// Collect checkboxes (serializeArray misses unchecked ones).
		$form.find( 'input[type="checkbox"]' ).each( function () {
			if ( ! this.checked ) {
				formData[ this.name ] = '';
			}
		} );

		$btn.prop( 'disabled', true ).text( i18n.saving );

		ajax(
			'aab_save_settings',
			Object.assign( { section }, formData ),
			( data ) => {
				$btn.prop( 'disabled', false ).text( 'Save' );
				setSaveStatus( $status, 'success', data.message || i18n.saved );
			},
			( msg ) => {
				$btn.prop( 'disabled', false ).text( 'Save' );
				setSaveStatus( $status, 'error', msg );
			}
		);
	} );

	// =========================================================================
	// Services
	// =========================================================================

	const $serviceModal = $( '#aab-service-modal' );
	const $serviceForm  = $( '#aab-service-form' );

	// Open service modal.
	$( document ).on( 'click', '.aab-open-service-modal', function () {
		const id      = $( this ).data( 'id' );
		const service = $( this ).data( 'service' );

		$serviceForm[ 0 ].reset();
		$( '#aab-service-id' ).val( 0 );
		$( '#aab-service-modal-title' ).text( id ? 'Edit Service' : 'Add Service' );

		if ( service && id ) {
			$( '#aab-service-id' ).val( service.id );
			$( '#aab-svc-name' ).val( service.name );
			$( '#aab-svc-category' ).val( service.category );
			$( '#aab-svc-description' ).val( service.description );
			$( '#aab-svc-duration' ).val( service.duration );
			$( '#aab-svc-price' ).val( service.price );
			$( '#aab-svc-color' ).val( service.color );
		}

		openModal( $serviceModal );
	} );

	// Save service.
	$serviceForm.on( 'submit', function ( e ) {
		e.preventDefault();
		const $btn = $serviceForm.find( '[type="submit"]' );
		$btn.prop( 'disabled', true ).text( i18n.saving );

		ajax(
			'aab_save_service',
			$serviceForm.serialize(),
			() => {
				closeModal( $serviceModal );
				location.reload();
			},
			( msg ) => {
				$btn.prop( 'disabled', false ).text( 'Save Service' );
				alert( msg );
			}
		);
	} );

	// Delete service.
	$( document ).on( 'click', '.aab-delete-service', function () {
		if ( ! confirm( i18n.confirmDelete ) ) return;
		const id  = $( this ).data( 'id' );
		const $tr = $( this ).closest( 'tr' );

		ajax( 'aab_delete_service', { id }, () => $tr.fadeOut( 300, () => $tr.remove() ) );
	} );

	// =========================================================================
	// Bookings
	// =========================================================================

	// Status change.
	$( document ).on( 'change', '.aab-status-select', function () {
		const id     = $( this ).data( 'id' );
		const status = $( this ).val();
		ajax( 'aab_update_booking_status', { id, status } );
	} );

	// View booking details modal.
	const $bookingModal  = $( '#aab-booking-modal' );
	const $bookingDetail = $( '#aab-booking-detail' );

	$( document ).on( 'click', '.aab-view-booking', function () {
		const booking = $( this ).data( 'booking' );
		let html = '<table class="widefat">';

		html += `<tr><th>Reference</th><td><code>${ booking.booking_ref }</code></td></tr>`;
		html += `<tr><th>Service</th><td>${ booking.service_name }</td></tr>`;
		html += `<tr><th>Date</th><td>${ booking.appointment_date }</td></tr>`;
		html += `<tr><th>Time</th><td>${ booking.appointment_time }</td></tr>`;
		html += `<tr><th>Status</th><td><span class="aab-status-badge aab-status-${ booking.status }">${ booking.status }</span></td></tr>`;

		const customer = booking.customer_data || {};
		Object.entries( customer ).forEach( ( [ key, val ] ) => {
			const label = key.replace( /_/g, ' ' ).replace( /\b\w/g, c => c.toUpperCase() );
			const display = Array.isArray( val ) ? val.join( ', ' ) : val;
			html += `<tr><th>${ label }</th><td>${ display }</td></tr>`;
		} );

		html += '</table>';
		$bookingDetail.html( html );
		openModal( $bookingModal );
	} );

	// =========================================================================
	// Form Fields
	// =========================================================================

	const $fieldModal = $( '#aab-field-modal' );
	const $fieldForm  = $( '#aab-field-form' );

	// Show/hide options textarea based on field type.
	function toggleOptionsField() {
		const type = $( '#aab-fld-type' ).val();
		const needsOptions = [ 'select', 'radio', 'checkbox' ].includes( type );
		$( '.aab-field-options-row' ).toggle( needsOptions );
	}

	$( document ).on( 'change', '#aab-fld-type', toggleOptionsField );

	// Auto-generate field key from label.
	$( document ).on( 'input', '#aab-fld-label', function () {
		const $key = $( '#aab-fld-key' );
		if ( $key.data( 'manual' ) ) return;
		$key.val(
			$( this ).val()
				.toLowerCase()
				.replace( /[^a-z0-9]+/g, '_' )
				.replace( /^_+|_+$/g, '' )
				.substring( 0, 50 )
		);
	} );

	$( document ).on( 'input', '#aab-fld-key', function () {
		$( this ).data( 'manual', $( this ).val() !== '' );
	} );

	// Open field modal.
	$( document ).on( 'click', '.aab-open-field-modal', function () {
		const id    = $( this ).data( 'id' );
		const field = $( this ).data( 'field' );

		$fieldForm[ 0 ].reset();
		$( '#aab-field-id' ).val( 0 );
		$( '#aab-fld-key' ).data( 'manual', false );
		$( '#aab-field-modal-title' ).text( id ? 'Edit Field' : 'Add Form Field' );

		if ( field && id ) {
			$( '#aab-field-id' ).val( field.id );
			$( '#aab-fld-label' ).val( field.label );
			$( '#aab-fld-key' ).val( field.field_key ).data( 'manual', true );
			$( '#aab-fld-type' ).val( field.field_type );
			$( '#aab-fld-placeholder' ).val( field.placeholder );
			$( '#aab-fld-sort' ).val( field.sort_order );
			$( '#aab-fld-required' ).prop( 'checked', !! +field.is_required );

			// Decode options.
			try {
				const opts = typeof field.options === 'string'
					? JSON.parse( field.options )
					: ( field.options || [] );
				$( '#aab-fld-options' ).val( opts.join( '\n' ) );
			} catch ( err ) {
				$( '#aab-fld-options' ).val( '' );
			}
		}

		toggleOptionsField();
		openModal( $fieldModal );
	} );

	// Save field.
	$fieldForm.on( 'submit', function ( e ) {
		e.preventDefault();
		const $btn = $fieldForm.find( '[type="submit"]' );
		$btn.prop( 'disabled', true ).text( i18n.saving );

		ajax(
			'aab_save_field',
			$fieldForm.serialize(),
			() => {
				closeModal( $fieldModal );
				location.reload();
			},
			( msg ) => {
				$btn.prop( 'disabled', false ).text( 'Save Field' );
				alert( msg );
			}
		);
	} );

	// Delete field.
	$( document ).on( 'click', '.aab-delete-field', function () {
		if ( ! confirm( i18n.confirmDelete ) ) return;
		const id  = $( this ).data( 'id' );
		const $tr = $( this ).closest( 'tr' );
		ajax( 'aab_delete_field', { id }, () => $tr.fadeOut( 300, () => $tr.remove() ) );
	} );

	// Drag-and-drop reorder fields.
	if ( $( '#aab-fields-sortable' ).length ) {
		$( '#aab-fields-sortable' ).sortable( {
			handle: '.aab-drag-handle',
			axis: 'y',
			update: function () {
				const order = $( '#aab-fields-sortable tr' ).map( function () {
					return $( this ).data( 'id' );
				} ).get();
				ajax( 'aab_reorder_fields', { order } );
			},
		} );
	}

	// =========================================================================
	// Close modals
	// =========================================================================

	$( document ).on( 'click', '.aab-modal-close, .aab-modal-overlay', function () {
		closeModal( $( this ).closest( '.aab-modal' ) );
	} );

	$( document ).on( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) {
			$( '.aab-modal:visible' ).each( function () {
				closeModal( $( this ) );
			} );
		}
	} );

} )( jQuery );

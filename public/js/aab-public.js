/**
 * Advanced Appointment Booking — Public Frontend JS
 *
 * Multi-step booking engine:
 *   Step 1 → Service selection
 *   Step 2 → Date & time picker
 *   Step 3 → Dynamic customer form
 *   Step 4 → Summary & confirm
 *   Step 5 → Success
 *
 * Communicates with WordPress REST API (aab/v1).
 */
/* global aabData, flatpickr */

( function () {
	'use strict';

	// =========================================================================
	// Bootstrap all widgets on the page
	// =========================================================================

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.aab-wrapper' ).forEach( initWidget );
	} );

	function initWidget( wrapper ) {
		const rawConfig = wrapper.dataset.aabConfig || '{}';
		let config;
		try {
			config = JSON.parse( rawConfig );
		} catch ( e ) {
			config = {};
		}

		const state = {
			currentStep:     1,
			selectedService: null,
			selectedDate:    null,
			selectedTime:    null,
			formFields:      [],
			customerData:    {},
			i18n:            aabData.i18n,
			restUrl:         config.restUrl  || aabData.restUrl,
			nonce:           config.nonce    || aabData.nonce,
			config,
		};

		bindNavigation( wrapper, state );
		loadStep1( wrapper, state );
	}

	// =========================================================================
	// Navigation
	// =========================================================================

	function bindNavigation( wrapper, state ) {
		const btnNext = wrapper.querySelector( '.aab-btn-next' );
		const btnBack = wrapper.querySelector( '.aab-btn-back' );

		btnNext.addEventListener( 'click', function () {
			handleNext( wrapper, state );
		} );

		btnBack.addEventListener( 'click', function () {
			goToStep( wrapper, state, state.currentStep - 1 );
		} );
	}

	async function handleNext( wrapper, state ) {
		const btn = wrapper.querySelector( '.aab-btn-next' );

		switch ( state.currentStep ) {
			case 1:
				if ( ! state.selectedService ) {
					showStatus( wrapper, state.i18n.selectService, 'error' );
					return;
				}
				hideStatus( wrapper );
				await loadStep2( wrapper, state );
				goToStep( wrapper, state, 2 );
				break;

			case 2:
				if ( ! state.selectedDate || ! state.selectedTime ) {
					showStatus( wrapper, state.i18n.selectDateTime, 'error' );
					return;
				}
				hideStatus( wrapper );
				await loadStep3( wrapper, state );
				goToStep( wrapper, state, 3 );
				break;

			case 3: {
				const errors = validateForm( wrapper, state );
				if ( errors.length ) {
					showStatus( wrapper, errors[ 0 ], 'error' );
					return;
				}
				collectFormData( wrapper, state );
				hideStatus( wrapper );
				renderStep4( wrapper, state );
				goToStep( wrapper, state, 4 );
				break;
			}

			case 4:
				btn.disabled = true;
				btn.textContent = state.i18n.loading;
				await submitBooking( wrapper, state, btn );
				break;
		}
	}

	function goToStep( wrapper, state, step ) {
		// Hide all steps.
		wrapper.querySelectorAll( '.aab-step' ).forEach( el => el.classList.remove( 'is-active' ) );

		// Show target step.
		const target = wrapper.querySelector( `.aab-step-${ step }` );
		if ( target ) target.classList.add( 'is-active' );

		state.currentStep = step;

		// Update progress bar.
		updateProgressBar( wrapper, step );

		// Update nav buttons.
		const btnNext = wrapper.querySelector( '.aab-btn-next' );
		const btnBack = wrapper.querySelector( '.aab-btn-back' );

		btnBack.style.display = step > 1 ? '' : 'none';

		if ( step === 4 ) {
			btnNext.textContent = state.i18n.confirm;
		} else {
			btnNext.textContent = state.i18n.next;
		}

		btnNext.disabled = false;
	}

	function updateProgressBar( wrapper, activeStep ) {
		const steps = wrapper.querySelectorAll( '.aab-progress-step' );
		const lines = wrapper.querySelectorAll( '.aab-progress-line' );

		steps.forEach( ( el, i ) => {
			const n = i + 1;
			el.classList.toggle( 'is-active', n === activeStep );
			el.classList.toggle( 'is-done', n < activeStep );
			el.setAttribute( 'aria-current', n === activeStep ? 'step' : '' );
		} );

		lines.forEach( ( el, i ) => {
			el.classList.toggle( 'is-done', i + 1 < activeStep );
		} );

		const pb = wrapper.querySelector( '.aab-progress-bar' );
		if ( pb ) pb.setAttribute( 'aria-valuenow', activeStep );
	}

	// =========================================================================
	// Step 1: Services
	// =========================================================================

	async function loadStep1( wrapper, state ) {
		const grid = wrapper.querySelector( '.aab-services-grid' );
		if ( ! grid ) return;

		grid.innerHTML = `<div class="aab-loading">${ state.i18n.loading }</div>`;

		try {
			const data = await apiGet( state, '/services?grouped=1' );
			const grouped = data.data || {};
			renderServicesGrid( wrapper, state, grid, grouped );

			// Wire up search if feature flag is enabled.
			const searchWrap = wrapper.querySelector( '.aab-services-search' );
			if ( searchWrap ) {
				searchWrap.style.display = '';
				const input = searchWrap.querySelector( '.aab-search-input' );
				input && input.addEventListener( 'input', () => {
					filterServices( grid, input.value.trim().toLowerCase() );
				} );
			}
		} catch ( e ) {
			grid.innerHTML = `<p style="color:#EF4444;">${ state.i18n.bookingError }</p>`;
		}
	}

	function renderServicesGrid( wrapper, state, grid, grouped ) {
		grid.innerHTML = '';

		Object.entries( grouped ).forEach( ( [ category, services ] ) => {
			const catEl = document.createElement( 'div' );
			catEl.className = 'aab-service-category';
			catEl.textContent = category;
			grid.appendChild( catEl );

			services.forEach( service => {
				const card = createServiceCard( service );
				card.addEventListener( 'click', () => selectService( wrapper, state, grid, card, service ) );
				grid.appendChild( card );
			} );
		} );

		if ( ! grid.children.length ) {
			grid.innerHTML = '<p>No services available.</p>';
		}
	}

	function createServiceCard( service ) {
		const card = document.createElement( 'div' );
		card.className = 'aab-service-card';
		card.dataset.serviceId = service.id;
		card.style.setProperty( '--aab-card-color', service.color || 'var(--aab-primary)' );
		card.setAttribute( 'role', 'button' );
		card.setAttribute( 'tabindex', '0' );
		card.setAttribute( 'aria-pressed', 'false' );

		const priceText = parseFloat( service.price ) === 0
			? 'Free'
			: '$' + parseFloat( service.price ).toFixed( 2 );

		card.innerHTML = `
			<div class="aab-selected-check">✓</div>
			<div class="aab-service-card-name">${ esc( service.name ) }</div>
			${ service.description ? `<div class="aab-service-card-desc">${ esc( service.description ) }</div>` : '' }
			<div class="aab-service-card-meta">
				<span class="aab-service-card-duration">⏱ ${ formatDuration( service.duration ) }</span>
				<span class="aab-service-card-price">${ esc( priceText ) }</span>
			</div>`;

		card.addEventListener( 'keydown', e => {
			if ( e.key === 'Enter' || e.key === ' ' ) card.click();
		} );

		return card;
	}

	function selectService( wrapper, state, grid, card, service ) {
		grid.querySelectorAll( '.aab-service-card' ).forEach( c => {
			c.classList.remove( 'is-selected' );
			c.setAttribute( 'aria-pressed', 'false' );
		} );
		card.classList.add( 'is-selected' );
		card.setAttribute( 'aria-pressed', 'true' );
		state.selectedService = service;
		hideStatus( wrapper );
	}

	function filterServices( grid, query ) {
		grid.querySelectorAll( '.aab-service-card' ).forEach( card => {
			const text = card.textContent.toLowerCase();
			card.style.display = text.includes( query ) ? '' : 'none';
		} );
	}

	// =========================================================================
	// Step 2: Date & Time
	// =========================================================================

	async function loadStep2( wrapper, state ) {
		const dateInput = wrapper.querySelector( '.aab-date-picker' );
		if ( ! dateInput ) return;

		// Destroy existing flatpickr instance if any.
		if ( dateInput._flatpickr ) dateInput._flatpickr.destroy();

		flatpickr( dateInput, {
			minDate:   'today',
			dateFormat: 'Y-m-d',
			disableMobile: false,
			onChange: async function ( selectedDates, dateStr ) {
				state.selectedDate = dateStr;
				state.selectedTime = null;
				await loadSlots( wrapper, state, dateStr );
			},
		} );
	}

	async function loadSlots( wrapper, state, date ) {
		const grid = wrapper.querySelector( '.aab-slots-grid' );
		if ( ! grid ) return;

		grid.innerHTML = `<div class="aab-loading">${ state.i18n.loading }</div>`;

		try {
			const data  = await apiGet( state, `/slots?service_id=${ state.selectedService.id }&date=${ date }` );
			const slots = data.data.slots || [];
			renderSlots( wrapper, state, grid, slots );
		} catch ( e ) {
			grid.innerHTML = `<p class="aab-slots-placeholder" style="color:#EF4444;">${ state.i18n.bookingError }</p>`;
		}
	}

	function renderSlots( wrapper, state, grid, slots ) {
		grid.innerHTML = '';

		if ( ! slots.length ) {
			grid.innerHTML = `<p class="aab-slots-placeholder">No available slots for this date.</p>`;
			return;
		}

		const heading = document.createElement( 'h4' );
		heading.textContent = 'Available Times';
		heading.style.gridColumn = '1 / -1';
		heading.style.fontSize = '12px';
		heading.style.fontWeight = '700';
		heading.style.textTransform = 'uppercase';
		heading.style.letterSpacing = '.5px';
		heading.style.color = 'var(--aab-muted)';
		heading.style.margin = '0 0 4px';
		grid.appendChild( heading );

		slots.forEach( slot => {
			const btn = document.createElement( 'button' );
			btn.className = 'aab-slot-btn';
			btn.textContent = formatTime( slot );
			btn.type = 'button';
			btn.setAttribute( 'aria-pressed', 'false' );

			btn.addEventListener( 'click', function () {
				grid.querySelectorAll( '.aab-slot-btn' ).forEach( b => {
					b.classList.remove( 'is-selected' );
					b.setAttribute( 'aria-pressed', 'false' );
				} );
				btn.classList.add( 'is-selected' );
				btn.setAttribute( 'aria-pressed', 'true' );
				state.selectedTime = slot;
				hideStatus( wrapper );
			} );

			grid.appendChild( btn );
		} );
	}

	// =========================================================================
	// Step 3: Dynamic Form
	// =========================================================================

	async function loadStep3( wrapper, state ) {
		const container = wrapper.querySelector( '.aab-form-fields' );
		if ( ! container ) return;

		container.innerHTML = `<div class="aab-loading">${ state.i18n.loading }</div>`;

		try {
			const data = await apiGet( state, '/form-fields?step=3' );
			state.formFields = data.data || [];
			renderFormFields( container, state );
		} catch ( e ) {
			container.innerHTML = `<p style="color:#EF4444;">${ state.i18n.bookingError }</p>`;
		}
	}

	function renderFormFields( container, state ) {
		container.innerHTML = '';

		state.formFields.forEach( field => {
			const wrap = document.createElement( 'div' );
			wrap.className = `aab-form-field aab-field-type-${ esc( field.field_type ) }`;
			wrap.dataset.required = field.is_required ? '1' : '0';

			const label = document.createElement( 'label' );
			label.className = 'aab-field-label';
			label.setAttribute( 'for', `aab_field_${ field.field_key }` );
			label.innerHTML = esc( field.label ) + ( field.is_required
				? ' <span class="aab-required" aria-hidden="true">*</span>' : '' );
			wrap.appendChild( label );

			const input = createInputEl( field, state.customerData[ field.field_key ] || '' );
			wrap.appendChild( input );

			container.appendChild( wrap );
		} );
	}

	function createInputEl( field, value ) {
		const id   = `aab_field_${ field.field_key }`;
		const name = `aab_fields[${ field.field_key }]`;
		const req  = field.is_required ? true : false;

		switch ( field.field_type ) {
			case 'textarea': {
				const ta = document.createElement( 'textarea' );
				ta.id = id; ta.name = name;
				ta.className = 'aab-field-input aab-textarea';
				ta.placeholder = field.placeholder || '';
				ta.rows = 4;
				ta.required = req;
				ta.dataset.field = field.field_key;
				ta.value = value;
				return ta;
			}
			case 'select': {
				const sel = document.createElement( 'select' );
				sel.id = id; sel.name = name;
				sel.className = 'aab-field-input aab-select';
				sel.required = req;
				sel.dataset.field = field.field_key;
				const blank = new Option( '— Select —', '' );
				sel.appendChild( blank );
				( field.options || [] ).forEach( opt => {
					const o = typeof opt === 'string' ? { value: opt, label: opt } : opt;
					const optEl = new Option( o.label, o.value );
					if ( o.value === value ) optEl.selected = true;
					sel.appendChild( optEl );
				} );
				return sel;
			}
			case 'radio': {
				const wrap = document.createElement( 'div' );
				wrap.className = 'aab-radio-group';
				( field.options || [] ).forEach( ( opt, i ) => {
					const o   = typeof opt === 'string' ? { value: opt, label: opt } : opt;
					const lbl = document.createElement( 'label' );
					lbl.className = 'aab-radio-label';
					const inp = document.createElement( 'input' );
					inp.type = 'radio'; inp.name = name;
					inp.id = `${ id }_${ i }`; inp.value = o.value;
					inp.required = req;
					inp.dataset.field = field.field_key;
					if ( o.value === value ) inp.checked = true;
					lbl.appendChild( inp );
					lbl.appendChild( document.createTextNode( ' ' + o.label ) );
					wrap.appendChild( lbl );
				} );
				return wrap;
			}
			case 'checkbox': {
				const wrap = document.createElement( 'div' );
				wrap.className = 'aab-checkbox-group';
				const values = Array.isArray( value ) ? value : [];
				( field.options || [] ).forEach( ( opt, i ) => {
					const o   = typeof opt === 'string' ? { value: opt, label: opt } : opt;
					const lbl = document.createElement( 'label' );
					lbl.className = 'aab-checkbox-label';
					const inp = document.createElement( 'input' );
					inp.type = 'checkbox';
					inp.name = `${ name }[]`;
					inp.id = `${ id }_${ i }`; inp.value = o.value;
					inp.dataset.field = field.field_key;
					if ( values.includes( o.value ) ) inp.checked = true;
					lbl.appendChild( inp );
					lbl.appendChild( document.createTextNode( ' ' + o.label ) );
					wrap.appendChild( lbl );
				} );
				return wrap;
			}
			default: {
				const inp = document.createElement( 'input' );
				const allowedTypes = [ 'text','email','tel','number','date','file' ];
				inp.type = allowedTypes.includes( field.field_type ) ? field.field_type : 'text';
				inp.id = id; inp.name = name;
				inp.className = 'aab-field-input';
				inp.placeholder = field.placeholder || '';
				inp.required = req;
				inp.dataset.field = field.field_key;
				inp.value = value;
				return inp;
			}
		}
	}

	// =========================================================================
	// Form validation & collection
	// =========================================================================

	function validateForm( wrapper, state ) {
		const errors = [];
		clearFieldErrors( wrapper );

		state.formFields.forEach( field => {
			if ( ! field.is_required ) return;

			const value = getFieldValue( wrapper, field );
			const isEmpty = value === '' || ( Array.isArray( value ) && value.length === 0 );

			if ( isEmpty ) {
				errors.push( `${ field.label } is required.` );
				markFieldError( wrapper, field.field_key );
			} else if ( field.field_type === 'email' && value && ! isValidEmail( value ) ) {
				errors.push( `${ field.label } must be a valid email address.` );
				markFieldError( wrapper, field.field_key );
			}
		} );

		return errors;
	}

	function collectFormData( wrapper, state ) {
		state.customerData = {};
		state.formFields.forEach( field => {
			state.customerData[ field.field_key ] = getFieldValue( wrapper, field );
		} );
	}

	function getFieldValue( wrapper, field ) {
		const key  = field.field_key;
		const id   = `aab_field_${ key }`;

		if ( field.field_type === 'checkbox' ) {
			return Array.from(
				wrapper.querySelectorAll( `input[data-field="${ key }"]:checked` )
			).map( el => el.value );
		}

		if ( field.field_type === 'radio' ) {
			const checked = wrapper.querySelector( `input[data-field="${ key }"]:checked` );
			return checked ? checked.value : '';
		}

		const el = wrapper.querySelector( `[data-field="${ key }"], #${ id }` );
		return el ? el.value : '';
	}

	function markFieldError( wrapper, key ) {
		const id  = `aab_field_${ key }`;
		const el  = wrapper.querySelector( `[data-field="${ key }"], #${ id }` );
		if ( el ) el.classList.add( 'aab-error' );
	}

	function clearFieldErrors( wrapper ) {
		wrapper.querySelectorAll( '.aab-error' ).forEach( el => el.classList.remove( 'aab-error' ) );
	}

	// =========================================================================
	// Step 4: Summary
	// =========================================================================

	function renderStep4( wrapper, state ) {
		const service = state.selectedService;

		const priceText = parseFloat( service.price ) === 0
			? 'Free'
			: '$' + parseFloat( service.price ).toFixed( 2 );

		// Service section.
		const summaryService = wrapper.querySelector( '.aab-summary-service' );
		summaryService.innerHTML = buildSummarySection(
			'Service',
			1,
			[
				[ 'Name', service.name ],
				[ 'Duration', formatDuration( service.duration ) ],
				[ 'Price', priceText ],
			]
		);

		// Date & Time section.
		const summaryDt = wrapper.querySelector( '.aab-summary-datetime' );
		summaryDt.innerHTML = buildSummarySection(
			'Date & Time',
			2,
			[
				[ 'Date', formatDisplayDate( state.selectedDate ) ],
				[ 'Time', formatTime( state.selectedTime ) ],
			]
		);

		// Customer section.
		const summaryCustomer = wrapper.querySelector( '.aab-summary-customer' );
		const customerRows = Object.entries( state.customerData )
			.filter( ( [ , v ] ) => v !== '' && ! ( Array.isArray( v ) && v.length === 0 ) )
			.map( ( [ k, v ] ) => [
				k.replace( /_/g, ' ' ).replace( /\b\w/g, c => c.toUpperCase() ),
				Array.isArray( v ) ? v.join( ', ' ) : v,
			] );

		summaryCustomer.innerHTML = buildSummarySection( 'Your Information', 3, customerRows );

		// Bind edit buttons.
		wrapper.querySelectorAll( '.aab-summary-edit-btn' ).forEach( btn => {
			btn.addEventListener( 'click', () => goToStep( wrapper, state, +btn.dataset.step ) );
		} );
	}

	function buildSummarySection( title, step, rows ) {
		const rowsHtml = rows.map( ( [ label, value ] ) => `
			<div class="aab-summary-row">
				<span class="aab-summary-row-label">${ esc( label ) }</span>
				<span class="aab-summary-row-value">${ esc( String( value ) ) }</span>
			</div>` ).join( '' );

		return `
		<div class="aab-summary-section">
			<div class="aab-summary-section-header">
				<span class="aab-summary-section-title">${ esc( title ) }</span>
				<button class="aab-summary-edit-btn" data-step="${ step }" type="button">Edit</button>
			</div>
			<div class="aab-summary-body">${ rowsHtml }</div>
		</div>`;
	}

	// =========================================================================
	// Step 5: Submit
	// =========================================================================

	async function submitBooking( wrapper, state, btn ) {
		const payload = {
			service_id:       state.selectedService.id,
			appointment_date: state.selectedDate,
			appointment_time: state.selectedTime,
			customer_data:    state.customerData,
		};

		try {
			const res = await apiPost( state, '/bookings', payload );

			if ( res.success ) {
				showSuccessScreen( wrapper, state, res );
			} else {
				showStatus( wrapper, res.message || state.i18n.bookingError, 'error' );
				btn.disabled = false;
				btn.textContent = state.i18n.confirm;
			}
		} catch ( e ) {
			showStatus( wrapper, state.i18n.bookingError, 'error' );
			btn.disabled = false;
			btn.textContent = state.i18n.confirm;
		}
	}

	function showSuccessScreen( wrapper, state, res ) {
		// Hide all steps and navigation.
		wrapper.querySelectorAll( '.aab-step' ).forEach( el => el.classList.remove( 'is-active' ) );
		wrapper.querySelector( '.aab-navigation' ).style.display = 'none';
		wrapper.querySelector( '.aab-progress-bar' ) &&
			( wrapper.querySelector( '.aab-progress-bar' ).style.display = 'none' );

		const successEl = wrapper.querySelector( '.aab-step-success' );
		successEl.style.display = 'block';

		const msg = state.config.successMessage
			|| ( res.message )
			|| state.i18n.bookingSuccess;

		const msgEl  = successEl.querySelector( '.aab-success-message' );
		const refEl  = successEl.querySelector( '.aab-success-ref' );

		if ( msgEl ) msgEl.textContent = msg;
		if ( refEl && res.data && res.data.booking_ref ) {
			refEl.textContent = 'Reference: ' + res.data.booking_ref;
		}

		// Optional redirect.
		if ( state.config.redirectUrl ) {
			setTimeout( () => { window.location.href = state.config.redirectUrl; }, 3000 );
		}
	}

	// =========================================================================
	// API helpers
	// =========================================================================

	async function apiGet( state, path ) {
		const res = await fetch( state.restUrl + path, {
			headers: {
				'X-WP-Nonce': state.nonce,
			},
		} );
		if ( ! res.ok ) throw new Error( `HTTP ${ res.status }` );
		return res.json();
	}

	async function apiPost( state, path, body ) {
		const res = await fetch( state.restUrl + path, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce':   state.nonce,
			},
			body: JSON.stringify( body ),
		} );
		return res.json();
	}

	// =========================================================================
	// Status messages
	// =========================================================================

	function showStatus( wrapper, msg, type ) {
		const el = wrapper.querySelector( '.aab-status-message' );
		if ( ! el ) return;
		el.textContent = msg;
		el.className   = `aab-status-message aab-${ type }`;
		el.style.display = '';
	}

	function hideStatus( wrapper ) {
		const el = wrapper.querySelector( '.aab-status-message' );
		if ( el ) el.style.display = 'none';
	}

	// =========================================================================
	// Pure utility functions
	// =========================================================================

	function esc( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#039;' );
	}

	function formatDuration( minutes ) {
		const m = parseInt( minutes, 10 );
		if ( m < 60 ) return `${ m } min`;
		const h   = Math.floor( m / 60 );
		const rem = m % 60;
		return rem ? `${ h } h ${ rem } min` : `${ h } h`;
	}

	function formatTime( timeStr ) {
		if ( ! timeStr ) return '';
		const [ h, m ] = timeStr.split( ':' );
		const hour   = parseInt( h, 10 );
		const suffix = hour >= 12 ? 'PM' : 'AM';
		const h12    = hour % 12 || 12;
		return `${ h12 }:${ m } ${ suffix }`;
	}

	function formatDisplayDate( dateStr ) {
		if ( ! dateStr ) return '';
		const d = new Date( dateStr + 'T00:00:00' );
		return d.toLocaleDateString( undefined, { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' } );
	}

	function isValidEmail( email ) {
		return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email );
	}

} )();

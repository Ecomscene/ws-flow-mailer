/**
 * WS Flow Mailer admin JS — vanilla, no dependencies.
 * Handles the provider field toggle and the "Test verbinding" button.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var providerSelect = document.getElementById( 'wsfm_provider' );
		var sections = document.querySelectorAll( '.wsfm-provider-fields' );

		function toggleProviderFields() {
			if ( ! providerSelect ) {
				return;
			}
			sections.forEach( function ( section ) {
				section.style.display =
					section.getAttribute( 'data-provider' ) === providerSelect.value ? '' : 'none';
			} );
		}

		if ( providerSelect ) {
			providerSelect.addEventListener( 'change', toggleProviderFields );
			toggleProviderFields();
		}

		var testButton = document.getElementById( 'wsfm-test-connection' );
		var testResult = document.getElementById( 'wsfm-test-result' );

		if ( ! testButton || ! testResult ) {
			return;
		}

		testButton.addEventListener( 'click', function () {
			testButton.disabled = true;
			testResult.className = 'wsfm-test-pending';
			testResult.textContent = window.wsfmAdmin.testing;

			var body = new URLSearchParams();
			body.append( 'action', 'wsfm_test_connection' );
			body.append( '_ajax_nonce', window.wsfmAdmin.testNonce );

			fetch( window.wsfmAdmin.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString(),
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( json ) {
					testResult.className = json.success ? 'wsfm-test-success' : 'wsfm-test-error';
					testResult.textContent =
						json.data && json.data.message ? json.data.message : 'Onbekende fout.';
				} )
				.catch( function () {
					testResult.className = 'wsfm-test-error';
					testResult.textContent = 'Verzoek mislukt. Probeer het opnieuw.';
				} )
				.finally( function () {
					testButton.disabled = false;
				} );
		} );
	} );
} )();

/**
 * Widgety poukazů na nástěnce: formuláře s data-vvoleman-route odešle přes REST (POST, nonce wp_rest)
 * a vloží vrácené HTML. Vzhled a překlady karet jsou v PHP.
 */
( function () {
	const settings = window.vvolemanVouchersDashboard;

	function output( form ) {
		return form.querySelector( '[data-vvoleman-output]' ) || form.closest( '[data-vvoleman-widget]' ).querySelector( '[data-vvoleman-output]' );
	}

	function alertHtml( message ) {
		const box = document.createElement( 'div' );
		box.className = 'vvoleman-alert';
		box.setAttribute( 'role', 'alert' );
		box.textContent = message;
		return box.outerHTML;
	}

	function submit( form ) {
		const widget = form.closest( '[data-vvoleman-widget]' );
		const buttons = form.querySelectorAll( 'button' );
		buttons.forEach( ( button ) => ( button.disabled = true ) );
		widget.setAttribute( 'aria-busy', 'true' );

		return window.wp
			.apiFetch( {
				path: settings.path + form.dataset.vvolemanRoute,
				method: 'POST',
				data: Object.fromEntries( new FormData( form ) ),
			} )
			.then( ( response ) => {
				if ( form.hasAttribute( 'data-vvoleman-replace' ) ) {
					widget.dataset.vvolemanForm = widget.innerHTML;
					widget.innerHTML = response.html;
				} else {
					output( form ).innerHTML = response.html;
				}
			} )
			.catch( ( error ) => {
				output( form ).innerHTML = alertHtml( ( error && error.message ) || settings.error );
			} )
			.finally( () => {
				buttons.forEach( ( button ) => ( button.disabled = false ) );
				widget.removeAttribute( 'aria-busy' );
			} );
	}

	document.addEventListener( 'submit', ( event ) => {
		const form = event.target.closest( 'form[data-vvoleman-route]' );
		if ( ! form ) {
			return;
		}
		event.preventDefault();
		submit( form );
	} );

	document.addEventListener( 'click', ( event ) => {
		const reset = event.target.closest( '[data-vvoleman-reset]' );
		if ( ! reset ) {
			return;
		}
		const widget = reset.closest( '[data-vvoleman-widget]' );
		widget.innerHTML = widget.dataset.vvolemanForm || '';
		const first = widget.querySelector( 'input:not([type=hidden])' );
		if ( first ) {
			first.focus();
		}
	} );
}() );

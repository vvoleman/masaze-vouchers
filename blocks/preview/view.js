/**
 * Živý náhled poukazu: délka podle zvolené varianty, jméno podle pole „Pro koho“.
 */
( function ( $ ) {
	$( function () {
		const preview = document.querySelector( '.vvoleman-voucher-preview' );
		if ( ! preview ) {
			return;
		}
		const recipient = preview.querySelector( '[data-voucher="recipient"]' );
		const duration = preview.querySelector( '[data-voucher="duration"]' );
		const example = recipient.textContent;
		const input = document.getElementById( 'vvoleman-recipient' );

		if ( input ) {
			input.addEventListener( 'input', () => {
				recipient.textContent = input.value.trim() || example;
			} );
		}

		$( 'form.variations_form' ).on( 'woocommerce_variation_has_changed', function () {
			const labels = $( this )
				.find( '.variations select' )
				.toArray()
				.filter( ( select ) => select.value )
				.map( ( select ) => select.options[ select.selectedIndex ].text );
			if ( labels.length ) {
				duration.textContent = labels.join( ', ' );
			}
		} );
	} );
} )( window.jQuery );

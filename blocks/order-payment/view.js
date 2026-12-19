/**
 * Tlačítka „Kopírovat“ u údajů k platbě.
 */
( function () {
	const { __ } = window.wp.i18n;

	document.addEventListener( 'click', async ( event ) => {
		const button = event.target.closest( '[data-copy]' );
		if ( ! button ) {
			return;
		}
		try {
			await navigator.clipboard.writeText( button.dataset.copy );
			button.textContent = __( 'Zkopírováno', 'annalou-vouchers' );
		} catch {
			button.textContent = __( 'Nelze kopírovat', 'annalou-vouchers' );
		}
		setTimeout( () => ( button.textContent = __( 'Kopírovat', 'annalou-vouchers' ) ), 2000 );
	} );
} )();

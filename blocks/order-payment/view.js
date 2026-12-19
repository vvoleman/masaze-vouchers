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
			button.textContent = __( 'Copied', 'vvoleman-vouchers' );
		} catch {
			button.textContent = __( 'Cannot copy', 'vvoleman-vouchers' );
		}
		setTimeout( () => ( button.textContent = __( 'Copy', 'vvoleman-vouchers' ) ), 2000 );
	} );
} )();

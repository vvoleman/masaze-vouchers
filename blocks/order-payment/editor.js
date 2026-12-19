( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { useBlockProps } = wp.blockEditor;
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;

	// V editoru žádná objednávka není; skutečný obsah vykreslí server na stránce potvrzení.
	registerBlockType( 'vvoleman-vouchers/order-payment', {
		edit: () =>
			el(
				'div',
				useBlockProps( { className: 'vvoleman-order-payment is-placeholder' } ),
				el( 'p', null, __( 'Thank-you message, order number and bank transfer details with a QR code. Shown to the customer after placing the order.', 'vvoleman-vouchers' ) )
			),
		save: () => null,
	} );
} )( window.wp );

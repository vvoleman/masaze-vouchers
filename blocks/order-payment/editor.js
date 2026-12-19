( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { useBlockProps } = wp.blockEditor;
	const { createElement: el } = wp.element;
	const { __ } = wp.i18n;

	// V editoru žádná objednávka není; skutečný obsah vykreslí server na stránce potvrzení.
	registerBlockType( 'annalou-vouchers/order-payment', {
		edit: () =>
			el(
				'div',
				useBlockProps( { className: 'annalou-order-payment is-placeholder' } ),
				el( 'p', null, __( 'Poděkování, číslo objednávky a údaje k převodu s QR kódem. Zobrazí se zákazníkovi po odeslání objednávky.', 'annalou-vouchers' ) )
			),
		save: () => null,
	} );
} )( window.wp );

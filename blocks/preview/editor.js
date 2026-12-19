/**
 * Editor: náhled vykreslený serverem. Bez buildu, jen globální wp.*.
 */
( function ( wp ) {
	const el = wp.element.createElement;

	wp.blocks.registerBlockType( 'vvoleman-vouchers/preview', {
		edit: function Edit( props ) {
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el( wp.serverSideRender, { block: props.name, urlQueryArgs: { post_id: props.context.postId } } )
			);
		},
		save: () => null,
	} );
} )( window.wp );

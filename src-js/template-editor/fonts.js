/**
 * Načte fonty šablon do prohlížeče, aby náhled v editoru odpovídal PDF.
 * Přibalené fonty mají veřejnou URL, nahrané se stahují přes REST (nejsou veřejné).
 */
import apiFetch from '@wordpress/api-fetch';

function base64ToBuffer( data ) {
	const binary = window.atob( data );
	const bytes = new Uint8Array( binary.length );
	for ( let i = 0; i < binary.length; i++ ) {
		bytes[ i ] = binary.charCodeAt( i );
	}
	return bytes.buffer;
}

export async function loadFonts( fonts ) {
	await Promise.all(
		fonts.map( async ( font ) => {
			try {
				const source = font.url
					? `url(${ font.url })`
					: base64ToBuffer(
							(
								await apiFetch( {
									path: `/vvoleman-vouchers/v1/fonts/${ font.index }`,
								} )
							).data
					  );
				const face = new window.FontFace(
					`vv-${ font.family }`,
					source,
					{
						weight: String( font.weight ),
						style: font.italic ? 'italic' : 'normal',
					}
				);
				document.fonts.add( await face.load() );
			} catch ( e ) {
				// Font se nenačetl: náhled použije náhradní písmo, PDF to neovlivní.
			}
		} )
	);
}

export function fontOptions( fonts ) {
	const seen = new Map();
	fonts.forEach( ( f ) => {
		if ( ! seen.has( f.family ) ) {
			seen.set( f.family, { label: f.label, value: f.family } );
		}
	} );
	return [ ...seen.values() ];
}

export function weightOptions( fonts, family ) {
	const weights = [
		...new Set(
			fonts
				.filter( ( f ) => f.family === family )
				.map( ( f ) => f.weight )
		),
	].sort( ( a, b ) => a - b );
	return ( weights.length ? weights : [ 400 ] ).map( ( w ) => ( {
		label: String( w ),
		value: String( w ),
	} ) );
}

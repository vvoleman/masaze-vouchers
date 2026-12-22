/**
 * Načte fonty šablon do prohlížeče, aby náhled v editoru odpovídal PDF.
 * Každé místo rodiny (normal, bold, italic, bold_italic) dostane stejný soubor jako v PDF
 * (FaceChooser v PHP), takže prohlížeč nic nedopočítává ani netučí.
 * Přibalené fonty mají veřejnou URL, nahrané se stahují přes REST (nejsou veřejné).
 */
import apiFetch from '@wordpress/api-fetch';

const SLOTS = {
	normal: [ '400', 'normal' ],
	bold: [ '700', 'normal' ],
	italic: [ '400', 'italic' ],
	bold_italic: [ '700', 'italic' ],
};

function base64ToBuffer( data ) {
	const binary = window.atob( data );
	const bytes = new Uint8Array( binary.length );
	for ( let i = 0; i < binary.length; i++ ) {
		bytes[ i ] = binary.charCodeAt( i );
	}
	return bytes.buffer;
}

/*
 * Pevná výška písma bez ohledu na metriky souboru: účaří je pak v řádku vždy na stejném místě
 * a lineTop() ho posune tam, kam ho klade Dompdf.
 */
const LINE_METRICS = {
	ascentOverride: '80%',
	descentOverride: '20%',
	lineGapOverride: '0%',
};

/**
 * Horní okraj řádku v editoru tak, aby účaří bylo jako v PDF.
 * Dompdf kreslí účaří na 0,8 výšky řádku (FrameReflower\Block). Prohlížeč s LINE_METRICS
 * ho má na polovině výšky řádku plus 0,3 velikosti písma, rozdíl je 0,3 × (výška řádku − velikost).
 *
 * @param {number} y          Horní okraj řádku podle sazby v bodech.
 * @param {number} size       Velikost písma v bodech.
 * @param {number} lineHeight Výška řádku (násobek velikosti).
 * @return {number} Horní okraj v bodech.
 */
export const lineTop = ( y, size, lineHeight ) =>
	y + 0.3 * size * ( lineHeight - 1 );

export const cssFamily = ( family ) => `"vv-${ family }"`;

/**
 * @param {Object} data Data editoru (slots, faces).
 * @return {Promise<void>} Hotovo, i když se některý font nenačte.
 */
export async function loadFonts( data ) {
	const sources = {};
	const source = ( index ) => {
		const face = data.faces[ index ];
		if ( face.url ) {
			return Promise.resolve( `url(${ face.url })` );
		}
		sources[ index ] ??= apiFetch( {
			path: `/vvoleman-vouchers/v1/fonts/${ index }`,
		} ).then( ( result ) => base64ToBuffer( result.data ) );
		return sources[ index ];
	};
	const jobs = [];
	Object.entries( data.slots ).forEach( ( [ family, slots ] ) => {
		Object.entries( slots ).forEach( ( [ slot, index ] ) => {
			const [ weight, style ] = SLOTS[ slot ];
			jobs.push(
				source( index )
					.then( ( src ) =>
						new window.FontFace( `vv-${ family }`, src, {
							weight,
							style,
							...LINE_METRICS,
						} ).load()
					)
					.then( ( face ) => document.fonts.add( face ) )
					.catch( () => {
						// Font se nenačetl: náhled použije náhradní písmo, PDF to neovlivní.
					} )
			);
		} );
	} );
	await Promise.all( jobs );
}

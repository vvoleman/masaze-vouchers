/**
 * Sazba textu do oblasti, přesná kopie src/Domain/Template/Text/TextFitter.php.
 * Editor tak ukazuje stejnou velikost písma a stejné řádky, jaké budou v PDF.
 * Změnu je nutné udělat v obou souborech; hlídají to společné testy tests/fixtures/text-fit.json.
 */

export const POINTS_PER_MM = 72 / 25.4;

const STEP = 0.5;
const EPSILON = 1e-6;
const ELLIPSIS = '…';
const NBSP = '\u00A0';
const NO_BREAK = [
	/(?<![^ \u00A0])([AIKOSUVZaikosuvz]) +/gu,
	/(\d) +(?=\p{L})/gu,
	/(\d\.) +(?=\d)/gu,
];

/**
 * Šířka textu v bodech (každý znak plus prostrkání).
 *
 * @param {{widths: Object<string, number>, fallback: number}} glyphs        Šířky znaků v tisícinách em.
 * @param {string}                                             text          Text.
 * @param {number}                                             size          Velikost písma.
 * @param {number}                                             letterSpacing Prostrkání v bodech.
 * @return {number} Šířka.
 */
export function measure( glyphs, text, size, letterSpacing ) {
	let width = 0;
	for ( const char of text ) {
		const w = glyphs.widths[ char.codePointAt( 0 ) ];
		width += ( ( w ?? glyphs.fallback ) / 1000 ) * size + letterSpacing;
	}
	return width;
}

function paragraphs( text ) {
	return text
		.replace( /\r\n?/g, '\n' )
		.split( '\n' )
		.map( ( paragraph ) => {
			let p = paragraph
				.replace( /[ \t]+/g, ' ' )
				.replace( /^ +| +$/g, '' );
			NO_BREAK.forEach( ( pattern ) => {
				p = p.replace( pattern, `$1${ NBSP }` );
			} );
			return p;
		} )
		.filter( ( p ) => p !== '' );
}

function wrap( paras, glyphs, size, box, breakWords ) {
	const fits = ( line ) =>
		measure( glyphs, line, size, box.letterSpacing ) <= box.width + EPSILON;
	const lines = [];
	for ( const paragraph of paras ) {
		let line = '';
		for ( const word of paragraph.split( ' ' ) ) {
			const candidate = line === '' ? word : `${ line } ${ word }`;
			if ( fits( candidate ) ) {
				line = candidate;
				continue;
			}
			if ( line !== '' ) {
				lines.push( line );
			}
			line = word;
			if ( fits( line ) ) {
				continue;
			}
			if ( ! breakWords ) {
				return null;
			}
			const chars = Array.from( line );
			line = '';
			for ( const char of chars ) {
				if ( line !== '' && ! fits( line + char ) ) {
					lines.push( line );
					line = '';
				}
				line += char;
			}
		}
		lines.push( line );
	}
	return lines;
}

const trimEnd = ( text ) => text.replace( /[ \u00A0]+$/u, '' );

function truncate( lines, glyphs, size, box ) {
	const max = Math.max(
		1,
		Math.floor( ( box.height + EPSILON ) / ( size * box.lineHeight ) )
	);
	const kept = lines.slice( 0, max );
	if ( kept.length === lines.length ) {
		return kept;
	}
	const chars = Array.from( trimEnd( kept[ max - 1 ] ) );
	while (
		chars.length &&
		measure(
			glyphs,
			chars.join( '' ) + ELLIPSIS,
			size,
			box.letterSpacing
		) >
			box.width + EPSILON
	) {
		chars.pop();
	}
	kept[ max - 1 ] = trimEnd( chars.join( '' ) ) + ELLIPSIS;
	return kept;
}

/**
 * @typedef {Object} FitBox
 * @property {number}  width         Šířka v bodech.
 * @property {number}  height        Výška v bodech.
 * @property {number}  max           Největší velikost písma.
 * @property {number}  min           Nejmenší velikost písma.
 * @property {number}  lineHeight    Výška řádku (násobek velikosti).
 * @property {number}  letterSpacing Prostrkání v bodech.
 * @property {boolean} uppercase     Velká písmena.
 */

/**
 * Najde největší velikost, ve které se text vejde, a zalomí ho.
 *
 * @param {string} text   Text s dosazenými údaji.
 * @param {Object} glyphs Šířky znaků.
 * @param {FitBox} box    Oblast.
 * @return {{size: number, lines: string[], shrunk: boolean, overflow: boolean}} Výsledek.
 */
export function fitText( text, glyphs, box ) {
	const paras = paragraphs( box.uppercase ? text.toUpperCase() : text );
	if ( ! paras.length ) {
		return { size: box.max, lines: [], shrunk: false, overflow: false };
	}
	let size = box.max;
	let result = null;
	while ( result === null ) {
		const atMin = size <= box.min + EPSILON;
		const lines = wrap( paras, glyphs, size, box, atMin );
		const shrunk = size < box.max - EPSILON;
		if (
			lines !== null &&
			lines.length * size * box.lineHeight <= box.height + EPSILON
		) {
			result = { size, lines, shrunk, overflow: false };
		} else if ( atMin ) {
			result = {
				size,
				lines: truncate( lines ?? [], glyphs, size, box ),
				shrunk,
				overflow: true,
			};
		} else {
			size = Math.max( box.min, size - STEP );
		}
	}
	return result;
}

/**
 * Pozice řádků v oblasti v bodech (jako TextFitter::place()).
 *
 * @param {Object} fit    Výsledek fitText().
 * @param {Object} glyphs Šířky znaků.
 * @param {FitBox} box    Oblast.
 * @param {string} align  left, center, right.
 * @param {string} valign top, center, bottom.
 * @return {{text: string, x: number, y: number}[]} Řádky.
 */
export function placeLines( fit, glyphs, box, align, valign ) {
	const lineHeight = fit.size * box.lineHeight;
	const free = box.height - fit.lines.length * lineHeight;
	const top = { top: 0, center: free / 2, bottom: free }[ valign ] ?? 0;
	return fit.lines.map( ( text, index ) => {
		const rest =
			box.width - measure( glyphs, text, fit.size, box.letterSpacing );
		return {
			text,
			x: { left: 0, center: rest / 2, right: rest }[ align ] ?? 0,
			y: top + index * lineHeight,
		};
	} );
}

/**
 * Oblast pro sazbu z rámečku v mm a stylu prvku (jako FitBox::of()).
 *
 * @param {Object} box   Rámeček {x, y, width, height} v mm.
 * @param {Object} style Styl textu.
 * @return {FitBox} Oblast.
 */
export function fitBox( box, style ) {
	return {
		width: box.width * POINTS_PER_MM,
		height: box.height * POINTS_PER_MM,
		max: style.size,
		min: Math.min( style.size, style.min_size ?? style.size ),
		lineHeight: style.line_height,
		letterSpacing: style.letter_spacing,
		uppercase: style.uppercase,
	};
}

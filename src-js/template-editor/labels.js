/**
 * Popisky formátů a čísla v jazyce administrace (desetinná čárka v češtině).
 */
import { __, _n, sprintf } from '@wordpress/i18n';

const numbers = new Intl.NumberFormat(
	document.documentElement.lang || undefined,
	{ maximumFractionDigits: 1 }
);

export const mm = ( value ) => numbers.format( value );

export function formatLabel( format ) {
	const key = `${ format.size }-${ format.orientation }`;
	const known = {
		'A5-landscape': __( 'A5 landscape', 'vvoleman-vouchers' ),
		'DL-landscape': __( 'DL envelope', 'vvoleman-vouchers' ),
		'A4-portrait': __( 'A4 portrait', 'vvoleman-vouchers' ),
	};
	return (
		known[ key ] ??
		sprintf(
			/* translators: 1: paper size such as A6, 2: orientation. */
			__( '%1$s %2$s', 'vvoleman-vouchers' ),
			format.size,
			format.orientation === 'landscape'
				? __( 'landscape', 'vvoleman-vouchers' )
				: __( 'portrait', 'vvoleman-vouchers' )
		)
	);
}

export const pt = ( value ) => numbers.format( value );

/**
 * Krátký stav oblasti do seznamu: velikost písma, zmenšení, nevejde se.
 *
 * @param {Object}      element Prvek.
 * @param {Object|null} layout  Výsledek layoutText() u textu.
 * @return {{text: string, tone: string}} Text a barva (ok, shrunk, error, muted).
 */
export function regionStatus( element, layout ) {
	if ( element.type === 'qr' ) {
		return { text: __( 'QR', 'vvoleman-vouchers' ), tone: 'muted' };
	}
	if ( element.type !== 'text' ) {
		return { text: __( 'Image', 'vvoleman-vouchers' ), tone: 'muted' };
	}
	if ( layout.hidden ) {
		return {
			text: __( 'hidden, no value', 'vvoleman-vouchers' ),
			tone: 'muted',
		};
	}
	if ( layout.overflow ) {
		return {
			text: __( 'does not fit', 'vvoleman-vouchers' ),
			tone: 'error',
		};
	}
	if ( layout.shrunk ) {
		return {
			text: sprintf(
				/* translators: %s: font size in points. */
				__( 'shrunk to %s pt', 'vvoleman-vouchers' ),
				pt( layout.size )
			),
			tone: 'shrunk',
		};
	}
	return {
		/* translators: %s: font size in points. */
		text: sprintf( __( '%s pt', 'vvoleman-vouchers' ), pt( layout.size ) ),
		tone: 'ok',
	};
}

/**
 * Vysvětlení sazby pod velikostí písma v inspektoru.
 *
 * @param {Object} element Textový prvek.
 * @param {Object} layout  Výsledek layoutText().
 * @return {string} Věta.
 */
export function fitMessage( element, layout ) {
	const { size, min_size: min } = element.style;
	if ( layout.hidden ) {
		return __(
			'The sample has no value here, so the region stays empty.',
			'vvoleman-vouchers'
		);
	}
	if ( layout.overflow ) {
		return sprintf(
			/* translators: %s: smallest font size in points. */
			__(
				'The text does not fit even at %s pt and is cut. Make the region bigger or lower the smallest size.',
				'vvoleman-vouchers'
			),
			pt( Math.min( min, size ) )
		);
	}
	const lines = layout.lines.length;
	if ( layout.shrunk ) {
		return sprintf(
			/* translators: 1: largest size, 2: used size, 3: number of lines. */
			_n(
				'The text is longer, so it shrank from %1$s to %2$s pt on %3$d line. It still fits.',
				'The text is longer, so it shrank from %1$s to %2$s pt and wraps to %3$d lines. It still fits.',
				lines,
				'vvoleman-vouchers'
			),
			pt( size ),
			pt( layout.size ),
			lines
		);
	}
	return sprintf(
		/* translators: 1: font size, 2: number of lines. */
		_n(
			'The text fits at the full size of %1$s pt on %2$d line.',
			'The text fits at the full size of %1$s pt on %2$d lines.',
			lines,
			'vvoleman-vouchers'
		),
		pt( size ),
		lines
	);
}

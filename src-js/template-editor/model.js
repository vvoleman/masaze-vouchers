/**
 * Čisté funkce nad definicí šablony (bez Reactu), aby šly snadno číst i testovat.
 */

export const PAGE_SIZES = {
	A4: [ 210, 297 ],
	A5: [ 148, 210 ],
	A6: [ 105, 148 ],
	DL: [ 99, 210 ],
};

export const PX_PER_MM = 96 / 25.4;

export function pageDimensions( definition ) {
	const [ w, h ] = PAGE_SIZES[ definition.size ] || PAGE_SIZES.A5;
	return definition.orientation === 'landscape' ? [ h, w ] : [ w, h ];
}

export const round = ( value, step = 0.5 ) => Math.round( value / step ) * step;

export const clone = ( value ) => JSON.parse( JSON.stringify( value ) );

export function defaultStyle() {
	return {
		font: 'montserrat',
		size: 14,
		weight: 400,
		italic: false,
		color: '#222222',
		align: 'left',
		letter_spacing: 0,
		line_height: 1.2,
		uppercase: false,
	};
}

export function newElement( type, definition, extra = {} ) {
	const [ w, h ] = pageDimensions( definition );
	if ( type === 'qr' ) {
		const size = Math.min( 30, w / 3 );
		return {
			type,
			box: {
				x: round( ( w - size ) / 2 ),
				y: round( ( h - size ) / 2 ),
				width: size,
				height: size,
			},
			content: '{booking_url}',
			color: '#000000',
			hide_if_empty: true,
		};
	}
	if ( type === 'image' ) {
		return {
			type,
			box: { x: 10, y: 10, width: 40, height: 20 },
			image_id: extra.image_id,
		};
	}
	const width = round( w * 0.6 );
	return {
		type: 'text',
		box: {
			x: round( ( w - width ) / 2 ),
			y: round( h / 2 - 6 ),
			width,
			height: 12,
		},
		content: extra.content || '{service}',
		style: defaultStyle(),
		hide_if_empty: false,
	};
}

export function fillPlaceholders( text, values ) {
	return text.replace( /\{([a-z_]+)\}/g, ( match, name ) =>
		name in values ? values[ name ] : match
	);
}

export function hasEmptyPlaceholder( text, values ) {
	const names = [ ...text.matchAll( /\{([a-z_]+)\}/g ) ].map(
		( m ) => m[ 1 ]
	);
	return names.some(
		( name ) => name in values && String( values[ name ] ).trim() === ''
	);
}

/**
 * Přichycení pozice k okrajům a středu stránky a k ostatním prvkům (tolerance v mm).
 * Vrací novou pozici a seznam vodítek k vykreslení.
 *
 * @param {Object}   box       Pozice a velikost v mm.
 * @param {Object[]} others    Ostatní prvky stránky.
 * @param {number[]} page      Šířka a výška stránky v mm.
 * @param {number}   tolerance Vzdálenost přichycení v mm.
 * @return {{box: Object, guides: Object[]}} Nová pozice a vodítka.
 */
export function snapBox( box, others, page, tolerance = 1.5 ) {
	const [ pw, ph ] = page;
	const xTargets = [ 0, pw / 2, pw ];
	const yTargets = [ 0, ph / 2, ph ];
	others.forEach( ( o ) => {
		xTargets.push( o.x, o.x + o.width / 2, o.x + o.width );
		yTargets.push( o.y, o.y + o.height / 2, o.y + o.height );
	} );
	const guides = [];
	const snapAxis = ( start, size, targets, axis ) => {
		const edges = [ start, start + size / 2, start + size ];
		let best = null;
		edges.forEach( ( edge, i ) => {
			targets.forEach( ( target ) => {
				const diff = target - edge;
				if (
					Math.abs( diff ) <= tolerance &&
					( best === null ||
						Math.abs( diff ) < Math.abs( best.diff ) )
				) {
					best = { diff, target, i };
				}
			} );
		} );
		if ( best === null ) {
			return round( start );
		}
		guides.push( { axis, at: best.target } );
		return start + best.diff;
	};
	return {
		box: {
			...box,
			x: snapAxis( box.x, box.width, xTargets, 'x' ),
			y: snapAxis( box.y, box.height, yTargets, 'y' ),
		},
		guides,
	};
}

export function cssFamily( family, fonts ) {
	return fonts.some( ( f ) => f.family === family )
		? `"vv-${ family }"`
		: '"vv-dejavu-sans"';
}

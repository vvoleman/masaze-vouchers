/**
 * Čisté funkce nad definicí šablony (bez Reactu), aby šly snadno číst i testovat.
 * Rozměry jsou v mm, velikosti písma v bodech, stejně jako v PHP (TemplateDefinition).
 */
import { __ } from '@wordpress/i18n';
import { fitBox, fitText, placeLines } from './fit';

export const PAGE_SIZES = {
	A4: [ 210, 297 ],
	A5: [ 148, 210 ],
	A6: [ 105, 148 ],
	DL: [ 99, 210 ],
};

export const MM_PER_PT = 25.4 / 72;
export const PRINT_DPI = 300;
export const BLURRY_DPI = 200;
export const QR_MIN = 18;
export const MIN_REGION = 3;
export const SWATCHES = [ '#1d1d1f', '#C2187A', '#3c434a', '#ffffff' ];

export function pageDimensions( definition ) {
	const [ w, h ] = PAGE_SIZES[ definition.size ] || PAGE_SIZES.A5;
	return definition.orientation === 'landscape' ? [ h, w ] : [ w, h ];
}

export const round = ( value, step = 0.5 ) => Math.round( value / step ) * step;

export const clamp = ( value, min, max ) =>
	Math.min( Math.max( value, min ), max );

export const clone = ( value ) => JSON.parse( JSON.stringify( value ) );

/**
 * Pixely fotky potřebné pro ostrý tisk formátu.
 *
 * @param {number} mm Rozměr v mm.
 * @return {number} Pixely při 300 DPI.
 */
export const pixelsFor = ( mm ) => Math.round( ( mm / 25.4 ) * PRINT_DPI );

/**
 * Skutečné DPI fotky na straně (fotka se ořízne, aby stranu vyplnila).
 *
 * @param {{width: number, height: number}} image Fotka v px.
 * @param {number[]}                        page  Šířka a výška strany v mm.
 * @return {number} DPI.
 */
export function photoDpi( image, page ) {
	const mmPerPx = Math.max(
		page[ 0 ] / image.width,
		page[ 1 ] / image.height
	);
	return Math.round( 25.4 / mmPerPx );
}

/**
 * Ořez fotky přes celou stranu (jako HtmlLayout::cover()).
 *
 * @param {{width: number, height: number}} image Fotka v px.
 * @param {number[]}                        page  Šířka a výška strany v mm.
 * @param {number}                          fx    Posun ořezu vodorovně 0 až 1.
 * @param {number}                          fy    Posun ořezu svisle 0 až 1.
 * @return {{x: number, y: number, width: number, height: number}} Fotka v mm.
 */
export function coverBox( image, page, fx = 0.5, fy = 0.5 ) {
	const scale = Math.max( page[ 0 ] / image.width, page[ 1 ] / image.height );
	const width = image.width * scale;
	const height = image.height * scale;
	return {
		x: ( page[ 0 ] - width ) * fx,
		y: ( page[ 1 ] - height ) * fy,
		width,
		height,
	};
}

/**
 * Co může oblast tisknout. Text je výchozí; jde upravit, údaje ve {složených závorkách} doplní poukaz.
 *
 * @return {Object[]} Druhy oblastí.
 */
export function kinds() {
	return [
		{
			kind: 'title',
			label: __( 'Title', 'vvoleman-vouchers' ),
			option: __( 'Title', 'vvoleman-vouchers' ),
			content: __( 'Gift voucher', 'vvoleman-vouchers' ),
			style: { font: 'montserrat', weight: 700, size: 32, min_size: 18 },
		},
		{
			kind: 'service',
			label: __( 'Service', 'vvoleman-vouchers' ),
			option: __( 'Service (product name)', 'vvoleman-vouchers' ),
			content: '{service_line}',
			style: {
				font: 'montserrat',
				weight: 700,
				size: 20,
				min_size: 11,
				color: '#C2187A',
			},
		},
		{
			kind: 'recipient',
			label: __( 'Dedication', 'vvoleman-vouchers' ),
			option: __( 'Dedication', 'vvoleman-vouchers' ),
			content: '{recipient}',
			hide_if_empty: true,
			style: {
				font: 'open-sans',
				size: 16,
				min_size: 10,
				line_height: 1.35,
				color: '#3c434a',
			},
		},
		{
			kind: 'code',
			label: __( 'Voucher code', 'vvoleman-vouchers' ),
			option: __( 'Voucher code', 'vvoleman-vouchers' ),
			content: '{code}',
			style: {
				font: 'montserrat',
				weight: 700,
				size: 18,
				min_size: 10,
				letter_spacing: 1,
				valign: 'center',
			},
		},
		{
			kind: 'valid_until',
			label: __( 'Valid until', 'vvoleman-vouchers' ),
			option: __( 'Valid until', 'vvoleman-vouchers' ),
			/* translators: keep {valid_until}, it is replaced by the date. */
			content: __( 'Valid until {valid_until}', 'vvoleman-vouchers' ),
			style: { font: 'open-sans', size: 12, min_size: 8 },
		},
		{
			kind: 'entries',
			label: __( 'Number of entries', 'vvoleman-vouchers' ),
			option: __( 'Number of entries', 'vvoleman-vouchers' ),
			/* translators: keep {entries}, it is replaced by the number. */
			content: __( 'Entries: {entries}', 'vvoleman-vouchers' ),
			hide_if_empty: true,
			style: { font: 'open-sans', size: 12, min_size: 8 },
		},
		{
			kind: 'price',
			label: __( 'Price', 'vvoleman-vouchers' ),
			option: __( 'Price', 'vvoleman-vouchers' ),
			content: '{price}',
			hide_if_empty: true,
			style: { font: 'open-sans', weight: 700, size: 14, min_size: 9 },
		},
		{
			kind: 'qr',
			label: __( 'QR code', 'vvoleman-vouchers' ),
			option: __( 'Booking QR code', 'vvoleman-vouchers' ),
			content: '{booking_url}',
		},
		{
			kind: 'custom',
			label: __( 'Custom text', 'vvoleman-vouchers' ),
			option: __( 'Custom text', 'vvoleman-vouchers' ),
			content: __( 'Your text', 'vvoleman-vouchers' ),
			style: { font: 'open-sans', size: 12, min_size: 8 },
		},
	];
}

export const kindOf = ( kind ) =>
	kinds().find( ( k ) => k.kind === kind ) ?? {
		kind,
		label: __( 'Image', 'vvoleman-vouchers' ),
		option: __( 'Image', 'vvoleman-vouchers' ),
	};

export function defaultStyle() {
	return {
		font: 'open-sans',
		size: 14,
		min_size: 14,
		weight: 400,
		italic: false,
		color: '#1d1d1f',
		align: 'left',
		valign: 'top',
		letter_spacing: 0,
		line_height: 1.2,
		uppercase: false,
	};
}

/**
 * Nová oblast daného druhu v nakresleném rámečku.
 *
 * @param {string} kind Druh.
 * @param {Object} box  Rámeček v mm.
 * @return {Object} Prvek definice.
 */
export function newRegion( kind, box ) {
	const spec = kindOf( kind );
	if ( kind === 'qr' ) {
		const side = Math.max( QR_MIN, Math.min( box.width, box.height ) );
		return {
			type: 'qr',
			kind,
			box: { x: box.x, y: box.y, width: side, height: side },
			content: spec.content,
			color: '#1d1d1f',
			hide_if_empty: true,
		};
	}
	return {
		type: 'text',
		kind,
		box,
		content: spec.content,
		style: { ...defaultStyle(), ...spec.style },
		hide_if_empty: !! spec.hide_if_empty,
	};
}

/**
 * Změna druhu oblasti: zachová polohu a vzhled, text vymění jen když byl výchozí.
 *
 * @param {Object} element Prvek.
 * @param {string} kind    Nový druh.
 * @return {Object} Nový prvek.
 */
export function changeKind( element, kind ) {
	if ( kind === 'qr' || element.type !== 'text' ) {
		return newRegion( kind, element.box );
	}
	const spec = kindOf( kind );
	const wasDefault =
		element.content === kindOf( element.kind ).content ||
		element.content.trim() === '';
	return {
		...element,
		kind,
		content: wasDefault ? spec.content : element.content,
		hide_if_empty: wasDefault
			? !! spec.hide_if_empty
			: element.hide_if_empty,
	};
}

/**
 * Rámeček v mezích strany; QR zůstane čtverec a nejméně 18 mm.
 *
 * @param {Object}   element Prvek.
 * @param {Object}   box     Nový rámeček.
 * @param {number[]} page    Šířka a výška strany v mm.
 * @return {Object} Upravený rámeček.
 */
export function fitToPage( element, box, page ) {
	let { width, height } = box;
	if ( element.type === 'qr' ) {
		width = height = clamp(
			Math.max( width, height ),
			QR_MIN,
			Math.min( page[ 0 ], page[ 1 ] )
		);
	}
	width = clamp( width, MIN_REGION, page[ 0 ] );
	height = clamp( height, MIN_REGION, page[ 1 ] );
	return {
		x: clamp( box.x, 0, page[ 0 ] - width ),
		y: clamp( box.y, 0, page[ 1 ] - height ),
		width,
		height,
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
 * Šířky znaků řezu, který pro rodinu použije PDF (neznámá rodina dostane náhradní font).
 *
 * @param {Object} fonts Data fontů z PHP {slots, faces, fallbackFont, boldFrom}.
 * @param {Object} style Styl textu.
 * @return {{family: string, bold: boolean, glyphs: Object}} Rodina, tučnost a šířky.
 */
export function faceFor( fonts, style ) {
	const family = fonts.slots[ style.font ] ? style.font : fonts.fallbackFont;
	const bold = style.weight >= fonts.boldFrom;
	const italic = !! style.italic;
	const slot =
		( bold ? 'bold' : '' ) +
		( bold && italic ? '_' : '' ) +
		( italic ? 'italic' : '' );
	const key = fonts.slots[ family ]?.[ slot || 'normal' ];
	const glyphs = fonts.faces[ key ]?.widths ?? { widths: {}, fallback: 500 };
	return { family, bold, glyphs };
}

/**
 * Vysázený text oblasti s ukázkovými údaji: velikost, řádky s pozicí v bodech a stav.
 *
 * @param {Object} element Textový prvek.
 * @param {Object} values  Ukázkové údaje.
 * @param {Object} fonts   Data fontů.
 * @return {Object} {hidden, size, lines, shrunk, overflow, family, bold}.
 */
export function layoutText( element, values, fonts ) {
	const style = element.style;
	const face = faceFor( fonts, style );
	if (
		element.hide_if_empty &&
		hasEmptyPlaceholder( element.content, values )
	) {
		return { hidden: true, lines: [], ...face };
	}
	const box = fitBox( element.box, style );
	const fit = fitText(
		fillPlaceholders( element.content, values ),
		face.glyphs,
		box
	);
	return {
		hidden: false,
		...fit,
		...face,
		lines: placeLines( fit, face.glyphs, box, style.align, style.valign ),
	};
}

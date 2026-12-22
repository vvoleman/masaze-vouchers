import {
	changeKind,
	coverBox,
	faceFor,
	fillPlaceholders,
	fitToPage,
	hasEmptyPlaceholder,
	layoutText,
	newRegion,
	pageDimensions,
	photoDpi,
	pixelsFor,
	round,
} from '../model';

const fonts = {
	fallbackFont: 'dejavu-sans',
	boldFrom: 600,
	slots: {
		'open-sans': { normal: 1, bold: 2, italic: 1, bold_italic: 2 },
		'dejavu-sans': { normal: 3, bold: 3, italic: 3, bold_italic: 3 },
	},
	faces: {
		1: { widths: { widths: {}, fallback: 500 } },
		2: { widths: { widths: {}, fallback: 600 } },
		3: { widths: { widths: {}, fallback: 700 } },
	},
};

describe( 'model', () => {
	it( 'computes page dimensions with orientation', () => {
		expect(
			pageDimensions( { size: 'A5', orientation: 'landscape' } )
		).toEqual( [ 210, 148 ] );
		expect(
			pageDimensions( { size: 'DL', orientation: 'landscape' } )
		).toEqual( [ 210, 99 ] );
		expect(
			pageDimensions( { size: 'XX', orientation: 'portrait' } )
		).toEqual( [ 148, 210 ] );
	} );

	it( 'rounds to steps', () => {
		expect( round( 10.26 ) ).toBe( 10.5 );
		expect( round( 10.24, 0.1 ) ).toBeCloseTo( 10.2 );
	} );

	it( 'fills placeholders and keeps unknown ones', () => {
		const values = { code: 'AB-1', recipient: '' };
		expect( fillPlaceholders( '{code} {nope}', values ) ).toBe(
			'AB-1 {nope}'
		);
		expect( hasEmptyPlaceholder( 'Pro {recipient}', values ) ).toBe( true );
		expect( hasEmptyPlaceholder( '{code}', values ) ).toBe( false );
	} );

	it( 'computes print resolution and the cover crop like the PDF', () => {
		expect( pixelsFor( 210 ) ).toBe( 2480 );
		expect( photoDpi( { width: 2480, height: 1748 }, [ 210, 148 ] ) ).toBe(
			300
		);
		expect( photoDpi( { width: 1240, height: 2000 }, [ 210, 148 ] ) ).toBe(
			150
		);
		// Fotka 2 × 1 na stranu 105 × 148 mm (stejný případ jako RendererTest).
		expect( coverBox( { width: 2, height: 1 }, [ 105, 148 ] ) ).toEqual( {
			x: -95.5,
			y: 0,
			width: 296,
			height: 148,
		} );
		expect(
			coverBox( { width: 2, height: 1 }, [ 105, 148 ], 1, 0 ).x
		).toBe( -191 );
	} );

	it( 'keeps QR codes square, at least 18 mm and inside the page', () => {
		const qr = newRegion( 'qr', { x: 200, y: 5, width: 10, height: 30 } );
		expect( qr.box.width ).toBe( 18 );
		expect( fitToPage( qr, qr.box, [ 210, 148 ] ) ).toEqual( {
			x: 192,
			y: 5,
			width: 18,
			height: 18,
		} );
		expect(
			fitToPage( qr, { x: 0, y: 0, width: 25, height: 40 }, [ 210, 148 ] )
		).toEqual( { x: 0, y: 0, width: 40, height: 40 } );
	} );

	it( 'changes the kind and replaces only default texts', () => {
		const box = { x: 1, y: 2, width: 50, height: 10 };
		const service = newRegion( 'service', box );
		expect( service.content ).toBe( '{service_line}' );
		expect( changeKind( service, 'recipient' ).content ).toBe(
			'{recipient}'
		);
		const edited = { ...service, content: 'Masáž {variant}' };
		expect( changeKind( edited, 'custom' ).content ).toBe(
			'Masáž {variant}'
		);
		expect( changeKind( service, 'qr' ).type ).toBe( 'qr' );
	} );

	it( 'picks the same font slot as the PDF and falls back for unknown fonts', () => {
		expect(
			faceFor( fonts, { font: 'open-sans', weight: 700, italic: false } )
				.glyphs.fallback
		).toBe( 600 );
		expect(
			faceFor( fonts, { font: 'open-sans', weight: 300, italic: true } )
				.glyphs.fallback
		).toBe( 500 );
		expect(
			faceFor( fonts, { font: 'gone', weight: 400, italic: false } )
				.family
		).toBe( 'dejavu-sans' );
	} );

	it( 'lays out text and hides regions with an empty value', () => {
		const region = newRegion( 'recipient', {
			x: 0,
			y: 0,
			width: 100,
			height: 20,
		} );
		expect( layoutText( region, { recipient: '' }, fonts ).hidden ).toBe(
			true
		);
		const layout = layoutText( region, { recipient: 'Jana' }, fonts );
		expect( layout.lines.map( ( l ) => l.text ) ).toEqual( [ 'Jana' ] );
		expect( layout.size ).toBe( 16 );
	} );
} );

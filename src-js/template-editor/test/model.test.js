import {
	fillPlaceholders,
	hasEmptyPlaceholder,
	newElement,
	pageDimensions,
	round,
	snapBox,
} from '../model';

describe( 'model', () => {
	it( 'computes page dimensions with orientation', () => {
		expect(
			pageDimensions( { size: 'A5', orientation: 'landscape' } )
		).toEqual( [ 210, 148 ] );
		expect(
			pageDimensions( { size: 'DL', orientation: 'portrait' } )
		).toEqual( [ 99, 210 ] );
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
		expect(
			fillPlaceholders( '{code} for {recipient} {nope}', values )
		).toBe( 'AB-1 for  {nope}' );
		expect( hasEmptyPlaceholder( 'for {recipient}', values ) ).toBe( true );
		expect( hasEmptyPlaceholder( '{code} {nope}', values ) ).toBe( false );
	} );

	it( 'creates elements centered on the page', () => {
		const definition = { size: 'A5', orientation: 'landscape' };
		const text = newElement( 'text', definition );
		expect( text.type ).toBe( 'text' );
		expect( text.box.x + text.box.width / 2 ).toBeCloseTo( 105, 0 );
		expect( newElement( 'qr', definition ).content ).toBe(
			'{booking_url}'
		);
		expect(
			newElement( 'image', definition, { image_id: 5 } ).image_id
		).toBe( 5 );
	} );

	it( 'snaps to the page center and to other elements', () => {
		const page = [ 210, 148 ];
		const centered = snapBox(
			{ x: 79.4, y: 10.2, width: 50, height: 10 },
			[],
			page
		);
		expect( centered.box.x ).toBe( 80 );
		expect( centered.guides ).toContainEqual( { axis: 'x', at: 105 } );

		const aligned = snapBox(
			{ x: 31, y: 60.8, width: 20, height: 10 },
			[ { x: 30, y: 40, width: 20, height: 20 } ],
			page
		);
		expect( aligned.box.x ).toBe( 30 );
		expect( aligned.box.y ).toBe( 60 );

		const free = snapBox(
			{ x: 17.3, y: 33.3, width: 5, height: 5 },
			[],
			page
		);
		expect( free.box.x ).toBe( 17.5 );
		expect( free.guides ).toEqual( [] );
	} );
} );

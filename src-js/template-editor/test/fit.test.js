/**
 * Stejné případy jako tests/Unit/Domain/Text/TextFitterTest.php: editor a PDF musí sázet stejně.
 */
import fixtures from '../../../tests/fixtures/text-fit.json';
import { fitText, placeLines, measure, fitBox } from '../fit';

const box = ( b ) => ( {
	width: b.width,
	height: b.height,
	max: b.max,
	min: b.min,
	lineHeight: b.line_height,
	letterSpacing: b.letter_spacing,
	uppercase: b.uppercase,
} );

describe( 'fitText matches the PHP fitter', () => {
	test.each( fixtures.cases.map( ( c ) => [ c.name, c ] ) )(
		'%s',
		( name, c ) => {
			const glyphs = fixtures.fonts[ c.font ];
			const fit = fitText( c.text, glyphs, box( c.box ) );
			expect( fit.size ).toBe( c.expected.size );
			expect( fit.lines ).toEqual( c.expected.lines );
			expect( fit.shrunk ).toBe( c.expected.shrunk );
			expect( fit.overflow ).toBe( c.expected.overflow );
			const placed = placeLines(
				fit,
				glyphs,
				box( c.box ),
				c.align,
				c.valign
			);
			placed.forEach( ( line, i ) => {
				expect( line.x ).toBeCloseTo( c.expected.x[ i ], 6 );
				expect( line.y ).toBeCloseTo( c.expected.y[ i ], 6 );
			} );
		}
	);
} );

describe( 'helpers', () => {
	const mono = { widths: {}, fallback: 500 };

	test( 'measure adds letter spacing after every character', () => {
		expect( measure( mono, 'abcd', 10, 5 ) ).toBe( 40 );
	} );

	test( 'single-letter prepositions stay with the next word', () => {
		const fit = fitText( 'Platí v salonu', mono, {
			width: 40,
			height: 100,
			max: 10,
			min: 10,
			lineHeight: 1.2,
			letterSpacing: 0,
			uppercase: false,
		} );
		expect( fit.lines ).toEqual( [ 'Platí', 'v salonu' ] );
	} );

	test( 'fitBox converts millimetres and caps the minimum', () => {
		const b = fitBox(
			{ x: 0, y: 0, width: 25.4, height: 12.7 },
			{
				size: 12,
				min_size: 20,
				line_height: 1.5,
				letter_spacing: 0,
				uppercase: false,
			}
		);
		expect( b.width ).toBeCloseTo( 72, 9 );
		expect( b.height ).toBeCloseTo( 36, 9 );
		expect( b.min ).toBe( 12 );
	} );
} );

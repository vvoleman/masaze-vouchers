<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Domain\Text;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\Template\Box;
use Vvoleman\Vouchers\Domain\Template\Text\FitBox;
use Vvoleman\Vouchers\Domain\Template\Text\GlyphWidths;
use Vvoleman\Vouchers\Domain\Template\Text\TextFitter;
use Vvoleman\Vouchers\Domain\Template\TextAlign;
use Vvoleman\Vouchers\Domain\Template\TextStyle;
use Vvoleman\Vouchers\Domain\Template\VerticalAlign;

final class TextFitterTest extends TestCase {

	private const FIXTURES = __DIR__ . '/../../../fixtures/text-fit.json';

	/** Každý znak 500/1000 em: při 10 bodech má znak 5 bodů. */
	private static function mono(): GlyphWidths {
		return new GlyphWidths( array(), 500 );
	}

	public function test_short_text_stays_at_full_size_on_one_line(): void {
		$fit = TextFitter::fit( 'Ahoj světe', self::mono(), new FitBox( 100, 20, 10, 6 ) );

		self::assertSame( array( 'Ahoj světe' ), $fit->lines );
		self::assertSame( 10.0, $fit->size );
		self::assertFalse( $fit->shrunk );
		self::assertFalse( $fit->overflow );
	}

	public function test_wraps_by_words_when_it_fits_in_height(): void {
		// 10 znaků na řádek, dva řádky po 12 bodech.
		$fit = TextFitter::fit( 'aaaa bbbb cccc', self::mono(), new FitBox( 50, 24, 10, 6 ) );

		self::assertSame( array( 'aaaa bbbb', 'cccc' ), $fit->lines );
		self::assertSame( 10.0, $fit->size );
	}

	public function test_shrinks_in_half_point_steps_until_it_fits(): void {
		// Při 10 bodech jsou potřeba 2 řádky, výška stačí na 1; 14 znaků se vejde na 50 bodů při 7 bodech.
		$fit = TextFitter::fit( 'aaaa bbbb cccc', self::mono(), new FitBox( 50, 12, 10, 4 ) );

		self::assertSame( array( 'aaaa bbbb cccc' ), $fit->lines );
		self::assertSame( 7.0, $fit->size );
		self::assertTrue( $fit->shrunk );
		self::assertFalse( $fit->overflow );
	}

	public function test_long_word_is_broken_only_at_the_minimum_size(): void {
		$fit = TextFitter::fit( 'abcdefghijklmnopqrst', self::mono(), new FitBox( 30, 100, 10, 8 ) );

		// Při 8 bodech se na 30 bodů vejde 7 znaků (7 × 4 = 28).
		self::assertSame( 8.0, $fit->size );
		self::assertSame( array( 'abcdefg', 'hijklmn', 'opqrst' ), $fit->lines );
		self::assertFalse( $fit->overflow );
	}

	public function test_text_that_does_not_fit_is_cut_with_an_ellipsis_and_never_overflows(): void {
		$fit = TextFitter::fit( 'aaaa bbbb cccc dddd eeee', self::mono(), new FitBox( 50, 24, 10, 10 ) );

		self::assertTrue( $fit->overflow );
		self::assertCount( 2, $fit->lines );
		self::assertSame( 'aaaa bbbb', $fit->lines[0] );
		self::assertSame( 'cccc dddd…', $fit->lines[1] );
	}

	public function test_cut_line_keeps_multibyte_letters_intact(): void {
		// „Š“ je v UTF-8 C5 A0; rtrim(" \u{00A0}") by z něj ustřihl bajt A0.
		$fit = TextFitter::fit( 'aaaaaaaaaŠ bbbbbbbbbb', self::mono(), new FitBox( 55, 12, 10, 10 ) );

		self::assertSame( array( 'aaaaaaaaaŠ…' ), $fit->lines );
	}

	public function test_single_letter_prepositions_stay_with_the_next_word(): void {
		// „v“ by se jinak vešlo na konec prvního řádku.
		$fit = TextFitter::fit( 'Platí v salonu', self::mono(), new FitBox( 40, 100, 10, 10 ) );

		self::assertSame( array( 'Platí', "v\u{00A0}salonu" ), $fit->lines );
	}

	public function test_newlines_start_new_paragraphs_and_spaces_collapse(): void {
		$fit = TextFitter::fit( "  Pro   Janu \r\n\n S láskou ", self::mono(), new FitBox( 200, 100, 10, 10 ) );

		self::assertSame( array( 'Pro Janu', "S\u{00A0}láskou" ), $fit->lines );
	}

	public function test_uppercase_is_measured_after_the_transformation(): void {
		$glyphs = new GlyphWidths( array( 0x41 => 1000 ), 500 );
		$fit    = TextFitter::fit( 'aa', $glyphs, new FitBox( 15, 24, 10, 10, uppercase: true ) );

		self::assertSame( array( 'A', 'A' ), $fit->lines );
		self::assertFalse( $fit->overflow );
	}

	public function test_empty_text_has_no_lines(): void {
		$fit = TextFitter::fit( " \n ", self::mono(), new FitBox( 50, 12, 10, 6 ) );

		self::assertSame( array(), $fit->lines );
		self::assertFalse( $fit->overflow );
	}

	public function test_letter_spacing_counts_for_every_character(): void {
		self::assertSame( 40.0, self::mono()->measure( 'abcd', 10, 5 ) );
	}

	public function test_fit_box_converts_millimetres_and_never_raises_the_minimum_above_the_maximum(): void {
		$box = FitBox::of( new Box( 0, 0, 25.4, 12.7 ), new TextStyle( size: 12, line_height: 1.5, min_size: 20 ) );

		self::assertEqualsWithDelta( 72.0, $box->width, 1e-9 );
		self::assertEqualsWithDelta( 36.0, $box->height, 1e-9 );
		self::assertSame( 12.0, $box->min );
		self::assertSame( 1.5, $box->line_height );
	}

	public function test_place_aligns_lines_by_measured_width(): void {
		$box = new FitBox( 100, 60, 10, 10 );
		$fit = TextFitter::fit( "ab\nabcd", self::mono(), $box );

		$centered = TextFitter::place( $fit, self::mono(), $box, TextAlign::Center, VerticalAlign::Center );
		self::assertSame( array( 'ab', 'abcd' ), array_column( $centered, 'text' ) );
		self::assertSame( array( 45.0, 40.0 ), array_column( $centered, 'x' ) );
		self::assertSame( array( 18.0, 30.0 ), array_column( $centered, 'y' ) );

		$bottom_right = TextFitter::place( $fit, self::mono(), $box, TextAlign::Right, VerticalAlign::Bottom );
		self::assertSame( array( 90.0, 80.0 ), array_column( $bottom_right, 'x' ) );
		self::assertSame( array( 36.0, 48.0 ), array_column( $bottom_right, 'y' ) );
	}

	/**
	 * Stejné případy kontroluje test editoru (src-js/template-editor/test/fit.test.js).
	 *
	 * @param array<string, mixed> $case Případ z tests/fixtures/text-fit.json.
	 */
	#[DataProvider( 'shared_cases' )]
	public function test_shared_fixtures_match_the_editor( array $case ): void {
		$fixtures = self::fixtures();
		$glyphs   = GlyphWidths::from_array( $fixtures['fonts'][ $case['font'] ] );
		$b        = $case['box'];
		$box      = new FitBox( $b['width'], $b['height'], $b['max'], $b['min'], $b['line_height'], $b['letter_spacing'], $b['uppercase'] );
		$fit      = TextFitter::fit( $case['text'], $glyphs, $box );
		$placed   = TextFitter::place( $fit, $glyphs, $box, TextAlign::from( $case['align'] ), VerticalAlign::from( $case['valign'] ) );

		$expected = $case['expected'];
		self::assertSame( (float) $expected['size'], $fit->size );
		self::assertSame( $expected['lines'], $fit->lines );
		self::assertSame( $expected['shrunk'], $fit->shrunk );
		self::assertSame( $expected['overflow'], $fit->overflow );
		foreach ( $placed as $index => $line ) {
			self::assertEqualsWithDelta( $expected['x'][ $index ], $line['x'], 1e-6 );
			self::assertEqualsWithDelta( $expected['y'][ $index ], $line['y'], 1e-6 );
		}
	}

	/**
	 * @return iterable<string, array{0: array<string, mixed>}>
	 */
	public static function shared_cases(): iterable {
		foreach ( self::fixtures()['cases'] as $case ) {
			yield $case['name'] => array( $case );
		}
	}

	/**
	 * @return array{fonts: array<string, array{widths: array<string, int>, fallback: int}>, cases: list<array<string, mixed>>}
	 */
	private static function fixtures(): array {
		return json_decode( (string) file_get_contents( self::FIXTURES ), true, 512, JSON_THROW_ON_ERROR );
	}
}

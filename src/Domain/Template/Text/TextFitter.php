<?php
/**
 * Sazba textu do oblasti poukazu. Stejný algoritmus je v editoru (src-js/template-editor/fit.js),
 * takže náhled v editoru a PDF mají stejnou velikost písma i stejné zalomení řádků.
 *
 * Postup: zkouší velikosti od největší po nejmenší (krok 0,5 bodu), slova zalamuje podle změřených
 * šířek znaků a bere první velikost, ve které se všechny řádky vejdou do výšky oblasti. Dlouhé slovo
 * rozdělí až v nejmenší velikosti. Když se text nevejde ani tak, zkrátí poslední řádek se třemi tečkami,
 * takže nikdy nepřeteče. Jednopísmenné předložky a spojky (v, k, s, z, o, u, a, i) nenechá na konci řádku
 * a nerozdělí „60 minut“ ani datum. Prázdné řádky v textu vynechá.
 *
 * Změnu algoritmu je nutné udělat v obou souborech; hlídají to společné testy tests/fixtures/text-fit.json.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template\Text;

use Vvoleman\Vouchers\Domain\Template\TextAlign;
use Vvoleman\Vouchers\Domain\Template\VerticalAlign;

final class TextFitter {

	public const STEP = 0.5;

	private const EPSILON = 1e-6;

	private const ELLIPSIS = '…';

	/**
	 * Mezery, na kterých se neláme: za jednopísmennou předložkou nebo spojkou, mezi číslem a slovem
	 * („60 minut“) a uvnitř data („31. 12. 2027“).
	 *
	 * @var list<string>
	 */
	private const NO_BREAK = array(
		'/(?<![^ \x{00A0}])([AIKOSUVZaikosuvz]) +/u',
		'/(\d) +(?=\p{L})/u',
		'/(\d\.) +(?=\d)/u',
	);

	/**
	 * @param string      $text   Text (už s doplněnými údaji).
	 * @param GlyphWidths $glyphs Šířky znaků řezu písma.
	 * @param FitBox      $box    Oblast a rozsah velikostí.
	 */
	public static function fit( string $text, GlyphWidths $glyphs, FitBox $box ): FittedText {
		$paragraphs = self::paragraphs( $box->uppercase ? mb_strtoupper( $text ) : $text );
		if ( array() === $paragraphs ) {
			return new FittedText( $box->max, array(), false, false );
		}
		$size = $box->max;
		while ( true ) {
			$at_min = $size <= $box->min + self::EPSILON;
			$lines  = self::wrap( $paragraphs, $glyphs, $size, $box, $at_min );
			if ( null !== $lines && count( $lines ) * $size * $box->line_height <= $box->height + self::EPSILON ) {
				return new FittedText( $size, $lines, $size < $box->max - self::EPSILON, false );
			}
			if ( $at_min ) {
				return new FittedText( $size, self::truncate( (array) $lines, $glyphs, $size, $box ), $size < $box->max - self::EPSILON, true );
			}
			$size = max( $box->min, $size - self::STEP );
		}
	}

	/**
	 * Pozice řádků v oblasti (body od levého horního rohu oblasti). Vodorovnou pozici počítá
	 * z vlastního měření, ne z text-align v Dompdf nebo prohlížeči, aby obě strany seděly.
	 *
	 * @param FittedText    $text   Vysázený text.
	 * @param GlyphWidths   $glyphs Šířky znaků.
	 * @param FitBox        $box    Oblast.
	 * @param TextAlign     $align  Vodorovné zarovnání.
	 * @param VerticalAlign $valign Svislé zarovnání.
	 * @return list<array{text: string, x: float, y: float}>
	 */
	public static function place( FittedText $text, GlyphWidths $glyphs, FitBox $box, TextAlign $align, VerticalAlign $valign ): array {
		$line_height = $text->size * $box->line_height;
		$free        = $box->height - count( $text->lines ) * $line_height;
		$top         = match ( $valign ) {
			VerticalAlign::Top    => 0.0,
			VerticalAlign::Center => $free / 2,
			VerticalAlign::Bottom => $free,
		};
		$placed = array();
		foreach ( $text->lines as $index => $line ) {
			$rest     = $box->width - $glyphs->measure( $line, $text->size, $box->letter_spacing );
			$placed[] = array(
				'text' => $line,
				'x'    => match ( $align ) {
					TextAlign::Left   => 0.0,
					TextAlign::Center => $rest / 2,
					TextAlign::Right  => $rest,
				},
				'y'    => $top + $index * $line_height,
			);
		}
		return $placed;
	}

	/**
	 * Odstavce bez nadbytečných mezer, předložky spojené s dalším slovem pevnou mezerou.
	 *
	 * @param string $text Text.
	 * @return list<string>
	 */
	private static function paragraphs( string $text ): array {
		$text       = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$paragraphs = array();
		foreach ( explode( "\n", $text ) as $paragraph ) {
			$paragraph = trim( (string) preg_replace( '/[ \t]+/', ' ', $paragraph ), ' ' );
			$paragraph = (string) preg_replace( self::NO_BREAK, "\$1\u{00A0}", $paragraph );
			if ( '' !== $paragraph ) {
				$paragraphs[] = $paragraph;
			}
		}
		return $paragraphs;
	}

	/**
	 * Zalomí odstavce do řádků. Bez dělení slov vrátí null, když se některé slovo nevejde na řádek.
	 *
	 * @param list<string> $paragraphs  Odstavce.
	 * @param GlyphWidths  $glyphs      Šířky znaků.
	 * @param float        $size        Velikost písma.
	 * @param FitBox       $box         Oblast.
	 * @param bool         $break_words Smí rozdělit dlouhé slovo.
	 * @return list<string>|null
	 */
	private static function wrap( array $paragraphs, GlyphWidths $glyphs, float $size, FitBox $box, bool $break_words ): ?array {
		$fits  = static fn( string $line ): bool => $glyphs->measure( $line, $size, $box->letter_spacing ) <= $box->width + self::EPSILON;
		$lines = array();
		foreach ( $paragraphs as $paragraph ) {
			$line = '';
			foreach ( explode( ' ', $paragraph ) as $word ) {
				$candidate = '' === $line ? $word : $line . ' ' . $word;
				if ( $fits( $candidate ) ) {
					$line = $candidate;
					continue;
				}
				if ( '' !== $line ) {
					$lines[] = $line;
				}
				$line = $word;
				if ( $fits( $line ) ) {
					continue;
				}
				if ( ! $break_words ) {
					return null;
				}
				$chars = mb_str_split( $line );
				$line  = '';
				foreach ( $chars as $char ) {
					if ( '' !== $line && ! $fits( $line . $char ) ) {
						$lines[] = $line;
						$line    = '';
					}
					$line .= $char;
				}
			}
			$lines[] = $line;
		}
		return $lines;
	}

	/**
	 * Nechá jen řádky, které se vejdou do výšky, a poslední zkrátí se třemi tečkami.
	 *
	 * @param list<string> $lines  Řádky v nejmenší velikosti.
	 * @param GlyphWidths  $glyphs Šířky znaků.
	 * @param float        $size   Velikost písma.
	 * @param FitBox       $box    Oblast.
	 * @return list<string>
	 */
	private static function truncate( array $lines, GlyphWidths $glyphs, float $size, FitBox $box ): array {
		$max  = max( 1, (int) floor( ( $box->height + self::EPSILON ) / ( $size * $box->line_height ) ) );
		$kept = array_slice( $lines, 0, $max );
		if ( count( $kept ) === count( $lines ) ) {
			return $kept;
		}
		$chars = mb_str_split( self::trim_end( (string) array_pop( $kept ) ) );
		while ( array() !== $chars && $glyphs->measure( implode( '', $chars ) . self::ELLIPSIS, $size, $box->letter_spacing ) > $box->width + self::EPSILON ) {
			array_pop( $chars );
		}
		$kept[] = self::trim_end( implode( '', $chars ) ) . self::ELLIPSIS;
		return $kept;
	}

	/**
	 * Bez mezer na konci (i pevných). Ne rtrim(): ten pracuje s bajty a poškodil by např. „Š“.
	 *
	 * @param string $text Text.
	 */
	private static function trim_end( string $text ): string {
		return (string) preg_replace( '/[ \x{00A0}]+$/u', '', $text );
	}
}

<?php
/**
 * Výběr souboru fontu pro text. Dompdf rozlišuje jen normální a tučný řez (a kurzívu), proto má
 * každá rodina čtyři místa: normal, bold, italic, bold_italic. Na každé místo připadne jeden soubor
 * podle stejného pravidla v PDF, v měření textu i v editoru: tučné je od tloušťky 600.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template\Text;

use Vvoleman\Vouchers\Domain\Template\FontFace;

final class FaceChooser {

	public const BOLD_FROM = 600;

	public static function is_bold( int $weight ): bool {
		return $weight >= self::BOLD_FROM;
	}

	/**
	 * Název místa jako v Dompdf (normal, bold, italic, bold_italic).
	 *
	 * @param bool $bold   Tučné.
	 * @param bool $italic Kurzíva.
	 */
	public static function slot( bool $bold, bool $italic ): string {
		return match ( true ) {
			$bold && $italic => 'bold_italic',
			$bold            => 'bold',
			$italic          => 'italic',
			default          => 'normal',
		};
	}

	/**
	 * Soubor pro místo rodiny: nejdřív stejná kurzíva, pak stejná skupina (normální, tučné),
	 * pak nejbližší tloušťka k 400, resp. 700. Null, když rodina žádný soubor nemá.
	 *
	 * @param list<FontFace> $faces  Všechny fonty.
	 * @param string         $family Rodina.
	 * @param bool           $bold   Tučné.
	 * @param bool           $italic Kurzíva.
	 */
	public static function pick( array $faces, string $family, bool $bold, bool $italic ): ?FontFace {
		$family_faces = array_values( array_filter( $faces, static fn( FontFace $f ): bool => $f->family === $family ) );
		$same_style   = array_values( array_filter( $family_faces, static fn( FontFace $f ): bool => $f->italic === $italic ) );
		$candidates   = array() === $same_style ? $family_faces : $same_style;
		if ( array() === $candidates ) {
			return null;
		}
		$target = $bold ? 700 : 400;
		$score  = static fn( FontFace $f ): array => array( self::is_bold( $f->weight ) === $bold ? 0 : 1, abs( $f->weight - $target ), $f->weight );
		usort( $candidates, static fn( FontFace $a, FontFace $b ): int => $score( $a ) <=> $score( $b ) );
		return $candidates[0];
	}
}

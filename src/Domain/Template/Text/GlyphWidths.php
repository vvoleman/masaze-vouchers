<?php
/**
 * Šířky znaků jednoho řezu písma v tisícinách em (z tabulky hmtx souboru TTF).
 * Stejnou tabulku dostává editor v prohlížeči, takže PHP i JavaScript měří text stejně.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template\Text;

final readonly class GlyphWidths {

	/**
	 * Měřené znaky: ASCII, Latin-1, Latin Extended-A (čeština) a běžná interpunkce.
	 * Ostatní znaky mají šířku $fallback.
	 */
	public const RANGES = array(
		array( 0x20, 0x7E ),
		array( 0xA0, 0x17F ),
		array( 0x2010, 0x2026 ),
		array( 0x20AC, 0x20AC ),
	);

	/**
	 * @param array<int, int> $widths   Kód znaku => šířka v tisícinách em.
	 * @param int             $fallback Šířka neznámého znaku.
	 */
	public function __construct( public array $widths, public int $fallback ) {}

	/**
	 * @param array{widths?: mixed, fallback?: mixed} $data Data z to_array().
	 */
	public static function from_array( array $data ): self {
		$widths = array();
		foreach ( is_array( $data['widths'] ?? null ) ? $data['widths'] : array() as $code => $width ) {
			$widths[ (int) $code ] = (int) $width;
		}
		return new self( $widths, (int) ( $data['fallback'] ?? 500 ) );
	}

	/**
	 * @return array{widths: array<int, int>, fallback: int}
	 */
	public function to_array(): array {
		return array(
			'widths'   => $this->widths,
			'fallback' => $this->fallback,
		);
	}

	/**
	 * Šířka textu v bodech. Každý znak přičte svou šířku a mezeru mezi písmeny (CSS letter-spacing).
	 *
	 * @param string $text           Text.
	 * @param float  $size           Velikost písma v bodech.
	 * @param float  $letter_spacing Prostrkání v bodech.
	 */
	public function measure( string $text, float $size, float $letter_spacing ): float {
		$width = 0.0;
		foreach ( mb_str_split( $text ) as $char ) {
			$width += ( $this->widths[ mb_ord( $char ) ] ?? $this->fallback ) / 1000 * $size + $letter_spacing;
		}
		return $width;
	}
}

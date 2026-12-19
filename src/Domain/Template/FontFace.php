<?php
/**
 * Jeden soubor fontu: rodina, tloušťka a řez.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class FontFace {

	/**
	 * @param string $family Rodina (ID, např. montserrat).
	 * @param string $label  Název pro editor.
	 * @param int    $weight Tloušťka 100 až 900.
	 * @param bool   $italic Kurzíva.
	 * @param string $path   Absolutní cesta k TTF nebo OTF.
	 * @param bool   $custom Nahraný v administraci.
	 * @throws InvalidValue Když ID nebo tloušťka nedává smysl.
	 */
	public function __construct(
		public string $family,
		public string $label,
		public int $weight,
		public bool $italic,
		public string $path,
		public bool $custom = false,
	) {
		if ( 1 !== preg_match( FontFamilyId::PATTERN, $family ) ) {
			throw InvalidValue::because( 'Invalid font family id.' );
		}
		if ( $weight < 100 || $weight > 900 || 0 !== $weight % 100 ) {
			throw InvalidValue::because( 'Font weight must be 100 to 900 in steps of 100.' );
		}
	}
}

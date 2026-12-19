<?php
/**
 * Skupina náhodných znaků ve formátu kódu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Code;

final readonly class CodeSegment {

	/**
	 * @param string $alphabet Povolené znaky (velká písmena a číslice, bez opakování).
	 * @param int    $length   Počet znaků.
	 */
	public function __construct( public string $alphabet, public int $length ) {}
}

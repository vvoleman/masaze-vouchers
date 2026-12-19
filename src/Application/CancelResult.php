<?php
/**
 * Výsledek zrušení poukazů objednávky: zrušené kódy a kódy, které zůstaly kvůli čerpání.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

final readonly class CancelResult {

	/**
	 * @param list<string> $cancelled Zrušené kódy.
	 * @param list<string> $kept      Kódy s čerpáním nebo blokací, které zůstaly platné.
	 */
	public function __construct( public array $cancelled, public array $kept ) {}
}

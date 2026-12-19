<?php
/**
 * Bilance vstupů poukazu: celkem, načerpané, blokované a zbývající.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

final readonly class EntryBalance {

	public int $remaining;

	public function __construct( public int $total, public int $consumed, public int $held ) {
		$this->remaining = max( 0, $total - $consumed - $held );
	}
}

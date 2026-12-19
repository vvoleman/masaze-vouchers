<?php
/**
 * Vazba poukazu na kus položky objednávky. Dvojice (položka, pořadí kusu) je unikátní,
 * takže stejný kus nejde vystavit dvakrát.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class OrderLink {

	/**
	 * @param int $order_id      ID objednávky.
	 * @param int $order_item_id ID položky objednávky.
	 * @param int $item_index    Pořadí kusu v položce, od 1.
	 * @throws InvalidValue Když některé číslo není kladné.
	 */
	public function __construct( public int $order_id, public int $order_item_id, public int $item_index ) {
		if ( $order_id < 1 || $order_item_id < 1 || $item_index < 1 ) {
			throw InvalidValue::because( 'Order, item and index must be positive.' );
		}
	}
}

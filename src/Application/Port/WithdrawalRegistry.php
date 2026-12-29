<?php
/**
 * Žádosti o odstoupení od smlouvy. Vede je jiný plugin, tady se jen čtou.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Domain\Withdrawal\Withdrawal;

interface WithdrawalRegistry {

	/**
	 * Žádosti objednávky, které mají vliv na poukazy: nevyřízené od ověřeného zákazníka a potvrzené.
	 * Nevyřízené žádosti s cizím e-mailem sem nepatří, jinak by šlo blokovat cizí poukazy.
	 *
	 * @param int $order_id Objednávka.
	 * @return list<Withdrawal>
	 */
	public function for_order( int $order_id ): array;
}

<?php
/**
 * Objednávky (ve WooCommerce přes CRUD API, funguje s HPOS i bez).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Application\OrderLine;

interface OrderGateway {

	/**
	 * Produktové položky objednávky.
	 *
	 * @param int $order_id Objednávka.
	 * @return list<OrderLine>
	 */
	public function lines( int $order_id ): array;

	/**
	 * Poznámka k objednávce (pro obchod, ne pro zákazníka).
	 *
	 * @param int    $order_id Objednávka.
	 * @param string $note     Text.
	 */
	public function add_note( int $order_id, string $note ): void;

	/**
	 * Číslo objednávky, jak ho vidí zákazník (může se lišit od ID).
	 */
	public function number( int $order_id ): string;

	/**
	 * Aktuální stav objednávky bez prefixu wc- ('' = objednávka neexistuje).
	 *
	 * @param int $order_id Objednávka.
	 */
	public function status( int $order_id ): string;
}

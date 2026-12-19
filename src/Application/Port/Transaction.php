<?php
/**
 * Transakce databáze. Když callback vyhodí výjimku, změny se vrátí.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

interface Transaction {

	/**
	 * @template T
	 * @param callable(): T $work Práce uvnitř transakce.
	 * @return T
	 */
	public function run( callable $work ): mixed;
}

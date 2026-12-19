<?php
/**
 * Počítadlo s expirací (např. pokusy o ověření kódu za posledních 10 minut).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

interface Counter {

	/**
	 * Aktuální hodnota (0, když počítadlo neexistuje nebo vypršelo).
	 *
	 * @param string $key Klíč.
	 */
	public function get( string $key ): int;

	/**
	 * Zvýší hodnotu o 1. Okno začíná prvním zvýšením a po $seconds se počítadlo vynuluje.
	 *
	 * @param string $key     Klíč.
	 * @param int    $seconds Délka okna.
	 */
	public function increment( string $key, int $seconds ): int;
}

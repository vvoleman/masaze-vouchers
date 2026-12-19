<?php
/**
 * Omezení počtu pokusů (ověření kódu na recepci), aby nešlo kódy hádat.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

use Vvoleman\Vouchers\Application\Port\Counter;

final readonly class Throttle {

	/**
	 * @param Counter $counter Úložiště počtů.
	 * @param string  $name    Druh pokusů (část klíče).
	 * @param int     $limit   Kolik pokusů je v okně povoleno.
	 * @param int     $seconds Délka okna.
	 */
	public function __construct(
		private Counter $counter,
		private string $name,
		private int $limit,
		private int $seconds,
	) {}

	/**
	 * Zapíše pokus. Vrací false, když je limit vyčerpaný (pokus se pak nemá provést).
	 *
	 * @param string $who Kdo zkouší (např. ID uživatele).
	 */
	public function attempt( string $who ): bool {
		$key = $this->name . '_' . $who;
		if ( $this->counter->get( $key ) >= $this->limit ) {
			return false;
		}
		$this->counter->increment( $key, $this->seconds );
		return true;
	}
}

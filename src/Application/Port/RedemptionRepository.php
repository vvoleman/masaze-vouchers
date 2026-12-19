<?php
/**
 * Úložiště záznamů čerpání a blokací.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use DateTimeImmutable;
use Vvoleman\Vouchers\Domain\EntryBalance;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\Voucher;

interface RedemptionRepository {

	public function find( int $id ): ?Redemption;

	public function find_by_key( string $idempotency_key ): ?Redemption;

	/**
	 * Bilance vstupů: načerpané a blokované se sčítají ze záznamů.
	 *
	 * @param Voucher $voucher Poukaz s ID.
	 */
	public function balance( Voucher $voucher ): EntryBalance;

	/**
	 * Záznamy poukazu od nejnovějšího.
	 *
	 * @param int $voucher_id ID poukazu.
	 * @return list<Redemption>
	 */
	public function for_voucher( int $voucher_id ): array;

	/**
	 * Blokace, které vypršely.
	 *
	 * @param DateTimeImmutable $now   Teď.
	 * @param int               $limit Kolik nejvýš.
	 * @return list<Redemption>
	 */
	public function expired_holds( DateTimeImmutable $now, int $limit ): array;

	/**
	 * @param Redemption $redemption Záznam bez ID.
	 * @throws DuplicateIdempotencyKey Když klíč už existuje (souběžný požadavek).
	 */
	public function add( Redemption $redemption ): Redemption;

	public function save( Redemption $redemption ): void;
}

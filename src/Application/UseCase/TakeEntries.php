<?php
/**
 * Načerpání nebo zablokování vstupů poukazu (recepce, rezervace, import).
 *
 * Idempotentní: opakované volání se stejným klíčem vrátí původní záznam a nic nezdvojí.
 * Stejný klíč s jinými parametry je chyba. Kontrola zbývajících vstupů běží pod zámkem
 * řádku poukazu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use DateTimeImmutable;
use Vvoleman\Vouchers\Application\ChangeSet;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\DuplicateIdempotencyKey;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\RedemptionView;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Domain\Exception\IdempotencyConflict;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionContext;

final readonly class TakeEntries {

	public function __construct(
		private UnitOfWork $work,
		private VoucherLocator $locator,
		private RedemptionRepository $redemptions,
		private Clock $clock,
	) {}

	/**
	 * Načerpá vstupy hned.
	 *
	 * @param string            $code    Kód.
	 * @param int               $entries Počet vstupů.
	 * @param RedemptionContext $context Kontext s idempotentním klíčem.
	 */
	public function consume( string $code, int $entries, RedemptionContext $context ): RedemptionView {
		return $this->take( $code, $entries, null, $context );
	}

	/**
	 * Zablokuje vstupy pro rezervaci do daného okamžiku.
	 *
	 * @param string            $code    Kód.
	 * @param int               $entries Počet vstupů.
	 * @param DateTimeImmutable $until   Konec blokace.
	 * @param RedemptionContext $context Kontext s idempotentním klíčem.
	 */
	public function hold( string $code, int $entries, DateTimeImmutable $until, RedemptionContext $context ): RedemptionView {
		return $this->take( $code, $entries, $until, $context );
	}

	/**
	 * @param string                 $code    Kód.
	 * @param int                    $entries Počet vstupů.
	 * @param DateTimeImmutable|null $until   Konec blokace, null = přímé čerpání.
	 * @param RedemptionContext      $context Kontext.
	 */
	private function take( string $code, int $entries, ?DateTimeImmutable $until, RedemptionContext $context ): RedemptionView {
		$key = $context->requires_key();
		return $this->work->run(
			function ( ChangeSet $changes ) use ( $code, $entries, $until, $context, $key ): RedemptionView {
				$voucher  = $this->locator->lock_by_code( $code );
				$existing = $this->redemptions->find_by_key( $key );
				if ( null !== $existing ) {
					if ( ! $existing->matches_request( (int) $voucher->id, $entries, null !== $until ) ) {
						throw IdempotencyConflict::create();
					}
					return RedemptionView::of( $existing );
				}

				$voucher->assert_can_take( $this->redemptions->balance( $voucher ), $entries, $this->clock->today() );
				$now        = $this->clock->now();
				$redemption = null === $until
					? Redemption::consume( (int) $voucher->id, $entries, $context, $now )
					: Redemption::hold( (int) $voucher->id, $entries, $until, $context, $now );
				try {
					$redemption = $this->redemptions->add( $redemption );
				} catch ( DuplicateIdempotencyKey ) {
					throw IdempotencyConflict::create();
				}
				$changes->record( null === $until ? EventType::Redeemed : EventType::Held, $voucher, $redemption, $context );
				return RedemptionView::of( $redemption );
			}
		);
	}
}

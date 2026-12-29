<?php
/**
 * Změny existujícího čerpání: načerpání blokace, uvolnění blokace, posunutí blokace
 * a storno načerpání. Přechod do stavu, ve kterém záznam už je, nic nezmění ani nezapíše,
 * takže volání jde bezpečně opakovat.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use DateTimeImmutable;
use Vvoleman\Vouchers\Application\ChangeSet;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\RedemptionView;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Exception\RedemptionNotFound;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\Voucher;

final readonly class ChangeRedemption {

	public function __construct(
		private UnitOfWork $work,
		private VoucherLocator $locator,
		private RedemptionRepository $redemptions,
		private Clock $clock,
	) {}

	/**
	 * @param int               $hold_id ID blokace.
	 * @param RedemptionContext $context Kontext.
	 */
	public function consume_hold( int $hold_id, RedemptionContext $context ): RedemptionView {
		return $this->transition( $hold_id, RedemptionState::Consumed, $context );
	}

	/**
	 * @param int               $hold_id ID blokace.
	 * @param RedemptionContext $context Kontext.
	 */
	public function release( int $hold_id, RedemptionContext $context ): RedemptionView {
		return $this->transition( $hold_id, RedemptionState::Released, $context );
	}

	/**
	 * Storno načerpání. Vyžaduje důvod v poznámce kontextu.
	 *
	 * @param int               $redemption_id ID čerpání.
	 * @param RedemptionContext $context       Kontext s důvodem.
	 * @throws InvalidValue Když chybí důvod.
	 */
	public function revert( int $redemption_id, RedemptionContext $context ): RedemptionView {
		if ( '' === $context->note ) {
			throw InvalidValue::because( 'A reason is required.' );
		}
		return $this->transition( $redemption_id, RedemptionState::Reverted, $context );
	}

	/**
	 * Posune konec blokace (přesunutí rezervace).
	 *
	 * @param int               $hold_id ID blokace.
	 * @param DateTimeImmutable $until   Nový konec.
	 * @param RedemptionContext $context Kontext.
	 */
	public function extend_hold( int $hold_id, DateTimeImmutable $until, RedemptionContext $context ): RedemptionView {
		return $this->work->run(
			function ( ChangeSet $changes ) use ( $hold_id, $until, $context ): RedemptionView {
				[ $voucher, $hold ] = $this->lock( $hold_id );
				if ( $hold->held_until == $until ) { // phpcs:ignore Universal.Operators.StrictComparisons -- porovnání okamžiků DateTimeImmutable.
					return RedemptionView::of( $hold );
				}
				$voucher->assert_not_cancelled();
				$hold = $hold->extend( $until, $this->clock->now() );
				$this->redemptions->save( $hold );
				$changes->record( EventType::HoldExtended, $voucher, $hold, $context );
				return RedemptionView::of( $hold );
			}
		);
	}

	/**
	 * @param int               $id      ID záznamu.
	 * @param RedemptionState   $target  Cílový stav.
	 * @param RedemptionContext $context Kontext.
	 */
	private function transition( int $id, RedemptionState $target, RedemptionContext $context ): RedemptionView {
		return $this->work->run(
			function ( ChangeSet $changes ) use ( $id, $target, $context ): RedemptionView {
				[ $voucher, $redemption ] = $this->lock( $id );
				if ( $redemption->state === $target ) {
					return RedemptionView::of( $redemption );
				}
				if ( RedemptionState::Consumed === $target ) {
					$voucher->assert_not_cancelled();
				}
				$redemption = $redemption->transition( $target, $this->clock->now() );
				$this->redemptions->save( $redemption );
				$changes->record( self::event_for( $target, $redemption ), $voucher, $redemption, $context );
				return RedemptionView::of( $redemption );
			}
		);
	}

	/**
	 * Zamkne poukaz a načte čerstvý záznam čerpání.
	 *
	 * @param int $id ID záznamu.
	 * @return array{0: Voucher, 1: Redemption}
	 * @throws RedemptionNotFound Když záznam neexistuje.
	 */
	private function lock( int $id ): array {
		$redemption = $this->redemptions->find( $id ) ?? throw RedemptionNotFound::create();
		$voucher    = $this->locator->lock( $redemption->voucher_id );
		// Po zamčení poukazu znovu načíst: mezitím ho mohl změnit souběžný požadavek.
		$fresh = $this->reload( $id );
		return array( $voucher, $fresh );
	}

	/**
	 * @param int $id ID záznamu.
	 * @throws RedemptionNotFound Když záznam neexistuje.
	 */
	private function reload( int $id ): Redemption {
		return $this->redemptions->find( $id ) ?? throw RedemptionNotFound::create();
	}

	private static function event_for( RedemptionState $target, Redemption $redemption ): EventType {
		return match ( $target ) {
			RedemptionState::Consumed => EventType::Redeemed,
			RedemptionState::Released => EventType::release_of( $redemption ),
			RedemptionState::Reverted => EventType::RedemptionReverted,
			RedemptionState::Held     => EventType::Held,
		};
	}
}

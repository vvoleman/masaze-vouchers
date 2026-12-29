<?php
/**
 * Správa poukazu v administraci: úprava údajů a zrušení.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use Vvoleman\Vouchers\Application\ChangeSet;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\VoucherEdit;
use Vvoleman\Vouchers\Domain\VoucherStatus;

final readonly class ManageVoucher {

	public function __construct(
		private UnitOfWork $work,
		private VoucherLocator $locator,
		private VoucherRepository $vouchers,
		private RedemptionRepository $redemptions,
		private Clock $clock,
	) {}

	/**
	 * Upraví údaje (platí do, pro koho, služba). Do historie jde stará a nová hodnota.
	 *
	 * @param int               $voucher_id ID poukazu.
	 * @param VoucherEdit       $edit       Nové hodnoty.
	 * @param RedemptionContext $context    Kdo a proč.
	 */
	public function update( int $voucher_id, VoucherEdit $edit, RedemptionContext $context ): VoucherView {
		return $this->work->run(
			function ( ChangeSet $changes ) use ( $voucher_id, $edit, $context ): VoucherView {
				$voucher              = $this->locator->lock( $voucher_id );
				[ $edited, $changed ] = $voucher->edit( $edit );
				if ( array() === $changed ) {
					return VoucherView::of( $voucher, $this->redemptions->balance( $voucher ), $this->clock->today() );
				}
				$this->vouchers->save( $edited );
				return $changes->record( EventType::Updated, $edited, null, $context, $changed );
			}
		);
	}

	/**
	 * Zruší poukaz a uvolní jeho blokace. Načerpané vstupy zůstávají v historii.
	 *
	 * @param int               $voucher_id ID poukazu.
	 * @param RedemptionContext $context    Kdo a proč (důvod je povinný).
	 * @throws InvalidValue Když chybí důvod.
	 */
	public function cancel( int $voucher_id, RedemptionContext $context ): VoucherView {
		if ( '' === $context->note ) {
			throw InvalidValue::because( 'A reason is required.' );
		}
		return $this->work->run(
			function ( ChangeSet $changes ) use ( $voucher_id, $context ): VoucherView {
				$voucher = $this->locator->lock( $voucher_id );
				if ( VoucherStatus::Cancelled === $voucher->status ) {
					return VoucherView::of( $voucher, $this->redemptions->balance( $voucher ), $this->clock->today() );
				}
				$now = $this->clock->now();
				foreach ( $this->redemptions->for_voucher( (int) $voucher->id ) as $redemption ) {
					if ( RedemptionState::Held === $redemption->state ) {
						$released = $redemption->transition( RedemptionState::Released, $now );
						$this->redemptions->save( $released );
						$changes->record( EventType::release_of( $released ), $voucher, $released, $context );
					}
				}
				$cancelled = $voucher->cancel( $now );
				$this->vouchers->save( $cancelled );
				return $changes->record( EventType::Cancelled, $cancelled, null, $context );
			}
		);
	}
}

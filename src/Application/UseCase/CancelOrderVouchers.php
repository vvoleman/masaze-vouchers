<?php
/**
 * Zrušení nebo vrácení peněz za objednávku: nečerpané poukazy se zruší, čerpané nebo blokované
 * rezervací zůstanou platné a volající na ně upozorní obsluhu (o vrácení vstupů rozhoduje člověk).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use Vvoleman\Vouchers\Application\CancelResult;
use Vvoleman\Vouchers\Application\ChangeSet;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Application\Withdrawal\WithdrawalPlanner;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\VoucherStatus;

final readonly class CancelOrderVouchers {

	public function __construct(
		private UnitOfWork $work,
		private VoucherLocator $locator,
		private VoucherRepository $vouchers,
		private RedemptionRepository $redemptions,
		private Clock $clock,
		private WithdrawalPlanner $withdrawals,
	) {}

	/**
	 * @param int               $order_id Objednávka.
	 * @param RedemptionContext $context  Kdo a proč.
	 */
	public function handle( int $order_id, RedemptionContext $context ): CancelResult {
		return $this->work->run(
			function ( ChangeSet $changes ) use ( $order_id, $context ): CancelResult {
				$cancelled = array();
				$kept      = array();
				foreach ( $this->vouchers->for_order( $order_id ) as $found ) {
					$voucher = $this->locator->lock( (int) $found->id );
					if ( VoucherStatus::Cancelled === $voucher->status ) {
						continue;
					}
					$usage = $this->withdrawals->usage( $voucher );
					if ( $usage->in_use() ) {
						$kept[] = $voucher->code->value;
						continue;
					}
					foreach ( $usage->blocks as $block ) {
						$released = $block->transition( RedemptionState::Released, $this->clock->now() );
						$this->redemptions->save( $released );
						$changes->record( EventType::Unblocked, $voucher, $released, $context );
					}
					$voucher = $voucher->cancel( $this->clock->now() );
					$this->vouchers->save( $voucher );
					$changes->record( EventType::Cancelled, $voucher, null, $context );
					$cancelled[] = $voucher->code->value;
				}
				return new CancelResult( $cancelled, $kept );
			}
		);
	}
}

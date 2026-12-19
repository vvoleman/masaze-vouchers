<?php
/**
 * Zrušení nebo vrácení peněz za objednávku: nečerpané poukazy se zruší, čerpané nebo blokované
 * zůstanou platné a volající na ně upozorní obsluhu (o vrácení vstupů rozhoduje člověk).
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
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\VoucherStatus;

final readonly class CancelOrderVouchers {

	public function __construct(
		private UnitOfWork $work,
		private VoucherLocator $locator,
		private VoucherRepository $vouchers,
		private RedemptionRepository $redemptions,
		private Clock $clock,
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
					$balance = $this->redemptions->balance( $voucher );
					if ( $balance->consumed > 0 || $balance->held > 0 ) {
						$kept[] = $voucher->code->value;
						continue;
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

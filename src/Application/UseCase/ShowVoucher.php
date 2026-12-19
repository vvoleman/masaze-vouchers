<?php
/**
 * Detail poukazu: údaje, čerpání a historie.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use Vvoleman\Vouchers\Application\HistoryEntry;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\EventLog;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Application\RedemptionView;
use Vvoleman\Vouchers\Application\VoucherDetail;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Domain\Exception\VoucherNotFound;

final readonly class ShowVoucher {

	public function __construct(
		private VoucherRepository $vouchers,
		private RedemptionRepository $redemptions,
		private EventLog $log,
		private Clock $clock,
	) {}

	/**
	 * @param int $voucher_id ID poukazu.
	 * @throws VoucherNotFound Když neexistuje.
	 */
	public function handle( int $voucher_id ): VoucherDetail {
		$voucher = $this->vouchers->find( $voucher_id ) ?? throw VoucherNotFound::create();

		$redemptions = array_map( RedemptionView::of( ... ), $this->redemptions->for_voucher( $voucher_id ) );
		usort( $redemptions, static fn( RedemptionView $a, RedemptionView $b ): int => $b->id <=> $a->id );

		$history = array_reverse( $this->log->for_voucher( $voucher_id ) );
		usort( $history, static fn( HistoryEntry $a, HistoryEntry $b ): int => $b->created_at <=> $a->created_at );

		return new VoucherDetail(
			VoucherView::of( $voucher, $this->redemptions->balance( $voucher ), $this->clock->today() ),
			$voucher->amount,
			$voucher->cancelled_at?->format( DATE_ATOM ),
			$redemptions,
			$history,
		);
	}
}

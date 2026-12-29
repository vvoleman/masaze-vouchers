<?php
/**
 * Načte žádosti, položky a poukazy objednávky a sestaví z nich plán odstoupení.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Withdrawal;

use Vvoleman\Vouchers\Application\Port\OrderGateway;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\Port\WithdrawalRegistry;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\Withdrawal\VoucherUsage;
use Vvoleman\Vouchers\Domain\Withdrawal\WithdrawalPlan;

final readonly class WithdrawalPlanner {

	public function __construct(
		private WithdrawalRegistry $withdrawals,
		private OrderGateway $orders,
		private RedemptionRepository $redemptions,
	) {}

	/**
	 * @param int           $order_id Objednávka.
	 * @param list<Voucher> $vouchers Její poukazy.
	 */
	public function plan( int $order_id, array $vouchers ): WithdrawalPlan {
		$ordered = array();
		foreach ( $this->orders->lines( $order_id ) as $line ) {
			$ordered[ $line->item_id ] = $line->quantity;
		}
		return WithdrawalPlan::of( $this->withdrawals->for_order( $order_id ), $ordered, array_map( $this->usage( ... ), $vouchers ) );
	}

	public function usage( Voucher $voucher ): VoucherUsage {
		return new VoucherUsage( $voucher, $this->redemptions->for_voucher( (int) $voucher->id ) );
	}
}

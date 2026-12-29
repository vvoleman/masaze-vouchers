<?php
/**
 * Texty pro obchod: co se s poukazy po odstoupení stalo a co čeká na jeho rozhodnutí.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Integration\Vendidero;

use Vendidero\OrderWithdrawalButton\WithdrawalOrder;
use Vvoleman\Vouchers\Application\Port\Formats;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Application\Withdrawal\WithdrawalPeriod;
use Vvoleman\Vouchers\Application\Withdrawal\WithdrawalResult;

final readonly class WithdrawalMessages {

	private const DAYS         = 'eu_owb_woocommerce_number_of_days_to_withdraw';
	private const DEFAULT_DAYS = 14;

	public function __construct( private WithdrawalPeriod $period, private Formats $formats ) {}

	/**
	 * @return list<string>
	 */
	public function of( WithdrawalResult $result ): array {
		$notes = array();
		if ( array() !== $result->blocked ) {
			/* translators: %s: comma-separated voucher codes. */
			$notes[] = sprintf( __( 'Vouchers blocked because of the withdrawal: %s', 'vvoleman-vouchers' ), self::codes( $result->blocked ) );
		}
		if ( array() !== $result->unblocked ) {
			/* translators: %s: comma-separated voucher codes. */
			$notes[] = sprintf( __( 'Vouchers unblocked, they can be redeemed again: %s', 'vvoleman-vouchers' ), self::codes( $result->unblocked ) );
		}
		if ( array() !== $result->cancelled ) {
			/* translators: %s: comma-separated voucher codes. */
			$notes[] = sprintf( __( 'Vouchers cancelled because of the withdrawal: %s', 'vvoleman-vouchers' ), self::codes( $result->cancelled ) );
		}
		return array_merge( $notes, $this->in_use( $result ) );
	}

	/**
	 * Upozornění na použité poukazy, prázdné, když žádné nejsou.
	 *
	 * @param WithdrawalResult $result Výsledek.
	 * @return list<string>
	 */
	public function in_use( WithdrawalResult $result ): array {
		return array_map(
			static fn( VoucherView $v ): string => sprintf(
				/* translators: 1: voucher code, 2: used entries, 3: total entries, 4: blocked entries. */
				__( 'ATTENTION, the voucher %1$s has already been used or reserved (used %2$d of %3$d, blocked %4$d). It is not cancelled automatically, decide what to do with it.', 'vvoleman-vouchers' ),
				$v->code,
				$v->entries_consumed,
				$v->entries_total,
				$v->entries_held
			),
			$result->in_use
		);
	}

	/**
	 * Upozornění na pozdní žádost, '' = přišla včas nebo poukaz ještě nebyl doručen.
	 *
	 * @param WithdrawalOrder $withdrawal Žádost.
	 */
	public function late( WithdrawalOrder $withdrawal ): string {
		$received = $withdrawal->get_date_received();
		$order_id = $withdrawal->get_parent_id();
		$days     = (int) get_option( self::DAYS, self::DEFAULT_DAYS );
		if ( null === $received ) {
			return '';
		}
		$deadline  = $this->period->missed_deadline( $order_id, \DateTimeImmutable::createFromMutable( $received ), $days );
		$delivered = $this->period->delivered_on( $order_id );
		if ( null === $deadline || null === $delivered ) {
			return '';
		}
		return sprintf(
			/* translators: 1: number of days, 2: delivery date, 3: last day of the period. */
			__( 'LATE withdrawal: the period of %1$d days from the delivery of the voucher (%2$s) ended on %3$s. Decide whether to accept it.', 'vvoleman-vouchers' ),
			$days,
			$this->formats->date( $delivered ),
			$this->formats->date( $deadline )
		);
	}

	/**
	 * @param list<VoucherView> $vouchers Poukazy.
	 */
	private static function codes( array $vouchers ): string {
		return implode( ', ', array_map( static fn( VoucherView $v ): string => $v->code, $vouchers ) );
	}
}

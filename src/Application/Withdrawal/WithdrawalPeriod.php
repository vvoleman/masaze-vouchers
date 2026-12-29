<?php
/**
 * Lhůta pro odstoupení: běží ode dne po doručení poukazu e-mailem. Pozdní žádost se neodmítá,
 * jen se obchodu označí. Když poslední den připadne na víkend nebo svátek, končí lhůta
 * nejbližší následující pracovní den (§ 607 občanského zákoníku).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Withdrawal;

use DateTimeImmutable;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\EventLog;
use Vvoleman\Vouchers\Application\Port\Holidays;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Domain\CalendarDate;

final readonly class WithdrawalPeriod {

	public function __construct( private VoucherRepository $vouchers, private EventLog $log, private Clock $clock, private Holidays $holidays ) {}

	/**
	 * Den, kdy zákazník dostal poslední poukaz objednávky. Opakované odeslání lhůtu neposouvá.
	 *
	 * @param int $order_id Objednávka.
	 * @return CalendarDate|null Null = zatím nic nepřišlo, lhůta neběží.
	 */
	public function delivered_on( int $order_id ): ?CalendarDate {
		$last = null;
		foreach ( $this->vouchers->for_order( $order_id ) as $voucher ) {
			$first = null;
			foreach ( $this->log->for_voucher( (int) $voucher->id ) as $entry ) {
				if ( EventType::Emailed === $entry->type && ( null === $first || $entry->created_at < $first ) ) {
					$first = $entry->created_at;
				}
			}
			if ( null !== $first && ( null === $last || $first > $last ) ) {
				$last = $first;
			}
		}
		return null === $last ? null : CalendarDate::of( $last, $this->clock->timezone() );
	}

	/**
	 * Poslední den lhůty, když ho žádost zmeškala.
	 *
	 * @param int               $order_id    Objednávka.
	 * @param DateTimeImmutable $received_at Kdy žádost přišla.
	 * @param int               $days        Délka lhůty ve dnech, 0 = bez omezení.
	 * @return CalendarDate|null Null = žádost přišla včas.
	 */
	public function missed_deadline( int $order_id, DateTimeImmutable $received_at, int $days ): ?CalendarDate {
		$delivered = $this->delivered_on( $order_id );
		if ( null === $delivered || $days < 1 ) {
			return null;
		}
		$deadline = $delivered->plus_days( $days );
		while ( $deadline->is_weekend() || $this->holidays->is_holiday( $deadline ) ) {
			$deadline = $deadline->plus_days( 1 );
		}
		return CalendarDate::of( $received_at, $this->clock->timezone() )->is_after( $deadline ) ? $deadline : null;
	}
}

<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Application;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Application\OrderLine;
use Vvoleman\Vouchers\Domain\Money;
use Vvoleman\Vouchers\Domain\ProductVoucherConfig;
use Vvoleman\Vouchers\Domain\VoucherType;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class WithdrawalPeriodTest extends TestCase {

	private Fixture $f;

	protected function setUp(): void {
		$this->f = new Fixture();
		$this->f->catalog->set( 10, 0, new ProductVoucherConfig( VoucherType::Voucher ) );
		$this->f->orders->orders[7] = array( new OrderLine( 7, 1, 10, 0, 1, Money::of( 100000, 'CZK' ), 'Massage' ) );
		$this->f->issue->handle( 7 );
	}

	private function missed( string $received, int $days = 14 ): ?string {
		return $this->f->container->withdrawal_period->missed_deadline( 7, new DateTimeImmutable( $received, new DateTimeZone( 'UTC' ) ), $days )?->iso;
	}

	public function test_period_runs_from_the_day_after_delivery(): void {
		// Zastavené hodiny ukazují 15. 6. 2026.
		$this->f->container->send->handle( 7 );

		self::assertSame( '2026-06-15', $this->f->container->withdrawal_period->delivered_on( 7 )?->iso );
		self::assertNull( $this->missed( '2026-06-29 12:00' ), 'The last day is still in time.' );
		self::assertSame( '2026-06-29', $this->missed( '2026-06-30 12:00' ) );
	}

	public function test_sending_again_does_not_extend_the_period(): void {
		$this->f->container->send->handle( 7 );
		$this->f->clock->advance( '+10 days' );
		$this->f->container->send->handle( 7 );

		self::assertSame( '2026-06-15', $this->f->container->withdrawal_period->delivered_on( 7 )?->iso );
	}

	public function test_deadline_on_weekend_or_holiday_moves_to_next_working_day(): void {
		// Doručeno v pondělí 15. 6. 2026, 12 dní vychází na sobotu 27. 6., pondělí 29. 6. je pracovní den.
		$this->f->container->send->handle( 7 );
		self::assertNull( $this->missed( '2026-06-29 12:00', 12 ) );
		self::assertSame( '2026-06-29', $this->missed( '2026-06-30 12:00', 12 ) );

		$this->f->holidays->days = array( '2026-06-29' );
		self::assertNull( $this->missed( '2026-06-30 12:00', 12 ) );
		self::assertSame( '2026-06-30', $this->missed( '2026-07-01 12:00', 12 ) );
	}

	public function test_period_does_not_run_before_delivery_or_without_limit(): void {
		self::assertNull( $this->f->container->withdrawal_period->delivered_on( 7 ) );
		self::assertNull( $this->missed( '2027-06-15 12:00' ) );

		$this->f->container->send->handle( 7 );
		self::assertNull( $this->missed( '2027-06-15 12:00', 0 ) );
	}
}

<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Domain;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\EntryBalance;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Exception\NotEnoughEntries;
use Vvoleman\Vouchers\Domain\Exception\VoucherCancelled;
use Vvoleman\Vouchers\Domain\Exception\VoucherExpired;
use Vvoleman\Vouchers\Domain\Recipient;
use Vvoleman\Vouchers\Domain\ServiceSnapshot;
use Vvoleman\Vouchers\Domain\VoucherChange;
use Vvoleman\Vouchers\Domain\VoucherEdit;
use Vvoleman\Vouchers\Domain\VoucherState;
use Vvoleman\Vouchers\Domain\VoucherStatus;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class VoucherTest extends TestCase {

	private function today( string $iso = '2026-06-15' ): CalendarDate {
		return CalendarDate::from_string( $iso );
	}

	public function test_states(): void {
		$voucher = Fixture::voucher( entries: 10, expires_on: '2026-12-31' );
		self::assertSame( VoucherState::Valid, $voucher->state( new EntryBalance( 10, 9, 0 ), $this->today() ) );
		self::assertSame( VoucherState::Exhausted, $voucher->state( new EntryBalance( 10, 9, 1 ), $this->today() ) );
		self::assertSame( VoucherState::Valid, $voucher->state( new EntryBalance( 10, 0, 0 ), $this->today( '2026-12-31' ) ), 'Valid until the end of the last day.' );
		self::assertSame( VoucherState::Expired, $voucher->state( new EntryBalance( 10, 0, 0 ), $this->today( '2027-01-01' ) ) );
		self::assertSame( VoucherState::Cancelled, $voucher->cancel( new DateTimeImmutable() )->state( new EntryBalance( 10, 0, 0 ), $this->today() ) );
	}

	public function test_gift_voucher_has_exactly_one_entry(): void {
		$this->expectException( InvalidValue::class );
		new \Vvoleman\Vouchers\Domain\Voucher(
			null,
			Fixture::voucher()->code,
			\Vvoleman\Vouchers\Domain\VoucherType::Voucher,
			2,
			VoucherStatus::Active,
			new DateTimeImmutable(),
			$this->today(),
			ServiceSnapshot::of( 'X' ),
			Recipient::from_input( '' ),
			\Vvoleman\Vouchers\Domain\Money::of( 0, 'CZK' ),
			\Vvoleman\Vouchers\Domain\VoucherSource::Manual,
		);
	}

	public function test_can_take_remaining_entries(): void {
		Fixture::voucher( entries: 10 )->assert_can_take( new EntryBalance( 10, 7, 1 ), 2, $this->today() );
		$this->expectNotToPerformAssertions();
	}

	public function test_cannot_take_more_than_remaining(): void {
		try {
			Fixture::voucher( entries: 10 )->assert_can_take( new EntryBalance( 10, 7, 1 ), 3, $this->today() );
			self::fail( 'Expected exception.' );
		} catch ( NotEnoughEntries $e ) {
			self::assertSame( 2, $e->remaining );
			self::assertSame( 3, $e->requested );
		}
	}

	public function test_cannot_take_zero_entries(): void {
		$this->expectException( InvalidValue::class );
		Fixture::voucher()->assert_can_take( new EntryBalance( 1, 0, 0 ), 0, $this->today() );
	}

	public function test_cannot_take_from_expired(): void {
		$this->expectException( VoucherExpired::class );
		Fixture::voucher( expires_on: '2026-06-14' )->assert_can_take( new EntryBalance( 1, 0, 0 ), 1, $this->today() );
	}

	public function test_cannot_take_from_cancelled(): void {
		$this->expectException( VoucherCancelled::class );
		Fixture::voucher()->cancel( new DateTimeImmutable() )->assert_can_take( new EntryBalance( 1, 0, 0 ), 1, $this->today() );
	}

	public function test_cancel_is_idempotent(): void {
		$at        = new DateTimeImmutable( '2026-01-01' );
		$cancelled = Fixture::voucher()->cancel( $at );
		self::assertSame( $cancelled, $cancelled->cancel( new DateTimeImmutable( '2026-02-01' ) ) );
		self::assertSame( $at, $cancelled->cancelled_at );
	}

	public function test_edit_returns_only_real_changes(): void {
		$voucher            = Fixture::voucher( expires_on: '2027-01-01' );
		[ $edited, $changes ] = $voucher->edit(
			new VoucherEdit(
				recipient: Recipient::from_input( 'Petr' ),
				expires_on: CalendarDate::from_string( '2027-03-01' ),
				service: ServiceSnapshot::of( 'Thai massage', '90 min' ),
			)
		);
		self::assertSame( 'Petr', $edited->recipient->name );
		self::assertSame( '2027-03-01', $edited->expires_on->iso );
		self::assertSame( '90 min', $edited->service->variant );
		self::assertEquals(
			array(
				new VoucherChange( VoucherChange::RECIPIENT, 'Jana', 'Petr' ),
				new VoucherChange( VoucherChange::EXPIRES_ON, '2027-01-01', '2027-03-01' ),
				new VoucherChange( VoucherChange::SERVICE_VARIANT, '60 min', '90 min' ),
			),
			$changes
		);
		self::assertSame( 'Jana', $voucher->recipient->name, 'The original stays unchanged.' );
	}

	public function test_edit_without_changes(): void {
		$voucher              = Fixture::voucher();
		[ $edited, $changes ] = $voucher->edit( new VoucherEdit( recipient: Recipient::from_input( 'Jana' ) ) );
		self::assertSame( $voucher, $edited );
		self::assertSame( array(), $changes );
	}
}

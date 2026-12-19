<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Domain;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\EntryBalance;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Money;
use Vvoleman\Vouchers\Domain\OrderLink;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\ServiceSnapshot;
use Vvoleman\Vouchers\Domain\Validity;

final class ValuesTest extends TestCase {

	public function test_calendar_date_month_arithmetic_clamps_to_month_end(): void {
		self::assertSame( '2027-02-28', CalendarDate::from_string( '2027-01-31' )->plus_months( 1 )->iso );
		self::assertSame( '2029-02-28', CalendarDate::from_string( '2028-02-29' )->plus_months( 12 )->iso );
		self::assertSame( '2027-12-19', CalendarDate::from_string( '2026-12-19' )->plus_months( 12 )->iso );
		self::assertSame( '2026-11-30', CalendarDate::from_string( '2026-12-31' )->plus_months( -1 )->iso );
	}

	public function test_calendar_date_uses_site_timezone(): void {
		$late_evening_utc = new DateTimeImmutable( '2026-12-31 23:30:00', new DateTimeZone( 'UTC' ) );
		self::assertSame( '2027-01-01', CalendarDate::of( $late_evening_utc, new DateTimeZone( 'Europe/Prague' ) )->iso );
		self::assertSame( '2026-12-31', CalendarDate::of( $late_evening_utc, new DateTimeZone( 'UTC' ) )->iso );
	}

	public function test_calendar_date_rejects_invalid(): void {
		$this->expectException( InvalidValue::class );
		CalendarDate::from_string( '2026-02-30' );
	}

	public function test_calendar_date_comparison(): void {
		$a = CalendarDate::from_string( '2026-01-01' );
		$b = CalendarDate::from_string( '2026-01-02' );
		self::assertTrue( $a->is_before( $b ) );
		self::assertTrue( $b->is_after( $a ) );
		self::assertFalse( $a->is_after( $a ) );
	}

	public function test_validity_counts_months_from_issue_day(): void {
		self::assertSame( '2027-12-19', Validity::of_months( 12 )->expires_on( CalendarDate::from_string( '2026-12-19' ) )->iso );
	}

	public function test_money(): void {
		$money = Money::from_decimal( '1290.5', 'czk' );
		self::assertSame( 129050, $money->minor );
		self::assertSame( 'CZK', $money->currency );
		self::assertSame( '1290.50', $money->decimal() );
		self::assertSame( '0.07', Money::from_decimal( 0.07, 'EUR' )->decimal() );
	}

	public function test_money_rejects_negative_or_bad_currency(): void {
		$this->expectException( InvalidValue::class );
		Money::of( -1, 'CZK' );
	}

	public function test_money_rejects_bad_currency(): void {
		$this->expectException( InvalidValue::class );
		Money::of( 1, 'KČ' );
	}

	public function test_entry_balance(): void {
		$balance = new EntryBalance( 10, 3, 2 );
		self::assertSame( 5, $balance->remaining );
		self::assertSame( 0, ( new EntryBalance( 1, 1, 1 ) )->remaining );
	}

	public function test_service_snapshot_cleans_control_characters(): void {
		$service = ServiceSnapshot::of( "Thai\nmassage\x00", ' 60  min ' );
		self::assertSame( 'Thai massage', $service->name );
		self::assertSame( '60 min', $service->variant );
	}

	public function test_service_needs_name(): void {
		$this->expectException( InvalidValue::class );
		ServiceSnapshot::of( '  ' );
	}

	public function test_order_link_must_be_positive(): void {
		$this->expectException( InvalidValue::class );
		new OrderLink( 1, 2, 0 );
	}

	public function test_channel_validation(): void {
		self::assertSame( 'booking', Channel::from_string( 'booking' )->name );
		$this->expectException( InvalidValue::class );
		Channel::from_string( 'Booking API' );
	}

	public function test_context_validates_key_and_cleans_text(): void {
		$context = new RedemptionContext( Channel::reception(), 'booking:42/1234', "rez\n42", 5, "note\ttext" );
		self::assertSame( 'rez 42', $context->reference );
		self::assertSame( 'note text', $context->note );
		self::assertSame( 'booking:42/1234', $context->requires_key() );
	}

	public function test_context_rejects_bad_key(): void {
		$this->expectException( InvalidValue::class );
		new RedemptionContext( Channel::reception(), 'key with spaces' );
	}

	public function test_context_requires_key_when_asked(): void {
		$this->expectException( InvalidValue::class );
		( new RedemptionContext( Channel::reception() ) )->requires_key();
	}

	public function test_context_rejects_long_note(): void {
		$this->expectException( InvalidValue::class );
		new RedemptionContext( Channel::reception(), note: str_repeat( 'a', 256 ) );
	}
}

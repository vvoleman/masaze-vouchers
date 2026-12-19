<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Application\Query\VoucherFilter;
use Vvoleman\Vouchers\Application\Query\VoucherSort;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\OrderLink;
use Vvoleman\Vouchers\Domain\Recipient;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherState;
use Vvoleman\Vouchers\Domain\VoucherType;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbRedemptionRepository;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbVoucherRepository;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbVoucherSearch;
use Vvoleman\Vouchers\Tests\Support\Fixture;
use Vvoleman\Vouchers\Tests\Support\SqliteDatabase;

final class VoucherSearchTest extends TestCase {

	private DbVoucherSearch $search;
	private CalendarDate $today;

	protected function setUp(): void {
		$db           = new SqliteDatabase();
		$vouchers     = new DbVoucherRepository( $db );
		$redemptions  = new DbRedemptionRepository( $db );
		$this->search = new DbVoucherSearch( $db );
		$this->today  = CalendarDate::from_string( '2027-01-10' );
		$now          = new DateTimeImmutable( '2027-01-10 10:00:00', new DateTimeZone( 'UTC' ) );
		$context      = new RedemptionContext( Channel::reception(), 'key' );

		// 1: platný poukaz pro Janu, objednávka 100, vystaven 2026-06-15.
		$vouchers->add( self::make( 'AB-AAAA-1111', 1, '2027-06-15', '2026-06-15', 'Jana', 100 ) );
		// 2: permanentka, 3 z 10 načerpané, 2 blokované.
		$pass = $vouchers->add( self::make( 'PS-BBBB-2222', 10, '2027-06-15', '2026-12-01', 'Petr 100%', 200 ) );
		$redemptions->add( Redemption::consume( (int) $pass->id, 3, $context, $now ) );
		$redemptions->add( Redemption::hold( (int) $pass->id, 2, $now->modify( '+1 day' ), new RedemptionContext( Channel::reception(), 'key2' ), $now ) );
		// 3: vyčerpaný poukaz.
		$used = $vouchers->add( self::make( 'AB-CCCC-3333', 1, '2027-06-15', '2026-12-02', 'Eva', 300 ) );
		$redemptions->add( Redemption::consume( (int) $used->id, 1, new RedemptionContext( Channel::reception(), 'key3' ), $now ) );
		// 4: propadlý.
		$vouchers->add( self::make( 'AB-DDDD-4444', 1, '2027-01-09', '2026-01-09', 'Jana Nová', 400 ) );
		// 5: zrušený.
		$cancelled = $vouchers->add( self::make( 'AB-EEEE-5555', 1, '2027-06-15', '2026-12-03', '', 500 ) );
		$vouchers->save( $cancelled->cancel( $now ) );
	}

	private static function make( string $code, int $entries, string $expires, string $issued, string $recipient, int $order ): Voucher {
		$v = Fixture::voucher( $code, $entries, $expires );
		return new Voucher( null, $v->code, $v->type, $v->entries_total, $v->status, new DateTimeImmutable( $issued . ' 09:00:00', new DateTimeZone( 'UTC' ) ), $v->expires_on, $v->service, Recipient::from_input( $recipient ), $v->amount, $v->source, new OrderLink( $order, $order, 1 ) );
	}

	/**
	 * @return list<string>
	 */
	private function codes( VoucherFilter $filter ): array {
		return array_map( static fn( VoucherView $v ): string => $v->code, $this->search->search( $filter, $this->today )->items );
	}

	public function test_lists_newest_first_with_balance_and_state(): void {
		$page = $this->search->search( new VoucherFilter(), $this->today );

		self::assertSame( 5, $page->total );
		self::assertSame( array( 'AB-EEEE-5555', 'AB-CCCC-3333', 'PS-BBBB-2222', 'AB-AAAA-1111', 'AB-DDDD-4444' ), array_map( static fn( VoucherView $v ): string => $v->code, $page->items ) );
		$pass = $page->items[2];
		self::assertSame( array( 3, 2, 5, 'valid' ), array( $pass->entries_consumed, $pass->entries_held, $pass->entries_remaining, $pass->state ) );
		self::assertSame( array( 'cancelled', 'exhausted', 'valid', 'valid', 'expired' ), array_map( static fn( VoucherView $v ): string => $v->state, $page->items ) );
	}

	public function test_search_by_code_name_or_order(): void {
		self::assertSame( array( 'PS-BBBB-2222' ), $this->codes( new VoucherFilter( 'ps bbbb' ) ) );
		self::assertSame( array( 'AB-AAAA-1111', 'AB-DDDD-4444' ), $this->codes( new VoucherFilter( 'jana', sort: VoucherSort::Code, descending: false ) ) );
		self::assertSame( array( 'AB-CCCC-3333' ), $this->codes( new VoucherFilter( '#300' ) ) );
		self::assertSame( array( 'PS-BBBB-2222' ), $this->codes( new VoucherFilter( '100%' ) ) );
		self::assertSame( array(), $this->codes( new VoucherFilter( '_' ) ) );
	}

	public function test_filters(): void {
		self::assertSame( array( 'PS-BBBB-2222' ), $this->codes( new VoucherFilter( type: VoucherType::Pass ) ) );
		self::assertSame( array( 'PS-BBBB-2222', 'AB-AAAA-1111' ), $this->codes( new VoucherFilter( state: VoucherState::Valid ) ) );
		self::assertSame( array( 'AB-CCCC-3333' ), $this->codes( new VoucherFilter( state: VoucherState::Exhausted ) ) );
		self::assertSame( array( 'AB-DDDD-4444' ), $this->codes( new VoucherFilter( state: VoucherState::Expired ) ) );
		self::assertSame( array( 'AB-EEEE-5555' ), $this->codes( new VoucherFilter( state: VoucherState::Cancelled ) ) );
		$from   = new DateTimeImmutable( '2026-12-01 00:00:00', new DateTimeZone( 'UTC' ) );
		$before = new DateTimeImmutable( '2026-12-03 00:00:00', new DateTimeZone( 'UTC' ) );
		self::assertSame( array( 'AB-CCCC-3333', 'PS-BBBB-2222' ), $this->codes( new VoucherFilter( issued_from: $from, issued_before: $before ) ) );
	}

	public function test_paging(): void {
		$filter = new VoucherFilter( per_page: 2, sort: VoucherSort::Expires, descending: false );
		self::assertSame( array( 'AB-DDDD-4444', 'AB-AAAA-1111' ), $this->codes( $filter ) );
		self::assertSame( array( 'PS-BBBB-2222', 'AB-CCCC-3333' ), $this->codes( $filter->with_page( 2 ) ) );
		self::assertSame( 5, $this->search->search( $filter->with_page( 3 ), $this->today )->total );
	}

	public function test_invalid_page(): void {
		$this->expectException( InvalidValue::class );
		new VoucherFilter( page: 0 );
	}

	public function test_consumed_between(): void {
		$from = new DateTimeImmutable( '2027-01-10 00:00:00', new DateTimeZone( 'UTC' ) );
		$rows = $this->search->consumed_between( $from, $from->modify( '+1 day' ), 100 );

		self::assertSame( array( 'PS-BBBB-2222', 'AB-CCCC-3333' ), array_map( static fn( $r ): string => $r->code, $rows ) );
		self::assertSame( 3, $rows[0]->redemption->entries );
		self::assertSame( 'Thai massage', $rows[1]->service_name );
		self::assertSame( array(), $this->search->consumed_between( $from->modify( '+1 day' ), $from->modify( '+2 days' ), 100 ) );
	}
}

<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\HistoryEntry;
use Vvoleman\Vouchers\Application\Port\DuplicateCode;
use Vvoleman\Vouchers\Application\Port\DuplicateIdempotencyKey;
use Vvoleman\Vouchers\Application\Port\DuplicateOrderItem;
use Vvoleman\Vouchers\Container;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Application\Withdrawal\NoWithdrawals;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Code\VoucherCode;
use Vvoleman\Vouchers\Domain\OrderLink;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherEdit;
use Vvoleman\Vouchers\Infrastructure\Persistence\DatabaseTransaction;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbEventLog;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbRedemptionRepository;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbVoucherRepository;
use Vvoleman\Vouchers\Ports;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbTemplateRepository;
use Vvoleman\Vouchers\Tests\Support\FakeOrderGateway;
use Vvoleman\Vouchers\Tests\Support\FakeRenderer;
use Vvoleman\Vouchers\Tests\Support\FakeTemplateUsage;
use Vvoleman\Vouchers\Tests\Support\FixedShopProfile;
use Vvoleman\Vouchers\Tests\Support\PlainFormats;
use Vvoleman\Vouchers\Tests\Support\RecordingMailer;
use Vvoleman\Vouchers\Tests\Support\FakeProductCatalog;
use Vvoleman\Vouchers\Tests\Support\FixedHolidays;
use Vvoleman\Vouchers\Tests\Support\Fixture;
use Vvoleman\Vouchers\Tests\Support\FixedIssuanceSettings;
use Vvoleman\Vouchers\Tests\Support\FrozenClock;
use Vvoleman\Vouchers\Tests\Support\RecordingDispatcher;
use Vvoleman\Vouchers\Tests\Support\SqliteDatabase;

final class RepositoriesTest extends TestCase {

	private SqliteDatabase $db;
	private DbVoucherRepository $vouchers;
	private DbRedemptionRepository $redemptions;
	private DbEventLog $log;

	protected function setUp(): void {
		$this->db          = new SqliteDatabase();
		$this->vouchers    = new DbVoucherRepository( $this->db );
		$this->redemptions = new DbRedemptionRepository( $this->db );
		$this->log         = new DbEventLog( $this->db );
	}

	private function with_order( Voucher $voucher, int $item, int $index ): Voucher {
		return new Voucher( null, $voucher->code, $voucher->type, $voucher->entries_total, $voucher->status, $voucher->issued_at, $voucher->expires_on, $voucher->service, $voucher->recipient, $voucher->amount, $voucher->source, new OrderLink( 100, $item, $index ), 10, 11, 5 );
	}

	public function test_voucher_round_trip(): void {
		$voucher = $this->vouchers->add( $this->with_order( Fixture::voucher( 'PS-AAAA-BBBB', 10 ), 7, 2 ) );
		self::assertSame( 1, $voucher->id );
		self::assertEquals( $voucher, $this->vouchers->find( 1 ) );
		self::assertEquals( $voucher, $this->vouchers->find_by_code( VoucherCode::from_input( 'ps aaaa bbbb' ) ) );
		self::assertEquals( $voucher, $this->vouchers->find_by_order_item( 7, 2 ) );
		self::assertEquals( $voucher, $this->vouchers->lock( 1 ) );
		self::assertNull( $this->vouchers->find( 2 ) );
		self::assertNull( $this->vouchers->find_by_order_item( 7, 1 ) );
	}

	public function test_voucher_without_order(): void {
		$voucher = $this->vouchers->add( Fixture::voucher() );
		self::assertNull( $this->vouchers->find( (int) $voucher->id )?->order );
	}

	public function test_duplicate_code(): void {
		$this->vouchers->add( Fixture::voucher( 'AB-CDEF-GHJK' ) );
		$this->expectException( DuplicateCode::class );
		$this->vouchers->add( Fixture::voucher( 'abcdefghjk' ) );
	}

	public function test_duplicate_order_item(): void {
		$this->vouchers->add( $this->with_order( Fixture::voucher( 'AB-CDEF-GHJK' ), 7, 1 ) );
		$this->expectException( DuplicateOrderItem::class );
		$this->vouchers->add( $this->with_order( Fixture::voucher( 'AB-CDEF-ZZZZ' ), 7, 1 ) );
	}

	public function test_save_keeps_code_and_issue_date(): void {
		$voucher            = $this->vouchers->add( Fixture::voucher() );
		[ $edited ]         = $voucher->edit( new VoucherEdit( expires_on: CalendarDate::from_string( '2030-01-01' ) ) );
		$cancelled          = $edited->cancel( new DateTimeImmutable( '2026-07-01 12:00:00', new DateTimeZone( 'UTC' ) ) );
		$this->vouchers->save( $cancelled );
		$stored = $this->vouchers->find( (int) $voucher->id );
		self::assertEquals( $cancelled, $stored );
	}

	public function test_redemption_round_trip_and_balance(): void {
		$voucher = $this->vouchers->add( Fixture::voucher( 'PS-AAAA-BBBB', 10 ) );
		$now     = new DateTimeImmutable( '2026-06-15 10:00:00', new DateTimeZone( 'UTC' ) );
		$ctx     = new RedemptionContext( Channel::from_string( 'booking' ), 'k1', 'booking:1', 3, 'note' );
		$hold    = $this->redemptions->add( Redemption::hold( 1, 2, $now->modify( '+1 day' ), $ctx, $now ) );
		$this->redemptions->add( Redemption::consume( 1, 3, new RedemptionContext( Channel::reception(), 'k2' ), $now ) );
		$this->redemptions->add( Redemption::consume( 1, 1, new RedemptionContext( Channel::reception() ), $now ) );
		$this->redemptions->add( Redemption::consume( 1, 1, new RedemptionContext( Channel::reception() ), $now ) );

		self::assertEquals( $hold, $this->redemptions->find( (int) $hold->id ) );
		self::assertEquals( $hold, $this->redemptions->find_by_key( 'k1' ) );
		$balance = $this->redemptions->balance( $voucher );
		self::assertSame( array( 5, 2, 3 ), array( $balance->consumed, $balance->held, $balance->remaining ) );

		self::assertSame( array(), $this->redemptions->expired_holds( $now, 10 ) );
		self::assertEquals( array( $hold ), $this->redemptions->expired_holds( $now->modify( '+1 day' ), 10 ) );

		$released = $hold->transition( \Vvoleman\Vouchers\Domain\RedemptionState::Released, $now->modify( '+1 hour' ) );
		$this->redemptions->save( $released );
		self::assertEquals( $released, $this->redemptions->find( (int) $hold->id ) );
		self::assertSame( 5, $this->redemptions->balance( $voucher )->remaining );
		self::assertSame( array( 4, 3, 2, 1 ), array_map( static fn( Redemption $r ): int => (int) $r->id, $this->redemptions->for_voucher( 1 ) ) );
	}

	public function test_block_without_end_never_expires(): void {
		$voucher = $this->vouchers->add( Fixture::voucher( entries: 5 ) );
		$now     = new DateTimeImmutable( '2026-06-15 10:00:00', new DateTimeZone( 'UTC' ) );
		$block   = $this->redemptions->add( Redemption::block( 1, 5, new RedemptionContext( Channel::withdrawal(), reference: 'withdrawal:7' ), $now ) );

		self::assertEquals( $block, $this->redemptions->find( (int) $block->id ) );
		self::assertSame( 0, $this->redemptions->balance( $voucher )->remaining );
		self::assertSame( array(), $this->redemptions->expired_holds( $now->modify( '+50 years' ), 10 ) );
	}

	public function test_duplicate_idempotency_key(): void {
		$this->vouchers->add( Fixture::voucher() );
		$now = new DateTimeImmutable( '2026-06-15 10:00:00', new DateTimeZone( 'UTC' ) );
		$this->redemptions->add( Redemption::consume( 1, 1, new RedemptionContext( Channel::reception(), 'same' ), $now ) );
		$this->expectException( DuplicateIdempotencyKey::class );
		$this->redemptions->add( Redemption::consume( 1, 1, new RedemptionContext( Channel::reception(), 'same' ), $now ) );
	}

	public function test_event_log_round_trip(): void {
		$entry = new HistoryEntry( 1, EventType::Updated, new DateTimeImmutable( '2026-06-15 10:00:00', new DateTimeZone( 'UTC' ) ), 3, 'reception', 'ref', 'Paid', array( 'changes' => array( 'recipient' => array( 'old' => 'Jana', 'new' => 'Petr' ) ) ), null );
		$this->log->record( $entry );
		self::assertEquals( array( $entry ), $this->log->for_voucher( 1 ) );
		self::assertSame( array(), $this->log->for_voucher( 2 ) );
	}

	public function test_whole_stack_on_database_with_rollback(): void {
		$clock      = new FrozenClock();
		$dispatcher = new RecordingDispatcher();
		$container  = new Container(
			new Ports( $this->vouchers, $this->redemptions, $this->log, new DatabaseTransaction( $this->db ), $dispatcher, $clock, new FakeOrderGateway(), new FakeProductCatalog(), new FixedIssuanceSettings(), new DbTemplateRepository( $this->db ), new FakeTemplateUsage(), new FakeRenderer(), new FixedShopProfile(), new PlainFormats(), new RecordingMailer(), new NoWithdrawals(), new FixedHolidays() ),
			Fixture::built_in( ... ),
			static fn(): string => 'voucher',
		);
		$this->vouchers->add( Fixture::voucher( 'PS-AAAA-BBBB', 2 ) );

		$container->api->consume( 'PS-AAAA-BBBB', 1, new RedemptionContext( Channel::reception(), 'k1' ) );
		self::assertSame( 1, $container->api->lookup( 'PS-AAAA-BBBB' )->entries_remaining );

		try {
			$container->work->run(
				function (): void {
					$this->redemptions->add( Redemption::consume( 1, 1, new RedemptionContext( Channel::reception(), 'k2' ), new DateTimeImmutable() ) );
					throw new RuntimeException( 'boom' );
				}
			);
			self::fail( 'Expected exception.' );
		} catch ( RuntimeException ) {
			self::assertSame( 1, $container->api->lookup( 'PS-AAAA-BBBB' )->entries_remaining, 'Rolled back.' );
		}
		self::assertSame( array( 'redeemed' ), $dispatcher->types() );
		self::assertCount( 1, $this->log->for_voucher( 1 ) );
	}

	public function test_queries_use_placeholders_for_values(): void {
		$this->vouchers->find_by_code( VoucherCode::from_string( 'AB-CDEF-GHJK' ) );
		foreach ( $this->db->log as $sql ) {
			self::assertStringNotContainsString( 'ABCDEFGHJK', $sql );
		}
	}
}

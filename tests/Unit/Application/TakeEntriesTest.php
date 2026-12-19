<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Application;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Exception\IdempotencyConflict;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Exception\NotEnoughEntries;
use Vvoleman\Vouchers\Domain\Exception\VoucherExpired;
use Vvoleman\Vouchers\Domain\Exception\VoucherNotFound;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class TakeEntriesTest extends TestCase {

	private Fixture $f;

	protected function setUp(): void {
		$this->f = new Fixture();
	}

	private function ctx( string $key, string $channel = 'reception' ): RedemptionContext {
		return new RedemptionContext( Channel::from_string( $channel ), $key, 'ref-' . $key, 5 );
	}

	public function test_pass_with_ten_entries_rejects_the_eleventh(): void {
		$this->f->add_voucher( 'PS-AAAA-BBBB', 10 );
		for ( $i = 1; $i <= 10; $i++ ) {
			$this->f->api->consume( 'ps-aaaa-bbbb', 1, $this->ctx( "k$i" ) );
		}
		self::assertSame( 0, $this->f->api->lookup( 'PSAAAABBBB' )->entries_remaining );
		self::assertSame( 'exhausted', $this->f->api->lookup( 'PS-AAAA-BBBB' )->state );

		$this->expectException( NotEnoughEntries::class );
		$this->f->api->consume( 'PS-AAAA-BBBB', 1, $this->ctx( 'k11' ) );
	}

	public function test_every_take_locks_the_voucher_row(): void {
		$this->f->add_voucher();
		$this->f->api->consume( 'AB-CDEF-GHJK', 1, $this->ctx( 'k1' ) );
		self::assertSame( 1, $this->f->vouchers->locks );
	}

	public function test_same_key_does_not_duplicate(): void {
		$this->f->add_voucher( 'PS-AAAA-BBBB', 10 );
		$first  = $this->f->api->consume( 'PS-AAAA-BBBB', 2, $this->ctx( 'same' ) );
		$second = $this->f->api->consume( 'PS-AAAA-BBBB', 2, $this->ctx( 'same' ) );
		self::assertSame( $first->id, $second->id );
		self::assertCount( 1, $this->f->redemptions->rows );
		self::assertSame( 8, $this->f->api->lookup( 'PS-AAAA-BBBB' )->entries_remaining );
		self::assertSame( array( 'redeemed' ), $this->f->dispatcher->types() );
		self::assertCount( 1, $this->f->log->entries );
	}

	public function test_same_key_with_other_parameters_is_a_conflict(): void {
		$this->f->add_voucher( 'PS-AAAA-BBBB', 10 );
		$this->f->api->consume( 'PS-AAAA-BBBB', 2, $this->ctx( 'same' ) );
		$this->expectException( IdempotencyConflict::class );
		$this->f->api->consume( 'PS-AAAA-BBBB', 3, $this->ctx( 'same' ) );
	}

	public function test_same_key_for_hold_and_consume_is_a_conflict(): void {
		$this->f->add_voucher( 'PS-AAAA-BBBB', 10 );
		$this->f->api->consume( 'PS-AAAA-BBBB', 1, $this->ctx( 'same' ) );
		$this->expectException( IdempotencyConflict::class );
		$this->f->api->hold( 'PS-AAAA-BBBB', 1, $this->f->later( '+1 day' ), $this->ctx( 'same' ) );
	}

	public function test_same_key_on_another_voucher_is_a_conflict(): void {
		$this->f->add_voucher( 'PS-AAAA-BBBB', 10 );
		$this->f->add_voucher( 'PS-CCCC-DDDD', 10 );
		$this->f->api->consume( 'PS-AAAA-BBBB', 1, $this->ctx( 'same' ) );
		$this->expectException( IdempotencyConflict::class );
		$this->f->api->consume( 'PS-CCCC-DDDD', 1, $this->ctx( 'same' ) );
	}

	public function test_key_is_required(): void {
		$this->f->add_voucher();
		$this->expectException( InvalidValue::class );
		$this->f->api->consume( 'AB-CDEF-GHJK', 1, new RedemptionContext( Channel::reception() ) );
	}

	public function test_unknown_code(): void {
		$this->expectException( VoucherNotFound::class );
		$this->f->api->consume( 'ZZ-ZZZZ-ZZZZ', 1, $this->ctx( 'k' ) );
	}

	public function test_expired_voucher_cannot_be_taken_and_nothing_is_written(): void {
		$this->f->add_voucher( expires_on: '2026-06-14' );
		try {
			$this->f->api->consume( 'AB-CDEF-GHJK', 1, $this->ctx( 'k' ) );
			self::fail( 'Expected exception.' );
		} catch ( VoucherExpired ) {
			self::assertSame( array(), $this->f->redemptions->rows );
			self::assertSame( array(), $this->f->log->entries );
			self::assertSame( array(), $this->f->dispatcher->events );
			self::assertSame( 1, $this->f->transaction->rollbacks );
		}
	}

	public function test_hold_blocks_entries_for_reception(): void {
		$this->f->add_voucher( 'PS-AAAA-BBBB', 2 );
		$hold = $this->f->api->hold( 'PS-AAAA-BBBB', 1, $this->f->later( '+7 days' ), $this->ctx( 'booking:1:hold', 'booking' ) );
		$view = $this->f->api->lookup( 'PS-AAAA-BBBB' );
		self::assertSame( 'held', $hold->state );
		self::assertSame( 'ref-booking:1:hold', $hold->reference );
		self::assertSame( 1, $view->entries_held );
		self::assertSame( 1, $view->entries_remaining );

		$this->f->api->consume( 'PS-AAAA-BBBB', 1, $this->ctx( 'r1' ) );
		$this->expectException( NotEnoughEntries::class );
		$this->f->api->consume( 'PS-AAAA-BBBB', 1, $this->ctx( 'r2' ) );
	}

	public function test_history_and_event_carry_context(): void {
		$this->f->add_voucher();
		$this->f->api->consume( 'AB-CDEF-GHJK', 1, new RedemptionContext( Channel::reception(), 'k', 'desk', 9, 'walk-in' ) );
		$entry = $this->f->log->entries[0];
		self::assertSame( 'redeemed', $entry->type->value );
		self::assertSame( 9, $entry->user_id );
		self::assertSame( 'reception', $entry->channel );
		self::assertSame( 'desk', $entry->reference );
		self::assertSame( 'walk-in', $entry->note );
		self::assertSame( 1, $entry->redemption_id );

		$event = $this->f->dispatcher->events[0];
		self::assertSame( 'exhausted', $event->voucher->state );
		self::assertSame( 1, $event->redemption?->entries );
		self::assertSame( 'walk-in', $event->context?->note );
	}
}

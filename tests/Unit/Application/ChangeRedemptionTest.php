<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Application;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Exception\InvalidTransition;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Exception\RedemptionNotFound;
use Vvoleman\Vouchers\Domain\Exception\VoucherCancelled;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class ChangeRedemptionTest extends TestCase {

	private Fixture $f;
	private RedemptionContext $booking;

	protected function setUp(): void {
		$this->f       = new Fixture();
		$this->booking = new RedemptionContext( Channel::from_string( 'booking' ), 'booking:7', 'booking:7' );
		$this->f->add_voucher( 'PS-AAAA-BBBB', 5, '2026-07-01' );
	}

	private function hold( int $entries = 1, string $until = '+7 days', string $key = 'booking:7' ): int {
		$context = new RedemptionContext( Channel::from_string( 'booking' ), $key, $key );
		return $this->f->api->hold( 'PS-AAAA-BBBB', $entries, $this->f->later( $until ), $context )->id;
	}

	public function test_release_returns_entries(): void {
		$id = $this->hold( 2 );
		self::assertSame( 3, $this->f->api->lookup( 'PS-AAAA-BBBB' )->entries_remaining );
		$released = $this->f->api->release( $id, $this->booking );
		self::assertSame( 'released', $released->state );
		self::assertSame( 5, $this->f->api->lookup( 'PS-AAAA-BBBB' )->entries_remaining );
	}

	public function test_consume_hold_after_voucher_expired(): void {
		$id = $this->hold();
		$this->f->clock->advance( '+30 days' );
		self::assertSame( 'expired', $this->f->api->lookup( 'PS-AAAA-BBBB' )->state );
		$consumed = $this->f->api->consume_hold( $id, $this->booking );
		self::assertSame( 'consumed', $consumed->state );
		self::assertSame( 1, $this->f->api->lookup( 'PS-AAAA-BBBB' )->entries_consumed );
	}

	public function test_repeated_transition_is_idempotent(): void {
		$id = $this->hold();
		$this->f->api->consume_hold( $id, $this->booking );
		$this->f->api->consume_hold( $id, $this->booking );
		self::assertSame( array( 'held', 'redeemed' ), $this->f->dispatcher->types() );
		self::assertSame( 1, $this->f->api->lookup( 'PS-AAAA-BBBB' )->entries_consumed );
	}

	public function test_released_hold_cannot_be_consumed(): void {
		$id = $this->hold();
		$this->f->api->release( $id, $this->booking );
		$this->expectException( InvalidTransition::class );
		$this->f->api->consume_hold( $id, $this->booking );
	}

	public function test_extend_hold(): void {
		$id   = $this->hold();
		$view = $this->f->api->extend_hold( $id, $this->f->later( '+10 days' ), $this->booking );
		self::assertSame( $this->f->later( '+10 days' )->format( DATE_ATOM ), $view->held_until );
		$this->f->api->extend_hold( $id, $this->f->later( '+10 days' ), $this->booking );
		self::assertSame( array( 'held', 'hold_extended' ), $this->f->dispatcher->types() );
	}

	public function test_revert_needs_reason_and_returns_entry(): void {
		$id = $this->f->api->consume( 'PS-AAAA-BBBB', 1, new RedemptionContext( Channel::reception(), 'r1' ) )->id;
		try {
			$this->f->api->revert( $id, new RedemptionContext( Channel::reception() ) );
			self::fail( 'Expected exception.' );
		} catch ( InvalidValue ) {
			self::assertSame( 4, $this->f->api->lookup( 'PS-AAAA-BBBB' )->entries_remaining );
		}
		$this->f->api->revert( $id, new RedemptionContext( Channel::reception(), user_id: 1, note: 'Mistake' ) );
		self::assertSame( 5, $this->f->api->lookup( 'PS-AAAA-BBBB' )->entries_remaining );
		self::assertSame( 'Mistake', $this->f->log->entries[1]->note );
	}

	public function test_hold_of_cancelled_voucher_cannot_be_consumed(): void {
		$id = $this->hold();
		$this->f->manage->cancel( 1, new RedemptionContext( Channel::reception(), note: 'Refund' ) );
		self::assertSame( 'released', $this->f->redemptions->find( $id )?->state->value );
		$this->expectException( VoucherCancelled::class );
		$this->f->api->consume_hold( $id, $this->booking );
	}

	public function test_cannot_extend_hold_on_cancelled_voucher(): void {
		$id      = $this->hold();
		$voucher = $this->f->vouchers->find( 1 );
		self::assertNotNull( $voucher );
		$this->f->vouchers->save( $voucher->cancel( $this->f->clock->now() ) );
		$this->expectException( VoucherCancelled::class );
		$this->f->api->extend_hold( $id, $this->f->later( '+9 days' ), $this->booking );
	}

	public function test_unknown_redemption(): void {
		$this->expectException( RedemptionNotFound::class );
		$this->f->api->release( 99, $this->booking );
	}

	public function test_expired_holds_are_released(): void {
		$this->hold( 1, '+1 hour' );
		$this->hold( 1, '+5 days', 'booking:8' );
		$this->f->clock->advance( '+2 hours' );
		self::assertSame( 1, $this->f->expired->handle() );
		self::assertSame( 4, $this->f->api->lookup( 'PS-AAAA-BBBB' )->entries_remaining );
		self::assertSame( 'system', $this->f->log->entries[2]->channel );
		self::assertSame( 0, $this->f->expired->handle() );
	}
}

<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Domain;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Exception\InvalidTransition;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\RedemptionState;

final class RedemptionTest extends TestCase {

	private DateTimeImmutable $now;
	private RedemptionContext $context;

	protected function setUp(): void {
		$this->now     = new DateTimeImmutable( '2026-06-15 10:00:00' );
		$this->context = new RedemptionContext( Channel::from_string( 'booking' ), 'k1', 'booking:1', 7, 'note' );
	}

	public function test_consume_copies_context(): void {
		$r = Redemption::consume( 3, 2, $this->context, $this->now );
		self::assertSame( RedemptionState::Consumed, $r->state );
		self::assertSame( 'booking', $r->channel->name );
		self::assertSame( 'booking:1', $r->reference );
		self::assertSame( 'k1', $r->idempotency_key );
		self::assertSame( 7, $r->user_id );
		self::assertFalse( $r->started_as_hold() );
	}

	public function test_hold_lifecycle(): void {
		$hold = Redemption::hold( 3, 1, $this->now->modify( '+1 day' ), $this->context, $this->now );
		self::assertTrue( $hold->started_as_hold() );
		self::assertFalse( $hold->is_expired_hold( $this->now ) );
		self::assertTrue( $hold->is_expired_hold( $this->now->modify( '+1 day' ) ) );

		$extended = $hold->extend( $this->now->modify( '+3 days' ), $this->now );
		self::assertEquals( $this->now->modify( '+3 days' ), $extended->held_until );

		$consumed = $extended->transition( RedemptionState::Consumed, $this->now );
		self::assertSame( RedemptionState::Consumed, $consumed->state );
		self::assertTrue( $consumed->started_as_hold() );
		self::assertFalse( $consumed->is_expired_hold( $this->now->modify( '+1 year' ) ) );
	}

	public function test_hold_must_end_in_future(): void {
		$this->expectException( InvalidValue::class );
		Redemption::hold( 3, 1, $this->now, $this->context, $this->now );
	}

	public function test_same_state_transition_is_noop(): void {
		$r = Redemption::consume( 3, 1, $this->context, $this->now );
		self::assertSame( $r, $r->transition( RedemptionState::Consumed, $this->now->modify( '+1 hour' ) ) );
	}

	public function test_released_hold_cannot_be_consumed(): void {
		$released = Redemption::hold( 3, 1, $this->now->modify( '+1 day' ), $this->context, $this->now )->transition( RedemptionState::Released, $this->now );
		$this->expectException( InvalidTransition::class );
		$released->transition( RedemptionState::Consumed, $this->now );
	}

	public function test_consumed_cannot_be_released(): void {
		$this->expectException( InvalidTransition::class );
		Redemption::consume( 3, 1, $this->context, $this->now )->transition( RedemptionState::Released, $this->now );
	}

	public function test_only_hold_can_be_extended(): void {
		$this->expectException( InvalidTransition::class );
		Redemption::consume( 3, 1, $this->context, $this->now )->extend( $this->now->modify( '+1 day' ), $this->now );
	}

	public function test_allowed_transitions(): void {
		self::assertTrue( RedemptionState::Held->can_become( RedemptionState::Consumed ) );
		self::assertTrue( RedemptionState::Held->can_become( RedemptionState::Released ) );
		self::assertTrue( RedemptionState::Consumed->can_become( RedemptionState::Reverted ) );
		self::assertFalse( RedemptionState::Reverted->can_become( RedemptionState::Consumed ) );
		self::assertFalse( RedemptionState::Released->can_become( RedemptionState::Held ) );
		self::assertFalse( RedemptionState::Held->can_become( RedemptionState::Reverted ) );
	}

	public function test_matches_request(): void {
		$hold = Redemption::hold( 3, 2, $this->now->modify( '+1 day' ), $this->context, $this->now );
		self::assertTrue( $hold->matches_request( 3, 2, true ) );
		self::assertFalse( $hold->matches_request( 3, 2, false ) );
		self::assertFalse( $hold->matches_request( 4, 2, true ) );
		self::assertFalse( $hold->matches_request( 3, 1, true ) );
	}

	public function test_withdrawal_block_can_only_be_released(): void {
		$block = Redemption::block( 3, 2, new RedemptionContext( Channel::withdrawal(), reference: 'withdrawal:7' ), $this->now );
		self::assertTrue( $block->is_block() );
		self::assertFalse( $block->is_expired_hold( $this->now->modify( '+50 years' ) ) );
		$released = $block->transition( RedemptionState::Released, $this->now );
		self::assertFalse( $released->is_block() );
		self::assertTrue( $released->is_from_withdrawal() );

		foreach ( array( static fn() => $block->transition( RedemptionState::Consumed, $block->created_at ), fn() => $block->extend( $this->now->modify( '+1 day' ), $this->now ) ) as $forbidden ) {
			try {
				$forbidden();
				self::fail( 'A block must not be redeemed or extended.' );
			} catch ( InvalidTransition $e ) {
				self::assertStringContainsString( 'held', $e->getMessage() );
			}
		}
	}

	public function test_entries_range(): void {
		$this->expectException( InvalidValue::class );
		Redemption::consume( 3, 0, $this->context, $this->now );
	}
}

<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Application;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Application\RedemptionView;
use Vvoleman\Vouchers\Application\UndoWindow;
use Vvoleman\Vouchers\Tests\Support\FrozenClock;

final class UndoWindowTest extends TestCase {

	private FrozenClock $clock;
	private UndoWindow $window;

	protected function setUp(): void {
		$this->clock  = new FrozenClock( '2026-06-15 10:00:00' );
		$this->window = new UndoWindow( $this->clock, 900 );
	}

	public function test_own_fresh_reception_redemption_can_be_undone(): void {
		self::assertTrue( $this->window->allows( self::redemption(), 7 ) );
	}

	public function test_window_closes(): void {
		$this->clock->advance( '+901 seconds' );

		self::assertFalse( $this->window->allows( self::redemption(), 7 ) );
	}

	public function test_only_by_the_same_user(): void {
		self::assertFalse( $this->window->allows( self::redemption(), 8 ) );
		self::assertFalse( $this->window->allows( self::redemption( user: null ), 0 ) );
	}

	public function test_only_consumed_reception_redemptions(): void {
		self::assertFalse( $this->window->allows( self::redemption( state: 'reverted' ), 7 ) );
		self::assertFalse( $this->window->allows( self::redemption( channel: 'admin' ), 7 ) );
	}

	private static function redemption( string $state = 'consumed', string $channel = 'reception', ?int $user = 7 ): RedemptionView {
		return new RedemptionView( 1, 2, 1, $state, $channel, '', null, $user, '', '2026-06-15T09:59:00+00:00', '2026-06-15T09:59:00+00:00' );
	}
}

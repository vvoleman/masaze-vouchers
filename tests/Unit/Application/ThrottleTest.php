<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Application;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Application\Throttle;
use Vvoleman\Vouchers\Tests\Support\InMemoryCounter;

final class ThrottleTest extends TestCase {

	public function test_allows_up_to_limit_per_user(): void {
		$counter  = new InMemoryCounter();
		$throttle = new Throttle( $counter, 'lookup', 3, 600 );

		self::assertSame( array( true, true, true, false, false ), array_map( static fn(): bool => $throttle->attempt( '7' ), range( 1, 5 ) ) );
		self::assertTrue( $throttle->attempt( '8' ) );
		self::assertSame( 3, $counter->values['lookup_7'] );

		$counter->values['lookup_7'] = 0;
		self::assertTrue( $throttle->attempt( '7' ) );
	}
}

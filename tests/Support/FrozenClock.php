<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use DateTimeImmutable;
use DateTimeZone;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Domain\CalendarDate;

final class FrozenClock implements Clock {

	private DateTimeImmutable $now;

	public function __construct( string $now = '2026-06-15 10:00:00', private string $zone = 'Europe/Prague' ) {
		$this->now = new DateTimeImmutable( $now, new DateTimeZone( 'UTC' ) );
	}

	public function now(): DateTimeImmutable {
		return $this->now;
	}

	public function timezone(): DateTimeZone {
		return new DateTimeZone( $this->zone );
	}

	public function today(): CalendarDate {
		return CalendarDate::of( $this->now, $this->timezone() );
	}

	public function advance( string $modifier ): void {
		$this->now = $this->now->modify( $modifier );
	}
}

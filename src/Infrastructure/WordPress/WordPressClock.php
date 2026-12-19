<?php
/**
 * Hodiny podle WordPressu: okamžiky v UTC, kalendářní dny v časovém pásmu webu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\WordPress;

use DateTimeImmutable;
use DateTimeZone;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Domain\CalendarDate;

final class WordPressClock implements Clock {

	public function now(): DateTimeImmutable {
		return new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
	}

	public function timezone(): DateTimeZone {
		return wp_timezone();
	}

	public function today(): CalendarDate {
		return CalendarDate::of( $this->now(), $this->timezone() );
	}
}

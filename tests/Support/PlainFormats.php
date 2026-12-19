<?php
declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use DateTimeImmutable;
use Vvoleman\Vouchers\Application\Port\Formats;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\Money;

final class PlainFormats implements Formats {

	public function date( CalendarDate|DateTimeImmutable $date ): string {
		return $date instanceof CalendarDate ? $date->iso : $date->format( 'Y-m-d' );
	}

	public function money( Money $amount ): string {
		return $amount->decimal() . ' ' . $amount->currency;
	}
}

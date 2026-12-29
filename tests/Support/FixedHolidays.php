<?php
declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Port\Holidays;
use Vvoleman\Vouchers\Domain\CalendarDate;

final class FixedHolidays implements Holidays {

	/** @var list<string> */
	public array $days = array();

	public function is_holiday( CalendarDate $day ): bool {
		return in_array( $day->iso, $this->days, true );
	}
}

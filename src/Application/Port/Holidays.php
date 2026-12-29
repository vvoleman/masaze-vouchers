<?php
/**
 * Státní svátky země obchodu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Domain\CalendarDate;

interface Holidays {

	public function is_holiday( CalendarDate $day ): bool;
}

<?php
/**
 * Formátování data a ceny podle nastavení webu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use DateTimeImmutable;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\Money;

interface Formats {

	public function date( CalendarDate|DateTimeImmutable $date ): string;

	public function money( Money $amount ): string;
}

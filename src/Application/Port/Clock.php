<?php
/**
 * Hodiny. Doména a aplikační služby neberou čas z time(), aby šly testovat se zastaveným časem.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use DateTimeImmutable;
use DateTimeZone;
use Vvoleman\Vouchers\Domain\CalendarDate;

interface Clock {

	/** Aktuální okamžik v UTC. */
	public function now(): DateTimeImmutable;

	/** Časové pásmo webu (pro „platí do“ a dnešní den). */
	public function timezone(): DateTimeZone;

	/** Dnešní den v časovém pásmu webu. */
	public function today(): CalendarDate;
}

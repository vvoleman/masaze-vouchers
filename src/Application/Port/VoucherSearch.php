<?php
/**
 * Hledání v poukazech pro seznam v administraci a export.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use DateTimeImmutable;
use Vvoleman\Vouchers\Application\Query\RedemptionRow;
use Vvoleman\Vouchers\Application\Query\VoucherFilter;
use Vvoleman\Vouchers\Application\Query\VoucherPage;
use Vvoleman\Vouchers\Domain\CalendarDate;

interface VoucherSearch {

	/**
	 * @param VoucherFilter $filter Filtr a stránka.
	 * @param CalendarDate  $today  Dnešek (kvůli stavu „propadlý“).
	 */
	public function search( VoucherFilter $filter, CalendarDate $today ): VoucherPage;

	/**
	 * Načerpané vstupy (stav „načerpáno“) za období podle data čerpání, nejstarší první.
	 *
	 * @param DateTimeImmutable $from   Od (včetně, UTC).
	 * @param DateTimeImmutable $before Před (UTC).
	 * @param int               $limit  Nejvýš řádků.
	 * @return list<RedemptionRow>
	 */
	public function consumed_between( DateTimeImmutable $from, DateTimeImmutable $before, int $limit ): array;
}

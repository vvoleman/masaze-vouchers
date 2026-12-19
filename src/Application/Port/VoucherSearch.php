<?php
/**
 * Hledání v poukazech pro seznam v administraci a export.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Application\Query\VoucherFilter;
use Vvoleman\Vouchers\Application\Query\VoucherPage;
use Vvoleman\Vouchers\Domain\CalendarDate;

interface VoucherSearch {

	/**
	 * @param VoucherFilter $filter Filtr a stránka.
	 * @param CalendarDate  $today  Dnešek (kvůli stavu „propadlý“).
	 */
	public function search( VoucherFilter $filter, CalendarDate $today ): VoucherPage;
}

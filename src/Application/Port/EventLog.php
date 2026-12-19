<?php
/**
 * Historie poukazu (jen zápis, z administrace ji nejde měnit ani mazat).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Application\HistoryEntry;

interface EventLog {

	public function record( HistoryEntry $entry ): void;

	/**
	 * @param int $voucher_id ID poukazu.
	 * @return list<HistoryEntry>
	 */
	public function for_voucher( int $voucher_id ): array;
}

<?php
/**
 * Stav žádosti o odstoupení, která má vliv na poukazy. Zamítnuté a smazané žádosti vliv nemají.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Withdrawal;

enum WithdrawalStatus: string {

	case Open      = 'open';
	case Confirmed = 'confirmed';
}

<?php
/**
 * Web bez pluginu pro odstoupení od smlouvy: žádné žádosti nejsou.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Withdrawal;

use Vvoleman\Vouchers\Application\Port\WithdrawalRegistry;

final readonly class NoWithdrawals implements WithdrawalRegistry {

	public function for_order( int $order_id ): array {
		return array();
	}
}

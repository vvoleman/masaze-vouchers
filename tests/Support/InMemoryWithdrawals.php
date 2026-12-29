<?php
declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Port\WithdrawalRegistry;
use Vvoleman\Vouchers\Domain\Withdrawal\Withdrawal;

final class InMemoryWithdrawals implements WithdrawalRegistry {

	/** @var array<int, list<Withdrawal>> */
	public array $orders = array();

	public function for_order( int $order_id ): array {
		return $this->orders[ $order_id ] ?? array();
	}
}

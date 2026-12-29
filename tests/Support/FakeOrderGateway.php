<?php
declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\OrderLine;
use Vvoleman\Vouchers\Application\Port\OrderGateway;

final class FakeOrderGateway implements OrderGateway {

	/** @var array<int, list<OrderLine>> */
	public array $orders = array();

	/** @var array<int, list<string>> */
	public array $notes = array();

	public function lines( int $order_id ): array {
		return $this->orders[ $order_id ] ?? array();
	}

	public function add_note( int $order_id, string $note ): void {
		$this->notes[ $order_id ][] = $note;
	}

	public function number( int $order_id ): string {
		return 'N' . $order_id;
	}

	/** @var array<int, string> */
	public array $statuses = array();

	public function status( int $order_id ): string {
		return $this->statuses[ $order_id ] ?? '';
	}
}

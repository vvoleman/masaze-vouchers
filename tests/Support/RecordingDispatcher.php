<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Event\VoucherChanged;
use Vvoleman\Vouchers\Application\Port\EventDispatcher;

final class RecordingDispatcher implements EventDispatcher {

	/** @var list<VoucherChanged> */
	public array $events = array();

	public function dispatch( VoucherChanged $event ): void {
		$this->events[] = $event;
	}

	/** @return list<string> */
	public function types(): array {
		return array_map( static fn( VoucherChanged $e ): string => $e->type->value, $this->events );
	}
}

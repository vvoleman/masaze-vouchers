<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\HistoryEntry;
use Vvoleman\Vouchers\Application\Port\EventLog;

final class InMemoryEventLog implements EventLog {

	/** @var list<HistoryEntry> */
	public array $entries = array();

	public function record( HistoryEntry $entry ): void {
		$this->entries[] = $entry;
	}

	public function for_voucher( int $voucher_id ): array {
		return array_values( array_filter( $this->entries, static fn( HistoryEntry $e ): bool => $e->voucher_id === $voucher_id ) );
	}
}

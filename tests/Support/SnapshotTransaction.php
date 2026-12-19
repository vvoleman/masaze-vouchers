<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Throwable;
use Vvoleman\Vouchers\Application\Port\Transaction;

/**
 * Transakce nad paměťovými repozitáři: při výjimce vrátí jejich obsah do stavu před začátkem.
 */
final class SnapshotTransaction implements Transaction {

	public int $rollbacks = 0;

	public function __construct(
		private InMemoryVoucherRepository $vouchers,
		private InMemoryRedemptionRepository $redemptions,
		private InMemoryEventLog $log,
	) {}

	public function run( callable $work ): mixed {
		$snapshot = array( $this->vouchers->rows, $this->redemptions->rows, $this->log->entries );
		try {
			return $work();
		} catch ( Throwable $e ) {
			[ $this->vouchers->rows, $this->redemptions->rows, $this->log->entries ] = $snapshot;
			++$this->rollbacks;
			throw $e;
		}
	}
}

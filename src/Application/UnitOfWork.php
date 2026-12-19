<?php
/**
 * Obal jedné změny: transakce, zápis historie uvnitř transakce a oznámení (hooky) až po potvrzení.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\EventDispatcher;
use Vvoleman\Vouchers\Application\Port\EventLog;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\Port\Transaction;

final readonly class UnitOfWork {

	public function __construct(
		private Transaction $transaction,
		private EventLog $log,
		private EventDispatcher $dispatcher,
		private RedemptionRepository $redemptions,
		private Clock $clock,
	) {}

	/**
	 * @template T
	 * @param callable(ChangeSet): T $work Změna; zaznamenává se přes ChangeSet.
	 * @return T
	 */
	public function run( callable $work ): mixed {
		$changes = new ChangeSet( $this->log, $this->redemptions, $this->clock );
		$result  = $this->transaction->run( static fn() => $work( $changes ) );
		foreach ( $changes->events() as $event ) {
			$this->dispatcher->dispatch( $event );
		}
		return $result;
	}
}

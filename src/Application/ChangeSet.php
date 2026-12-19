<?php
/**
 * Sběr změn jedné transakce: historii zapisuje hned (je součástí transakce),
 * oznámení drží, dokud transakce neskončí.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

use Vvoleman\Vouchers\Application\Event\VoucherChanged;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\EventLog;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherChange;

final class ChangeSet {

	/** @var list<VoucherChanged> */
	private array $events = array();

	public function __construct(
		private readonly EventLog $log,
		private readonly RedemptionRepository $redemptions,
		private readonly Clock $clock,
	) {}

	/**
	 * @param EventType              $type       Co se stalo.
	 * @param Voucher                $voucher    Poukaz po změně (s ID).
	 * @param Redemption|null        $redemption Související čerpání (s ID).
	 * @param RedemptionContext|null $context    Kdo a odkud.
	 * @param list<VoucherChange>    $changes    Změněná pole.
	 */
	public function record( EventType $type, Voucher $voucher, ?Redemption $redemption = null, ?RedemptionContext $context = null, array $changes = array() ): VoucherView {
		$view = VoucherView::of( $voucher, $this->redemptions->balance( $voucher ), $this->clock->today() );
		$data = array();
		if ( null !== $redemption ) {
			$data['entries'] = $redemption->entries;
		}
		foreach ( $changes as $change ) {
			$data['changes'][ $change->field ] = array(
				'old' => $change->before,
				'new' => $change->after,
			);
		}
		$this->log->record(
			new HistoryEntry(
				$view->id,
				$type,
				$this->clock->now(),
				$context?->user_id,
				$context?->channel->name ?? '',
				$context->reference ?? '',
				$context->note ?? '',
				$data,
				$redemption?->id,
			)
		);
		$this->events[] = new VoucherChanged( $type, $view, null === $redemption ? null : RedemptionView::of( $redemption ), $context, $changes );
		return $view;
	}

	/**
	 * @return list<VoucherChanged>
	 */
	public function events(): array {
		return $this->events;
	}
}

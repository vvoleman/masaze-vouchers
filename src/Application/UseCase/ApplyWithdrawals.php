<?php
/**
 * Srovná poukazy objednávky s aktuálními žádostmi o odstoupení od smlouvy.
 *
 * Nevyřízená žádost nevyužité vstupy zablokuje, potvrzená zruší nepoužité poukazy, a když žádost
 * zanikne (zamítnutí, stažení, smazání, zmenšení), poukaz se odblokuje. Použité poukazy se samy
 * neruší, jen se jim zablokuje zbytek a rozhodne člověk.
 *
 * Výsledek závisí jen na žádostech a poukazech, ne na pořadí událostí. Opakované volání nic nezmění.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use Vvoleman\Vouchers\Application\ChangeSet;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Application\Withdrawal\WithdrawalPlanner;
use Vvoleman\Vouchers\Application\Withdrawal\WithdrawalResult;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\Withdrawal\Withdrawal;
use Vvoleman\Vouchers\Domain\Withdrawal\WithdrawalStatus;

final readonly class ApplyWithdrawals {

	public function __construct(
		private UnitOfWork $work,
		private VoucherLocator $locator,
		private VoucherRepository $vouchers,
		private RedemptionRepository $redemptions,
		private WithdrawalPlanner $planner,
		private Clock $clock,
	) {}

	/**
	 * @param int      $order_id Objednávka.
	 * @param int|null $user_id  Přihlášený uživatel, který změnu vyvolal.
	 */
	public function handle( int $order_id, ?int $user_id = null ): WithdrawalResult {
		if ( array() === $this->vouchers->for_order( $order_id ) ) {
			return new WithdrawalResult();
		}
		return $this->work->run(
			function ( ChangeSet $changes ) use ( $order_id, $user_id ): WithdrawalResult {
				// Nejdřív zamknout všechny poukazy, plán se počítá až z čerstvých dat.
				$vouchers  = array_map( fn( Voucher $v ): Voucher => $this->locator->lock( (int) $v->id ), $this->vouchers->for_order( $order_id ) );
				$plan      = $this->planner->plan( $order_id, $vouchers );
				$blocked   = array();
				$unblocked = array();
				$cancelled = array();
				$in_use    = array();
				foreach ( $vouchers as $voucher ) {
					$withdrawal = $plan->withdrawal_of( (int) $voucher->id );
					$released   = $this->release_others( $voucher, $withdrawal, $user_id, $changes );
					if ( null === $withdrawal ) {
						if ( $released ) {
							$unblocked[] = $this->view( $voucher );
						}
						continue;
					}
					$usage = $this->planner->usage( $voucher );
					if ( $usage->is_cancelled() || $usage->is_decided( $withdrawal ) ) {
						continue;
					}
					if ( WithdrawalStatus::Confirmed === $withdrawal->status && ! $usage->in_use() ) {
						$cancelled[] = $this->cancel( $voucher, $withdrawal, $user_id, $changes );
						continue;
					}
					if ( $this->block( $voucher, $withdrawal, $user_id, $changes ) ) {
						$blocked[] = $this->view( $voucher );
					}
					if ( $usage->in_use() ) {
						$in_use[] = $this->view( $voucher );
					}
				}
				return new WithdrawalResult( $blocked, $unblocked, $cancelled, $in_use );
			}
		);
	}

	/**
	 * Uvolní blokace žádostí, které už poukaz nevracejí.
	 *
	 * @param Voucher         $voucher Poukaz.
	 * @param Withdrawal|null $keep    Žádost, jejíž blokace zůstane.
	 * @param int|null        $user_id Uživatel.
	 * @param ChangeSet       $changes Změny.
	 */
	private function release_others( Voucher $voucher, ?Withdrawal $keep, ?int $user_id, ChangeSet $changes ): bool {
		$released = false;
		foreach ( $this->planner->usage( $voucher )->blocks as $block ) {
			if ( null === $keep || $block->reference !== $keep->reference() ) {
				$this->release( $voucher, $block, $user_id, $changes );
				$released = true;
			}
		}
		return $released;
	}

	private function release( Voucher $voucher, Redemption $block, ?int $user_id, ChangeSet $changes ): void {
		$released = $block->transition( RedemptionState::Released, $this->clock->now() );
		$this->redemptions->save( $released );
		$changes->record( EventType::Unblocked, $voucher, $released, new RedemptionContext( Channel::withdrawal(), reference: $block->reference, user_id: $user_id ) );
	}

	/**
	 * Zablokuje všechny zbývající vstupy, i u propadlého poukazu (platnost jde v administraci prodloužit).
	 *
	 * @param Voucher    $voucher    Poukaz.
	 * @param Withdrawal $withdrawal Žádost.
	 * @param int|null   $user_id    Uživatel.
	 * @param ChangeSet  $changes    Změny.
	 */
	private function block( Voucher $voucher, Withdrawal $withdrawal, ?int $user_id, ChangeSet $changes ): bool {
		$remaining = $this->redemptions->balance( $voucher )->remaining;
		if ( $remaining < 1 ) {
			return false;
		}
		$context = self::context( $withdrawal, $user_id );
		$block   = $this->redemptions->add( Redemption::block( (int) $voucher->id, $remaining, $context, $this->clock->now() ) );
		$changes->record( EventType::Blocked, $voucher, $block, $context );
		return true;
	}

	private function cancel( Voucher $voucher, Withdrawal $withdrawal, ?int $user_id, ChangeSet $changes ): VoucherView {
		// Blokace nese vazbu poukazu na žádost, podle ní se pozná, že žádost je už vyřízená.
		$this->block( $voucher, $withdrawal, $user_id, $changes );
		foreach ( $this->planner->usage( $voucher )->blocks as $block ) {
			$this->release( $voucher, $block, $user_id, $changes );
		}
		$voucher = $voucher->cancel( $this->clock->now() );
		$this->vouchers->save( $voucher );
		return $changes->record( EventType::Cancelled, $voucher, null, self::context( $withdrawal, $user_id ) );
	}

	private function view( Voucher $voucher ): VoucherView {
		return VoucherView::of( $voucher, $this->redemptions->balance( $voucher ), $this->clock->today() );
	}

	private static function context( Withdrawal $withdrawal, ?int $user_id ): RedemptionContext {
		return new RedemptionContext( Channel::withdrawal(), reference: $withdrawal->reference(), user_id: $user_id, note: 'Withdrawal #' . $withdrawal->id );
	}
}

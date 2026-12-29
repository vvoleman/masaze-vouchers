<?php
/**
 * Poukaz a jeho záznamy čerpání z pohledu odstoupení od smlouvy.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Withdrawal;

use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherStatus;

final readonly class VoucherUsage {

	/** Načerpané vstupy a vstupy zablokované rezervací. */
	public int $used;

	/** @var list<Redemption> Trvající blokace kvůli odstoupení. */
	public array $blocks;

	/**
	 * @param Voucher          $voucher     Poukaz.
	 * @param list<Redemption> $redemptions Všechny jeho záznamy čerpání.
	 */
	public function __construct( public Voucher $voucher, private array $redemptions ) {
		$used   = 0;
		$blocks = array();
		foreach ( $redemptions as $redemption ) {
			if ( $redemption->is_block() ) {
				$blocks[] = $redemption;
			} elseif ( in_array( $redemption->state, array( RedemptionState::Consumed, RedemptionState::Held ), true ) ) {
				$used += $redemption->entries;
			}
		}
		$this->used   = $used;
		$this->blocks = $blocks;
	}

	/**
	 * Uplatněný, načatý nebo rezervovaný poukaz: o něm rozhoduje člověk.
	 */
	public function in_use(): bool {
		return $this->used > 0;
	}

	public function is_cancelled(): bool {
		return VoucherStatus::Cancelled === $this->voucher->status;
	}

	/**
	 * Vstupy, které zákazník ještě nevyužil (včetně blokovaných kvůli odstoupení).
	 */
	public function unused_entries(): int {
		return max( 0, $this->voucher->entries_total - $this->used );
	}

	public function is_blocked_by( Withdrawal $withdrawal ): bool {
		foreach ( $this->blocks as $block ) {
			if ( $block->reference === $withdrawal->reference() ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Měla na poukazu žádost někdy blokaci, i když už je uvolněná?
	 *
	 * @param Withdrawal $withdrawal Žádost.
	 */
	public function was_blocked_by( Withdrawal $withdrawal ): bool {
		foreach ( $this->redemptions as $redemption ) {
			if ( $redemption->is_from_withdrawal() && $redemption->reference === $withdrawal->reference() ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Obsluha po potvrzení odstoupení použitý poukaz ručně odblokovala. Její rozhodnutí se nepřepisuje.
	 *
	 * @param Withdrawal $withdrawal Žádost.
	 */
	public function is_decided( Withdrawal $withdrawal ): bool {
		return WithdrawalStatus::Confirmed === $withdrawal->status && $this->in_use() && ! $this->is_blocked_by( $withdrawal ) && $this->was_blocked_by( $withdrawal );
	}
}

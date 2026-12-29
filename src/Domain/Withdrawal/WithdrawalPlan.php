<?php
/**
 * Rozdělí vrácené kusy objednávky mezi konkrétní poukazy.
 *
 * Zákazník vrací „1 ze 2 kusů“, ne konkrétní kód. Pořadí výběru je proto pevné, aby opakovaný výpočet
 * dal stejný výsledek: poukazy, které už žádost drží nebo zrušila, pak ještě nevystavené kusy,
 * pak nepoužité, načaté a nakonec zcela vyčerpané poukazy.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Withdrawal;

final readonly class WithdrawalPlan {

	/**
	 * @param array<int, Withdrawal> $by_voucher ID poukazu => žádost, která ho vrací.
	 * @param array<int, int>        $to_issue   ID položky => kolik kusů se ještě smí vystavit.
	 */
	private function __construct( private array $by_voucher, private array $to_issue ) {}

	/**
	 * @param list<Withdrawal>   $withdrawals Platné žádosti objednávky.
	 * @param array<int, int>    $ordered     ID položky => objednaný počet kusů.
	 * @param list<VoucherUsage> $usages      Vystavené poukazy objednávky.
	 */
	public static function of( array $withdrawals, array $ordered, array $usages ): self {
		usort(
			$withdrawals,
			static fn( Withdrawal $a, Withdrawal $b ): int => array( WithdrawalStatus::Open === $a->status, $a->id ) <=> array( WithdrawalStatus::Open === $b->status, $b->id )
		);
		$items = array();
		foreach ( $usages as $usage ) {
			$items[ $usage->voucher->order->order_item_id ?? 0 ][] = $usage;
		}
		$to_issue = array();
		foreach ( $ordered as $item_id => $quantity ) {
			$to_issue[ $item_id ] = max( 0, $quantity - count( $items[ $item_id ] ?? array() ) );
		}

		$by_voucher = array();
		foreach ( $withdrawals as $withdrawal ) {
			foreach ( $withdrawal->units as $item_id => $needed ) {
				$free   = array_filter( $items[ $item_id ] ?? array(), static fn( VoucherUsage $u ): bool => ! isset( $by_voucher[ (int) $u->voucher->id ] ) );
				$own    = self::pick( $free, $needed, static fn( VoucherUsage $u ): ?int => self::own_rank( $u, $withdrawal ) );
				$needed = $needed - count( $own );

				$unissued             = min( $needed, $to_issue[ $item_id ] ?? 0 );
				$to_issue[ $item_id ] = ( $to_issue[ $item_id ] ?? 0 ) - $unissued;
				$needed              -= $unissued;
				$others               = array_filter( $withdrawals, static fn( Withdrawal $w ): bool => $w !== $withdrawal );
				$new                  = self::pick(
					array_filter( $free, static fn( VoucherUsage $u ): bool => ! in_array( $u, $own, true ) ),
					$needed,
					static fn( VoucherUsage $u ): ?int => self::new_rank( $u, $others )
				);
				foreach ( array_merge( $own, $new ) as $usage ) {
					$by_voucher[ (int) $usage->voucher->id ] = $withdrawal;
				}
			}
		}
		return new self( $by_voucher, $to_issue );
	}

	public function withdrawal_of( int $voucher_id ): ?Withdrawal {
		return $this->by_voucher[ $voucher_id ] ?? null;
	}

	/**
	 * Kolik kusů položky ještě chybí vystavit, bez těch, od kterých zákazník odstoupil.
	 *
	 * @param int $item_id Položka objednávky.
	 */
	public function to_issue( int $item_id ): int {
		return $this->to_issue[ $item_id ] ?? 0;
	}

	/**
	 * Poukaz, který žádost už drží nebo zrušila.
	 */
	private static function own_rank( VoucherUsage $usage, Withdrawal $withdrawal ): ?int {
		return match ( true ) {
			$usage->is_cancelled()               => $usage->was_blocked_by( $withdrawal ) ? 0 : null,
			$usage->is_blocked_by( $withdrawal ) => $usage->in_use() ? 2 : 1,
			$usage->is_decided( $withdrawal )    => 3,
			default                              => null,
		};
	}

	/**
	 * @param VoucherUsage           $usage  Poukaz.
	 * @param array<int, Withdrawal> $others Ostatní žádosti, jejich poukazy se neberou.
	 */
	private static function new_rank( VoucherUsage $usage, array $others ): ?int {
		if ( $usage->is_cancelled() ) {
			return null;
		}
		foreach ( $others as $other ) {
			if ( $usage->is_blocked_by( $other ) ) {
				return null;
			}
		}
		return match ( true ) {
			! $usage->in_use()            => 0,
			$usage->unused_entries() > 0  => 1,
			default                       => 2,
		};
	}

	/**
	 * Prvních $limit poukazů podle pořadí, null = nehodí se.
	 *
	 * @param array<int, VoucherUsage>     $usages Poukazy.
	 * @param int                          $limit  Kolik nejvýš.
	 * @param callable(VoucherUsage): ?int $rank   Pořadí.
	 * @return list<VoucherUsage>
	 */
	private static function pick( array $usages, int $limit, callable $rank ): array {
		$ranked = array();
		foreach ( $usages as $usage ) {
			$position = $rank( $usage );
			if ( null !== $position ) {
				$ranked[] = array( $position, (int) $usage->voucher->id, $usage );
			}
		}
		usort( $ranked, static fn( array $a, array $b ): int => array( $a[0], $a[1] ) <=> array( $b[0], $b[1] ) );
		return array_column( array_slice( $ranked, 0, max( 0, $limit ) ), 2 );
	}
}

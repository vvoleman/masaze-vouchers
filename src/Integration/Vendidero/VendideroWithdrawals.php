<?php
/**
 * Žádosti o odstoupení z pluginu „EU Order Withdrawal Button for WooCommerce“ (vendidero).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Integration\Vendidero;

use Vendidero\OrderWithdrawalButton\WithdrawalOrder;
use Vvoleman\Vouchers\Application\Port\WithdrawalRegistry;
use Vvoleman\Vouchers\Domain\Withdrawal\Withdrawal;
use Vvoleman\Vouchers\Domain\Withdrawal\WithdrawalStatus;

final readonly class VendideroWithdrawals implements WithdrawalRegistry {

	public const ORDER_TYPE = 'shop_order_withdraw';

	/**
	 * Konstantu nastaví hlavní soubor pluginu. Existence třídy nestačí: společný autoloader (Jetpack)
	 * ve WooCommerce ji umí najít i u vypnutého pluginu.
	 */
	public static function is_available(): bool {
		return defined( 'EU_OWB_WC_IS_STANDALONE_PLUGIN' );
	}

	/**
	 * Čte přímo z databáze: eu_owb_get_order_withdrawals() drží výsledek v paměti celý požadavek
	 * a úloha na pozadí by žádost podanou mezitím neviděla.
	 *
	 * @param int $order_id Objednávka.
	 */
	public function for_order( int $order_id ): array {
		/** @var mixed $orders Podle PHPDoc WooCommerce jen WC_Order, tady ale žádosti (WithdrawalOrder). */
		$orders = wc_get_orders(
			array(
				'type'   => self::ORDER_TYPE,
				'status' => array( 'wc-owb-requested', 'wc-owb-confirmed' ),
				'parent' => $order_id,
				'limit'  => -1,
			)
		);
		$found  = array();
		foreach ( is_array( $orders ) ? $orders : array() as $order ) {
			if ( ! $order instanceof WithdrawalOrder ) {
				continue;
			}
			$status = self::status( $order );
			if ( null !== $status ) {
				$found[] = new Withdrawal( $order->get_id(), $status, self::units( $order ) );
			}
		}
		return $found;
	}

	/**
	 * Zákazník se prokázal: e-mail žádosti patří k objednávce, nebo přišel z účtu či odkazu z e-mailu.
	 *
	 * @param WithdrawalOrder $order Žádost.
	 */
	public static function is_trusted( WithdrawalOrder $order ): bool {
		return $order->get_parent_id() > 0 && ( $order->has_verified_email() || ! $order->is_guest() );
	}

	private static function status( WithdrawalOrder $order ): ?WithdrawalStatus {
		return match ( true ) {
			// Potvrzenou žádost posoudil obchod, i když ji poslal někdo s jiným e-mailem.
			$order->has_status( 'confirmed' ) => WithdrawalStatus::Confirmed,
			$order->has_status( 'requested' ) && self::is_trusted( $order ) => WithdrawalStatus::Open,
			default => null,
		};
	}

	/**
	 * @return array<int, int>
	 */
	private static function units( WithdrawalOrder $order ): array {
		$units = array();
		foreach ( $order->get_items() as $item ) {
			$item_id           = $item->get_parent_id();
			$units[ $item_id ] = ( $units[ $item_id ] ?? 0 ) + (int) $item->get_quantity();
		}
		return $units;
	}
}

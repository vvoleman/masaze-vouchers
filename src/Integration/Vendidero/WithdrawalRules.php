<?php
/**
 * Pravidla pro objednávky s poukazy: od poukazu jde odstoupit (i když je to virtuální produkt)
 * a pozdní žádost se přijme, jen se obchodu označí. Ostatních produktů se nastavení pluginu dál týká.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Integration\Vendidero;

use Vvoleman\Vouchers\Application\Port\OrderGateway;
use Vvoleman\Vouchers\Application\Port\ProductCatalog;
use Vvoleman\Vouchers\Contracts\Hookable;
use WC_Order;
use WC_Order_Item_Product;

final readonly class WithdrawalRules implements Hookable {

	public function __construct( private OrderGateway $orders, private ProductCatalog $catalog ) {}

	public function register(): void {
		add_filter( 'eu_owb_woocommerce_order_item_is_withdrawable', $this->item_is_withdrawable( ... ), 10, 2 );
		add_filter( 'eu_owb_woocommerce_get_order_date_delivered', $this->delivery_date( ... ), 10, 2 );
	}

	/**
	 * @param mixed $withdrawable Výchozí rozhodnutí.
	 * @param mixed $item         Položka objednávky.
	 */
	private function item_is_withdrawable( $withdrawable, $item ): bool {
		return (bool) $withdrawable
			|| ( $item instanceof WC_Order_Item_Product && null !== $this->catalog->voucher_config( $item->get_product_id(), $item->get_variation_id() ) );
	}

	/**
	 * Bez data doručení plugin lhůtu nekontroluje a žádost přijme.
	 *
	 * @param mixed $date  Datum, od kterého by plugin lhůtu počítal.
	 * @param mixed $order Objednávka.
	 * @return mixed
	 */
	private function delivery_date( $date, $order ) {
		if ( ! $order instanceof WC_Order ) {
			return $date;
		}
		foreach ( $this->orders->lines( $order->get_id() ) as $line ) {
			if ( null !== $this->catalog->voucher_config( $line->product_id, $line->variation_id ) ) {
				return null;
			}
		}
		return $date;
	}
}

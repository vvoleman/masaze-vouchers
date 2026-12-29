<?php
/**
 * Objednávky přes CRUD API WooCommerce (HPOS i klasické úložiště).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce;

use Vvoleman\Vouchers\Application\OrderLine;
use Vvoleman\Vouchers\Application\Port\OrderGateway;
use Vvoleman\Vouchers\Cart\RecipientField;
use Vvoleman\Vouchers\Domain\Money;
use WC_Order;
use WC_Order_Item_Product;
use WC_Product_Variation;

final class WcOrderGateway implements OrderGateway {

	public function lines( int $order_id ): array {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return array();
		}
		$lines = array();
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product || $item->get_quantity() < 1 ) {
				continue;
			}
			$variation = $item->get_variation_id() > 0 ? wc_get_product( $item->get_variation_id() ) : null;
			$parent    = wc_get_product( $item->get_product_id() );
			$lines[]   = new OrderLine(
				$order->get_id(),
				$item->get_id(),
				$item->get_product_id(),
				$item->get_variation_id(),
				(int) $item->get_quantity(),
				Money::from_decimal( (float) $order->get_item_total( $item, true, false ), $order->get_currency() ),
				$parent ? $parent->get_name() : $item->get_name(),
				$variation instanceof WC_Product_Variation ? wc_get_formatted_variation( $variation, true, false, false ) : '',
				(string) $item->get_meta( RecipientField::META_KEY, true ),
			);
		}
		return $lines;
	}

	public function add_note( int $order_id, string $note ): void {
		$order = wc_get_order( $order_id );
		if ( $order instanceof WC_Order ) {
			$order->add_order_note( $note );
		}
	}

	public function number( int $order_id ): string {
		$order = wc_get_order( $order_id );
		return $order instanceof WC_Order ? $order->get_order_number() : (string) $order_id;
	}

	public function status( int $order_id ): string {
		$order = wc_get_order( $order_id );
		return $order instanceof WC_Order ? $order->get_status() : '';
	}
}

<?php
/**
 * Limit počtu poukazů v jedné objednávce (ochrana před omylem a zneužitím).
 * Kontroluje se v košíku i při vytvoření objednávky, u klasické i blokové pokladny.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce;

use Vvoleman\Vouchers\Application\Port\ProductCatalog;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Settings\IssuanceOptions;

final readonly class CartLimit implements Hookable {

	public function __construct( private ProductCatalog $catalog, private IssuanceOptions $options ) {}

	public function register(): void {
		add_action( 'woocommerce_check_cart_items', $this->check( ... ) );
	}

	/**
	 * Počet kusů poukazů v položkách košíku.
	 *
	 * @param iterable<array<string, mixed>> $items Položky košíku.
	 */
	public function count( iterable $items ): int {
		$total = 0;
		foreach ( $items as $item ) {
			$product   = (int) ( $item['product_id'] ?? 0 );
			$variation = (int) ( $item['variation_id'] ?? 0 );
			if ( null !== $this->catalog->voucher_config( $product, $variation ) ) {
				$total += max( 0, (int) ( $item['quantity'] ?? 0 ) );
			}
		}
		return $total;
	}

	private function check(): void {
		$max = $this->options->max_per_order();
		if ( $this->count( WC()->cart->get_cart() ) > $max ) {
			/* translators: %d: maximum number of vouchers in one order. */
			wc_add_notice( sprintf( _n( 'One order can contain at most %d voucher.', 'One order can contain at most %d vouchers.', $max, 'vvoleman-vouchers' ), $max ), 'error' );
		}
	}
}

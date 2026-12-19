<?php
/**
 * Nastavení poukazu z meta produktu a varianty WooCommerce.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce;

use Vvoleman\Vouchers\Application\Port\ProductCatalog;
use Vvoleman\Vouchers\Domain\ProductVoucherConfig;
use WC_Product;

final class WcProductCatalog implements ProductCatalog {

	private const KEYS = array( ProductMeta::TYPE, ProductMeta::ENTRIES, ProductMeta::VALIDITY, ProductMeta::TEMPLATE, ProductMeta::SERVICE_NAME );

	public function voucher_config( int $product_id, int $variation_id ): ?ProductVoucherConfig {
		$product = wc_get_product( $product_id );
		if ( ! $product instanceof WC_Product ) {
			return null;
		}
		$variation = $variation_id > 0 ? wc_get_product( $variation_id ) : null;
		return ProductMeta::config( self::meta( $product ), $variation instanceof WC_Product ? self::meta( $variation ) : array() );
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function meta( WC_Product $product ): array {
		$meta = array();
		foreach ( self::KEYS as $key ) {
			$meta[ $key ] = $product->get_meta( $key, true, 'edit' );
		}
		return $meta;
	}
}

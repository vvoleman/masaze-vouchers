<?php
/**
 * Nastavení poukazu podle produktu a varianty (ve WooCommerce meta produktu).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Domain\ProductVoucherConfig;

interface ProductCatalog {

	/**
	 * Nastavení poukazu, null když produkt poukaz není. Přepisy varianty jsou už započtené.
	 *
	 * @param int $product_id   Produkt.
	 * @param int $variation_id Varianta (0 = žádná).
	 */
	public function voucher_config( int $product_id, int $variation_id ): ?ProductVoucherConfig;
}

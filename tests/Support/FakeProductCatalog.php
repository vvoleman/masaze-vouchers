<?php
declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Port\ProductCatalog;
use Vvoleman\Vouchers\Domain\ProductVoucherConfig;

final class FakeProductCatalog implements ProductCatalog {

	/** @var array<string, ProductVoucherConfig> Klíč „produkt:varianta“. */
	public array $configs = array();

	public function set( int $product_id, int $variation_id, ProductVoucherConfig $config ): void {
		$this->configs[ $product_id . ':' . $variation_id ] = $config;
	}

	public function voucher_config( int $product_id, int $variation_id ): ?ProductVoucherConfig {
		return $this->configs[ $product_id . ':' . $variation_id ] ?? null;
	}
}

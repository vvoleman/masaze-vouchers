<?php
/**
 * Údaje obchodu pro texty poukazu a e-maily.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Application\ShopDetails;

interface ShopProfile {

	public function details(): ShopDetails;
}

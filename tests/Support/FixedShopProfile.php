<?php
declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Port\ShopProfile;
use Vvoleman\Vouchers\Application\ShopDetails;

final class FixedShopProfile implements ShopProfile {

	public function details(): ShopDetails {
		return new ShopDetails( 'Test Spa', 'spa.test', '+420 123 456 789', 'hello@spa.test', 'Main St 1', 'https://spa.test/rezervace' );
	}
}

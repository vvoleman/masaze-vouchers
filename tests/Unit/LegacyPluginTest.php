<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Compatibility\LegacyPlugin;

final class LegacyPluginTest extends TestCase {

	public function test_finds_old_plugin_in_other_folder(): void {
		self::assertSame(
			'wordpress-plugin-voucher/vvoleman-vouchers.php',
			LegacyPlugin::find_active( array( 'woocommerce/woocommerce.php', 'wordpress-plugin-voucher/vvoleman-vouchers.php' ), 'vvoleman-vouchers/vvoleman-vouchers.php' )
		);
	}

	public function test_ignores_itself_and_others(): void {
		self::assertNull( LegacyPlugin::find_active( array( 'vvoleman-vouchers/vvoleman-vouchers.php', 'woocommerce/woocommerce.php', 42 ), 'vvoleman-vouchers/vvoleman-vouchers.php' ) );
	}
}

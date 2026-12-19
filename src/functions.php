<?php
/**
 * Tenké veřejné API pro šablonu.
 *
 * @package AnnaLou\Vouchers
 */

declare(strict_types=1);

namespace AnnaLou\Vouchers;

use AnnaLou\Vouchers\Domain\Validity;

/**
 * Platnost poukazu z nastavení. Mimo plugin volej přes function_exists( 'AnnaLou\Vouchers\validity' ).
 */
function validity(): Validity {
	return Plugin::settings()->validity();
}

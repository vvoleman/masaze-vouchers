<?php
/**
 * Tenké veřejné API pro šablonu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers;

use Vvoleman\Vouchers\Domain\Validity;

/**
 * Platnost poukazu z nastavení. Mimo plugin volej přes function_exists( 'Vvoleman\Vouchers\validity' ).
 */
function validity(): Validity {
	return Plugin::settings()->validity();
}

/**
 * Platnost jako text v jazyce webu, např. „12 měsíců“.
 */
function validity_label(): string {
	$months = validity()->months;
	/* translators: %d: number of months. */
	return sprintf( _n( '%d month', '%d months', $months, 'vvoleman-vouchers' ), $months );
}

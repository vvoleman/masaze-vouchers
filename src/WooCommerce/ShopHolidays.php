<?php
/**
 * Svátky podle země obchodu z nastavení WooCommerce. Plugin zná české, ostatní doplní filtr.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce;

use Vvoleman\Vouchers\Application\Port\Holidays;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\CzechHolidays;

final readonly class ShopHolidays implements Holidays {

	public function is_holiday( CalendarDate $day ): bool {
		$country = WC()->countries->get_base_country();
		/**
		 * Je den svátek? Posouvá konec lhůty pro odstoupení na nejbližší pracovní den.
		 *
		 * @param bool   $holiday Výchozí odpověď (jen české svátky).
		 * @param string $day     Den ve tvaru RRRR-MM-DD.
		 * @param string $country Kód země obchodu.
		 */
		return (bool) apply_filters( 'vvoleman_vouchers/is_holiday', 'CZ' === $country && CzechHolidays::includes( $day ), $day->iso, $country );
	}
}

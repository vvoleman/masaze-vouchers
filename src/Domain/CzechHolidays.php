<?php
/**
 * Státní svátky a ostatní svátky v Česku (zákon č. 245/2000 Sb.).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

final readonly class CzechHolidays {

	private const FIXED = array( '01-01', '05-01', '05-08', '07-05', '07-06', '09-28', '10-28', '11-17', '12-24', '12-25', '12-26' );

	public static function includes( CalendarDate $day ): bool {
		if ( in_array( substr( $day->iso, 5 ), self::FIXED, true ) ) {
			return true;
		}
		$easter = self::easter_sunday( (int) substr( $day->iso, 0, 4 ) );
		return $day->iso === $easter->plus_days( -2 )->iso || $day->iso === $easter->plus_days( 1 )->iso;
	}

	/**
	 * Velikonoční neděle gregoriánského kalendáře (Meeusův algoritmus). Funkce easter_date() potřebuje
	 * rozšíření calendar, které na hostingu nemusí být.
	 *
	 * @param int $year Rok.
	 */
	private static function easter_sunday( int $year ): CalendarDate {
		$golden  = $year % 19;
		$century = intdiv( $year, 100 );
		$rest    = $year % 100;
		$epact   = ( 19 * $golden + $century - intdiv( $century, 4 ) - intdiv( $century - intdiv( $century + 8, 25 ) + 1, 3 ) + 15 ) % 30;
		$weekday = ( 32 + 2 * ( $century % 4 ) + 2 * intdiv( $rest, 4 ) - $epact - $rest % 4 ) % 7;
		$shift   = $epact + $weekday - 7 * intdiv( $golden + 11 * $epact + 22 * $weekday, 451 ) + 114;
		return CalendarDate::from_string( sprintf( '%04d-%02d-%02d', $year, intdiv( $shift, 31 ), $shift % 31 + 1 ) );
	}
}

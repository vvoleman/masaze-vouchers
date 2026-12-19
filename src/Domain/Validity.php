<?php
/**
 * Platnost poukazu v měsících.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use DateTimeImmutable;

final readonly class Validity {

	public const DEFAULT_MONTHS = 12;
	public const MIN_MONTHS     = 1;
	public const MAX_MONTHS     = 60;

	private function __construct( public int $months ) {}

	/**
	 * Z uložené hodnoty; nečíselnou hodnotu nahradí výchozí, ostatní srovná do povoleného rozsahu.
	 *
	 * @param mixed $value Hodnota z nastavení.
	 */
	public static function from_mixed( mixed $value ): self {
		if ( ! is_numeric( $value ) ) {
			return new self( self::DEFAULT_MONTHS );
		}
		return new self( max( self::MIN_MONTHS, min( self::MAX_MONTHS, (int) $value ) ) );
	}

	public function until( DateTimeImmutable $from ): DateTimeImmutable {
		return $from->modify( sprintf( '+%d months', $this->months ) );
	}

	/**
	 * Poslední den platnosti: den vystavení + počet měsíců (platí do konce toho dne).
	 *
	 * @param CalendarDate $issued_on Den vystavení v časovém pásmu webu.
	 */
	public function expires_on( CalendarDate $issued_on ): CalendarDate {
		return $issued_on->plus_months( $this->months );
	}

	public static function of_months( int $months ): self {
		return self::from_mixed( $months );
	}
}

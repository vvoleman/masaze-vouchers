<?php
/**
 * Kalendářní den bez času (např. „platí do“), vždy v časovém pásmu webu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use DateTimeImmutable;
use DateTimeZone;
use Stringable;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class CalendarDate implements Stringable {

	private function __construct( public string $iso ) {}

	/**
	 * @param string $iso Datum ve tvaru RRRR-MM-DD.
	 * @throws InvalidValue Když datum neexistuje.
	 */
	public static function from_string( string $iso ): self {
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $iso, new DateTimeZone( 'UTC' ) );
		if ( false === $date || $date->format( 'Y-m-d' ) !== $iso ) {
			throw InvalidValue::because( 'A date must be a valid YYYY-MM-DD.' );
		}
		return new self( $iso );
	}

	/**
	 * Den, na který okamžik připadá v daném časovém pásmu.
	 *
	 * @param DateTimeImmutable $moment   Okamžik.
	 * @param DateTimeZone      $timezone Časové pásmo webu.
	 */
	public static function of( DateTimeImmutable $moment, DateTimeZone $timezone ): self {
		return new self( $moment->setTimezone( $timezone )->format( 'Y-m-d' ) );
	}

	/**
	 * Posun o měsíce; u kratších měsíců zůstane na posledním dni (31. 1. + 1 měsíc = 28./29. 2.).
	 *
	 * @param int $months Počet měsíců.
	 */
	public function plus_months( int $months ): self {
		$date  = new DateTimeImmutable( $this->iso, new DateTimeZone( 'UTC' ) );
		$first = $date->modify( 'first day of this month' )->modify( sprintf( '%+d months', $months ) );
		$day   = min( (int) $date->format( 'j' ), (int) $first->format( 't' ) );
		return new self( $first->format( 'Y-m-' ) . sprintf( '%02d', $day ) );
	}

	public function plus_days( int $days ): self {
		$date = new DateTimeImmutable( $this->iso, new DateTimeZone( 'UTC' ) );
		return new self( $date->modify( sprintf( '%+d days', $days ) )->format( 'Y-m-d' ) );
	}

	public function is_weekend(): bool {
		return (int) ( new DateTimeImmutable( $this->iso, new DateTimeZone( 'UTC' ) ) )->format( 'N' ) >= 6;
	}

	public function is_before( self $other ): bool {
		return $this->iso < $other->iso;
	}

	public function is_after( self $other ): bool {
		return $this->iso > $other->iso;
	}

	public function __toString(): string {
		return $this->iso;
	}
}

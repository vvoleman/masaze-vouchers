<?php
/**
 * Platnost poukazu v měsících.
 *
 * @package AnnaLou\Vouchers
 */

declare(strict_types=1);

namespace AnnaLou\Vouchers\Domain;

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
	 * Česky s pádem: 1 měsíc, 3 měsíce, 12 měsíců.
	 */
	public function label(): string {
		$word = match ( true ) {
			1 === $this->months                          => 'měsíc',
			$this->months >= 2 && $this->months <= 4     => 'měsíce',
			default                                      => 'měsíců',
		};
		return $this->months . ' ' . $word;
	}
}

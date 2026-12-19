<?php
/**
 * Částka v nejmenších jednotkách měny (haléře, centy), bez zaokrouhlovacích chyb floatu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class Money {

	private function __construct( public int $minor, public string $currency ) {}

	/**
	 * @param int    $minor    Částka v nejmenších jednotkách.
	 * @param string $currency Kód měny ISO 4217.
	 * @throws InvalidValue Když je částka záporná nebo měna není ISO kód.
	 */
	public static function of( int $minor, string $currency ): self {
		$currency = strtoupper( $currency );
		if ( $minor < 0 || 1 !== preg_match( '/^[A-Z]{3}\z/', $currency ) ) {
			throw InvalidValue::because( 'Money needs a non-negative amount and an ISO 4217 currency.' );
		}
		return new self( $minor, $currency );
	}

	/**
	 * Z desetinného čísla, jak ho vrací WooCommerce (např. 1290.5).
	 *
	 * @param float|int|string $amount   Částka.
	 * @param string           $currency Kód měny.
	 */
	public static function from_decimal( float|int|string $amount, string $currency ): self {
		return self::of( (int) round( (float) $amount * 100 ), $currency );
	}

	public function decimal(): string {
		return sprintf( '%d.%02d', intdiv( $this->minor, 100 ), $this->minor % 100 );
	}
}

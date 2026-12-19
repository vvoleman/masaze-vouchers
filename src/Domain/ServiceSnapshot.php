<?php
/**
 * Služba na poukazu (např. „Thajská masáž“, „60 min“) uložená při vystavení.
 * Pozdější změna produktu vydané poukazy nemění.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class ServiceSnapshot {

	public const MAX_LENGTH = 190;

	private function __construct( public string $name, public string $variant ) {}

	/**
	 * @param string $name    Název služby.
	 * @param string $variant Varianta (může být prázdná).
	 * @throws InvalidValue Když název chybí nebo je příliš dlouhý.
	 */
	public static function of( string $name, string $variant = '' ): self {
		$name    = self::clean( $name );
		$variant = self::clean( $variant );
		if ( '' === $name || mb_strlen( $name ) > self::MAX_LENGTH || mb_strlen( $variant ) > self::MAX_LENGTH ) {
			throw InvalidValue::because( 'A service needs a name of at most 190 characters.' );
		}
		return new self( $name, $variant );
	}

	private static function clean( string $text ): string {
		return trim( (string) preg_replace( '/[\x00-\x1F\x7F]|\s+/u', ' ', $text ) );
	}
}

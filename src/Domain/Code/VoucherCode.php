<?php
/**
 * Kód poukazu.
 *
 * `value` je kód, jak se tiskne (s oddělovači), `key` je normalizovaný tvar pro vyhledávání:
 * velká písmena a číslice bez mezer a oddělovačů. Zákazník tak může zadat „al abcd efgh“.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Code;

use Stringable;
use Vvoleman\Vouchers\Domain\Exception\InvalidCode;

final readonly class VoucherCode implements Stringable {

	public const MAX_LENGTH = 64;

	public string $key;

	private function __construct( public string $value ) {
		$this->key = self::key_of( $value );
	}

	/**
	 * Kód tak, jak ho vytvořil generátor nebo jak je uložený.
	 *
	 * @param string $value Kód.
	 * @throws InvalidCode Když kód nemá žádný znak nebo je příliš dlouhý.
	 */
	public static function from_string( string $value ): self {
		$value = strtoupper( trim( $value ) );
		if ( strlen( $value ) > self::MAX_LENGTH || 1 !== preg_match( '/^[A-Z0-9\-_\/. ]+$/', $value ) || '' === self::key_of( $value ) ) {
			throw InvalidCode::malformed();
		}
		return new self( $value );
	}

	/**
	 * Vstup od člověka (recepce, rezervace): toleruje malá písmena, mezery a chybějící oddělovače.
	 *
	 * @param string $input Zadaný text.
	 * @throws InvalidCode Když vstup nemůže být kód.
	 */
	public static function from_input( string $input ): self {
		return self::from_string( (string) preg_replace( '/\s+/', ' ', $input ) );
	}

	/**
	 * Normalizovaný klíč: jen velká písmena a číslice.
	 *
	 * @param string $value Kód.
	 */
	public static function key_of( string $value ): string {
		return (string) preg_replace( '/[^A-Z0-9]/', '', strtoupper( $value ) );
	}

	public function equals( self $other ): bool {
		return hash_equals( $this->key, $other->key );
	}

	public function __toString(): string {
		return $this->value;
	}
}

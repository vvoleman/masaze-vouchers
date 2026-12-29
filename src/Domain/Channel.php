<?php
/**
 * Kanál, ze kterého čerpání přišlo (recepce, rezervace, import, systém, další přidá rozšíření).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use Stringable;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class Channel implements Stringable {

	public const RECEPTION = 'reception';
	public const BOOKING   = 'booking';
	public const IMPORT    = 'import';
	public const SYSTEM    = 'system';
	public const ADMIN     = 'admin';

	/** Odstoupení zákazníka od smlouvy. */
	public const WITHDRAWAL = 'withdrawal';

	private function __construct( public string $name ) {}

	/**
	 * @param string $name Malá písmena, číslice a podtržítko, max. 20 znaků.
	 * @throws InvalidValue Když název nevyhovuje.
	 */
	public static function from_string( string $name ): self {
		if ( 1 !== preg_match( '/^[a-z][a-z0-9_]{0,19}\z/', $name ) ) {
			throw InvalidValue::because( 'A channel name must be 1 to 20 lowercase letters, digits or underscores.' );
		}
		return new self( $name );
	}

	public static function reception(): self {
		return new self( self::RECEPTION );
	}

	public static function admin(): self {
		return new self( self::ADMIN );
	}

	public static function system(): self {
		return new self( self::SYSTEM );
	}

	public static function withdrawal(): self {
		return new self( self::WITHDRAWAL );
	}

	public function __toString(): string {
		return $this->name;
	}
}

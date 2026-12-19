<?php
/**
 * Jméno obdarovaného, které se vytiskne na poukaz.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use Stringable;

final readonly class Recipient implements Stringable {

	public const MAX_LENGTH = 60;

	private function __construct( public string $name ) {}

	/**
	 * Z textu od zákazníka (už bez HTML): sloučí mezery, ořízne a zkrátí na délku, která se vejde na poukaz.
	 *
	 * @param string $input Hodnota z formuláře.
	 */
	public static function from_input( string $input ): self {
		$name = trim( (string) preg_replace( '/\s+/u', ' ', $input ) );
		return new self( mb_substr( $name, 0, self::MAX_LENGTH ) );
	}

	public function is_empty(): bool {
		return '' === $this->name;
	}

	public function __toString(): string {
		return $this->name;
	}
}

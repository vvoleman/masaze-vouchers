<?php
/**
 * Dosazení zástupných symbolů {code}, {recipient} apod. do textu šablony.
 * Neznámé symboly zůstanou, jak jsou, aby byl překlep v náhledu vidět.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

final readonly class Placeholders {

	public const NAMES = array(
		'code',
		'service',
		'variant',
		'service_line',
		'recipient',
		'entries',
		'valid_until',
		'issued_on',
		'price',
		'order_number',
		'shop_name',
		'shop_phone',
		'shop_email',
		'shop_address',
		'shop_web',
		'booking_url',
	);

	private const PATTERN = '/\{([a-z_]+)\}/';

	/**
	 * @param array<string, string> $values Hodnoty podle názvu symbolu.
	 */
	public function __construct( public array $values ) {}

	public function fill( string $text ): string {
		return (string) preg_replace_callback(
			self::PATTERN,
			fn( array $m ): string => array_key_exists( $m[1], $this->values ) ? $this->values[ $m[1] ] : $m[0],
			$text
		);
	}

	/**
	 * Je některý použitý známý symbol prázdný? (pro „skrýt, když je prázdný“).
	 *
	 * @param string $text Text se symboly.
	 */
	public function has_empty( string $text ): bool {
		preg_match_all( self::PATTERN, $text, $matches );
		foreach ( $matches[1] as $name ) {
			if ( array_key_exists( $name, $this->values ) && '' === trim( $this->values[ $name ] ) ) {
				return true;
			}
		}
		return false;
	}
}

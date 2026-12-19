<?php
/**
 * Generátor kódů poukazů.
 *
 * Kódy jsou kryptograficky náhodné (random_int), bez zaměnitelných znaků (0/O, 1/I/L),
 * ve tvaru AL-XXXX-XXXX (~40 bitů entropie). Starý plugin měl 6místné rand() kódy.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers;

final class CodeGenerator {

	public const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

	public function __construct( private string $prefix = 'AL', private int $groups = 2, private int $group_length = 4 ) {}

	public function generate(): string {
		$max   = strlen( self::ALPHABET ) - 1;
		$parts = array( $this->prefix );
		for ( $g = 0; $g < $this->groups; $g++ ) {
			$chunk = '';
			for ( $i = 0; $i < $this->group_length; $i++ ) {
				$chunk .= self::ALPHABET[ random_int( 0, $max ) ];
			}
			$parts[] = $chunk;
		}
		return implode( '-', $parts );
	}

	public function is_valid_format( string $code ): bool {
		$pattern = sprintf(
			'/^%s(-[%s]{%d}){%d}\z/',
			preg_quote( $this->prefix, '/' ),
			self::ALPHABET,
			$this->group_length,
			$this->groups
		);
		return 1 === preg_match( $pattern, $code );
	}
}

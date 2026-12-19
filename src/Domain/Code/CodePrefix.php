<?php
/**
 * Výchozí prefix kódu z názvu webu: první písmena prvních dvou slov („Anna Lou“ → „AL“).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Code;

use Vvoleman\Vouchers\Domain\Ascii;

final class CodePrefix {

	public static function from_site_name( string $name ): string {
		$ascii  = (string) preg_replace( '/[^A-Za-z0-9 ]/', '', Ascii::from( $name ) );
		$words  = array_values( array_filter( explode( ' ', $ascii ) ) );
		$prefix = '';
		foreach ( array_slice( $words, 0, 2 ) as $word ) {
			$prefix .= strtoupper( $word[0] );
		}
		if ( 1 === strlen( $prefix ) && isset( $words[0][1] ) ) {
			$prefix .= strtoupper( $words[0][1] );
		}
		return '' === $prefix ? 'VO' : $prefix;
	}
}

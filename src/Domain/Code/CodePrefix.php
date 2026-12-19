<?php
/**
 * Výchozí prefix kódu z názvu webu: první písmena prvních dvou slov („Anna Lou“ → „AL“).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Code;

final class CodePrefix {

	public static function from_site_name( string $name ): string {
		$ascii  = (string) preg_replace( '/[^A-Za-z0-9 ]/', '', self::strip_accents( $name ) );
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

	private static function strip_accents( string $text ): string {
		$map = array(
			'á' => 'a',
			'č' => 'c',
			'ď' => 'd',
			'é' => 'e',
			'ě' => 'e',
			'í' => 'i',
			'ň' => 'n',
			'ó' => 'o',
			'ř' => 'r',
			'š' => 's',
			'ť' => 't',
			'ú' => 'u',
			'ů' => 'u',
			'ý' => 'y',
			'ž' => 'z',
			'ä' => 'a',
			'ö' => 'o',
			'ü' => 'u',
			'ß' => 's',
			'Á' => 'A',
			'Č' => 'C',
			'Ď' => 'D',
			'É' => 'E',
			'Ě' => 'E',
			'Í' => 'I',
			'Ň' => 'N',
			'Ó' => 'O',
			'Ř' => 'R',
			'Š' => 'S',
			'Ť' => 'T',
			'Ú' => 'U',
			'Ů' => 'U',
			'Ý' => 'Y',
			'Ž' => 'Z',
			'Ä' => 'A',
			'Ö' => 'O',
			'Ü' => 'U',
		);
		return strtr( $text, $map );
	}
}

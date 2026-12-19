<?php
/**
 * Převod textu na ASCII bez diakritiky (prefix kódu, ID fontu). Nezávisí na locale ani iconv.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

final class Ascii {

	public static function from( string $text ): string {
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

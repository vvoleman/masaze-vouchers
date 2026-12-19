<?php
/**
 * Řádek CSV pro Excel: středník, uvozovky a ochrana proti vzorcům (CSV injection).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

final class Csv {

	public const BOM = "\xEF\xBB\xBF";

	/**
	 * @param list<string|int|float> $cells Buňky.
	 */
	public static function line( array $cells ): string {
		$out = array();
		foreach ( $cells as $cell ) {
			$text = (string) $cell;
			if ( is_string( $cell ) && '' !== $text && str_contains( "=+-@\t\r", $text[0] ) ) {
				$text = "'" . $text;
			}
			$out[] = '"' . str_replace( '"', '""', $text ) . '"';
		}
		return implode( ';', $out ) . "\r\n";
	}
}

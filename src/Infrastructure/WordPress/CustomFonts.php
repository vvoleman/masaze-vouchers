<?php
/**
 * Fonty nahrané v administraci. Seznam je v option, soubory ve složce uploads/vvoleman-vouchers/fonts.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\WordPress;

use Vvoleman\Vouchers\Application\Port\FontLibrary;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Template\FontFace;

final class CustomFonts implements FontLibrary {

	public const OPTION = 'vvoleman_vouchers_fonts';

	public function faces(): array {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			return array();
		}
		$dir   = Storage::dir( 'fonts' );
		$faces = array();
		foreach ( $stored as $font ) {
			if ( ! is_array( $font ) || ! isset( $font['family'], $font['label'], $font['weight'], $font['file'] ) ) {
				continue;
			}
			try {
				$faces[] = new FontFace( (string) $font['family'], (string) $font['label'], (int) $font['weight'], ! empty( $font['italic'] ), $dir . '/' . basename( (string) $font['file'] ), true );
			} catch ( InvalidValue ) {
				continue;
			}
		}
		return $faces;
	}
}

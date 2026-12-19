<?php
/**
 * Kontrola nahraného fontu: musí jít načíst a mít obrysy TrueType (tabulka glyf),
 * jinak by ho Dompdf nevložil do PDF. Vrací název rodiny, tloušťku a řez ze souboru.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Pdf;

use FontLib\Font;
use FontLib\TrueType\File;
use Throwable;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final class FontFileInspector {

	public const MAX_BYTES = 5 * 1024 * 1024;

	/**
	 * @param string $path Cesta k souboru.
	 * @return array{family: string, weight: int, italic: bool}
	 * @throws InvalidValue Když soubor není použitelný font.
	 */
	public static function inspect( string $path ): array {
		$size = is_file( $path ) ? filesize( $path ) : false;
		if ( false === $size || $size < 100 || $size > self::MAX_BYTES ) {
			throw InvalidValue::because( 'The font file must be between 100 B and 5 MB.' );
		}
		try {
			$font = Font::load( $path );
		} catch ( Throwable ) {
			$font = null;
		}
		if ( ! $font instanceof File ) {
			throw InvalidValue::because( 'The file is not a TTF or OTF font.' );
		}
		try {
			$font->parseTableEntries();
			if ( ! array_key_exists( 'glyf', $font->getTable() ) ) {
				throw InvalidValue::because( 'This OTF font uses PostScript outlines, which PDF generation does not support. Use the TTF version of the font.' );
			}
			$font->parse();
			$family    = trim( (string) $font->getFontName() );
			$subfamily = strtolower( (string) $font->getFontSubfamily() );
			$weight    = (int) $font->getFontWeight();
		} catch ( InvalidValue $e ) {
			throw $e;
		} catch ( Throwable ) {
			throw InvalidValue::because( 'The font file is damaged.' );
		} finally {
			$font->close();
		}
		$weight = (int) ( round( max( 100, min( 900, $weight > 0 ? $weight : 400 ) ) / 100 ) * 100 );
		return array(
			'family' => '' !== $family ? $family : 'Font',
			'weight' => $weight,
			'italic' => str_contains( $subfamily, 'italic' ) || str_contains( $subfamily, 'oblique' ),
		);
	}
}

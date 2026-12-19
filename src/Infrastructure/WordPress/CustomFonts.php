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
use Vvoleman\Vouchers\Domain\Template\FontFamilyId;
use Vvoleman\Vouchers\Infrastructure\Pdf\FontFileInspector;

final class CustomFonts implements FontLibrary {

	public const OPTION = 'vvoleman_vouchers_fonts';

	public function faces(): array {
		$dir   = Storage::dir( 'fonts' );
		$faces = array();
		foreach ( $this->stored() as $font ) {
			try {
				$faces[] = new FontFace( $font['family'], $font['label'], $font['weight'], $font['italic'], $dir . '/' . basename( $font['file'] ), true );
			} catch ( InvalidValue ) {
				continue;
			}
		}
		return $faces;
	}

	/**
	 * Uloží nahraný font. Soubor dostane náhodný název, stejná rodina + tloušťka + řez se přepíše.
	 *
	 * @param string   $tmp_path Dočasný soubor z uploadu.
	 * @param string   $filename Původní název (kvůli příponě).
	 * @param string   $label    Název rodiny (prázdné = ze souboru).
	 * @param int|null $weight   Tloušťka (null = ze souboru).
	 * @param bool     $italic   Kurzíva.
	 * @throws InvalidValue Když soubor není použitelný font.
	 */
	public function add( string $tmp_path, string $filename, string $label, ?int $weight, bool $italic ): FontFace {
		$extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( ! in_array( $extension, array( 'ttf', 'otf' ), true ) ) {
			throw InvalidValue::because( 'Upload a .ttf or .otf file.' );
		}
		$info   = FontFileInspector::inspect( $tmp_path );
		$label  = trim( '' !== trim( $label ) ? $label : $info['family'] );
		$weight = $weight ?? $info['weight'];
		$face   = new FontFace( 'custom-' . FontFamilyId::from_name( $label ), mb_substr( $label, 0, 60 ), $weight, $italic, '', true );
		$file   = 'font-' . bin2hex( random_bytes( 8 ) ) . '.' . $extension;
		$dir    = Storage::dir( 'fonts' );
		if ( ! copy( $tmp_path, $dir . '/' . $file ) ) {
			throw InvalidValue::because( 'The font could not be saved.' );
		}
		$this->remove( $face->family, $face->weight, $face->italic );
		$stored   = $this->stored();
		$stored[] = array(
			'family' => $face->family,
			'label'  => $face->label,
			'weight' => $face->weight,
			'italic' => $face->italic,
			'file'   => $file,
		);
		update_option( self::OPTION, $stored, false );
		return new FontFace( $face->family, $face->label, $face->weight, $face->italic, $dir . '/' . $file, true );
	}

	public function remove( string $family, int $weight, bool $italic ): void {
		$dir  = Storage::dir( 'fonts' );
		$keep = array();
		foreach ( $this->stored() as $font ) {
			if ( $font['family'] === $family && (int) $font['weight'] === $weight && (bool) $font['italic'] === $italic ) {
				wp_delete_file( $dir . '/' . basename( (string) $font['file'] ) );
				continue;
			}
			$keep[] = $font;
		}
		update_option( self::OPTION, $keep, false );
	}

	/**
	 * @return list<array{family: string, label: string, weight: int, italic: bool, file: string}>
	 */
	private function stored(): array {
		$stored = get_option( self::OPTION, array() );
		$valid  = array();
		foreach ( is_array( $stored ) ? $stored : array() as $font ) {
			if ( is_array( $font ) && isset( $font['family'], $font['label'], $font['weight'], $font['file'] ) ) {
				$valid[] = array(
					'family' => (string) $font['family'],
					'label'  => (string) $font['label'],
					'weight' => (int) $font['weight'],
					'italic' => ! empty( $font['italic'] ),
					'file'   => (string) $font['file'],
				);
			}
		}
		return $valid;
	}
}

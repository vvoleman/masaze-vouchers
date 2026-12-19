<?php
/**
 * QR kód jako data URI: PNG přes GD, bez GD jako SVG. Tmavé moduly v barvě šablony.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Pdf;

use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

final class QrImage {

	private const DARK = array(
		QRMatrix::M_DARKMODULE,
		QRMatrix::M_DATA_DARK,
		QRMatrix::M_FINDER_DARK,
		QRMatrix::M_ALIGNMENT_DARK,
		QRMatrix::M_TIMING_DARK,
		QRMatrix::M_FORMAT_DARK,
		QRMatrix::M_VERSION_DARK,
		QRMatrix::M_FINDER_DOT,
		QRMatrix::M_SEPARATOR_DARK,
		QRMatrix::M_QUIETZONE_DARK,
		QRMatrix::M_LOGO_DARK,
	);

	/**
	 * @param string $content Obsah (např. odkaz).
	 * @param string $color   Barva #rrggbb.
	 * @param bool   $png     PNG přes GD (false = SVG).
	 */
	public static function data_uri( string $content, string $color, ?bool $png = null ): string {
		$png  ??= extension_loaded( 'gd' );
		$values = array();
		$rgb    = array_map( 'intval', array_map( 'hexdec', str_split( ltrim( $color, '#' ), 2 ) ) );
		foreach ( self::DARK as $module ) {
			$values[ $module ] = $png ? $rgb : $color;
		}
		$options = new QROptions(
			array(
				'outputType'       => $png ? QROutputInterface::GDIMAGE_PNG : QROutputInterface::MARKUP_SVG,
				'outputBase64'     => true,
				'addQuietzone'     => false,
				'scale'            => 10,
				'drawLightModules' => false,
				'moduleValues'     => $values,
			)
		);
		return (string) ( new QRCode( $options ) )->render( $content );
	}
}

<?php
/**
 * Obrázek pro PDF: data URI a rozměry v pixelech (kvůli ořezu fotky na formát poukazu).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Pdf;

final readonly class EmbeddedImage {

	/**
	 * @param string $data_uri Data URI.
	 * @param int    $width    Šířka v px.
	 * @param int    $height   Výška v px.
	 */
	public function __construct( public string $data_uri, public int $width, public int $height ) {}
}

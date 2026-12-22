<?php
/**
 * Obrázky šablony jako data URI (PDF se skládá bez síťových požadavků).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Pdf;

interface ImageSource {

	/**
	 * Obrázek PNG nebo JPEG; null, když neexistuje nebo není povolený.
	 */
	public function image( int $image_id ): ?EmbeddedImage;
}

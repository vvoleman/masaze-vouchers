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
	 * Data URI obrázku PNG nebo JPEG; null, když neexistuje nebo není povolený.
	 */
	public function data_uri( int $image_id ): ?string;
}

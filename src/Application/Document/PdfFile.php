<?php
/**
 * PDF v paměti: název souboru a obsah.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Document;

final readonly class PdfFile {

	public function __construct( public string $filename, public string $content ) {}
}

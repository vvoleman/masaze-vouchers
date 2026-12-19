<?php
/**
 * Spojí více zdrojů fontů (přibalené + nahrané) do jedné knihovny.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Pdf;

use Vvoleman\Vouchers\Application\Port\FontLibrary;

final readonly class FontCollection implements FontLibrary {

	/** @var list<FontLibrary> */
	private array $sources;

	public function __construct( FontLibrary ...$sources ) {
		$this->sources = array_values( $sources );
	}

	public function faces(): array {
		$faces = array();
		foreach ( $this->sources as $source ) {
			array_push( $faces, ...$source->faces() );
		}
		return $faces;
	}
}

<?php
/**
 * Fonty dostupné pro šablony: přibalené a nahrané v administraci.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Domain\Template\FontFace;

interface FontLibrary {

	/**
	 * @return list<FontFace>
	 */
	public function faces(): array;
}

<?php
/**
 * Metriky fontu pro sazbu textu (stejné, jaké použije Dompdf).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Domain\Template\Text\GlyphWidths;

interface GlyphMetrics {

	/**
	 * @param string $family Rodina (neznámá dostane náhradní font).
	 * @param bool   $bold   Tučné.
	 * @param bool   $italic Kurzíva.
	 */
	public function widths( string $family, bool $bold, bool $italic ): GlyphWidths;

	/**
	 * Výška písma (dotahy nahoru a dolů z tabulky hhea) v em, podle ní Dompdf klade účaří.
	 *
	 * @param string $family Rodina (neznámá dostane náhradní font).
	 * @param bool   $bold   Tučné.
	 * @param bool   $italic Kurzíva.
	 */
	public function height( string $family, bool $bold, bool $italic ): float;
}

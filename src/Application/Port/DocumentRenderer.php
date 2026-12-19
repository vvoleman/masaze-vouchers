<?php
/**
 * Vykreslení šablony s dosazenými údaji do PDF (vrací obsah souboru, nic neukládá).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;

interface DocumentRenderer {

	public function render( TemplateDefinition $definition, Placeholders $values ): string;
}

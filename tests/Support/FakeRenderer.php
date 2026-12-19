<?php
declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Port\DocumentRenderer;
use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;

/**
 * „PDF“ jako čitelný text: velikost stránky a dosazené hodnoty.
 */
final class FakeRenderer implements DocumentRenderer {

	/** @var list<TemplateDefinition> */
	public array $rendered = array();

	public function render( TemplateDefinition $definition, Placeholders $values ): string {
		$this->rendered[] = $definition;
		return 'PDF ' . $definition->size->value . ' ' . $values->fill( '{code} {service} {recipient} {valid_until} {price} {order_number}' );
	}
}

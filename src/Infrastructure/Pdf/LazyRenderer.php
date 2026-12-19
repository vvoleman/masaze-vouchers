<?php
/**
 * Vytvoří skutečný renderer až při prvním PDF (běžný request se Dompdf ani složek nedotkne).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Pdf;

use Closure;
use Vvoleman\Vouchers\Application\Port\DocumentRenderer;
use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;

final class LazyRenderer implements DocumentRenderer {

	private ?DocumentRenderer $renderer = null;

	/**
	 * @param Closure(): DocumentRenderer $factory Továrna.
	 */
	public function __construct( private readonly Closure $factory ) {}

	public function render( TemplateDefinition $definition, Placeholders $values ): string {
		$this->renderer ??= ( $this->factory )();
		return $this->renderer->render( $definition, $values );
	}
}

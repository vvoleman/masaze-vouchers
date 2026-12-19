<?php
/**
 * Neměnná verze vzhledu šablony. Každé uložení editoru vytvoří novou.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

use DateTimeImmutable;

final readonly class TemplateRevision {

	public function __construct(
		public ?int $id,
		public int $template_id,
		public TemplateDefinition $definition,
		public DateTimeImmutable $created_at,
		public ?int $created_by = null,
	) {}

	public function with_id( int $id ): self {
		return new self( $id, $this->template_id, $this->definition, $this->created_at, $this->created_by );
	}
}

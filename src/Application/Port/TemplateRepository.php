<?php
/**
 * Úložiště šablon a jejich revizí.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Domain\Template\Template;
use Vvoleman\Vouchers\Domain\Template\TemplateRevision;

interface TemplateRepository {

	public function find( int $id ): ?Template;

	/**
	 * Všechny šablony podle názvu.
	 *
	 * @return list<Template>
	 */
	public function all(): array;

	public function add( Template $template ): Template;

	public function save( Template $template ): void;

	public function delete( int $id ): void;

	public function revision( int $id ): ?TemplateRevision;

	public function add_revision( TemplateRevision $revision ): TemplateRevision;

	/**
	 * Počet poukazů vystavených z některé revize šablony.
	 */
	public function voucher_count( int $template_id ): int;
}

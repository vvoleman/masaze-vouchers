<?php
declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Port\TemplateRepository;
use Vvoleman\Vouchers\Domain\Template\Template;
use Vvoleman\Vouchers\Domain\Template\TemplateRevision;

final class InMemoryTemplateRepository implements TemplateRepository {

	/** @var array<int, Template> */
	public array $templates = array();

	/** @var array<int, TemplateRevision> */
	public array $revisions = array();

	/** @var array<int, int> Počet poukazů podle šablony. */
	public array $voucher_counts = array();

	public function find( int $id ): ?Template {
		return $this->templates[ $id ] ?? null;
	}

	public function all(): array {
		$all = array_values( $this->templates );
		usort( $all, static fn( Template $a, Template $b ): int => $a->name <=> $b->name );
		return $all;
	}

	public function add( Template $template ): Template {
		$template                           = $template->with_id( count( $this->templates ) + 1 );
		$this->templates[ $template->id ] = $template;
		return $template;
	}

	public function save( Template $template ): void {
		$this->templates[ (int) $template->id ] = $template;
	}

	public function delete( int $id ): void {
		unset( $this->templates[ $id ] );
		$this->revisions = array_filter( $this->revisions, static fn( TemplateRevision $r ): bool => $r->template_id !== $id );
	}

	public function revision( int $id ): ?TemplateRevision {
		return $this->revisions[ $id ] ?? null;
	}

	public function add_revision( TemplateRevision $revision ): TemplateRevision {
		$revision                          = $revision->with_id( count( $this->revisions ) + 100 );
		$this->revisions[ $revision->id ] = $revision;
		return $revision;
	}

	public function voucher_count( int $template_id ): int {
		return $this->voucher_counts[ $template_id ] ?? 0;
	}
}

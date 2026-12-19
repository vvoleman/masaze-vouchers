<?php
/**
 * Šablony a jejich neměnné revize ve vlastních tabulkách.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

use Vvoleman\Vouchers\Application\Port\TemplateRepository;
use Vvoleman\Vouchers\Domain\Template\Template;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Domain\Template\TemplateRevision;

final readonly class DbTemplateRepository implements TemplateRepository {

	private string $templates;

	private string $revisions;

	private string $vouchers;

	public function __construct( private Database $db ) {
		$this->templates = $db->table( Tables::TEMPLATES );
		$this->revisions = $db->table( Tables::REVISIONS );
		$this->vouchers  = $db->table( Tables::VOUCHERS );
	}

	public function find( int $id ): ?Template {
		$row = $this->db->row( 'SELECT * FROM %i WHERE id = %d', array( $this->templates, $id ) );
		return null === $row ? null : self::template( $row );
	}

	public function all(): array {
		return array_map( self::template( ... ), $this->db->rows( 'SELECT * FROM %i ORDER BY name, id', array( $this->templates ) ) );
	}

	public function add( Template $template ): Template {
		return $template->with_id( $this->db->insert( $this->templates, self::row( $template ) ) );
	}

	public function save( Template $template ): void {
		$this->db->update( $this->templates, self::row( $template ), array( 'id' => (int) $template->id ) );
	}

	public function delete( int $id ): void {
		$this->db->execute( 'DELETE FROM %i WHERE template_id = %d', array( $this->revisions, $id ) );
		$this->db->execute( 'DELETE FROM %i WHERE id = %d', array( $this->templates, $id ) );
	}

	public function revision( int $id ): ?TemplateRevision {
		$row = $this->db->row( 'SELECT * FROM %i WHERE id = %d', array( $this->revisions, $id ) );
		if ( null === $row ) {
			return null;
		}
		return new TemplateRevision(
			(int) $row['id'],
			(int) $row['template_id'],
			TemplateDefinition::from_json( (string) $row['definition'] ),
			DateFormat::required( $row['created_at'] ),
			null === $row['created_by'] ? null : (int) $row['created_by'],
		);
	}

	public function add_revision( TemplateRevision $revision ): TemplateRevision {
		$id = $this->db->insert(
			$this->revisions,
			array(
				'template_id' => $revision->template_id,
				'definition'  => $revision->definition->to_json(),
				'created_at'  => DateFormat::to_sql( $revision->created_at ),
				'created_by'  => $revision->created_by,
			)
		);
		return $revision->with_id( $id );
	}

	public function voucher_count( int $template_id ): int {
		$row = $this->db->row(
			'SELECT COUNT(*) AS total FROM %i v JOIN %i r ON r.id = v.template_revision_id WHERE r.template_id = %d',
			array( $this->vouchers, $this->revisions, $template_id )
		);
		return (int) ( $row['total'] ?? 0 );
	}

	/**
	 * @param array<string, mixed> $row Řádek.
	 */
	private static function template( array $row ): Template {
		return new Template(
			(int) $row['id'],
			(string) $row['name'],
			1 === (int) $row['enabled'],
			null === $row['revision_id'] ? null : (int) $row['revision_id'],
			DateFormat::required( $row['updated_at'] ),
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function row( Template $template ): array {
		return array(
			'name'        => $template->name,
			'enabled'     => $template->enabled ? 1 : 0,
			'revision_id' => $template->revision_id,
			'updated_at'  => DateFormat::to_sql( $template->updated_at ),
		);
	}
}

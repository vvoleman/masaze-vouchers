<?php
/**
 * Správa šablon: vytvoření, úprava (nová revize), duplikace, zapnutí, smazání, export a import.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use JsonException;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\TemplateRepository;
use Vvoleman\Vouchers\Application\Port\TemplateUsage;
use Vvoleman\Vouchers\Application\Port\Transaction;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Exception\TemplateInUse;
use Vvoleman\Vouchers\Domain\Exception\TemplateNotFound;
use Vvoleman\Vouchers\Domain\Template\Input;
use Vvoleman\Vouchers\Domain\Template\Template;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Domain\Template\TemplateRevision;

final readonly class ManageTemplates {

	public const EXPORT_FORMAT = 'vvoleman-vouchers/template';

	public function __construct(
		private TemplateRepository $templates,
		private TemplateUsage $usage,
		private Transaction $transaction,
		private Clock $clock,
	) {}

	public function create( string $name, TemplateDefinition $definition, ?int $user_id = null ): Template {
		return $this->transaction->run(
			function () use ( $name, $definition, $user_id ): Template {
				$template = $this->templates->add( new Template( null, trim( $name ), true, null, $this->clock->now() ) );
				return $this->revise( $template, $definition, $user_id );
			}
		);
	}

	/**
	 * Uloží změny. Nová revize vznikne jen při změně vzhledu.
	 *
	 * @param int                     $id         Šablona.
	 * @param string                  $name       Nový název.
	 * @param TemplateDefinition|null $definition Nový vzhled (null = beze změny).
	 * @param int|null                $user_id    Kdo.
	 */
	public function update( int $id, string $name, ?TemplateDefinition $definition, ?int $user_id = null ): Template {
		return $this->transaction->run(
			function () use ( $id, $name, $definition, $user_id ): Template {
				$template = $this->get( $id );
				if ( trim( $name ) !== $template->name ) {
					$template = $template->renamed( $name, $this->clock->now() );
					$this->templates->save( $template );
				}
				if ( null === $definition || $this->definition_of( $template )?->to_json() === $definition->to_json() ) {
					return $template;
				}
				return $this->revise( $template, $definition, $user_id );
			}
		);
	}

	public function duplicate( int $id, string $name, ?int $user_id = null ): Template {
		$definition = $this->definition_of( $this->get( $id ) ) ?? throw TemplateNotFound::id( $id );
		return $this->create( $name, $definition, $user_id );
	}

	public function set_enabled( int $id, bool $enabled ): Template {
		$template = $this->get( $id )->toggled( $enabled, $this->clock->now() );
		$this->templates->save( $template );
		return $template;
	}

	/**
	 * Smaže šablonu, kterou nic nepoužívá. Revize zůstanou jen u použitých šablon, takže se mažou s ní.
	 *
	 * @param int $id Šablona.
	 * @throws TemplateInUse Když ji používá poukaz, produkt nebo nastavení.
	 */
	public function delete( int $id ): void {
		$this->get( $id );
		$used  = $this->usage->used_by( $id );
		$count = $this->templates->voucher_count( $id );
		if ( $count > 0 ) {
			$used[] = sprintf( '%d vouchers', $count );
		}
		if ( array() !== $used ) {
			throw TemplateInUse::by( $used );
		}
		$this->templates->delete( $id );
	}

	/**
	 * JSON pro přenos na jiný web. ID obrázků z knihovny médií jinde neplatí, proto se vynechají
	 * a obrázky se po importu vyberou znovu.
	 *
	 * @param int $id Šablona.
	 */
	public function export( int $id ): string {
		$template   = $this->get( $id );
		$definition = $this->definition_of( $template ) ?? throw TemplateNotFound::id( $id );
		$data       = array(
			'format'     => self::EXPORT_FORMAT,
			'name'       => $template->name,
			'definition' => self::without_images( $definition->to_array() ),
		);
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- aplikační vrstva nezávisí na WordPressu.
		return json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR );
	}

	/**
	 * @param string   $json    Export z export().
	 * @param int|null $user_id Kdo.
	 * @throws InvalidValue Když soubor není export šablony.
	 */
	public function import( string $json, ?int $user_id = null ): Template {
		try {
			$data = json_decode( $json, true, 32, JSON_THROW_ON_ERROR );
		} catch ( JsonException ) {
			throw InvalidValue::because( 'Template file is not valid JSON.' );
		}
		if ( ! is_array( $data ) || self::EXPORT_FORMAT !== ( $data['format'] ?? null ) ) {
			throw InvalidValue::because( 'This is not an exported voucher template.' );
		}
		return $this->create( Input::text( $data, 'name', Template::MAX_NAME ), TemplateDefinition::from_array( Input::map( $data, 'definition' ) ), $user_id );
	}

	/**
	 * Odebere odkazy na knihovnu médií (na jiném webu by ukazovaly na cizí soubory).
	 *
	 * @param array<string, mixed> $definition Definice jako pole.
	 * @return array<string, mixed>
	 */
	private static function without_images( array $definition ): array {
		/** @var list<array<string, mixed>> $pages */
		$pages = $definition['pages'];
		foreach ( $pages as $index => $page ) {
			/** @var list<array<string, mixed>> $elements */
			$elements                            = $page['elements'];
			$pages[ $index ]['background_image'] = null;
			$pages[ $index ]['elements']         = array_values( array_filter( $elements, static fn( array $e ): bool => 'image' !== $e['type'] ) );
		}
		$definition['pages'] = $pages;
		return $definition;
	}

	public function definition_of( Template $template ): ?TemplateDefinition {
		return null === $template->revision_id ? null : $this->templates->revision( $template->revision_id )?->definition;
	}

	private function get( int $id ): Template {
		return $this->templates->find( $id ) ?? throw TemplateNotFound::id( $id );
	}

	private function revise( Template $template, TemplateDefinition $definition, ?int $user_id ): Template {
		$revision = $this->templates->add_revision( new TemplateRevision( null, (int) $template->id, $definition, $this->clock->now(), $user_id ) );
		$template = $template->with_revision( (int) $revision->id, $this->clock->now() );
		$this->templates->save( $template );
		return $template;
	}
}

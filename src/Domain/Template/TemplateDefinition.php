<?php
/**
 * Definice vzhledu poukazu: formát, orientace a jedna nebo dvě strany.
 * Ukládá se jako JSON v neměnné revizi šablony.
 *
 * Schéma 2 přidalo druh oblasti (kind), nejmenší velikost písma (min_size) a svislé zarovnání (valign).
 * Definice ve schématu 1 se načtou s výchozími hodnotami: text se nezmenšuje a je nahoře.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

use JsonException;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class TemplateDefinition {

	public const SCHEMA = 2;

	/**
	 * @param PageSize    $size        Formát.
	 * @param Orientation $orientation Orientace.
	 * @param list<Page>  $pages       Přední a volitelně zadní strana.
	 * @throws InvalidValue Když stran není jedna nebo dvě.
	 */
	public function __construct(
		public PageSize $size,
		public Orientation $orientation,
		public array $pages,
	) {
		if ( count( $pages ) < 1 || count( $pages ) > 2 ) {
			throw InvalidValue::because( 'A voucher template has one or two pages.' );
		}
	}

	/**
	 * @param array<mixed> $data Data (např. z JSON editoru).
	 * @throws InvalidValue Když data neodpovídají schématu.
	 */
	public static function from_array( array $data ): self {
		$pages = array();
		foreach ( Input::map( $data, 'pages' ) as $page ) {
			if ( ! is_array( $page ) ) {
				throw InvalidValue::because( 'A template page must be an object.' );
			}
			$pages[] = Page::from_array( $page );
		}
		return new self(
			Input::choice( $data, 'size', PageSize::class, PageSize::A5 ),
			Input::choice( $data, 'orientation', Orientation::class, Orientation::Landscape ),
			$pages,
		);
	}

	/**
	 * @param string $json JSON.
	 * @throws InvalidValue Když JSON není platný nebo neodpovídá schématu.
	 */
	public static function from_json( string $json ): self {
		try {
			$data = json_decode( $json, true, 32, JSON_THROW_ON_ERROR );
		} catch ( JsonException ) {
			throw InvalidValue::because( 'Template is not valid JSON.' );
		}
		if ( ! is_array( $data ) ) {
			throw InvalidValue::because( 'Template must be a JSON object.' );
		}
		return self::from_array( $data );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'schema'      => self::SCHEMA,
			'size'        => $this->size->value,
			'orientation' => $this->orientation->value,
			'pages'       => array_map( static fn( Page $p ): array => $p->to_array(), $this->pages ),
		);
	}

	public function to_json(): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- doména nezávisí na WordPressu.
		return json_encode( $this->to_array(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR );
	}

	/**
	 * @return array{0: float, 1: float} Šířka a výška stránky v mm.
	 */
	public function dimensions(): array {
		return $this->size->dimensions( $this->orientation );
	}

	/**
	 * Fonty, které šablona používá (pro kontrolu před smazáním fontu).
	 *
	 * @return list<string>
	 */
	public function font_ids(): array {
		$ids = array();
		foreach ( $this->pages as $page ) {
			foreach ( $page->elements as $element ) {
				if ( null !== $element->style ) {
					$ids[ $element->style->font ] = true;
				}
			}
		}
		return array_keys( $ids );
	}
}

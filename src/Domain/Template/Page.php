<?php
/**
 * Jedna strana poukazu: pozadí (obrázek nebo barva) a prvky.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class Page {

	public const MAX_ELEMENTS = 100;

	/**
	 * @param list<Element> $elements         Prvky v pořadí vykreslení (pozdější jsou nahoře).
	 * @param string        $background_color Barva pozadí #rrggbb.
	 * @param int|null      $background_image Obrázek pozadí z knihovny médií.
	 * @throws InvalidValue Když je prvků příliš mnoho.
	 */
	public function __construct(
		public array $elements = array(),
		public string $background_color = '#ffffff',
		public ?int $background_image = null,
	) {
		Input::assert_color( $background_color );
		if ( count( $elements ) > self::MAX_ELEMENTS ) {
			throw InvalidValue::because( 'A page has at most 100 elements.' );
		}
	}

	/**
	 * @param array<mixed> $data Data.
	 */
	public static function from_array( array $data ): self {
		$elements = array();
		foreach ( Input::map( $data, 'elements' ) as $element ) {
			if ( ! is_array( $element ) ) {
				throw InvalidValue::because( 'A template element must be an object.' );
			}
			$elements[] = Element::from_array( $element );
		}
		return new self( $elements, Input::color( $data, 'background_color', '#ffffff' ), Input::id( $data, 'background_image' ) );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'background_color' => $this->background_color,
			'background_image' => $this->background_image,
			'elements'         => array_map( static fn( Element $e ): array => $e->to_array(), $this->elements ),
		);
	}

	/**
	 * ID všech obrázků strany (pozadí i prvky).
	 *
	 * @return list<int>
	 */
	public function image_ids(): array {
		$ids = null === $this->background_image ? array() : array( $this->background_image );
		foreach ( $this->elements as $element ) {
			if ( null !== $element->image_id ) {
				$ids[] = $element->image_id;
			}
		}
		return $ids;
	}
}

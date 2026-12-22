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
	 * @param float         $focus_x          Ořez fotky s jiným poměrem stran: 0 = levý okraj, 0,5 = střed, 1 = pravý okraj.
	 * @param float         $focus_y          Totéž svisle (0 = horní okraj).
	 * @throws InvalidValue Když je prvků příliš mnoho.
	 */
	public function __construct(
		public array $elements = array(),
		public string $background_color = '#ffffff',
		public ?int $background_image = null,
		public float $focus_x = 0.5,
		public float $focus_y = 0.5,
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
		return new self(
			$elements,
			Input::color( $data, 'background_color', '#ffffff' ),
			Input::id( $data, 'background_image' ),
			Input::number( $data, 'focus_x', 0, 1, 0.5 ),
			Input::number( $data, 'focus_y', 0, 1, 0.5 ),
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'background_color' => $this->background_color,
			'background_image' => $this->background_image,
			'focus_x'          => $this->focus_x,
			'focus_y'          => $this->focus_y,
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

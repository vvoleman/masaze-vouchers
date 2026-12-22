<?php
/**
 * Prvek na stránce šablony: text se zástupnými symboly, obrázek z knihovny médií nebo QR kód.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class Element {

	public const MAX_TEXT = 2000;

	public RegionKind $kind;

	/**
	 * @param ElementType    $type          Druh.
	 * @param Box            $box           Pozice a velikost v mm.
	 * @param string         $content       Text se symboly (text), obsah QR kódu se symboly (qr).
	 * @param TextStyle|null $style         Vzhled textu (jen text).
	 * @param int|null       $image_id      Příloha z knihovny médií (jen obrázek).
	 * @param bool           $hide_if_empty Skrýt, když je některý použitý symbol prázdný.
	 * @param string          $color         Barva QR kódu.
	 * @param RegionKind|null $kind          Co oblast tiskne (výchozí podle druhu prvku).
	 * @throws InvalidValue Když prvku chybí, co jeho druh potřebuje.
	 */
	public function __construct(
		public ElementType $type,
		public Box $box,
		public string $content = '',
		public ?TextStyle $style = null,
		public ?int $image_id = null,
		public bool $hide_if_empty = false,
		public string $color = '#000000',
		?RegionKind $kind = null,
	) {
		Input::assert_color( $color );
		$this->kind = $kind ?? RegionKind::default_for( $type );
		if ( ! $this->kind->fits( $type ) ) {
			throw InvalidValue::because( 'The region kind does not match the element type.' );
		}
		if ( ElementType::Image === $type && null === $image_id ) {
			throw InvalidValue::because( 'An image element needs an image.' );
		}
		if ( ElementType::Qr === $type && '' === trim( $content ) ) {
			throw InvalidValue::because( 'A QR element needs content.' );
		}
		if ( mb_strlen( $content ) > self::MAX_TEXT ) {
			throw InvalidValue::too_long( self::MAX_TEXT );
		}
	}

	public static function text( Box $box, string $content, TextStyle $style = new TextStyle(), bool $hide_if_empty = false, RegionKind $kind = RegionKind::Custom ): self {
		return new self( ElementType::Text, $box, $content, $style, null, $hide_if_empty, kind: $kind );
	}

	public static function image( Box $box, int $image_id ): self {
		return new self( ElementType::Image, $box, image_id: $image_id );
	}

	public static function qr( Box $box, string $content, string $color = '#000000' ): self {
		return new self( ElementType::Qr, $box, $content, hide_if_empty: true, color: $color );
	}

	/**
	 * @param array<mixed> $data Data.
	 */
	public static function from_array( array $data ): self {
		$type = Input::choice( $data, 'type', ElementType::class, ElementType::Text );
		$kind = Input::choice( $data, 'kind', RegionKind::class, RegionKind::default_for( $type ) );
		return new self(
			$type,
			Box::from_array( Input::map( $data, 'box' ) ),
			Input::text( $data, 'content', self::MAX_TEXT ),
			ElementType::Text === $type ? TextStyle::from_array( Input::map( $data, 'style' ) ) : null,
			ElementType::Image === $type ? Input::id( $data, 'image_id' ) : null,
			Input::flag( $data, 'hide_if_empty', ElementType::Qr === $type ),
			Input::color( $data, 'color', '#000000' ),
			$kind->fits( $type ) ? $kind : null,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		$data = array(
			'type' => $this->type->value,
			'kind' => $this->kind->value,
			'box'  => $this->box->to_array(),
		);
		return match ( $this->type ) {
			ElementType::Text  => $data + array(
				'content'       => $this->content,
				'style'         => ( $this->style ?? new TextStyle() )->to_array(),
				'hide_if_empty' => $this->hide_if_empty,
			),
			ElementType::Image => $data + array( 'image_id' => $this->image_id ),
			ElementType::Qr    => $data + array(
				'content'       => $this->content,
				'color'         => $this->color,
				'hide_if_empty' => $this->hide_if_empty,
			),
		};
	}
}

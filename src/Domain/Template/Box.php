<?php
/**
 * Pozice a velikost prvku v milimetrech od levého horního rohu stránky.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

final readonly class Box {

	public const MAX = 1000.0;

	public function __construct( public float $x, public float $y, public float $width, public float $height ) {}

	/**
	 * @param array<mixed> $data Data.
	 */
	public static function from_array( array $data ): self {
		return new self(
			Input::number( $data, 'x', -self::MAX, self::MAX ),
			Input::number( $data, 'y', -self::MAX, self::MAX ),
			Input::number( $data, 'width', 1, self::MAX ),
			Input::number( $data, 'height', 1, self::MAX ),
		);
	}

	/**
	 * @return array{x: float, y: float, width: float, height: float}
	 */
	public function to_array(): array {
		return array(
			'x'      => $this->x,
			'y'      => $this->y,
			'width'  => $this->width,
			'height' => $this->height,
		);
	}
}

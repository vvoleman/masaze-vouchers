<?php
/**
 * Vzhled textového prvku. Font se odkazuje podle ID rodiny (přibalené nebo nahrané v administraci).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class TextStyle {

	public const DEFAULT_FONT = 'dejavu-sans';

	public float $min_size;

	/**
	 * @param string    $font           ID rodiny fontu.
	 * @param float     $size           Velikost v bodech.
	 * @param int       $weight         Tloušťka 100 až 900.
	 * @param bool      $italic         Kurzíva.
	 * @param string    $color          Barva #rrggbb.
	 * @param TextAlign $align          Zarovnání.
	 * @param float     $letter_spacing Prostrkání v bodech.
	 * @param float     $line_height    Výška řádku (násobek velikosti).
	 * @param bool          $uppercase      Velká písmena.
	 * @param float|null    $min_size       Nejmenší velikost, na kterou se smí dlouhý text zmenšit (výchozí = $size).
	 * @param VerticalAlign $valign         Svislé zarovnání v oblasti.
	 * @throws InvalidValue Když ID fontu nebo tloušťka nedává smysl.
	 */
	public function __construct(
		public string $font = self::DEFAULT_FONT,
		public float $size = 12.0,
		public int $weight = 400,
		public bool $italic = false,
		public string $color = '#222222',
		public TextAlign $align = TextAlign::Left,
		public float $letter_spacing = 0.0,
		public float $line_height = 1.2,
		public bool $uppercase = false,
		?float $min_size = null,
		public VerticalAlign $valign = VerticalAlign::Top,
	) {
		$this->min_size = min( $size, $min_size ?? $size );
		if ( 1 !== preg_match( FontFamilyId::PATTERN, $font ) ) {
			throw InvalidValue::because( 'Unknown font id.' );
		}
		Input::assert_color( $color );
		if ( $weight < 100 || $weight > 900 || 0 !== $weight % 100 ) {
			throw InvalidValue::because( 'Font weight must be 100 to 900 in steps of 100.' );
		}
	}

	/**
	 * @param array<mixed> $data Data.
	 */
	public static function from_array( array $data ): self {
		return new self(
			Input::text( $data, 'font', 40, self::DEFAULT_FONT ),
			Input::number( $data, 'size', 4, 200, 12 ),
			(int) Input::number( $data, 'weight', 100, 900, 400 ),
			Input::flag( $data, 'italic' ),
			Input::color( $data, 'color', '#222222' ),
			Input::choice( $data, 'align', TextAlign::class, TextAlign::Left ),
			Input::number( $data, 'letter_spacing', -5, 50, 0 ),
			Input::number( $data, 'line_height', 0.5, 4, 1.2 ),
			Input::flag( $data, 'uppercase' ),
			array_key_exists( 'min_size', $data ) ? Input::number( $data, 'min_size', 4, 200 ) : null,
			Input::choice( $data, 'valign', VerticalAlign::class, VerticalAlign::Top ),
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'font'           => $this->font,
			'size'           => $this->size,
			'weight'         => $this->weight,
			'italic'         => $this->italic,
			'color'          => $this->color,
			'align'          => $this->align->value,
			'letter_spacing' => $this->letter_spacing,
			'line_height'    => $this->line_height,
			'uppercase'      => $this->uppercase,
			'min_size'       => $this->min_size,
			'valign'         => $this->valign->value,
		);
	}
}

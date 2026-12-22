<?php
/**
 * Kam a jak se má text vysázet: rozměr oblasti v bodech a pravidla písma.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template\Text;

use Vvoleman\Vouchers\Domain\Template\Box;
use Vvoleman\Vouchers\Domain\Template\TextStyle;

final readonly class FitBox {

	public const POINTS_PER_MM = 72 / 25.4;

	/**
	 * @param float $width          Šířka v bodech.
	 * @param float $height         Výška v bodech.
	 * @param float $max            Největší velikost písma (body).
	 * @param float $min            Nejmenší velikost písma (body).
	 * @param float $line_height    Výška řádku jako násobek velikosti písma.
	 * @param float $letter_spacing Prostrkání v bodech.
	 * @param bool  $uppercase      Text velkými písmeny.
	 */
	public function __construct(
		public float $width,
		public float $height,
		public float $max,
		public float $min,
		public float $line_height = 1.2,
		public float $letter_spacing = 0.0,
		public bool $uppercase = false,
	) {}

	public static function of( Box $box, TextStyle $style ): self {
		return new self(
			$box->width * 72 / 25.4,
			$box->height * 72 / 25.4,
			$style->size,
			$style->min_size,
			$style->line_height,
			$style->letter_spacing,
			$style->uppercase,
		);
	}
}

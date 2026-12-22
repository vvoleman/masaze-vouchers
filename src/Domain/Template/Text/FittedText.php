<?php
/**
 * Výsledek sázení textu do oblasti: velikost písma a hotové řádky.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template\Text;

final readonly class FittedText {

	/**
	 * @param float        $size     Velikost písma v bodech.
	 * @param list<string> $lines    Řádky (prázdný seznam = nic k vytištění).
	 * @param bool         $shrunk   Písmo je menší než největší povolené.
	 * @param bool         $overflow Text se nevešel ani v nejmenší velikosti a je zkrácený.
	 */
	public function __construct(
		public float $size,
		public array $lines,
		public bool $shrunk,
		public bool $overflow,
	) {}

	/**
	 * @return array{size: float, lines: list<string>, shrunk: bool, overflow: bool}
	 */
	public function to_array(): array {
		return array(
			'size'     => $this->size,
			'lines'    => $this->lines,
			'shrunk'   => $this->shrunk,
			'overflow' => $this->overflow,
		);
	}
}

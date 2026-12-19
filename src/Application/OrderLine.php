<?php
/**
 * Produktová položka objednávky, jak ji potřebuje vystavení poukazů.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

use Vvoleman\Vouchers\Domain\Money;

final readonly class OrderLine {

	/**
	 * @param int    $order_id      Objednávka.
	 * @param int    $item_id       Položka.
	 * @param int    $product_id    Produkt.
	 * @param int    $variation_id  Varianta (0 = žádná).
	 * @param int    $quantity      Počet kusů.
	 * @param Money  $unit_price    Zaplacená cena za kus (po slevách, s daní).
	 * @param string $product_name  Název produktu.
	 * @param string $variant_label Popis varianty z atributů (např. „60 min“).
	 * @param string $recipient     Pro koho (pole v košíku).
	 */
	public function __construct(
		public int $order_id,
		public int $item_id,
		public int $product_id,
		public int $variation_id,
		public int $quantity,
		public Money $unit_price,
		public string $product_name,
		public string $variant_label = '',
		public string $recipient = '',
	) {}
}

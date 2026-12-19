<?php
/**
 * Nastavení poukazu na produktu (a přepis na variantě): typ, počet vstupů, platnost, šablona, název služby.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class ProductVoucherConfig {

	/**
	 * @param VoucherType   $type         Dárkový poukaz nebo permanentka.
	 * @param int           $entries      Počet vstupů (u poukazu vždy 1).
	 * @param Validity|null $validity     Platnost, null = výchozí z nastavení.
	 * @param int|null      $template_id  Šablona, null = výchozí z nastavení.
	 * @param string        $service_name Název služby na poukazu, prázdný = název produktu.
	 * @throws InvalidValue Když počet vstupů nesedí k typu.
	 */
	public function __construct(
		public VoucherType $type,
		public int $entries = 1,
		public ?Validity $validity = null,
		public ?int $template_id = null,
		public string $service_name = '',
	) {
		if ( VoucherType::Voucher === $type && 1 !== $entries ) {
			throw InvalidValue::because( 'A gift voucher has exactly one entry.' );
		}
		if ( $entries < 1 || $entries > Voucher::MAX_ENTRIES ) {
			throw InvalidValue::because( 'A voucher has 1 to 999 entries.' );
		}
	}

	/**
	 * Varianta může přepsat počet vstupů, platnost a šablonu. Null = převzít z produktu.
	 *
	 * @param int|null      $entries     Počet vstupů.
	 * @param Validity|null $validity    Platnost.
	 * @param int|null      $template_id Šablona.
	 */
	public function with_variation( ?int $entries, ?Validity $validity, ?int $template_id ): self {
		return new self(
			$this->type,
			VoucherType::Pass === $this->type ? ( $entries ?? $this->entries ) : 1,
			$validity ?? $this->validity,
			$template_id ?? $this->template_id,
			$this->service_name,
		);
	}
}

<?php
/**
 * Údaje poukazu pro okolní kód (administrace, hooky, rozšíření): neměnná kopie,
 * přes kterou nejde měnit stav.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\EntryBalance;
use Vvoleman\Vouchers\Domain\Voucher;

final readonly class VoucherView {

	/**
	 * @param int    $id               ID.
	 * @param string $code             Kód.
	 * @param string $type             voucher | pass.
	 * @param string $state            valid | exhausted | expired | cancelled.
	 * @param int    $entries_total    Vstupy celkem.
	 * @param int    $entries_consumed Načerpané.
	 * @param int    $entries_held     Blokované.
	 * @param int    $entries_remaining Zbývající.
	 * @param string $issued_at        Vystaveno (ISO 8601, UTC).
	 * @param string $expires_on       Poslední den platnosti (RRRR-MM-DD).
	 * @param string $service_name     Služba.
	 * @param string $service_variant  Varianta.
	 * @param string $recipient        Pro koho.
	 * @param int    $product_id       Produkt.
	 * @param int    $variation_id     Varianta produktu.
	 * @param int    $order_id         Objednávka (0 = žádná).
	 * @param string $source           order | manual | legacy.
	 */
	public function __construct(
		public int $id,
		public string $code,
		public string $type,
		public string $state,
		public int $entries_total,
		public int $entries_consumed,
		public int $entries_held,
		public int $entries_remaining,
		public string $issued_at,
		public string $expires_on,
		public string $service_name,
		public string $service_variant,
		public string $recipient,
		public int $product_id,
		public int $variation_id,
		public int $order_id,
		public string $source,
	) {}

	/**
	 * @param Voucher      $voucher Poukaz s ID.
	 * @param EntryBalance $balance Bilance vstupů.
	 * @param CalendarDate $today   Dnešek.
	 */
	public static function of( Voucher $voucher, EntryBalance $balance, CalendarDate $today ): self {
		return new self(
			(int) $voucher->id,
			$voucher->code->value,
			$voucher->type->value,
			$voucher->state( $balance, $today )->value,
			$balance->total,
			$balance->consumed,
			$balance->held,
			$balance->remaining,
			$voucher->issued_at->format( DATE_ATOM ),
			$voucher->expires_on->iso,
			$voucher->service->name,
			$voucher->service->variant,
			$voucher->recipient->name,
			$voucher->product_id,
			$voucher->variation_id,
			$voucher->order->order_id ?? 0,
			$voucher->source->value,
		);
	}
}

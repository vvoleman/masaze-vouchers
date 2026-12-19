<?php
/**
 * Všechno o jednom poukazu pro detail v administraci.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

use Vvoleman\Vouchers\Domain\Money;

final readonly class VoucherDetail {

	/**
	 * @param VoucherView          $voucher      Údaje a bilance.
	 * @param Money                $amount       Zaplacená cena.
	 * @param string|null          $cancelled_at Zrušeno (ISO 8601, UTC).
	 * @param list<RedemptionView> $redemptions  Čerpání a blokace, nejnovější první.
	 * @param list<HistoryEntry>   $history      Historie, nejnovější první.
	 */
	public function __construct(
		public VoucherView $voucher,
		public Money $amount,
		public ?string $cancelled_at,
		public array $redemptions,
		public array $history,
	) {}
}

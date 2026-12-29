<?php
/**
 * Co synchronizace s žádostmi o odstoupení na poukazech objednávky změnila a co čeká na člověka.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Withdrawal;

use Vvoleman\Vouchers\Application\VoucherView;

final readonly class WithdrawalResult {

	/**
	 * @param list<VoucherView> $blocked   Nově zablokované.
	 * @param list<VoucherView> $unblocked Nově odblokované.
	 * @param list<VoucherView> $cancelled Nově zrušené.
	 * @param list<VoucherView> $in_use    Uplatněné, načaté nebo rezervované poukazy, od kterých zákazník odstoupil.
	 */
	public function __construct(
		public array $blocked = array(),
		public array $unblocked = array(),
		public array $cancelled = array(),
		public array $in_use = array(),
	) {}

	public function changed(): bool {
		return array() !== $this->blocked || array() !== $this->unblocked || array() !== $this->cancelled;
	}
}

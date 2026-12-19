<?php
/**
 * Ověření kódu: stav, vstupy a platnost poukazu. Nic nemění.
 * Limit pokusů hlídá vstupní bod (recepce, rozšíření), ne tato třída.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\VoucherView;

final readonly class LookupVoucher {

	public function __construct(
		private VoucherLocator $locator,
		private RedemptionRepository $redemptions,
		private Clock $clock,
	) {}

	/**
	 * @param string $code Kód.
	 */
	public function handle( string $code ): VoucherView {
		$voucher = $this->locator->by_code( $code );
		return VoucherView::of( $voucher, $this->redemptions->balance( $voucher ), $this->clock->today() );
	}
}

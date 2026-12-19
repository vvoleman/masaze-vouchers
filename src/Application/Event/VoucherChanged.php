<?php
/**
 * Oznámení o změně poukazu. Posílá se až po potvrzení transakce,
 * takže posluchač nikdy neuvidí změnu, která se pak vrátila.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Event;

use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\RedemptionView;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\VoucherChange;

final readonly class VoucherChanged {

	/**
	 * @param EventType              $type       Co se stalo.
	 * @param VoucherView            $voucher    Poukaz po změně.
	 * @param RedemptionView|null    $redemption Související čerpání.
	 * @param RedemptionContext|null $context    Kdo a odkud.
	 * @param list<VoucherChange>    $changes    Změněná pole (u úpravy).
	 */
	public function __construct(
		public EventType $type,
		public VoucherView $voucher,
		public ?RedemptionView $redemption = null,
		public ?RedemptionContext $context = null,
		public array $changes = array(),
	) {}
}

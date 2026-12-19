<?php
/**
 * Uložený stav poukazu. Vyčerpaný a propadlý se neukládají, počítají se (VoucherState).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

enum VoucherStatus: string {

	case Active    = 'active';
	case Cancelled = 'cancelled';
}

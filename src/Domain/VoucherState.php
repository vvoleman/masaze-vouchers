<?php
/**
 * Stav poukazu, jak ho vidí obsluha: spočítaný z uloženého stavu, vstupů a data platnosti.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

enum VoucherState: string {

	case Valid     = 'valid';
	case Exhausted = 'exhausted';
	case Expired   = 'expired';
	case Cancelled = 'cancelled';
}

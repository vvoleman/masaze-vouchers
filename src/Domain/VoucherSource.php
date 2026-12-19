<?php
/**
 * Odkud poukaz vznikl.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

enum VoucherSource: string {

	case Order  = 'order';
	case Manual = 'manual';
	case Legacy = 'legacy';
}

<?php
/**
 * Typ poukazu: dárkový poukaz (1 vstup) nebo permanentka (N vstupů).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

enum VoucherType: string {

	case Voucher = 'voucher';
	case Pass    = 'pass';
}

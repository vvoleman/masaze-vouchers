<?php
/**
 * Řazení seznamu poukazů.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Query;

enum VoucherSort: string {

	case Issued  = 'issued';
	case Expires = 'expires';
	case Code    = 'code';
}

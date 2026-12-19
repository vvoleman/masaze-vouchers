<?php
/**
 * Poukaz je zrušený.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class VoucherCancelled extends VoucherException {

	public static function create(): self {
		return new self( 'The voucher has been cancelled.' );
	}
}

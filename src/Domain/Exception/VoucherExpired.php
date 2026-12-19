<?php
/**
 * Poukaz je po datu platnosti.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class VoucherExpired extends VoucherException {

	public static function create(): self {
		return new self( 'The voucher has expired.' );
	}
}

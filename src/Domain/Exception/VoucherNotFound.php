<?php
/**
 * Poukaz s daným kódem nebo ID neexistuje.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class VoucherNotFound extends VoucherException {

	public static function create(): self {
		return new self( 'Voucher not found.' );
	}
}

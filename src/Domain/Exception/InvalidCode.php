<?php
/**
 * Zadaný text nemůže být kód poukazu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class InvalidCode extends VoucherException {

	public static function malformed(): self {
		return new self( 'The voucher code is malformed.' );
	}
}

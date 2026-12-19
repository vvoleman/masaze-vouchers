<?php
/**
 * Čerpání nebo blokace s daným ID neexistuje.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class RedemptionNotFound extends VoucherException {

	public static function create(): self {
		return new self( 'Redemption not found.' );
	}
}

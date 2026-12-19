<?php
/**
 * Čerpání nebo blokace je ve stavu, ze kterého požadovaný přechod nejde.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class InvalidTransition extends VoucherException {

	public static function from( string $from, string $to ): self {
		return new self( sprintf( 'Cannot change a redemption from "%s" to "%s".', $from, $to ) );
	}
}

<?php
/**
 * Idempotentní klíč už byl použit pro jinou operaci.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class IdempotencyConflict extends VoucherException {

	public static function create(): self {
		return new self( 'The idempotency key was already used with different parameters.' );
	}
}

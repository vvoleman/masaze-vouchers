<?php
/**
 * Porušení unikátního indexu (DuplicateIdempotencyKey).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use RuntimeException;

final class DuplicateIdempotencyKey extends RuntimeException {
}

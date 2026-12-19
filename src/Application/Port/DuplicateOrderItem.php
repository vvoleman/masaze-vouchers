<?php
/**
 * Porušení unikátního indexu (DuplicateOrderItem).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use RuntimeException;

final class DuplicateOrderItem extends RuntimeException {
}

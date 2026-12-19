<?php
/**
 * Porušení unikátního indexu (DuplicateCode).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use RuntimeException;

final class DuplicateCode extends RuntimeException {
}

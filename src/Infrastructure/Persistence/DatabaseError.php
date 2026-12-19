<?php
/**
 * Chyba databáze. Zpráva jde jen do logu, nikdy na výstup.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

use RuntimeException;

class DatabaseError extends RuntimeException {
}

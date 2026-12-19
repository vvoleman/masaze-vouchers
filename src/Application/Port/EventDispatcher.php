<?php
/**
 * Oznamuje změny poukazů ostatnímu kódu (ve WordPressu akce vvoleman_vouchers/*).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Application\Event\VoucherChanged;

interface EventDispatcher {

	public function dispatch( VoucherChanged $event ): void;
}

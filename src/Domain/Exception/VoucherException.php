<?php
/**
 * Společný předek chyb domény poukazů. Zprávy jsou anglicky pro logy, administrace je překládá podle třídy.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

use DomainException;

abstract class VoucherException extends DomainException {
}

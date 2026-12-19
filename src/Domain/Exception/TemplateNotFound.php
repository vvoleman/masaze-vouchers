<?php
/**
 * Šablona nebo revize neexistuje.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class TemplateNotFound extends VoucherException {

	public static function id( int $id ): self {
		return new self( sprintf( 'Template %d does not exist.', $id ) );
	}
}

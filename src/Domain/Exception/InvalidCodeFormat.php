<?php
/**
 * Formát kódu v nastavení nejde přečíst.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class InvalidCodeFormat extends VoucherException {

	public static function because( string $reason ): self {
		return new self( $reason );
	}
}

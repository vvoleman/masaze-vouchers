<?php
/**
 * Hodnota mimo povolený rozsah (počet vstupů, délka textu apod.).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class InvalidValue extends VoucherException {

	public static function because( string $reason ): self {
		return new self( $reason );
	}

	public static function too_long( int $max ): self {
		return new self( sprintf( 'Text is longer than %d characters.', $max ) );
	}
}

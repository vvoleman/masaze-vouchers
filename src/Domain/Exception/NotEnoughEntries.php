<?php
/**
 * Poukaz nemá dost volných vstupů.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class NotEnoughEntries extends VoucherException {

	private function __construct( string $message, public readonly int $remaining, public readonly int $requested ) {
		parent::__construct( $message );
	}

	public static function of( int $remaining, int $requested ): self {
		return new self( sprintf( 'Requested %d entries, only %d remaining.', $requested, $remaining ), $remaining, $requested );
	}
}

<?php
/**
 * Šablonu nejde smazat, protože ji používá poukaz, produkt nebo nastavení.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Exception;

final class TemplateInUse extends VoucherException {

	/** @var list<string> */
	public array $used_by = array();

	/**
	 * @param list<string> $used_by Kde se používá.
	 */
	public static function by( array $used_by ): self {
		$e          = new self( 'Template is in use: ' . implode( ', ', $used_by ) );
		$e->used_by = $used_by;
		return $e;
	}
}

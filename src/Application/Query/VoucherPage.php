<?php
/**
 * Jedna stránka výsledků hledání.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Query;

use Vvoleman\Vouchers\Application\VoucherView;

final readonly class VoucherPage {

	/**
	 * @param list<VoucherView> $items Poukazy na stránce.
	 * @param int               $total Počet všech nalezených.
	 */
	public function __construct( public array $items, public int $total ) {}
}

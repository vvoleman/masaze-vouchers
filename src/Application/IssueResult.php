<?php
/**
 * Výsledek vystavení za objednávku: nově vystavené a dříve vystavené poukazy.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

final readonly class IssueResult {

	/**
	 * @param list<VoucherView> $issued   Vystavené teď.
	 * @param list<VoucherView> $existing Vystavené dřív.
	 */
	public function __construct( public array $issued, public array $existing ) {}

	/**
	 * @return list<VoucherView>
	 */
	public function all(): array {
		return array_merge( $this->existing, $this->issued );
	}
}

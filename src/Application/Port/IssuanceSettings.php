<?php
/**
 * Nastavení vystavování poukazů.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Domain\Code\CodeFormat;
use Vvoleman\Vouchers\Domain\Validity;

interface IssuanceSettings {

	public function code_format(): CodeFormat;

	public function default_validity(): Validity;

	public function default_template_id(): ?int;

	/**
	 * Stavy objednávky (bez prefixu wc-), které znamenají „zaplaceno“.
	 *
	 * @return list<string>
	 */
	public function paid_statuses(): array;
}

<?php
/**
 * Čerpání s kódem a službou poukazu (pro export).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Query;

use Vvoleman\Vouchers\Application\RedemptionView;

final readonly class RedemptionRow {

	public function __construct(
		public RedemptionView $redemption,
		public string $code,
		public string $type,
		public string $service_name,
		public string $service_variant,
		public string $recipient,
	) {}
}

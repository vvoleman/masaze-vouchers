<?php
/**
 * Smí se poukazy objednávky právě teď vystavit a odeslat? Úloha na pozadí běží až po změně stavu
 * a mezitím mohl zákazník odstoupit nebo obchod objednávku zrušit.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

use Vvoleman\Vouchers\Application\Port\IssuanceSettings;
use Vvoleman\Vouchers\Application\Port\OrderGateway;

final readonly class OrderReadiness {

	public function __construct( private OrderGateway $orders, private IssuanceSettings $settings ) {}

	/**
	 * @phpstan-impure Stav objednávky se mezi voláními může změnit.
	 *
	 * @param int $order_id Objednávka.
	 */
	public function is_paid( int $order_id ): bool {
		return in_array( $this->orders->status( $order_id ), $this->settings->paid_statuses(), true );
	}
}

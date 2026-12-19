<?php
/**
 * Oznámení změn přes akce WordPressu: vvoleman_vouchers/issued, /redeemed, /held, /hold_extended,
 * /released, /redemption_reverted, /cancelled, /updated … Parametr je neměnný VoucherChanged.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\WordPress;

use Vvoleman\Vouchers\Application\Event\VoucherChanged;
use Vvoleman\Vouchers\Application\Port\EventDispatcher;

final class HookDispatcher implements EventDispatcher {

	public const PREFIX = 'vvoleman_vouchers/';

	public function dispatch( VoucherChanged $event ): void {
		/**
		 * Poukaz se změnil. Volá se až po potvrzení transakce.
		 *
		 * @param VoucherChanged $event Co se stalo, poukaz, čerpání a kontext.
		 */
		do_action( self::PREFIX . $event->type->value, $event ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- PREFIX je vvoleman_vouchers/.
	}
}

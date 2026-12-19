<?php
/**
 * Stav záznamu čerpání. Blokace (held) se buď načerpá, nebo uvolní; načerpání jde stornovat.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

enum RedemptionState: string {

	case Held     = 'held';
	case Consumed = 'consumed';
	case Released = 'released';
	case Reverted = 'reverted';

	// phpcs:disable PHPCompatibility -- metoda enumu, sniff PHPCompatibility enumy nezná.
	public function can_become( self $target ): bool {
		return match ( $this ) {
			self::Held     => self::Consumed === $target || self::Released === $target,
			self::Consumed => self::Reverted === $target,
			default        => false,
		};
	}
	// phpcs:enable
}

<?php
/**
 * Druh záznamu v historii poukazu. Hodnota je zároveň koncovka akce vvoleman_vouchers/….
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

use Vvoleman\Vouchers\Domain\Redemption;

enum EventType: string {

	case Issued             = 'issued';
	case Emailed            = 'emailed';
	case Redeemed           = 'redeemed';
	case RedemptionReverted = 'redemption_reverted';
	case Held               = 'held';
	case HoldExtended       = 'hold_extended';
	case Released           = 'released';
	case Cancelled          = 'cancelled';
	case Updated            = 'updated';
	case PdfDownloaded      = 'pdf_downloaded';
	case Imported           = 'imported';
	case Blocked            = 'blocked';
	case Unblocked          = 'unblocked';

	// phpcs:disable PHPCompatibility -- metoda enumu, sniff PHPCompatibility enumy nezná.
	/**
	 * Uvolnění blokace: rezervace, nebo odstoupení od smlouvy.
	 *
	 * @param Redemption $hold Blokace před uvolněním nebo po něm.
	 */
	public static function release_of( Redemption $hold ): self {
		return $hold->is_from_withdrawal() ? self::Unblocked : self::Released;
	}
	// phpcs:enable
}

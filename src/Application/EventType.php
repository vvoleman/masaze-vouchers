<?php
/**
 * Druh záznamu v historii poukazu. Hodnota je zároveň koncovka akce vvoleman_vouchers/….
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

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
}

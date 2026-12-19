<?php
/**
 * Požadovaná úprava údajů poukazu v administraci. Null = hodnota se nemění.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

final readonly class VoucherEdit {

	public function __construct(
		public ?Recipient $recipient = null,
		public ?CalendarDate $expires_on = null,
		public ?ServiceSnapshot $service = null,
	) {}
}

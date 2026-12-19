<?php
/**
 * Údaje obchodu (název, kontakty, odkaz na rezervace).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

final readonly class ShopDetails {

	public function __construct(
		public string $name,
		public string $web = '',
		public string $phone = '',
		public string $email = '',
		public string $address = '',
		public string $booking_url = '',
	) {}
}

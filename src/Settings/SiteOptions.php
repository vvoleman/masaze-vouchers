<?php
/**
 * Volby z nastavení, které se týkají webu a obchodu (údaje na poukazu, odkaz na rezervace,
 * pokladna, data). Výchozí hodnoty odpovídají zadání.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Settings;

use Vvoleman\Vouchers\Domain\BookingLink;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final class SiteOptions {

	public const SHOP_FIELDS    = array( 'name', 'phone', 'email', 'address', 'web' );
	public const SHOP_PREFIX    = 'vvoleman_vouchers_shop_';
	public const BOOKING_PATH   = 'vvoleman_vouchers_booking_path';
	public const BOOKING_TARGET = 'vvoleman_vouchers_booking_target';
	public const HIDE_ADDRESS   = 'vvoleman_vouchers_hide_address';
	public const RECIPIENT      = 'vvoleman_vouchers_recipient_field';
	public const QR_PAYMENT     = 'vvoleman_vouchers_qr_payment';
	public const DELETE_DATA    = 'vvoleman_vouchers_delete_data';

	/**
	 * Údaj obchodu zadaný v nastavení ('' = převezme se z vvoleman-core nebo WordPressu).
	 *
	 * @param string $field Jeden ze SHOP_FIELDS.
	 */
	public function shop( string $field ): string {
		return trim( (string) get_option( self::SHOP_PREFIX . $field, '' ) );
	}

	public function booking(): BookingLink {
		try {
			return BookingLink::of( (string) get_option( self::BOOKING_PATH, '' ), (string) get_option( self::BOOKING_TARGET, '' ) );
		} catch ( InvalidValue ) {
			return BookingLink::of( '', '' );
		}
	}

	public function hide_address(): bool {
		return self::flag( self::HIDE_ADDRESS, true );
	}

	public function recipient_field(): bool {
		return self::flag( self::RECIPIENT, true );
	}

	public function qr_payment(): bool {
		return self::flag( self::QR_PAYMENT, true );
	}

	public function delete_data(): bool {
		return self::flag( self::DELETE_DATA, false );
	}

	private static function flag( string $option, bool $fallback ): bool {
		return 'yes' === get_option( $option, $fallback ? 'yes' : 'no' );
	}
}

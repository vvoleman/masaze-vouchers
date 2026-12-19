<?php
/**
 * Vstupní bod pluginu.
 *
 * @package AnnaLou\Vouchers
 */

declare(strict_types=1);

namespace AnnaLou\Vouchers;

final class Plugin {

	private static bool $booted = false;

	public static function boot(): void {
		if ( self::$booted || ! class_exists( \WooCommerce::class ) ) {
			return;
		}
		self::$booted = true;

		// Moduly (generování poukazů, PDF, e-maily, admin) se zaregistrují tady v kroku 4.
	}
}

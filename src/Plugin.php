<?php
/**
 * Composition root: sestaví služby pluginu a napojí je na WordPress.
 *
 * @package AnnaLou\Vouchers
 */

declare(strict_types=1);

namespace AnnaLou\Vouchers;

use AnnaLou\Vouchers\Blocks\VoucherPreview;
use AnnaLou\Vouchers\Cart\RecipientField;
use AnnaLou\Vouchers\Contracts\Hookable;

final class Plugin {

	private static bool $booted = false;

	public static function boot(): void {
		if ( self::$booted || ! class_exists( \WooCommerce::class ) ) {
			return;
		}
		self::$booted = true;

		$dir = dirname( FILE );

		/** @var list<Hookable> $services */
		$services = array(
			new RecipientField(),
			new VoucherPreview( $dir . '/blocks/preview', $dir . '/views/voucher-preview.php' ),
			// Generování poukazů, PDF, e-maily a administrace přibudou v dalších krocích.
		);

		foreach ( $services as $service ) {
			$service->register();
		}
	}
}

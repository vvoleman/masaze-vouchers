<?php
/**
 * Composition root: sestaví služby pluginu a napojí je na WordPress.
 *
 * @package AnnaLou\Vouchers
 */

declare(strict_types=1);

namespace AnnaLou\Vouchers;

use AnnaLou\Vouchers\Blocks\OrderPayment;
use AnnaLou\Vouchers\Blocks\VoucherPreview;
use AnnaLou\Vouchers\Cart\RecipientField;
use AnnaLou\Vouchers\Checkout\BillingWithoutAddress;
use AnnaLou\Vouchers\Contracts\Hookable;
use AnnaLou\Vouchers\Settings\VoucherSettings;
use LogicException;

final class Plugin {

	private static ?VoucherSettings $settings = null;

	public static function boot(): void {
		if ( null !== self::$settings || ! class_exists( \WooCommerce::class ) ) {
			return;
		}
		self::$settings = new VoucherSettings();

		$dir = dirname( FILE );

		/** @var list<Hookable> $services */
		$services = array(
			self::$settings,
			new RecipientField(),
			new BillingWithoutAddress(),
			new VoucherPreview( self::$settings, $dir . '/blocks/preview', $dir . '/views/voucher-preview.php' ),
			new OrderPayment( $dir . '/blocks/order-payment', $dir . '/views/order-payment.php' ),
			// Generování poukazů, PDF, e-maily a administrace přibudou v dalších krocích.
		);

		foreach ( $services as $service ) {
			$service->register();
		}
	}

	public static function settings(): VoucherSettings {
		return self::$settings ?? throw new LogicException( 'Plugin annalou-vouchers ještě není spuštěný.' );
	}
}

<?php
/**
 * Composition root: sestaví služby pluginu a napojí je na WordPress.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers;

use Vvoleman\Vouchers\Blocks\OrderPayment;
use Vvoleman\Vouchers\Blocks\VoucherPreview;
use Vvoleman\Vouchers\Cart\RecipientField;
use Vvoleman\Vouchers\Checkout\BillingWithoutAddress;
use Vvoleman\Vouchers\Compatibility\LegacyPlugin;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\I18n\Translations;
use Vvoleman\Vouchers\Settings\VoucherSettings;
use LogicException;

final class Plugin {

	private static ?VoucherSettings $settings = null;

	public static function boot(): void {
		if ( null !== self::$settings || ! class_exists( \WooCommerce::class ) ) {
			return;
		}
		$legacy = LegacyPlugin::active_in_wordpress( plugin_basename( FILE ) );
		if ( null !== $legacy ) {
			LegacyPlugin::notice( $legacy );
			return;
		}
		self::$settings = new VoucherSettings();

		$dir = dirname( FILE );

		/** @var list<Hookable> $services */
		$services = array(
			new Translations( $dir . '/languages', dirname( plugin_basename( FILE ) ) . '/languages' ),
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
		return self::$settings ?? throw new LogicException( 'Plugin vvoleman-vouchers has not booted yet.' );
	}
}

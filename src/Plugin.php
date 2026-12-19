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
use Vvoleman\Vouchers\Infrastructure\Persistence\DatabaseTransaction;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbEventLog;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbRedemptionRepository;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbVoucherRepository;
use Vvoleman\Vouchers\Infrastructure\Persistence\WpdbDatabase;
use Vvoleman\Vouchers\Infrastructure\WordPress\ExpiredHoldsJob;
use Vvoleman\Vouchers\Infrastructure\WordPress\HookDispatcher;
use Vvoleman\Vouchers\Infrastructure\WordPress\Installer;
use Vvoleman\Vouchers\Infrastructure\WordPress\WordPressClock;
use Vvoleman\Vouchers\Settings\IssuanceOptions;
use Vvoleman\Vouchers\Settings\VoucherSettings;
use Vvoleman\Vouchers\WooCommerce\CartLimit;
use Vvoleman\Vouchers\WooCommerce\OrderVouchers;
use Vvoleman\Vouchers\WooCommerce\ProductVoucherFields;
use Vvoleman\Vouchers\WooCommerce\WcOrderGateway;
use Vvoleman\Vouchers\WooCommerce\WcProductCatalog;
use LogicException;

final class Plugin {

	private static ?VoucherSettings $settings = null;

	private static ?Container $container = null;

	public static function boot(): void {
		if ( null !== self::$settings || ! class_exists( \WooCommerce::class ) ) {
			return;
		}
		$legacy = LegacyPlugin::active_in_wordpress( plugin_basename( FILE ) );
		if ( null !== $legacy ) {
			LegacyPlugin::notice( $legacy );
			return;
		}
		self::$settings  = new VoucherSettings();
		$options         = new IssuanceOptions();
		self::$container = self::build_container( $options );
		$container       = self::$container;

		$dir = dirname( FILE );

		/** @var list<Hookable> $services */
		$services = array(
			new Translations( $dir . '/languages', dirname( plugin_basename( FILE ) ) . '/languages' ),
			self::$settings,
			new RecipientField(),
			new BillingWithoutAddress(),
			new VoucherPreview( self::$settings, $dir . '/blocks/preview', $dir . '/views/voucher-preview.php' ),
			new OrderPayment( $dir . '/blocks/order-payment', $dir . '/views/order-payment.php' ),
			new Installer( self::wpdb() ),
			new ExpiredHoldsJob( $container->release_expired ),
			new ProductVoucherFields(),
			new CartLimit( $container->catalog, $options ),
			new OrderVouchers( $container->issue, $container->cancel_order, $container->orders, $container->catalog, $options ),
			// PDF, e-maily a administrace přibudou v dalších krocích.
		);

		foreach ( $services as $service ) {
			$service->register();
		}
	}

	/**
	 * Aktivace pluginu: vytvoří tabulky.
	 */
	public static function activate(): void {
		( new Installer( self::wpdb() ) )->install();
	}

	/**
	 * Deaktivace: zruší naplánované úlohy. Data zůstávají (účetní záznamy).
	 */
	public static function deactivate(): void {
		ExpiredHoldsJob::unschedule();
	}

	public static function container(): Container {
		return self::$container ?? throw new LogicException( 'Plugin vvoleman-vouchers has not booted yet.' );
	}

	private static function build_container( IssuanceOptions $options ): Container {
		$db = new WpdbDatabase( self::wpdb() );
		return new Container(
			new DbVoucherRepository( $db ),
			new DbRedemptionRepository( $db ),
			new DbEventLog( $db ),
			new DatabaseTransaction( $db ),
			new HookDispatcher(),
			new WordPressClock(),
			new WcOrderGateway(),
			new WcProductCatalog(),
			$options,
		);
	}

	private static function wpdb(): \wpdb {
		global $wpdb;
		return $wpdb;
	}

	public static function settings(): VoucherSettings {
		return self::$settings ?? throw new LogicException( 'Plugin vvoleman-vouchers has not booted yet.' );
	}
}

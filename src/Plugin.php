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
use Vvoleman\Vouchers\Application\Withdrawal\NoWithdrawals;
use Vvoleman\Vouchers\Integration\Vendidero\VendideroTranslations;
use Vvoleman\Vouchers\Integration\Vendidero\VendideroWithdrawals;
use Vvoleman\Vouchers\Integration\Vendidero\WithdrawalEmailNotice;
use Vvoleman\Vouchers\Integration\Vendidero\WithdrawalMessages;
use Vvoleman\Vouchers\Integration\Vendidero\WithdrawalRules;
use Vvoleman\Vouchers\Integration\Vendidero\WithdrawalSync;
use Vvoleman\Vouchers\Infrastructure\Persistence\DatabaseTransaction;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbEventLog;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbRedemptionRepository;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbVoucherRepository;
use Vvoleman\Vouchers\Infrastructure\Persistence\WpdbDatabase;
use Vvoleman\Vouchers\Infrastructure\WordPress\ExpiredHoldsJob;
use Vvoleman\Vouchers\Infrastructure\WordPress\HookDispatcher;
use Vvoleman\Vouchers\Infrastructure\WordPress\Installer;
use Vvoleman\Vouchers\Infrastructure\WordPress\WordPressClock;
use Vvoleman\Vouchers\Admin\TemplatesPage;
use Vvoleman\Vouchers\Admin\VouchersPage;
use Vvoleman\Vouchers\Admin\Dashboard\Dashboard;
use Vvoleman\Vouchers\Admin\Dashboard\DashboardRest;
use Vvoleman\Vouchers\Admin\Dashboard\CheckVoucherWidget;
use Vvoleman\Vouchers\Admin\Dashboard\IssueVoucherWidget;
use Vvoleman\Vouchers\Application\UndoWindow;
use Vvoleman\Vouchers\Admin\ExportPage;
use Vvoleman\Vouchers\Admin\OrderBox;
use Vvoleman\Vouchers\WooCommerce\ManualSale;
use Vvoleman\Vouchers\Application\Throttle;
use Vvoleman\Vouchers\Infrastructure\WordPress\TransientCounter;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbVoucherSearch;
use Vvoleman\Vouchers\Admin\TemplatesRest;
use Vvoleman\Vouchers\Application\Document\BuiltInTemplate;
use Vvoleman\Vouchers\Application\Port\FontLibrary;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Infrastructure\Pdf\BundledFonts;
use Vvoleman\Vouchers\Infrastructure\Pdf\DompdfRenderer;
use Vvoleman\Vouchers\Infrastructure\Pdf\FontCollection;
use Vvoleman\Vouchers\Infrastructure\Pdf\LazyRenderer;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbTemplateRepository;
use Vvoleman\Vouchers\Infrastructure\WordPress\CustomFonts;
use Vvoleman\Vouchers\Infrastructure\WordPress\Storage;
use Vvoleman\Vouchers\Infrastructure\WordPress\WpFormats;
use Vvoleman\Vouchers\Infrastructure\WordPress\WpImageSource;
use Vvoleman\Vouchers\Infrastructure\Pdf\TtfGlyphMetrics;
use Vvoleman\Vouchers\Infrastructure\WordPress\WpShopProfile;
use Vvoleman\Vouchers\Settings\IssuanceOptions;
use Vvoleman\Vouchers\Settings\SiteOptions;
use Vvoleman\Vouchers\Infrastructure\WordPress\BookingRedirect;
use Vvoleman\Vouchers\WooCommerce\Email\Emails;
use Vvoleman\Vouchers\WooCommerce\Email\WcVoucherMailer;
use Vvoleman\Vouchers\WooCommerce\WcTemplateUsage;
use Vvoleman\Vouchers\Settings\VoucherSettings;
use Vvoleman\Vouchers\WooCommerce\CartLimit;
use Vvoleman\Vouchers\WooCommerce\OrderVouchers;
use Vvoleman\Vouchers\WooCommerce\ProductVoucherFields;
use Vvoleman\Vouchers\WooCommerce\ShopHolidays;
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
		$options         = new IssuanceOptions();
		$site            = new SiteOptions();
		$fonts           = self::fonts();
		self::$container = self::build_container( $options, $site, $fonts );
		$container       = self::$container;
		$templates       = $container->ports->templates;
		self::$settings  = new VoucherSettings( $templates );

		$dir            = dirname( FILE );
		$order_vouchers = new OrderVouchers( $container->issue, $container->cancel_order, $container->ports->orders, $container->ports->catalog, $options, $container->send, $container->readiness );
		$manual_sale    = new ManualSale( $container->ports->catalog, $order_vouchers );
		$undo           = new UndoWindow( $container->ports->clock );
		$check          = new CheckVoucherWidget( $undo );
		$issue          = new IssueVoucherWidget( $manual_sale );

		/** @var list<Hookable> $services */
		$services = array(
			new Translations( $dir . '/languages', dirname( plugin_basename( FILE ) ) . '/languages' ),
			self::$settings,
			new VoucherPreview( self::$settings, $dir . '/blocks/preview', $dir . '/views/voucher-preview.php' ),
			new OrderPayment( $dir . '/blocks/order-payment', $dir . '/views/order-payment.php', $site->qr_payment() ),
			new BookingRedirect( $site ),
			new Installer( self::wpdb() ),
			new ExpiredHoldsJob( $container->release_expired ),
			new ProductVoucherFields( $templates ),
			new CartLimit( $container->ports->catalog, $options ),
			$order_vouchers,
			$manual_sale,
			new Emails( $dir . '/templates/' ),
			new TemplatesRest( $container, $fonts ),
			new DashboardRest(
				$container,
				$manual_sale,
				new Throttle( new TransientCounter(), 'lookup', 20, 10 * MINUTE_IN_SECONDS ),
				$undo,
				$check,
				$issue,
			),
			// I mimo administraci: přesměrování recepce po přihlášení (wp-login.php).
			new Dashboard( $check, $issue, FILE ),
		);

		if ( $site->recipient_field() ) {
			$services[] = new RecipientField();
		}
		if ( $site->hide_address() ) {
			$services[] = new BillingWithoutAddress();
		}
		if ( VendideroWithdrawals::is_available() ) {
			$messages   = new WithdrawalMessages( $container->withdrawal_period, $container->ports->formats );
			$services[] = new VendideroTranslations( $dir . '/languages/vendidero/' );
			$services[] = new WithdrawalRules( $container->ports->orders, $container->ports->catalog );
			$services[] = new WithdrawalSync( $container->apply_withdrawals, $container->ports->orders, $order_vouchers, $messages );
			$services[] = new WithdrawalEmailNotice( $container->apply_withdrawals, $messages );
		}
		if ( is_admin() ) {
			$services[] = new OrderBox( $container, $order_vouchers );
			$search     = new DbVoucherSearch( new WpdbDatabase( self::wpdb() ) );
			$services[] = new VouchersPage( $container, $search, FILE );
			$services[] = new ExportPage( $search, $container->ports->clock );
			$services[] = new TemplatesPage( $container, $fonts, new CustomFonts(), new TtfGlyphMetrics( $fonts ), FILE );
		}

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

	private static function fonts(): FontLibrary {
		$dir = dirname( FILE );
		return new FontCollection( new BundledFonts( $dir . '/assets/fonts', $dir . '/vendor/dompdf/dompdf/lib/fonts' ), new CustomFonts() );
	}

	private static function build_container( IssuanceOptions $options, SiteOptions $site, FontLibrary $fonts ): Container {
		$db      = new WpdbDatabase( self::wpdb() );
		$formats = new WpFormats();
		return new Container(
			new Ports(
				new DbVoucherRepository( $db ),
				new DbRedemptionRepository( $db ),
				new DbEventLog( $db ),
				new DatabaseTransaction( $db ),
				new HookDispatcher(),
				new WordPressClock(),
				new WcOrderGateway(),
				new WcProductCatalog(),
				$options,
				new DbTemplateRepository( $db ),
				new WcTemplateUsage( $options ),
				new LazyRenderer( static fn(): DompdfRenderer => new DompdfRenderer( $fonts, new WpImageSource(), new TtfGlyphMetrics( $fonts ), Storage::dir( 'cache' ) ) ),
				new WpShopProfile( $site ),
				$formats,
				new WcVoucherMailer( $formats ),
				VendideroWithdrawals::is_available() ? new VendideroWithdrawals() : new NoWithdrawals(),
				new ShopHolidays(),
			),
			static fn(): TemplateDefinition => BuiltInTemplate::definition(
				__( 'Gift voucher', 'vvoleman-vouchers' ),
				/* translators: {recipient} is a placeholder, keep it. */
				__( 'for {recipient}', 'vvoleman-vouchers' ),
				/* translators: {valid_until} is a placeholder, keep it. */
				__( 'Valid until {valid_until}', 'vvoleman-vouchers' ),
				__( 'Voucher code', 'vvoleman-vouchers' ),
			),
			static fn(): string => _x( 'voucher', 'PDF file name', 'vvoleman-vouchers' ),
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

<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use DateTimeImmutable;
use DateTimeZone;
use Vvoleman\Vouchers\Api\VoucherApi;
use Vvoleman\Vouchers\Application\Document\BuiltInTemplate;
use Vvoleman\Vouchers\Container;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Ports;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Application\UseCase\CancelOrderVouchers;
use Vvoleman\Vouchers\Application\UseCase\ChangeRedemption;
use Vvoleman\Vouchers\Application\UseCase\IssueVouchersForOrder;
use Vvoleman\Vouchers\Application\UseCase\LookupVoucher;
use Vvoleman\Vouchers\Application\UseCase\ManageVoucher;
use Vvoleman\Vouchers\Application\UseCase\ReleaseExpiredHolds;
use Vvoleman\Vouchers\Application\UseCase\TakeEntries;
use Vvoleman\Vouchers\Application\UseCase\VoucherLocator;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\Code\VoucherCode;
use Vvoleman\Vouchers\Domain\Money;
use Vvoleman\Vouchers\Domain\Recipient;
use Vvoleman\Vouchers\Domain\ServiceSnapshot;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherSource;
use Vvoleman\Vouchers\Domain\VoucherStatus;
use Vvoleman\Vouchers\Domain\VoucherType;

/**
 * Sestaví aplikační vrstvu nad paměťovými implementacemi rozhraní.
 */
final class Fixture {

	public FrozenClock $clock;
	public InMemoryVoucherRepository $vouchers;
	public InMemoryRedemptionRepository $redemptions;
	public InMemoryEventLog $log;
	public RecordingDispatcher $dispatcher;
	public SnapshotTransaction $transaction;
	public UnitOfWork $work;
	public VoucherLocator $locator;
	public TakeEntries $take;
	public ChangeRedemption $change;
	public ManageVoucher $manage;
	public ReleaseExpiredHolds $expired;
	public VoucherApi $api;
	public FakeOrderGateway $orders;
	public FakeProductCatalog $catalog;
	public FixedIssuanceSettings $issuance;
	public IssueVouchersForOrder $issue;
	public CancelOrderVouchers $cancel_order;
	public InMemoryTemplateRepository $templates;
	public FakeTemplateUsage $template_usage;
	public FakeRenderer $renderer;
	public RecordingMailer $mailer;
	public InMemoryWithdrawals $withdrawals;
	public FixedHolidays $holidays;
	public Container $container;

	public function __construct() {
		$this->clock          = new FrozenClock();
		$this->vouchers       = new InMemoryVoucherRepository();
		$this->redemptions    = new InMemoryRedemptionRepository();
		$this->log            = new InMemoryEventLog();
		$this->dispatcher     = new RecordingDispatcher();
		$this->transaction    = new SnapshotTransaction( $this->vouchers, $this->redemptions, $this->log );
		$this->orders         = new FakeOrderGateway();
		$this->catalog        = new FakeProductCatalog();
		$this->issuance       = new FixedIssuanceSettings();
		$this->templates      = new InMemoryTemplateRepository();
		$this->template_usage = new FakeTemplateUsage();
		$this->renderer       = new FakeRenderer();
		$this->mailer         = new RecordingMailer();
		$this->withdrawals    = new InMemoryWithdrawals();
		$this->holidays       = new FixedHolidays();

		$this->container = new Container(
			new Ports(
				$this->vouchers,
				$this->redemptions,
				$this->log,
				$this->transaction,
				$this->dispatcher,
				$this->clock,
				$this->orders,
				$this->catalog,
				$this->issuance,
				$this->templates,
				$this->template_usage,
				$this->renderer,
				new FixedShopProfile(),
				new PlainFormats(),
				$this->mailer,
				$this->withdrawals,
				$this->holidays,
			),
			self::built_in( ... ),
			static fn(): string => 'Poukaz',
		);
		$c = $this->container;

		$this->work         = $c->work;
		$this->locator      = $c->locator;
		$this->take         = $c->take;
		$this->change       = $c->change;
		$this->manage       = $c->manage;
		$this->expired      = $c->release_expired;
		$this->api          = $c->api;
		$this->issue        = $c->issue;
		$this->cancel_order = $c->cancel_order;
	}

	public static function built_in(): TemplateDefinition {
		return BuiltInTemplate::definition( 'Gift voucher', 'for {recipient}', 'Valid until {valid_until}', 'Code' );
	}

	public static function voucher( string $code = 'AB-CDEF-GHJK', int $entries = 1, string $expires_on = '2027-06-15', ?int $id = null ): Voucher {
		return new Voucher(
			$id,
			VoucherCode::from_string( $code ),
			1 === $entries ? VoucherType::Voucher : VoucherType::Pass,
			$entries,
			VoucherStatus::Active,
			new DateTimeImmutable( '2026-06-15 08:00:00', new DateTimeZone( 'UTC' ) ),
			CalendarDate::from_string( $expires_on ),
			ServiceSnapshot::of( 'Thai massage', '60 min' ),
			Recipient::from_input( 'Jana' ),
			Money::of( 129000, 'CZK' ),
			VoucherSource::Order,
			product_id: 10,
			variation_id: 11,
		);
	}

	public function add_voucher( string $code = 'AB-CDEF-GHJK', int $entries = 1, string $expires_on = '2027-06-15' ): Voucher {
		return $this->vouchers->add( self::voucher( $code, $entries, $expires_on ) );
	}

	public function later( string $modifier ): DateTimeImmutable {
		return $this->clock->now()->modify( $modifier );
	}
}

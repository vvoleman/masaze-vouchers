<?php
/**
 * Sestavení služeb (bez DI kontejneru): jedno místo, kde se rozhraní propojí s implementacemi.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers;

use Vvoleman\Vouchers\Api\VoucherApi;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\EventDispatcher;
use Vvoleman\Vouchers\Application\Port\EventLog;
use Vvoleman\Vouchers\Application\Port\IssuanceSettings;
use Vvoleman\Vouchers\Application\Port\OrderGateway;
use Vvoleman\Vouchers\Application\Port\ProductCatalog;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\Port\Transaction;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Application\UseCase\CancelOrderVouchers;
use Vvoleman\Vouchers\Application\UseCase\ChangeRedemption;
use Vvoleman\Vouchers\Application\UseCase\IssueVouchersForOrder;
use Vvoleman\Vouchers\Application\UseCase\LookupVoucher;
use Vvoleman\Vouchers\Application\UseCase\ManageVoucher;
use Vvoleman\Vouchers\Application\UseCase\ReleaseExpiredHolds;
use Vvoleman\Vouchers\Application\UseCase\TakeEntries;
use Vvoleman\Vouchers\Application\UseCase\VoucherLocator;

final class Container {

	public readonly UnitOfWork $work;
	public readonly VoucherLocator $locator;
	public readonly LookupVoucher $lookup;
	public readonly TakeEntries $take;
	public readonly ChangeRedemption $change;
	public readonly ManageVoucher $manage;
	public readonly ReleaseExpiredHolds $release_expired;
	public readonly IssueVouchersForOrder $issue;
	public readonly CancelOrderVouchers $cancel_order;
	public readonly VoucherApi $api;

	public function __construct(
		public readonly VoucherRepository $vouchers,
		public readonly RedemptionRepository $redemptions,
		public readonly EventLog $log,
		public readonly Transaction $transaction,
		public readonly EventDispatcher $dispatcher,
		public readonly Clock $clock,
		public readonly OrderGateway $orders,
		public readonly ProductCatalog $catalog,
		public readonly IssuanceSettings $issuance,
	) {
		$this->work            = new UnitOfWork( $transaction, $log, $dispatcher, $redemptions, $clock );
		$this->locator         = new VoucherLocator( $vouchers );
		$this->lookup          = new LookupVoucher( $this->locator, $redemptions, $clock );
		$this->take            = new TakeEntries( $this->work, $this->locator, $redemptions, $clock );
		$this->change          = new ChangeRedemption( $this->work, $this->locator, $redemptions, $clock );
		$this->manage          = new ManageVoucher( $this->work, $this->locator, $vouchers, $redemptions, $clock );
		$this->release_expired = new ReleaseExpiredHolds( $this->change, $redemptions, $clock );
		$this->issue           = new IssueVouchersForOrder( $this->work, $vouchers, $redemptions, $orders, $catalog, $issuance, $clock );
		$this->cancel_order    = new CancelOrderVouchers( $this->work, $this->locator, $vouchers, $redemptions, $clock );
		$this->api             = new VoucherApi( $this->lookup, $this->take, $this->change );
	}
}

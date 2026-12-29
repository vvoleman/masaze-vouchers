<?php
/**
 * Sestavení služeb (bez DI kontejneru): jedno místo, kde se rozhraní propojí s implementacemi.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers;

use Vvoleman\Vouchers\Api\VoucherApi;
use Vvoleman\Vouchers\Application\Document\TemplateResolver;
use Vvoleman\Vouchers\Application\Document\VoucherDocuments;
use Vvoleman\Vouchers\Application\OrderReadiness;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Application\UseCase\ApplyWithdrawals;
use Vvoleman\Vouchers\Application\UseCase\CancelOrderVouchers;
use Vvoleman\Vouchers\Application\UseCase\ChangeRedemption;
use Vvoleman\Vouchers\Application\UseCase\IssueVouchersForOrder;
use Vvoleman\Vouchers\Application\UseCase\LookupVoucher;
use Vvoleman\Vouchers\Application\UseCase\ManageTemplates;
use Vvoleman\Vouchers\Application\UseCase\ManageVoucher;
use Vvoleman\Vouchers\Application\UseCase\ReleaseExpiredHolds;
use Vvoleman\Vouchers\Application\UseCase\SendOrderVouchers;
use Vvoleman\Vouchers\Application\UseCase\ShowVoucher;
use Vvoleman\Vouchers\Application\UseCase\DownloadVoucher;
use Vvoleman\Vouchers\Application\UseCase\TakeEntries;
use Vvoleman\Vouchers\Application\UseCase\VoucherLocator;
use Vvoleman\Vouchers\Application\Withdrawal\WithdrawalPeriod;
use Vvoleman\Vouchers\Application\Withdrawal\WithdrawalPlanner;
use Closure;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;

final class Container {

	public readonly UnitOfWork $work;
	public readonly VoucherLocator $locator;
	public readonly LookupVoucher $lookup;
	public readonly TakeEntries $take;
	public readonly ChangeRedemption $change;
	public readonly ManageVoucher $manage;
	public readonly ReleaseExpiredHolds $release_expired;
	public readonly TemplateResolver $template_resolver;
	public readonly ManageTemplates $manage_templates;
	public readonly VoucherDocuments $documents;
	public readonly IssueVouchersForOrder $issue;
	public readonly CancelOrderVouchers $cancel_order;
	public readonly SendOrderVouchers $send;
	public readonly ShowVoucher $show;
	public readonly DownloadVoucher $download;
	public readonly ApplyWithdrawals $apply_withdrawals;
	public readonly WithdrawalPeriod $withdrawal_period;
	public readonly OrderReadiness $readiness;
	public readonly VoucherApi $api;

	/**
	 * @param Ports                         $ports        Implementace rozhraní.
	 * @param Closure(): TemplateDefinition $built_in     Šablona, když v administraci žádná není.
	 * @param Closure(): string             $pdf_filename Začátek názvu PDF (v jazyce webu).
	 */
	public function __construct( public readonly Ports $ports, Closure $built_in, Closure $pdf_filename ) {
		$p = $ports;

		$this->work              = new UnitOfWork( $p->transaction, $p->log, $p->dispatcher, $p->redemptions, $p->clock );
		$this->locator           = new VoucherLocator( $p->vouchers );
		$this->lookup            = new LookupVoucher( $this->locator, $p->redemptions, $p->clock );
		$this->take              = new TakeEntries( $this->work, $this->locator, $p->redemptions, $p->clock );
		$this->change            = new ChangeRedemption( $this->work, $this->locator, $p->redemptions, $p->clock );
		$this->manage            = new ManageVoucher( $this->work, $this->locator, $p->vouchers, $p->redemptions, $p->clock );
		$this->release_expired   = new ReleaseExpiredHolds( $this->change, $p->redemptions, $p->clock );
		$this->template_resolver = new TemplateResolver( $p->templates, $p->issuance, $built_in );
		$this->manage_templates  = new ManageTemplates( $p->templates, $p->template_usage, $p->transaction, $p->clock );
		$this->documents         = new VoucherDocuments( $this->template_resolver, $p->renderer, $p->shop, $p->formats, $p->orders, $pdf_filename );
		$withdrawal_planner      = new WithdrawalPlanner( $p->withdrawals, $p->orders, $p->redemptions );
		$this->issue             = new IssueVouchersForOrder( $this->work, $p->vouchers, $p->redemptions, $p->orders, $p->catalog, $p->issuance, $this->template_resolver, $p->clock, $withdrawal_planner );
		$this->cancel_order      = new CancelOrderVouchers( $this->work, $this->locator, $p->vouchers, $p->redemptions, $p->clock, $withdrawal_planner );
		$this->send              = new SendOrderVouchers( $this->work, $p->vouchers, $this->documents, $p->mailer, $withdrawal_planner, $p->log );
		$this->apply_withdrawals = new ApplyWithdrawals( $this->work, $this->locator, $p->vouchers, $p->redemptions, $withdrawal_planner, $p->clock );
		$this->withdrawal_period = new WithdrawalPeriod( $p->vouchers, $p->log, $p->clock, $p->holidays );
		$this->readiness         = new OrderReadiness( $p->orders, $p->issuance );
		$this->show              = new ShowVoucher( $p->vouchers, $p->redemptions, $p->log, $p->clock );
		$this->download          = new DownloadVoucher( $this->work, $p->vouchers, $this->documents );
		$this->api               = new VoucherApi( $this->lookup, $this->take, $this->change );
	}
}

<?php
/**
 * Implementace rozhraní, ze kterých Container skládá aplikaci.
 * WordPress dodá databázové a WooCommerce adaptéry, testy paměťové náhrady.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers;

use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\DocumentRenderer;
use Vvoleman\Vouchers\Application\Port\EventDispatcher;
use Vvoleman\Vouchers\Application\Port\EventLog;
use Vvoleman\Vouchers\Application\Port\Formats;
use Vvoleman\Vouchers\Application\Port\Holidays;
use Vvoleman\Vouchers\Application\Port\IssuanceSettings;
use Vvoleman\Vouchers\Application\Port\OrderGateway;
use Vvoleman\Vouchers\Application\Port\ProductCatalog;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\Port\ShopProfile;
use Vvoleman\Vouchers\Application\Port\TemplateRepository;
use Vvoleman\Vouchers\Application\Port\TemplateUsage;
use Vvoleman\Vouchers\Application\Port\Transaction;
use Vvoleman\Vouchers\Application\Port\VoucherMailer;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Application\Port\WithdrawalRegistry;

final readonly class Ports {

	public function __construct(
		public VoucherRepository $vouchers,
		public RedemptionRepository $redemptions,
		public EventLog $log,
		public Transaction $transaction,
		public EventDispatcher $dispatcher,
		public Clock $clock,
		public OrderGateway $orders,
		public ProductCatalog $catalog,
		public IssuanceSettings $issuance,
		public TemplateRepository $templates,
		public TemplateUsage $template_usage,
		public DocumentRenderer $renderer,
		public ShopProfile $shop,
		public Formats $formats,
		public VoucherMailer $mailer,
		public WithdrawalRegistry $withdrawals,
		public Holidays $holidays,
	) {}
}

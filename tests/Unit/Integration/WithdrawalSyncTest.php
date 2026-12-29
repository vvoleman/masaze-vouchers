<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vendidero\OrderWithdrawalButton\WithdrawalOrder;
use Vvoleman\Vouchers\Application\OrderLine;
use Vvoleman\Vouchers\Domain\Money;
use Vvoleman\Vouchers\Domain\ProductVoucherConfig;
use Vvoleman\Vouchers\Domain\VoucherStatus;
use Vvoleman\Vouchers\Domain\VoucherType;
use Vvoleman\Vouchers\Domain\Withdrawal\Withdrawal;
use Vvoleman\Vouchers\Domain\Withdrawal\WithdrawalStatus;
use Vvoleman\Vouchers\Integration\Vendidero\WithdrawalMessages;
use Vvoleman\Vouchers\Integration\Vendidero\WithdrawalSync;
use Vvoleman\Vouchers\Settings\IssuanceOptions;
use Vvoleman\Vouchers\Tests\Support\Fixture;
use Vvoleman\Vouchers\Tests\Support\Hooks;
use Vvoleman\Vouchers\Tests\Support\PlainFormats;
use Vvoleman\Vouchers\WooCommerce\OrderVouchers;

require_once dirname( __DIR__, 2 ) . '/Support/integration-functions.php';

final class WithdrawalSyncTest extends TestCase {

	private Fixture $f;

	protected function setUp(): void {
		$this->f = new Fixture();
		$this->f->catalog->set( 10, 0, new ProductVoucherConfig( VoucherType::Voucher ) );
		$this->f->orders->orders[7]   = array( new OrderLine( 7, 1, 10, 0, 1, Money::of( 100000, 'CZK' ), 'Massage' ) );
		$this->f->orders->statuses[7] = 'processing';

		$c               = $this->f->container;
		$order_vouchers  = new OrderVouchers( $c->issue, $c->cancel_order, $this->f->orders, $this->f->catalog, new IssuanceOptions(), $c->send, $c->readiness );
		Hooks::$actions = array();
		( new WithdrawalSync( $c->apply_withdrawals, $this->f->orders, $order_vouchers, new WithdrawalMessages( $c->withdrawal_period, new PlainFormats() ) ) )->register();
	}

	private function request( WithdrawalStatus $status = WithdrawalStatus::Open ): void {
		$this->f->withdrawals->orders[7] = array( new Withdrawal( 50, $status, array( 1 => 1 ) ) );
	}

	private function fire( string $hook, mixed ...$args ): void {
		( Hooks::$actions[ 'eu_owb_woocommerce_' . $hook ] )( ...$args );
	}

	private function remaining(): int {
		$voucher = $this->f->vouchers->find( 1 );
		self::assertNotNull( $voucher );
		return $this->f->redemptions->balance( $voucher )->remaining;
	}

	/**
	 * @return iterable<string, array{0: string}>
	 */
	public static function ended(): iterable {
		yield 'zamítnutá' => array( 'withdrawal_request_rejected' );
		yield 'vzatá zpět zákazníkem (2.5.0)' => array( 'withdrawal_request_retracted' );
	}

	#[DataProvider( 'ended' )]
	public function test_ended_request_unblocks_voucher( string $hook ): void {
		$this->f->issue->handle( 7 );
		$this->request();
		$this->fire( 'withdrawal_request_created', null, new WithdrawalOrder( 7 ) );
		self::assertSame( 0, $this->remaining() );

		$this->f->withdrawals->orders = array();
		$this->fire( $hook, null, new WithdrawalOrder( 7 ) );
		self::assertSame( 1, $this->remaining() );
	}

	#[DataProvider( 'ended' )]
	public function test_ended_request_resumes_issuing( string $hook ): void {
		$this->fire( $hook, null, new WithdrawalOrder( 7 ) );

		self::assertCount( 1, $this->f->vouchers->for_order( 7 ) );
	}

	public function test_manual_withdrawal_cancels_unused_voucher(): void {
		$this->f->issue->handle( 7 );
		$this->f->orders->statuses[7] = 'withdrawn';
		$this->request( WithdrawalStatus::Confirmed );
		$this->fire( 'manual_withdrawal_created', null, new WithdrawalOrder( 7 ) );

		self::assertSame( VoucherStatus::Cancelled, $this->f->vouchers->find( 1 )?->status );
	}

	public function test_unverified_request_does_nothing(): void {
		$this->f->issue->handle( 7 );
		$this->fire( 'withdrawal_request_created', null, new WithdrawalOrder( 7, false ) );

		self::assertSame( 1, $this->remaining() );
		self::assertArrayNotHasKey( 7, $this->f->orders->notes );
	}
}

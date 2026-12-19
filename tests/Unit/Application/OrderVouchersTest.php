<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Application;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\OrderLine;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Money;
use Vvoleman\Vouchers\Domain\ProductVoucherConfig;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\Validity;
use Vvoleman\Vouchers\Domain\VoucherSource;
use Vvoleman\Vouchers\Domain\VoucherStatus;
use Vvoleman\Vouchers\Domain\VoucherType;
use Vvoleman\Vouchers\Tests\Support\FixedIssuanceSettings;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class OrderVouchersTest extends TestCase {

	private Fixture $f;

	protected function setUp(): void {
		$this->f = new Fixture();
		$this->f->catalog->set( 10, 11, new ProductVoucherConfig( VoucherType::Voucher, service_name: 'Thai massage' ) );
		$this->f->catalog->set( 20, 0, new ProductVoucherConfig( VoucherType::Pass, 10, Validity::of_months( 6 ) ) );
		$this->f->orders->orders[100] = array(
			new OrderLine( 100, 1, 10, 11, 2, Money::of( 129000, 'CZK' ), 'Massage', '60 min', 'Jana' ),
			new OrderLine( 100, 2, 20, 0, 1, Money::of( 900000, 'CZK' ), 'Pass 10x' ),
			new OrderLine( 100, 3, 99, 0, 1, Money::of( 5000, 'CZK' ), 'Gift box' ),
		);
	}

	public function test_issues_one_voucher_per_unit_of_voucher_lines(): void {
		$result = $this->f->issue->handle( 100 );

		self::assertCount( 3, $result->issued );
		self::assertSame( array(), $result->existing );
		[ $first, $second, $pass ] = $result->issued;
		self::assertSame( 'Thai massage', $first->service_name );
		self::assertSame( '60 min', $first->service_variant );
		self::assertSame( 'Jana', $first->recipient );
		self::assertSame( '2027-06-15', $first->expires_on );
		self::assertSame( 1, $first->entries_total );
		self::assertNotSame( $first->code, $second->code );
		self::assertMatchesRegularExpression( '/^TS-[A-Z2-9]{6}$/', $first->code );
		self::assertSame( 'Pass 10x', $pass->service_name );
		self::assertSame( 10, $pass->entries_total );
		self::assertSame( '2026-12-15', $pass->expires_on );
		self::assertSame( 100, $pass->order_id );
		self::assertSame( array( 'issued', 'issued', 'issued' ), $this->f->dispatcher->types() );
		self::assertCount( 3, $this->f->log->entries );
		self::assertSame( 'system', $this->f->log->entries[0]->channel );
	}

	public function test_amount_is_paid_unit_price(): void {
		$this->f->issue->handle( 100 );

		self::assertSame( 129000, $this->f->vouchers->find( 1 )?->amount->minor );
		self::assertSame( 900000, $this->f->vouchers->find( 3 )?->amount->minor );
	}

	public function test_running_again_issues_nothing_new(): void {
		$this->f->issue->handle( 100 );
		$again = $this->f->issue->handle( 100 );

		self::assertSame( array(), $again->issued );
		self::assertCount( 3, $again->existing );
		self::assertCount( 3, $again->all() );
		self::assertCount( 3, $this->f->vouchers->for_order( 100 ) );
	}

	public function test_raised_quantity_issues_only_the_missing_units(): void {
		$this->f->issue->handle( 100 );
		$this->f->orders->orders[100][0] = new OrderLine( 100, 1, 10, 11, 3, Money::of( 129000, 'CZK' ), 'Massage' );

		$result = $this->f->issue->handle( 100 );

		self::assertCount( 1, $result->issued );
		self::assertSame( 3, $this->f->vouchers->find( 4 )?->order?->item_index );
	}

	public function test_manual_source_is_kept(): void {
		$this->f->issue->handle( 100, VoucherSource::Manual );

		self::assertSame( VoucherSource::Manual, $this->f->vouchers->find( 1 )?->source );
	}

	public function test_order_without_voucher_products_issues_nothing(): void {
		$this->f->orders->orders[200] = array( new OrderLine( 200, 9, 99, 0, 1, Money::of( 100, 'CZK' ), 'Box' ) );

		self::assertSame( array(), $this->f->issue->handle( 200 )->all() );
		self::assertSame( array(), $this->f->dispatcher->events );
	}

	public function test_code_collision_retries_and_then_gives_up_with_rollback(): void {
		$this->f->issuance->format = ( new FixedIssuanceSettings( 'TS-[A]{1}' ) )->format;

		try {
			$this->f->issue->handle( 100 );
			self::fail( 'Expected exhausted code space.' );
		} catch ( RuntimeException $e ) {
			self::assertStringContainsString( 'No free voucher code', $e->getMessage() );
		}
		self::assertSame( array(), $this->f->vouchers->for_order( 100 ) );
		self::assertSame( array(), $this->f->dispatcher->events );
	}

	public function test_cancel_order_cancels_unused_and_keeps_used(): void {
		$this->f->issue->handle( 100 );
		$used = $this->f->vouchers->find( 1 );
		self::assertNotNull( $used );
		$this->f->take->consume( $used->code->value, 1, new RedemptionContext( Channel::reception(), 'use-1' ) );
		$pass = $this->f->vouchers->find( 3 );
		self::assertNotNull( $pass );
		$this->f->take->hold( $pass->code->value, 1, $this->f->later( '+1 day' ), new RedemptionContext( Channel::from_string( Channel::BOOKING ), 'hold-1' ) );

		$result = $this->f->cancel_order->handle( 100, new RedemptionContext( Channel::system(), note: 'Order cancelled' ) );

		self::assertSame( array( $this->f->vouchers->find( 2 )?->code->value ), $result->cancelled );
		self::assertSame( array( $used->code->value, $pass->code->value ), $result->kept );
		self::assertSame( VoucherStatus::Cancelled, $this->f->vouchers->find( 2 )?->status );
		self::assertSame( VoucherStatus::Active, $this->f->vouchers->find( 1 )?->status );
	}

	public function test_cancel_order_twice_does_nothing_more(): void {
		$this->f->issue->handle( 100 );
		$context = new RedemptionContext( Channel::system(), note: 'Order cancelled' );
		$this->f->cancel_order->handle( 100, $context );
		$events = count( $this->f->dispatcher->events );

		$again = $this->f->cancel_order->handle( 100, $context );

		self::assertSame( array(), $again->cancelled );
		self::assertSame( $events, count( $this->f->dispatcher->events ) );
		self::assertSame( EventType::Cancelled, $this->f->dispatcher->events[ $events - 1 ]->type );
	}
}

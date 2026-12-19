<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Application;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\OrderLine;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Exception\VoucherNotFound;
use Vvoleman\Vouchers\Domain\Money;
use Vvoleman\Vouchers\Domain\ProductVoucherConfig;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\VoucherType;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class SendOrderVouchersTest extends TestCase {

	private Fixture $f;

	protected function setUp(): void {
		$this->f = new Fixture();
		$this->f->catalog->set( 10, 0, new ProductVoucherConfig( VoucherType::Voucher ) );
		$this->f->orders->orders[7] = array( new OrderLine( 7, 1, 10, 0, 2, Money::of( 129000, 'CZK' ), 'Thai massage', '', 'Jana' ) );
		$this->f->issue->handle( 7 );
		$this->f->dispatcher->events = array();
	}

	public function test_sends_each_active_voucher_as_pdf_and_logs_it(): void {
		$sent = $this->f->container->send->handle( 7 );

		self::assertSame( 2, $sent );
		self::assertCount( 1, $this->f->mailer->sent );
		$mail = $this->f->mailer->sent[0];
		self::assertFalse( $mail['to_shop'] );
		self::assertCount( 2, $mail['files'] );
		$first = $this->f->vouchers->find( 1 );
		self::assertNotNull( $first );
		self::assertSame( 'poukaz-' . $first->code->value . '.pdf', $mail['files'][0]->filename );
		self::assertSame( 'PDF A5 ' . $first->code->value . ' Thai massage Jana 2027-06-15 1290.00 CZK N7', $mail['files'][0]->content );
		self::assertSame( array( 'emailed', 'emailed' ), $this->f->dispatcher->types() );
		$entry = $this->f->log->entries[ count( $this->f->log->entries ) - 1 ];
		self::assertSame( EventType::Emailed, $entry->type );
		self::assertSame( 'order:7', $entry->reference );
		self::assertSame( 'customer@example.com', $entry->note );
	}

	public function test_cancelled_vouchers_are_not_sent(): void {
		$this->f->manage->cancel( 2, new RedemptionContext( Channel::reception(), user_id: 1, note: 'Refund' ) );

		self::assertSame( 1, $this->f->container->send->handle( 7, true ) );
		self::assertTrue( $this->f->mailer->sent[0]['to_shop'] );
		self::assertCount( 1, $this->f->mailer->sent[0]['codes'] );
	}

	public function test_failure_logs_nothing(): void {
		$this->f->mailer->fail = true;
		$before                = count( $this->f->log->entries );

		self::assertNull( $this->f->container->send->handle( 7 ) );
		self::assertCount( $before, $this->f->log->entries );
		self::assertSame( array(), $this->f->dispatcher->events );
	}

	public function test_order_without_vouchers(): void {
		self::assertSame( 0, $this->f->container->send->handle( 99 ) );
		self::assertSame( array(), $this->f->mailer->sent );
	}

	public function test_resend_one_voucher(): void {
		self::assertSame( 1, $this->f->container->send->resend( 2, 5 ) );
		self::assertCount( 1, $this->f->mailer->sent[0]['codes'] );
		self::assertSame( 5, $this->f->log->entries[ count( $this->f->log->entries ) - 1 ]->user_id );

		$this->f->manage->cancel( 2, new RedemptionContext( Channel::reception(), user_id: 1, note: 'Refund' ) );
		self::assertSame( 0, $this->f->container->send->resend( 2, 5 ) );
	}

	public function test_resend_voucher_without_order_does_nothing(): void {
		$voucher = $this->f->add_voucher( 'NO-ORDE-R123' );
		self::assertSame( 0, $this->f->container->send->resend( (int) $voucher->id, 5 ) );
		self::assertSame( array(), $this->f->mailer->sent );
	}

	public function test_download_logs_each_file(): void {
		$files = $this->f->container->download->handle( array( 1, 2 ), new RedemptionContext( Channel::reception(), user_id: 3 ) );

		self::assertCount( 2, $files );
		self::assertSame( array( 'pdf_downloaded', 'pdf_downloaded' ), $this->f->dispatcher->types() );
	}

	public function test_download_unknown_voucher(): void {
		$this->expectException( VoucherNotFound::class );
		$this->f->container->download->handle( array( 99 ), new RedemptionContext( Channel::reception() ) );
	}
}

<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Application;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Exception\VoucherCancelled;
use Vvoleman\Vouchers\Domain\Exception\VoucherExpired;
use Vvoleman\Vouchers\Domain\Recipient;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\VoucherEdit;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class ManageVoucherTest extends TestCase {

	private Fixture $f;

	protected function setUp(): void {
		$this->f = new Fixture();
		$this->f->add_voucher( expires_on: '2026-06-01' );
	}

	private function admin( string $note = 'Paid at the desk' ): RedemptionContext {
		return new RedemptionContext( Channel::reception(), user_id: 1, note: $note );
	}

	public function test_edit_valid_until_makes_expired_voucher_usable(): void {
		try {
			$this->f->api->consume( 'AB-CDEF-GHJK', 1, new RedemptionContext( Channel::reception(), 'k1' ) );
			self::fail( 'Expected exception.' );
		} catch ( VoucherExpired ) {
			self::assertSame( 'expired', $this->f->api->lookup( 'AB-CDEF-GHJK' )->state );
		}

		$view = $this->f->manage->update( 1, new VoucherEdit( expires_on: CalendarDate::from_string( '2026-12-31' ) ), $this->admin() );
		self::assertSame( 'valid', $view->state );
		self::assertSame( '2026-12-31', $view->expires_on );
		$this->f->api->consume( 'AB-CDEF-GHJK', 1, new RedemptionContext( Channel::reception(), 'k2' ) );

		$entry = $this->f->log->entries[0];
		self::assertSame( 'updated', $entry->type->value );
		self::assertSame(
			array(
				'expires_on' => array(
					'old' => '2026-06-01',
					'new' => '2026-12-31',
				),
			),
			$entry->data['changes']
		);
		self::assertSame( 'Paid at the desk', $entry->note );
		self::assertSame( 1, $entry->user_id );
	}

	public function test_edit_without_change_writes_nothing(): void {
		$this->f->manage->update( 1, new VoucherEdit( recipient: Recipient::from_input( 'Jana' ) ), $this->admin() );
		self::assertSame( array(), $this->f->log->entries );
		self::assertSame( array(), $this->f->dispatcher->events );
	}

	public function test_cancel_needs_reason(): void {
		$this->expectException( InvalidValue::class );
		$this->f->manage->cancel( 1, $this->admin( '' ) );
	}

	public function test_cancelled_voucher_cannot_be_redeemed(): void {
		$this->f->manage->update( 1, new VoucherEdit( expires_on: CalendarDate::from_string( '2027-01-01' ) ), $this->admin() );
		$view = $this->f->manage->cancel( 1, $this->admin( 'Refund' ) );
		self::assertSame( 'cancelled', $view->state );
		$again = $this->f->manage->cancel( 1, $this->admin( 'Refund' ) );
		self::assertSame( 'cancelled', $again->state );
		self::assertSame( array( 'updated', 'cancelled' ), $this->f->dispatcher->types() );

		$this->expectException( VoucherCancelled::class );
		$this->f->api->consume( 'AB-CDEF-GHJK', 1, new RedemptionContext( Channel::reception(), 'k' ) );
	}
}

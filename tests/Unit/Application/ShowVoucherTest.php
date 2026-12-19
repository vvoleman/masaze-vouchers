<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Application;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Exception\VoucherNotFound;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\Recipient;
use Vvoleman\Vouchers\Domain\VoucherEdit;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class ShowVoucherTest extends TestCase {

	public function test_detail_lists_redemptions_and_history_newest_first(): void {
		$f       = new Fixture();
		$voucher = $f->add_voucher( 'PS-AAAA-BBBB', 10 );
		$f->take->consume( 'PS-AAAA-BBBB', 2, new RedemptionContext( Channel::reception(), 'k1', user_id: 1 ) );
		$f->take->consume( 'PS-AAAA-BBBB', 1, new RedemptionContext( Channel::reception(), 'k2', user_id: 1 ) );
		$f->manage->update( (int) $voucher->id, new VoucherEdit( recipient: Recipient::from_input( 'Eva' ) ), new RedemptionContext( Channel::reception(), user_id: 1 ) );

		$detail = $f->container->show->handle( (int) $voucher->id );

		self::assertSame( 'Eva', $detail->voucher->recipient );
		self::assertSame( 7, $detail->voucher->entries_remaining );
		self::assertSame( 129000, $detail->amount->minor );
		self::assertNull( $detail->cancelled_at );
		self::assertSame( array( 1, 2 ), array_map( static fn( $r ): int => $r->entries, $detail->redemptions ) );
		self::assertSame( EventType::Updated, $detail->history[0]->type );
		self::assertSame( EventType::Redeemed, $detail->history[2]->type );
	}

	public function test_unknown_voucher(): void {
		$this->expectException( VoucherNotFound::class );
		( new Fixture() )->container->show->handle( 42 );
	}
}

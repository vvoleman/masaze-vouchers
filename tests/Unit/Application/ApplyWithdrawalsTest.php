<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Application;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\OrderLine;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Application\Withdrawal\WithdrawalResult;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Exception\NotEnoughEntries;
use Vvoleman\Vouchers\Domain\Money;
use Vvoleman\Vouchers\Domain\ProductVoucherConfig;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\VoucherStatus;
use Vvoleman\Vouchers\Domain\VoucherType;
use Vvoleman\Vouchers\Domain\Withdrawal\Withdrawal;
use Vvoleman\Vouchers\Domain\Withdrawal\WithdrawalStatus;
use Vvoleman\Vouchers\Tests\Support\Fixture;

/**
 * Objednávka 7: položka 1 = dva poukazy (ID 1 a 2), položka 2 = permanentka na 5 vstupů (ID 3).
 */
final class ApplyWithdrawalsTest extends TestCase {

	private const ORDER = 7;

	private Fixture $f;

	protected function setUp(): void {
		$this->f = new Fixture();
		$this->f->catalog->set( 10, 0, new ProductVoucherConfig( VoucherType::Voucher ) );
		$this->f->catalog->set( 20, 0, new ProductVoucherConfig( VoucherType::Pass, 5 ) );
		$this->f->orders->orders[ self::ORDER ]   = array( $this->line( 1, 10, 2 ), $this->line( 2, 20, 1 ) );
		$this->f->orders->statuses[ self::ORDER ] = 'processing';
	}

	private function line( int $item, int $product, int $quantity ): OrderLine {
		return new OrderLine( self::ORDER, $item, $product, 0, $quantity, Money::of( 100000, 'CZK' ), 'Massage' );
	}

	private function issue(): void {
		$this->f->issue->handle( self::ORDER );
	}

	/**
	 * @param array<int, int> $units Položka => kusy.
	 */
	private function request( array $units = array( 1 => 2, 2 => 1 ), WithdrawalStatus $status = WithdrawalStatus::Open, int $id = 50 ): WithdrawalResult {
		$this->f->withdrawals->orders[ self::ORDER ] = array( new Withdrawal( $id, $status, $units ) );
		return $this->apply();
	}

	/**
	 * @param array<int, int> $units Položka => kusy.
	 */
	private function confirm( array $units = array( 1 => 2, 2 => 1 ), int $id = 50 ): WithdrawalResult {
		return $this->request( $units, WithdrawalStatus::Confirmed, $id );
	}

	private function apply(): WithdrawalResult {
		return $this->f->container->apply_withdrawals->handle( self::ORDER, 9 );
	}

	private function use_entry( int $voucher_id ): void {
		$this->f->take->consume( $this->code( $voucher_id ), 1, new RedemptionContext( Channel::reception(), 'use-' . $voucher_id ) );
	}

	private function code( int $voucher_id ): string {
		return (string) $this->f->vouchers->find( $voucher_id )?->code->value;
	}

	private function remaining( int $voucher_id ): int {
		return $this->f->api->lookup( $this->code( $voucher_id ) )->entries_remaining;
	}

	private function voucher_status( int $voucher_id ): ?VoucherStatus {
		return $this->f->vouchers->find( $voucher_id )?->status;
	}

	/**
	 * @param list<VoucherView> $views Poukazy.
	 * @return list<int>
	 */
	private static function ids( array $views ): array {
		return array_map( static fn( VoucherView $v ): int => $v->id, $views );
	}

	public function test_open_request_blocks_unused_vouchers(): void {
		$this->issue();
		$result = $this->request();

		self::assertSame( array( 1, 2, 3 ), self::ids( $result->blocked ) );
		self::assertSame( array(), $result->in_use );
		self::assertSame( array( 0, 0, 0 ), array( $this->remaining( 1 ), $this->remaining( 2 ), $this->remaining( 3 ) ) );
		$this->expectException( NotEnoughEntries::class );
		$this->use_entry( 1 );
	}

	public function test_block_is_recorded_in_history(): void {
		$this->issue();
		$this->request();

		$entry = $this->f->log->for_voucher( 1 )[1];
		self::assertSame( EventType::Blocked, $entry->type );
		self::assertSame( 'withdrawal:50', $entry->reference );
		self::assertSame( 'withdrawal', $entry->channel );
		self::assertSame( 9, $entry->user_id );
	}

	public function test_block_does_not_expire(): void {
		$this->issue();
		$this->request();
		$this->f->clock->advance( '+2 years' );

		self::assertSame( 0, $this->f->expired->handle() );
		self::assertSame( 0, $this->remaining( 1 ) );
	}

	public function test_repeated_run_changes_nothing(): void {
		$this->issue();
		foreach ( array( WithdrawalStatus::Open, WithdrawalStatus::Confirmed ) as $status ) {
			$this->request( status: $status );
			$history = count( $this->f->log->entries );

			self::assertFalse( $this->apply()->changed() );
			self::assertCount( $history, $this->f->log->entries );
		}
	}

	public function test_rejected_or_deleted_request_unblocks(): void {
		$this->issue();
		$this->request();
		$this->f->withdrawals->orders = array();

		$result = $this->apply();

		self::assertSame( array( 1, 2, 3 ), self::ids( $result->unblocked ) );
		self::assertSame( 5, $this->remaining( 3 ) );
		self::assertFalse( $this->apply()->changed() );
		$history = $this->f->log->for_voucher( 1 );
		self::assertSame( EventType::Unblocked, $history[ count( $history ) - 1 ]->type );
	}

	public function test_new_request_after_rejection_blocks_again(): void {
		$this->issue();
		$this->request();
		$this->f->withdrawals->orders = array();
		$this->apply();

		self::assertSame( array( 1, 2, 3 ), self::ids( $this->request( id: 51 )->blocked ) );
	}

	public function test_confirmation_cancels_unused_vouchers(): void {
		$this->issue();
		$this->request();
		$result = $this->confirm();

		self::assertSame( array( 1, 2, 3 ), self::ids( $result->cancelled ) );
		self::assertSame( VoucherStatus::Cancelled, $this->voucher_status( 3 ) );
	}

	public function test_confirmation_without_previous_block_cancels_too(): void {
		$this->issue();

		self::assertSame( array( 1, 2, 3 ), self::ids( $this->confirm()->cancelled ) );
		self::assertFalse( $this->apply()->changed() );
	}

	public function test_partly_used_pass_is_blocked_reported_and_never_cancelled(): void {
		$this->issue();
		$this->use_entry( 3 );

		$opened = $this->request();
		self::assertSame( array( 3 ), self::ids( $opened->in_use ) );
		self::assertSame( 1, $opened->in_use[0]->entries_consumed );
		self::assertSame( 4, $opened->in_use[0]->entries_held );

		$confirmed = $this->confirm();
		self::assertSame( array( 1, 2 ), self::ids( $confirmed->cancelled ) );
		self::assertSame( array( 3 ), self::ids( $confirmed->in_use ) );
		self::assertSame( VoucherStatus::Active, $this->voucher_status( 3 ) );
		self::assertSame( 0, $this->remaining( 3 ) );
	}

	public function test_fully_used_voucher_is_only_reported(): void {
		$this->issue();
		$this->use_entry( 1 );
		$this->use_entry( 2 );

		$result = $this->confirm( array( 1 => 2 ) );

		self::assertFalse( $result->changed() );
		self::assertSame( array( 1, 2 ), self::ids( $result->in_use ) );
		self::assertSame( VoucherStatus::Active, $this->voucher_status( 1 ) );
	}

	public function test_reserved_voucher_is_left_to_a_human(): void {
		$this->issue();
		$this->f->take->hold( $this->code( 3 ), 1, $this->f->later( '+1 day' ), new RedemptionContext( Channel::from_string( Channel::BOOKING ), 'b' ) );

		self::assertSame( array( 3 ), self::ids( $this->confirm()->in_use ) );
		self::assertSame( VoucherStatus::Active, $this->voucher_status( 3 ) );
	}

	public function test_manual_unblock_after_confirmation_is_respected(): void {
		$this->issue();
		$this->use_entry( 3 );
		$this->confirm();
		$blocks = array_filter( $this->f->redemptions->for_voucher( 3 ), static fn( Redemption $r ): bool => $r->is_block() );
		$this->f->change->release( (int) current( $blocks )->id, new RedemptionContext( Channel::admin(), user_id: 1 ) );

		$result = $this->apply();

		self::assertFalse( $result->changed() );
		self::assertSame( array(), $result->in_use );
		self::assertSame( 4, $this->remaining( 3 ) );
	}

	public function test_partial_withdrawal_takes_only_selected_pieces_and_prefers_unused(): void {
		$this->issue();
		$this->use_entry( 1 );

		self::assertSame( array( 2 ), self::ids( $this->request( array( 1 => 1 ) )->blocked ) );
		self::assertSame( array( 2 ), self::ids( $this->confirm( array( 1 => 1 ) )->cancelled ) );
		self::assertSame( VoucherStatus::Active, $this->voucher_status( 1 ) );
		self::assertSame( 5, $this->remaining( 3 ) );
	}

	public function test_request_reduced_to_fewer_pieces_unblocks_the_rest(): void {
		$this->issue();
		$this->use_entry( 3 );
		$this->request();

		$result = $this->request( array( 1 => 1 ) );

		self::assertSame( array( 2, 3 ), self::ids( $result->unblocked ) );
		self::assertSame( 0, $this->remaining( 1 ) );
		self::assertSame( array( 1 ), self::ids( $this->confirm( array( 1 => 1 ) )->cancelled ) );
		self::assertSame( 4, $this->remaining( 3 ) );
	}

	public function test_second_partial_withdrawal_takes_another_piece(): void {
		$this->issue();
		$this->confirm( array( 1 => 1 ) );
		$this->f->withdrawals->orders[ self::ORDER ][] = new Withdrawal( 51, WithdrawalStatus::Open, array( 1 => 1 ) );

		self::assertSame( array( 2 ), self::ids( $this->apply()->blocked ) );
	}

	public function test_nothing_is_issued_after_full_withdrawal(): void {
		$this->request();
		self::assertSame( array(), $this->f->issue->handle( self::ORDER )->issued );

		$this->f->withdrawals->orders = array();
		self::assertCount( 3, $this->f->issue->handle( self::ORDER )->issued, 'Issued after the rejection.' );
	}

	public function test_only_kept_pieces_are_issued_after_partial_withdrawal(): void {
		$this->request( array( 1 => 1 ) );

		self::assertCount( 2, $this->f->issue->handle( self::ORDER )->issued );
		self::assertFalse( $this->apply()->changed(), 'The withdrawn piece was never issued.' );
		self::assertSame( array(), $this->f->issue->handle( self::ORDER )->issued );
	}

	public function test_blocked_vouchers_are_not_sent(): void {
		$this->issue();
		$this->request( array( 1 => 2 ) );

		self::assertSame( 1, $this->f->container->send->handle( self::ORDER ) );
		self::assertSame( array( $this->code( 3 ) ), $this->f->mailer->sent[0]['codes'] );
		self::assertSame( 0, $this->f->container->send->resend( 1, 5 ) );
	}

	public function test_unsent_vouchers_are_found_after_the_block_ends(): void {
		$this->issue();
		$this->request();
		self::assertFalse( $this->f->container->send->has_unsent( self::ORDER ) );

		$this->f->withdrawals->orders = array();
		$this->apply();
		self::assertTrue( $this->f->container->send->has_unsent( self::ORDER ) );

		$this->f->container->send->handle( self::ORDER );
		self::assertFalse( $this->f->container->send->has_unsent( self::ORDER ) );
	}

	public function test_refund_without_confirmation_cancels_blocked_vouchers(): void {
		$this->issue();
		$this->use_entry( 3 );
		$this->request();

		$result = $this->f->cancel_order->handle( self::ORDER, new RedemptionContext( Channel::system(), note: 'Order refunded' ) );

		self::assertSame( array( $this->code( 1 ), $this->code( 2 ) ), $result->cancelled );
		self::assertSame( array( $this->code( 3 ) ), $result->kept );
		self::assertFalse( $this->apply()->changed() );
	}

	public function test_order_without_vouchers_is_ignored(): void {
		self::assertFalse( $this->request()->changed() );
		self::assertSame( array(), $this->f->log->entries );
	}

	public function test_only_paid_order_is_ready(): void {
		$ready = $this->f->container->readiness;
		self::assertTrue( $ready->is_paid( self::ORDER ) );
		foreach ( array( 'pending-wdraw', 'withdrawn', 'cancelled', 'refunded', 'on-hold' ) as $status ) {
			$this->f->orders->statuses[ self::ORDER ] = $status;
			self::assertFalse( $ready->is_paid( self::ORDER ), $status );
		}
		self::assertFalse( $ready->is_paid( 999 ) );
	}
}

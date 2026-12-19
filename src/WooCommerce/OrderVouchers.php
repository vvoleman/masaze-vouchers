<?php
/**
 * Napojení na objednávky: po zaplacení naplánuje vystavení poukazů (Action Scheduler),
 * při zrušení nebo vrácení peněz zruší nečerpané poukazy.
 *
 * Vystavení běží na pozadí, takže změna stavu objednávky v administraci nečeká na PDF a e-mail
 * a při chybě se úloha zopakuje.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce;

use Vvoleman\Vouchers\Application\IssueResult;
use Vvoleman\Vouchers\Application\Port\OrderGateway;
use Vvoleman\Vouchers\Application\Port\ProductCatalog;
use Vvoleman\Vouchers\Application\UseCase\CancelOrderVouchers;
use Vvoleman\Vouchers\Application\UseCase\IssueVouchersForOrder;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Settings\IssuanceOptions;

final readonly class OrderVouchers implements Hookable {

	public const ISSUE_HOOK = 'vvoleman_vouchers/issue_order';
	public const GROUP      = 'vvoleman-vouchers';

	public function __construct(
		private IssueVouchersForOrder $issue,
		private CancelOrderVouchers $cancel,
		private OrderGateway $orders,
		private ProductCatalog $catalog,
		private IssuanceOptions $options,
	) {}

	public function register(): void {
		add_action( 'woocommerce_order_status_changed', $this->status_changed( ... ), 10, 3 );
		add_action( self::ISSUE_HOOK, $this->run_issue( ... ) );
	}

	/**
	 * @param int    $order_id Objednávka.
	 * @param string $from     Původní stav.
	 * @param string $to       Nový stav.
	 */
	private function status_changed( int $order_id, string $from, string $to ): void {
		if ( in_array( $to, $this->options->paid_statuses(), true ) && $this->has_vouchers( $order_id ) ) {
			$this->schedule_issue( $order_id );
			return;
		}
		if ( in_array( $to, array( 'cancelled', 'refunded' ), true ) ) {
			$this->cancel( $order_id, $to );
		}
	}

	public function schedule_issue( int $order_id ): void {
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::ISSUE_HOOK, array( 'order_id' => $order_id ), self::GROUP, true );
			return;
		}
		$this->issue( $order_id );
	}

	/**
	 * Úloha na pozadí. Vyhozená výjimka označí úlohu v Action Scheduleru jako neúspěšnou (je vidět v logu).
	 *
	 * @param int $order_id Objednávka.
	 */
	public function issue( int $order_id ): IssueResult {
		$result = $this->issue->handle( $order_id );
		if ( array() !== $result->issued ) {
			$codes = implode( ', ', array_map( static fn( VoucherView $v ): string => $v->code, $result->issued ) );
			/* translators: %s: comma-separated voucher codes. */
			$this->orders->add_note( $order_id, sprintf( __( 'Vouchers issued: %s', 'vvoleman-vouchers' ), $codes ) );
		}
		/**
		 * Poukazy objednávky jsou vystavené (nové i dřívější). Na tuto akci se napojí e-mail s PDF.
		 *
		 * @param int         $order_id Objednávka.
		 * @param IssueResult $result   Vystavené poukazy.
		 */
		do_action( 'vvoleman_vouchers/order_issued', $order_id, $result );
		return $result;
	}

	private function run_issue( int $order_id ): void {
		$this->issue( $order_id );
	}

	/**
	 * @param int    $order_id Objednávka.
	 * @param string $status   Nový stav (cancelled, refunded).
	 */
	private function cancel( int $order_id, string $status ): void {
		$user    = get_current_user_id();
		$context = new RedemptionContext( Channel::system(), reference: 'order:' . $order_id, user_id: $user > 0 ? $user : null, note: 'Order ' . $status );
		$result  = $this->cancel->handle( $order_id, $context );
		if ( array() !== $result->cancelled ) {
			/* translators: %s: comma-separated voucher codes. */
			$this->orders->add_note( $order_id, sprintf( __( 'Vouchers cancelled: %s', 'vvoleman-vouchers' ), implode( ', ', $result->cancelled ) ) );
		}
		if ( array() !== $result->kept ) {
			/* translators: %s: comma-separated voucher codes. */
			$this->orders->add_note( $order_id, sprintf( __( 'These vouchers were already used or reserved and stay valid. Cancel them manually if needed: %s', 'vvoleman-vouchers' ), implode( ', ', $result->kept ) ) );
		}
	}

	private function has_vouchers( int $order_id ): bool {
		foreach ( $this->orders->lines( $order_id ) as $line ) {
			if ( null !== $this->catalog->voucher_config( $line->product_id, $line->variation_id ) ) {
				return true;
			}
		}
		return false;
	}
}

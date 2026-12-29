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
use Vvoleman\Vouchers\Application\OrderReadiness;
use Vvoleman\Vouchers\Application\Port\OrderGateway;
use Vvoleman\Vouchers\Application\Port\ProductCatalog;
use Vvoleman\Vouchers\Application\UseCase\CancelOrderVouchers;
use Vvoleman\Vouchers\Application\UseCase\IssueVouchersForOrder;
use Vvoleman\Vouchers\Application\UseCase\SendOrderVouchers;
use Throwable;
use WC_Order;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Settings\IssuanceOptions;

final readonly class OrderVouchers implements Hookable {

	public const ISSUE_HOOK = 'vvoleman_vouchers/issue_order';
	public const SEND_HOOK  = 'vvoleman_vouchers/send_order';
	public const ATTEMPTS   = 3;
	public const GROUP      = 'vvoleman-vouchers';

	public function __construct(
		private IssueVouchersForOrder $issue,
		private CancelOrderVouchers $cancel,
		private OrderGateway $orders,
		private ProductCatalog $catalog,
		private IssuanceOptions $options,
		private SendOrderVouchers $send,
		private OrderReadiness $readiness,
	) {}

	public function register(): void {
		add_action( 'woocommerce_order_status_changed', $this->status_changed( ... ), 10, 3 );
		add_action( self::ISSUE_HOOK, $this->run_issue( ... ) );
		add_action( self::SEND_HOOK, $this->run_send( ... ), 10, 2 );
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
		if ( array() !== $result->issued ) {
			$this->schedule_send( $order_id, 1 );
		}
		return $result;
	}

	private function run_issue( int $order_id ): void {
		// Od naplánování mohl zákazník odstoupit nebo obchod objednávku zrušit.
		if ( $this->readiness->is_paid( $order_id ) ) {
			$this->issue( $order_id );
		}
	}

	/**
	 * Naváže na vystavení a odeslání, které zastavilo odstoupení od smlouvy.
	 *
	 * @param int $order_id Objednávka.
	 */
	public function resume( int $order_id ): void {
		if ( ! $this->readiness->is_paid( $order_id ) || ! $this->has_vouchers( $order_id ) ) {
			return;
		}
		$this->schedule_issue( $order_id );
		if ( $this->send->has_unsent( $order_id ) ) {
			$this->schedule_send( $order_id, 1 );
		}
	}

	/**
	 * Naplánuje odeslání e-mailu s poukazy (s odstupem při opakování).
	 *
	 * @param int $order_id Objednávka.
	 * @param int $attempt  Pokus 1 až ATTEMPTS.
	 */
	public function schedule_send( int $order_id, int $attempt ): void {
		$args = array(
			'order_id' => $order_id,
			'attempt'  => $attempt,
		);
		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + ( $attempt - 1 ) * 5 * MINUTE_IN_SECONDS, self::SEND_HOOK, $args, self::GROUP, true );
			return;
		}
		$this->run_send( $order_id, $attempt );
	}

	/**
	 * Odešle poukazy. Při chybě zkusí znovu (celkem ATTEMPTS pokusů), pak zapíše poznámku k objednávce.
	 *
	 * @param int $order_id Objednávka.
	 * @param int $attempt  Pokus.
	 */
	private function run_send( int $order_id, int $attempt = 1 ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order || ! ManualSale::sends_email( $order ) || ! $this->readiness->is_paid( $order_id ) ) {
			return;
		}
		$to_shop = in_array( $order->get_payment_method(), $this->options->print_methods(), true );
		try {
			$sent = $this->send->handle( $order_id, $to_shop );
		} catch ( Throwable $e ) {
			$sent = null;
			/* translators: %s: error message. */
			$this->orders->add_note( $order_id, sprintf( __( 'Sending vouchers failed: %s', 'vvoleman-vouchers' ), $e->getMessage() ) );
		}
		if ( null === $sent ) {
			if ( $attempt < self::ATTEMPTS ) {
				$this->schedule_send( $order_id, $attempt + 1 );
				return;
			}
			/* translators: %d: number of attempts. */
			$this->orders->add_note( $order_id, sprintf( __( 'Vouchers could not be emailed after %d attempts. Check the email settings and send them again from the order.', 'vvoleman-vouchers' ), self::ATTEMPTS ) );
			return;
		}
		if ( $sent > 0 ) {
			$this->orders->add_note( $order_id, $to_shop ? __( 'Vouchers were sent to the shop to print.', 'vvoleman-vouchers' ) : __( 'Vouchers were emailed to the customer.', 'vvoleman-vouchers' ) );
			// Stav se čte znovu: během vytváření PDF mohl zákazník odstoupit a tu změnu nejde přepsat.
			$current = wc_get_order( $order_id );
			if ( $this->options->complete_order() && $current instanceof WC_Order && $this->readiness->is_paid( $order_id ) && ! $current->has_status( 'completed' ) ) {
				$current->update_status( 'completed' );
			}
		}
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

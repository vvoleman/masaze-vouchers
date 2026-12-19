<?php
/**
 * Blok „Poděkování a platba“ pro stránku potvrzení objednávky:
 * číslo objednávky, údaje k převodu s QR Platbou a co bude dál.
 *
 * Objednávku ukáže jen s platným klíčem v URL (stejně jako WooCommerce na stránce „Děkujeme“).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Blocks;

use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\BankAccount;
use Vvoleman\Vouchers\Domain\PaymentRequest;
use chillerlan\QRCode\QRCode;
use WC_Order;

final readonly class OrderPayment implements Hookable {

	/**
	 * @param string $block_dir Složka s block.json.
	 * @param string $view      Šablona bloku.
	 * @param bool   $qr        Zobrazit QR Platbu.
	 */
	public function __construct(
		private string $block_dir,
		private string $view,
		private bool $qr = true,
	) {}

	public function register(): void {
		add_action( 'init', $this->register_block( ... ) );
	}

	private function register_block(): void {
		register_block_type( $this->block_dir, array( 'render_callback' => $this->render( ... ) ) );
	}

	private function render(): string {
		$order = $this->current_order();
		if ( null === $order ) {
			return '';
		}

		$vvoleman_vouchers_wrapper = get_block_wrapper_attributes( array( 'class' => 'vvoleman-order-payment' ) );
		$vvoleman_vouchers_view    = $this->data( $order );

		ob_start();
		require $this->view;
		return (string) ob_get_clean();
	}

	private function current_order(): ?WC_Order {
		$order_id = absint( get_query_var( 'order-received' ) );
		$order    = $order_id ? wc_get_order( $order_id ) : null;
		// Klíč objednávky v URL je ověření jako na klasické stránce „Děkujeme“, nonce tu není.
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $order instanceof WC_Order || '' === $key || ! hash_equals( $order->get_order_key(), $key ) ) {
			return null;
		}
		return $order;
	}

	/**
	 * @return array{number: string, email: string, awaiting_payment: bool, payment: ?PaymentRequest, qr: string, amount: string}
	 */
	private function data( WC_Order $order ): array {
		$awaiting = 'bacs' === $order->get_payment_method() && $order->has_status( array( 'on-hold', 'pending' ) );
		$account  = BankAccount::from_bacs( get_option( 'woocommerce_bacs_accounts' ) );
		$payment  = $awaiting && null !== $account
			? new PaymentRequest(
				$account,
				(float) $order->get_total(),
				$order->get_currency(),
				$order->get_order_number(),
				/* translators: %s: order number. */
				sprintf( __( 'Voucher %s', 'vvoleman-vouchers' ), $order->get_order_number() )
			)
			: null;
		$spayd = $payment?->spayd();

		return array(
			'number'           => $order->get_order_number(),
			'email'            => $order->get_billing_email(),
			'awaiting_payment' => $awaiting,
			'payment'          => $payment,
			'qr'               => $this->qr && null !== $spayd ? (string) ( new QRCode() )->render( $spayd ) : '',
			'amount'           => wp_strip_all_tags( wc_price( (float) $order->get_total(), array( 'currency' => $order->get_currency() ) ) ),
		);
	}
}

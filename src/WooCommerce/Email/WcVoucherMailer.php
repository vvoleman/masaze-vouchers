<?php
/**
 * Odeslání poukazů přes e-maily WooCommerce (vzhled a nastavení obchodu).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce\Email;

use Vvoleman\Vouchers\Application\Port\Formats;
use Vvoleman\Vouchers\Application\Port\VoucherMailer;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherType;
use WC_Order;

final readonly class WcVoucherMailer implements VoucherMailer {

	public function __construct( private Formats $formats ) {}

	public function send( int $order_id, array $vouchers, array $files, bool $to_shop ): string {
		$order = wc_get_order( $order_id );
		$email = WC()->mailer()->get_emails()[ $to_shop ? ShopVoucherEmail::ID : CustomerVoucherEmail::ID ] ?? null;
		if ( ! $order instanceof WC_Order || ! $email instanceof VoucherEmail ) {
			return '';
		}
		return $email->deliver( $order, array_map( $this->row( ... ), $vouchers ), $files );
	}

	/**
	 * @return array<string, string>
	 */
	private function row( Voucher $voucher ): array {
		return array(
			'service'     => $voucher->service->name,
			'variant'     => $voucher->service->variant,
			'recipient'   => $voucher->recipient->name,
			'code'        => $voucher->code->value,
			'entries'     => VoucherType::Pass === $voucher->type ? (string) $voucher->entries_total : '',
			'valid_until' => $this->formats->date( $voucher->expires_on ),
		);
	}
}

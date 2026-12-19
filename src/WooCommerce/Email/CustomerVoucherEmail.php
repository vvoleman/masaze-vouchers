<?php
/**
 * E-mail zákazníkovi s poukazy v PDF po zaplacení.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce\Email;

final class CustomerVoucherEmail extends VoucherEmail {

	public const ID = 'vvoleman_vouchers_customer';

	public function __construct( string $template_base ) {
		$this->id             = self::ID;
		$this->customer_email = true;
		$this->title          = __( 'Gift vouchers', 'vvoleman-vouchers' );
		$this->description    = __( 'Sent to the customer after payment. Each voucher is attached as a separate PDF.', 'vvoleman-vouchers' );
		parent::__construct( $template_base );
	}

	public function get_default_subject(): string {
		return __( 'Your vouchers from {site_title}', 'vvoleman-vouchers' );
	}

	public function get_default_heading(): string {
		return __( 'Your vouchers are ready', 'vvoleman-vouchers' );
	}

	public function get_default_additional_content(): string {
		return __( 'Thank you, your payment has arrived. We look forward to your visit.', 'vvoleman-vouchers' );
	}

	public function get_recipient(): string {
		if ( '' === (string) $this->recipient && $this->object instanceof \WC_Order ) {
			$this->recipient = $this->object->get_billing_email();
		}
		return parent::get_recipient();
	}
}

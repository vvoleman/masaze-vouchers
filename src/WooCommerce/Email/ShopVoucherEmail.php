<?php
/**
 * E-mail obchodu s poukazy k tisku (např. platba na místě, kdy se poukaz předává osobně).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce\Email;

final class ShopVoucherEmail extends VoucherEmail {

	public const ID = 'vvoleman_vouchers_shop';

	public function __construct( string $template_base ) {
		$this->id          = self::ID;
		$this->title       = __( 'Vouchers to print', 'vvoleman-vouchers' );
		$this->description = __( 'Sent to the shop instead of the customer for payment methods selected in the voucher settings.', 'vvoleman-vouchers' );
		parent::__construct( $template_base );
		$recipient       = trim( (string) $this->get_option( 'recipient', '' ) );
		$this->recipient = '' !== $recipient ? $recipient : (string) get_option( 'admin_email' );
	}

	public function get_default_subject(): string {
		return __( '[{site_title}] Vouchers to print for order {order_number}', 'vvoleman-vouchers' );
	}

	public function get_default_heading(): string {
		return __( 'Vouchers to print', 'vvoleman-vouchers' );
	}

	public function get_default_additional_content(): string {
		return __( 'Print the attached vouchers and hand them over to the customer.', 'vvoleman-vouchers' );
	}

	public function init_form_fields(): void {
		parent::init_form_fields();
		$this->form_fields = array_merge(
			array_slice( $this->form_fields, 0, 1, true ),
			array(
				'recipient' => array(
					'title'       => __( 'Recipient(s)', 'vvoleman-vouchers' ),
					'type'        => 'text',
					/* translators: %s: admin email address. */
					'description' => sprintf( __( 'Comma separated. Defaults to %s.', 'vvoleman-vouchers' ), esc_html( (string) get_option( 'admin_email' ) ) ),
					'placeholder' => '',
					'default'     => '',
					'desc_tip'    => true,
				),
			),
			array_slice( $this->form_fields, 1, null, true )
		);
	}
}

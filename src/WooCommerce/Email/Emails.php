<?php
/**
 * Registrace e-mailů s poukazy do WooCommerce (WooCommerce → Nastavení → E-maily).
 * Klíče pole jsou ID e-mailů, aby je WcVoucherMailer našel.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce\Email;

use Vvoleman\Vouchers\Contracts\Hookable;

final readonly class Emails implements Hookable {

	/**
	 * @param string $template_base Složka templates/ pluginu (s lomítkem na konci).
	 */
	public function __construct( private string $template_base ) {}

	public function register(): void {
		add_filter( 'woocommerce_email_classes', $this->add( ... ) );
	}

	/**
	 * @param array<string, \WC_Email> $emails E-maily WooCommerce.
	 * @return array<string, \WC_Email>
	 */
	private function add( array $emails ): array {
		$emails[ CustomerVoucherEmail::ID ] = new CustomerVoucherEmail( $this->template_base );
		$emails[ ShopVoucherEmail::ID ]     = new ShopVoucherEmail( $this->template_base );
		return $emails;
	}
}

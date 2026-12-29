<?php
/**
 * Deklarace z pluginu „EU Order Withdrawal Button for WooCommerce“ jen pro PHPStan.
 */

namespace Vendidero\OrderWithdrawalButton;

class WithdrawalOrder extends \WC_Abstract_Order {
	public function has_verified_email(): bool {}
	public function is_guest(): bool {}
	public function get_date_received( string $context = 'view' ): ?\WC_DateTime {}
	/**
	 * @param string|list<string> $status
	 */
	public function has_status( $status ): bool {}
	/**
	 * @param string $types
	 * @return array<int, WithdrawalItem>
	 */
	public function get_items( $types = 'withdrawal' ) {}
}

class WithdrawalItem extends \WC_Order_Item {
	public function get_parent_id( string $context = 'view' ): int {}
	/** @return int|float */
	public function get_quantity( string $context = 'view' ) {}
}

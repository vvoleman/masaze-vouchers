<?php
/**
 * Bankovní účet salonu pro platbu převodem (z nastavení platby „Bankovní převod“ ve WooCommerce).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

final readonly class BankAccount {

	public function __construct(
		public string $number,
		public string $bank_code,
		public string $iban,
	) {}

	/**
	 * První účet z option woocommerce_bacs_accounts (sort_code = kód banky).
	 *
	 * @param mixed $accounts Hodnota option.
	 */
	public static function from_bacs( mixed $accounts ): ?self {
		$first = is_array( $accounts ) ? reset( $accounts ) : null;
		if ( ! is_array( $first ) ) {
			return null;
		}
		$account = new self(
			trim( (string) ( $first['account_number'] ?? '' ) ),
			trim( (string) ( $first['sort_code'] ?? '' ) ),
			strtoupper( (string) preg_replace( '/\s+/', '', (string) ( $first['iban'] ?? '' ) ) ),
		);
		return '' === $account->local() && '' === $account->iban ? null : $account;
	}

	/**
	 * Tuzemský tvar 123456789/0100.
	 */
	public function local(): string {
		if ( '' === $this->number ) {
			return '';
		}
		return '' === $this->bank_code ? $this->number : $this->number . '/' . $this->bank_code;
	}
}

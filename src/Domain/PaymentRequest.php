<?php
/**
 * Údaje pro platbu převodem a jejich QR kód (formát SPAYD / QR Platba České bankovní asociace).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

final readonly class PaymentRequest {

	public string $variable_symbol;

	public function __construct(
		public BankAccount $account,
		public float $amount,
		public string $currency,
		string $order_number,
		public string $message,
	) {
		// Variabilní symbol: jen číslice, nejvýš 10.
		$this->variable_symbol = substr( (string) preg_replace( '/\D/', '', $order_number ), -10 );
	}

	/**
	 * Řetězec SPAYD pro QR kód; null, když účet nemá IBAN (QR Platba ho vyžaduje).
	 */
	public function spayd(): ?string {
		if ( '' === $this->account->iban ) {
			return null;
		}
		$parts = array(
			'SPD*1.0',
			'ACC:' . $this->account->iban,
			'AM:' . number_format( $this->amount, 2, '.', '' ),
			'CC:' . strtoupper( $this->currency ),
		);
		if ( '' !== $this->variable_symbol ) {
			$parts[] = 'X-VS:' . $this->variable_symbol;
		}
		$message = self::spayd_text( $this->message, 60 );
		if ( '' !== $message ) {
			$parts[] = 'MSG:' . $message;
		}
		return implode( '*', $parts );
	}

	/**
	 * Hvězdička je ve SPAYD oddělovač; text bez diakritiky čtou všechny banky.
	 */
	private static function spayd_text( string $text, int $max ): string {
		$ascii = function_exists( 'remove_accents' ) ? remove_accents( $text ) : $text;
		return mb_substr( trim( str_replace( '*', '', $ascii ) ), 0, $max );
	}
}

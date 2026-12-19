<?php
/**
 * Formulář ručního vystavení (prodej na místě, dárek, reklamace) převedený na ověřené hodnoty.
 * Bez WordPressu, aby šel testovat.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Recipient;

final readonly class ManualSaleRequest {

	public const MAX_QUANTITY = 50;

	/**
	 * @param int        $product_id     Produkt.
	 * @param int        $variation_id   Varianta (0 = žádná).
	 * @param int        $quantity       Počet kusů.
	 * @param Recipient  $recipient      Pro koho.
	 * @param string     $first_name     Jméno zákazníka.
	 * @param string     $last_name      Příjmení zákazníka.
	 * @param string     $email          E-mail zákazníka (může být prázdný).
	 * @param string     $phone          Telefon.
	 * @param string     $payment_method ID platební metody WooCommerce ('' = žádná).
	 * @param float|null $unit_price     Cena za kus, null = cena produktu.
	 * @param bool       $send_email     Poslat PDF zákazníkovi e-mailem.
	 * @param string     $note           Interní poznámka k objednávce.
	 */
	public function __construct(
		public int $product_id,
		public int $variation_id,
		public int $quantity,
		public Recipient $recipient,
		public string $first_name,
		public string $last_name,
		public string $email,
		public string $phone,
		public string $payment_method,
		public ?float $unit_price,
		public bool $send_email,
		public string $note,
	) {}

	/**
	 * @param array<array-key, mixed> $input Odeslaná data (bez lomítek).
	 * @throws InvalidValue Při neplatné hodnotě.
	 */
	public static function from_input( array $input ): self {
		$text = static fn( string $name, int $max = 100 ): string => mb_substr( trim( (string) preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', VoucherForm::text( $input, $name ) ) ), 0, $max );

		if ( 1 !== preg_match( '/^(\d{1,18}):(\d{1,18})$/', $text( 'product' ), $ids ) || (int) $ids[1] < 1 ) {
			throw InvalidValue::because( 'Choose a product.' );
		}
		$quantity = '' === $text( 'quantity' ) ? '1' : $text( 'quantity' );
		if ( 1 !== preg_match( '/^\d{1,2}$/', $quantity ) || (int) $quantity < 1 || (int) $quantity > self::MAX_QUANTITY ) {
			throw InvalidValue::because( 'The quantity must be 1 to 50.' );
		}
		$email = $text( 'email', 190 );
		if ( '' !== $email && false === filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
			throw InvalidValue::because( 'The email address is not valid.' );
		}
		$send = '1' === $text( 'send_email' );
		if ( $send && '' === $email ) {
			throw InvalidValue::because( 'Enter the customer email to send the voucher.' );
		}
		$price = str_replace( array( ' ', ',' ), array( '', '.' ), $text( 'price' ) );
		if ( '' !== $price && 1 !== preg_match( '/^\d{1,9}(\.\d{1,2})?$/', $price ) ) {
			throw InvalidValue::because( 'The price must be a number.' );
		}
		$method = $text( 'payment_method' );
		if ( '' !== $method && 1 !== preg_match( '/^[A-Za-z0-9_\-]{1,64}$/', $method ) ) {
			throw InvalidValue::because( 'Unknown payment method.' );
		}

		return new self(
			(int) $ids[1],
			(int) $ids[2],
			(int) $quantity,
			Recipient::from_input( $text( 'recipient' ) ),
			$text( 'first_name' ),
			$text( 'last_name' ),
			$email,
			$text( 'phone', 40 ),
			$method,
			'' === $price ? null : (float) $price,
			$send,
			$text( 'note', 500 ),
		);
	}
}

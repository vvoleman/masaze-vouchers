<?php
/**
 * Formulář ručního vystavení poukazu na recepci převedený na ověřené hodnoty.
 * Bez WordPressu, aby šel testovat.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Recipient;

final readonly class ManualSaleRequest {

	/**
	 * @param int           $product_id   Produkt.
	 * @param int           $variation_id Varianta (0 = žádná).
	 * @param Recipient     $recipient    Věnování na poukaz.
	 * @param string        $first_name   Jméno zákazníka.
	 * @param string        $last_name    Příjmení zákazníka.
	 * @param string        $email        E-mail zákazníka.
	 * @param string        $phone        Telefon.
	 * @param ManualPayment $payment      Jak zákazník zaplatil.
	 * @param string        $seller       Kdo poukaz prodal (do poznámky objednávky).
	 * @param bool          $send_email   Poslat PDF zákazníkovi e-mailem.
	 * @param string        $note         Interní poznámka k objednávce.
	 */
	public function __construct(
		public int $product_id,
		public int $variation_id,
		public Recipient $recipient,
		public string $first_name,
		public string $last_name,
		public string $email,
		public string $phone,
		public ManualPayment $payment,
		public string $seller,
		public bool $send_email,
		public string $note,
	) {}

	/**
	 * @param array<array-key, mixed> $input Odeslaná data (bez lomítek).
	 * @throws InvalidValue Při neplatné nebo chybějící hodnotě.
	 */
	public static function from_input( array $input ): self {
		$text = static fn( string $name, int $max = 100 ): string => mb_substr( trim( (string) preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', VoucherForm::text( $input, $name ) ) ), 0, $max );

		if ( 1 !== preg_match( '/^(\d{1,18}):(\d{1,18})$/', $text( 'product' ), $ids ) || (int) $ids[1] < 1 ) {
			throw InvalidValue::because( 'Choose a product.' );
		}
		if ( '' === $text( 'first_name' ) || '' === $text( 'last_name' ) ) {
			throw InvalidValue::because( 'Enter the customer first and last name.' );
		}
		$email = $text( 'email', 190 );
		if ( false === filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
			throw InvalidValue::because( 'The email address is not valid.' );
		}
		$payment = ManualPayment::tryFrom( $text( 'payment' ) ) ?? throw InvalidValue::because( 'Choose how the customer paid.' );

		return new self(
			(int) $ids[1],
			(int) $ids[2],
			Recipient::from_input( $text( 'recipient' ) ),
			$text( 'first_name' ),
			$text( 'last_name' ),
			$email,
			$text( 'phone', 40 ),
			$payment,
			$text( 'seller' ),
			'1' === $text( 'send_email' ),
			$text( 'note', 500 ),
		);
	}
}

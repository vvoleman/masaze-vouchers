<?php
/**
 * Převod odeslaných formulářů detailu poukazu na hodnoty domény. Bez WordPressu, aby šel testovat.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Recipient;
use Vvoleman\Vouchers\Domain\ServiceSnapshot;
use Vvoleman\Vouchers\Domain\VoucherEdit;

final class VoucherForm {

	/**
	 * @param array<array-key, mixed> $input Odeslaná data (bez lomítek).
	 * @throws InvalidValue Při neplatné hodnotě.
	 */
	public static function edit( array $input ): VoucherEdit {
		return new VoucherEdit(
			Recipient::from_input( self::text( $input, 'recipient' ) ),
			CalendarDate::from_string( self::text( $input, 'expires_on' ) ),
			ServiceSnapshot::of( self::text( $input, 'service_name' ), self::text( $input, 'service_variant' ) ),
		);
	}

	/**
	 * Počet vstupů k načerpání (1 až zbývající).
	 *
	 * @param array<array-key, mixed> $input Odeslaná data.
	 * @throws InvalidValue Když není kladné celé číslo.
	 */
	public static function entries( array $input ): int {
		$value = self::text( $input, 'entries' );
		if ( '' === $value ) {
			return 1;
		}
		if ( 1 !== preg_match( '/^[1-9]\d{0,2}$/', $value ) ) {
			throw InvalidValue::because( 'Enter a whole number of entries.' );
		}
		return (int) $value;
	}

	/**
	 * Idempotentní klíč z formuláře: opakované odeslání stejného formuláře nenačerpá dvakrát.
	 *
	 * @param array<array-key, mixed> $input Odeslaná data.
	 */
	public static function key( array $input ): string {
		$key = self::text( $input, 'request_key' );
		return 1 === preg_match( '/^[a-f0-9-]{36}$/', $key ) ? 'admin:' . $key : throw InvalidValue::because( 'The form is incomplete. Reload the page.' );
	}

	/**
	 * @param array<array-key, mixed> $input Odeslaná data.
	 * @param string                  $name  Pole.
	 */
	public static function text( array $input, string $name ): string {
		$value = $input[ $name ] ?? '';
		return is_string( $value ) ? trim( $value ) : '';
	}
}

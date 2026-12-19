<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit;

use Vvoleman\Vouchers\Domain\BankAccount;
use Vvoleman\Vouchers\Domain\PaymentRequest;
use PHPUnit\Framework\TestCase;

final class PaymentRequestTest extends TestCase {

	public function test_bank_account_from_bacs_option(): void {
		$account = BankAccount::from_bacs(
			array(
				array(
					'account_number' => ' 123456789 ',
					'sort_code'      => '0100',
					'iban'           => 'cz65 0100 0000 0001 2345 6789',
				),
			)
		);

		self::assertNotNull( $account );
		self::assertSame( '123456789/0100', $account->local() );
		self::assertSame( 'CZ6501000000000123456789', $account->iban );
	}

	public function test_bank_account_missing(): void {
		self::assertNull( BankAccount::from_bacs( '' ) );
		self::assertNull( BankAccount::from_bacs( array( array( 'account_number' => '' ) ) ) );
	}

	public function test_spayd(): void {
		$request = new PaymentRequest( new BankAccount( '123456789', '0100', 'CZ6501000000000123456789' ), 5700, 'czk', '#2026-1219', 'Poukaz 20261219*' );

		self::assertSame( '20261219', $request->variable_symbol );
		self::assertSame( 'SPD*1.0*ACC:CZ6501000000000123456789*AM:5700.00*CC:CZK*X-VS:20261219*MSG:Poukaz 20261219', $request->spayd() );
	}

	public function test_no_qr_without_iban(): void {
		$request = new PaymentRequest( new BankAccount( '123456789', '0100', '' ), 100, 'CZK', '42', '' );

		self::assertNull( $request->spayd() );
	}
}

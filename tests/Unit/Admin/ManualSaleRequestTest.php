<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Admin;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Admin\ManualPayment;
use Vvoleman\Vouchers\Admin\ManualSaleRequest;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final class ManualSaleRequestTest extends TestCase {

	private const VALID = array(
		'product'    => '10:11',
		'recipient'  => ' Pro Janu,   s láskou ',
		'first_name' => 'Petra',
		'last_name'  => 'Svobodová',
		'email'      => 'petra@example.cz',
		'phone'      => '+420 777 000 000',
		'payment'    => 'cash',
		'seller'     => 'Recepce',
		'send_email' => '1',
		'note'       => "Dárek\nod salonu",
	);

	public function test_parses_valid_input(): void {
		$r = ManualSaleRequest::from_input( self::VALID );

		self::assertSame( array( 10, 11 ), array( $r->product_id, $r->variation_id ) );
		self::assertSame( 'Pro Janu, s láskou', $r->recipient->name );
		self::assertSame( array( 'Petra', 'Svobodová', 'petra@example.cz' ), array( $r->first_name, $r->last_name, $r->email ) );
		self::assertSame( ManualPayment::Cash, $r->payment );
		self::assertSame( 'Recepce', $r->seller );
		self::assertTrue( $r->send_email );
		self::assertSame( 'Dárek od salonu', $r->note );
	}

	public function test_optional_fields(): void {
		$input = self::VALID;
		unset( $input['recipient'], $input['phone'], $input['seller'], $input['send_email'], $input['note'] );

		$r = ManualSaleRequest::from_input( $input );

		self::assertTrue( $r->recipient->is_empty() );
		self::assertSame( array( '', '', '' ), array( $r->phone, $r->seller, $r->note ) );
		self::assertFalse( $r->send_email );
	}

	public function test_transfer_is_the_bank_transfer_gateway(): void {
		self::assertSame( 'bacs', ManualSaleRequest::from_input( array( 'payment' => 'bacs' ) + self::VALID )->payment->value );
	}

	/**
	 * @return array<string, array{0: array<string, string>}>
	 */
	public static function invalid(): array {
		return array(
			'no product'    => array( array( 'product' => '' ) ),
			'zero product'  => array( array( 'product' => '0:0' ) ),
			'no first name' => array( array( 'first_name' => ' ' ) ),
			'no last name'  => array( array( 'last_name' => '' ) ),
			'no email'      => array( array( 'email' => '' ) ),
			'bad email'     => array( array( 'email' => 'nope' ) ),
			'no payment'    => array( array( 'payment' => '' ) ),
			'bad payment'   => array( array( 'payment' => 'cod' ) ),
		);
	}

	/**
	 * @param array<string, string> $change Změna platného vstupu.
	 */
	#[DataProvider( 'invalid' )]
	public function test_rejects( array $change ): void {
		$this->expectException( InvalidValue::class );
		ManualSaleRequest::from_input( array_merge( self::VALID, $change ) );
	}
}

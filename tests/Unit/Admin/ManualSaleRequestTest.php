<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Admin;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Admin\ManualSaleRequest;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final class ManualSaleRequestTest extends TestCase {

	private const VALID = array(
		'product'        => '10:11',
		'quantity'       => '2',
		'recipient'      => ' Jana ',
		'first_name'     => 'Petr',
		'last_name'      => 'Novák',
		'email'          => 'petr@example.com',
		'phone'          => '+420 777 000 000',
		'payment_method' => 'cod',
		'price'          => '1 290,50',
		'send_email'     => '1',
		'note'           => "Dárek\nod salonu",
	);

	public function test_parses_valid_input(): void {
		$r = ManualSaleRequest::from_input( self::VALID );

		self::assertSame( array( 10, 11, 2 ), array( $r->product_id, $r->variation_id, $r->quantity ) );
		self::assertSame( 'Jana', $r->recipient->name );
		self::assertSame( 1290.5, $r->unit_price );
		self::assertTrue( $r->send_email );
		self::assertSame( 'Dárek od salonu', $r->note );
	}

	public function test_defaults(): void {
		$r = ManualSaleRequest::from_input( array( 'product' => '10:0' ) );

		self::assertSame( 1, $r->quantity );
		self::assertNull( $r->unit_price );
		self::assertFalse( $r->send_email );
		self::assertSame( '', $r->email );
	}

	/**
	 * @return array<string, array{0: array<string, string>}>
	 */
	public static function invalid(): array {
		return array(
			'no product'      => array( array( 'product' => '' ) ),
			'zero product'    => array( array( 'product' => '0:0' ) ),
			'quantity'        => array( array( 'quantity' => '51' ) ),
			'email'           => array( array( 'email' => 'nope' ) ),
			'send no email'   => array( array( 'email' => '' ) ),
			'price'           => array( array( 'price' => '-5' ) ),
			'payment method'  => array( array( 'payment_method' => 'a b' ) ),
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

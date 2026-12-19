<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit;

use Vvoleman\Vouchers\Domain\Recipient;
use PHPUnit\Framework\TestCase;

final class RecipientTest extends TestCase {

	public function test_whitespace_is_normalised(): void {
		self::assertSame( 'Jana Nováková', (string) Recipient::from_input( "  Jana \t  Nováková \n" ) );
	}

	public function test_empty_input(): void {
		self::assertTrue( Recipient::from_input( '   ' )->is_empty() );
	}

	public function test_long_name_is_cut_to_fit_the_voucher(): void {
		$name = Recipient::from_input( str_repeat( 'ž', 80 ) )->name;

		self::assertSame( Recipient::MAX_LENGTH, mb_strlen( $name ) );
	}
}

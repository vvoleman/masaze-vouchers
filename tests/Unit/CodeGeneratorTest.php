<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit;

use Vvoleman\Vouchers\CodeGenerator;
use PHPUnit\Framework\TestCase;

final class CodeGeneratorTest extends TestCase {

	public function test_format(): void {
		$gen  = new CodeGenerator();
		$code = $gen->generate();
		self::assertMatchesRegularExpression( '/^AL-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $code );
		self::assertTrue( $gen->is_valid_format( $code ) );
	}

	public function test_no_ambiguous_characters(): void {
		$gen = new CodeGenerator();
		for ( $i = 0; $i < 500; $i++ ) {
			self::assertDoesNotMatchRegularExpression( '/[01OIL]/', substr( $gen->generate(), 3 ) );
		}
	}

	public function test_codes_are_unique_in_sample(): void {
		$gen   = new CodeGenerator();
		$codes = array();
		for ( $i = 0; $i < 5000; $i++ ) {
			$codes[] = $gen->generate();
		}
		self::assertCount( 5000, array_unique( $codes ) );
	}

	public function test_rejects_bad_format(): void {
		$gen = new CodeGenerator();
		self::assertFalse( $gen->is_valid_format( '123456' ) );
		self::assertFalse( $gen->is_valid_format( 'AL-0000-0000' ) );
		self::assertFalse( $gen->is_valid_format( "AL-ABCD-EFGH\n" ) );
	}
}

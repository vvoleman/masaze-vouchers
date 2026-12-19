<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\Code\CodeFormat;
use Vvoleman\Vouchers\Domain\Code\CodeGenerator;
use Vvoleman\Vouchers\Domain\Code\VoucherCode;
use Vvoleman\Vouchers\Domain\Exception\InvalidCode;
use Vvoleman\Vouchers\Domain\Exception\InvalidCodeFormat;

final class CodeGeneratorTest extends TestCase {

	public function test_default_format(): void {
		$format = CodeFormat::default( 'AL' );
		$code   = ( new CodeGenerator( $format ) )->generate();
		self::assertMatchesRegularExpression( '/^AL-[A-HJKMNP-Z2-9]{4}-[A-HJKMNP-Z2-9]{4}$/', $code->value );
		self::assertTrue( $format->matches( $code ) );
		self::assertEqualsWithDelta( 31 ** 8, $format->combinations(), 1.0 );
	}

	public function test_default_format_without_prefix(): void {
		$code = ( new CodeGenerator( CodeFormat::default( '' ) ) )->generate();
		self::assertMatchesRegularExpression( '/^[A-Z2-9]{4}-[A-Z2-9]{4}$/', $code->value );
	}

	public function test_custom_format_from_admin(): void {
		$format = CodeFormat::parse( '[A-Z0-9]{3}-[A-Z0-9]{3}' );
		$code   = ( new CodeGenerator( $format ) )->generate();
		self::assertMatchesRegularExpression( '/^[A-Z0-9]{3}-[A-Z0-9]{3}$/', $code->value );
		self::assertEqualsWithDelta( 36 ** 6, $format->combinations(), 1.0 );
	}

	public function test_short_formats_are_allowed(): void {
		self::assertEqualsWithDelta( 10.0, CodeFormat::parse( 'X[0-9]{1}' )->combinations(), 0.1 );
	}

	public function test_lowercase_classes_fold_to_uppercase(): void {
		$format = CodeFormat::parse( '[a-c]{2}' );
		self::assertEqualsWithDelta( 9.0, $format->combinations(), 0.1 );
		self::assertMatchesRegularExpression( '/^[ABC]{2}$/', ( new CodeGenerator( $format ) )->generate()->value );
	}

	public function test_no_ambiguous_characters_in_safe_alphabet(): void {
		$generator = new CodeGenerator( CodeFormat::default( 'X' ) );
		for ( $i = 0; $i < 300; $i++ ) {
			self::assertDoesNotMatchRegularExpression( '/[01OIL]/', substr( $generator->generate()->value, 2 ) );
		}
	}

	public function test_codes_are_unique_in_sample(): void {
		$generator = new CodeGenerator( CodeFormat::default( 'AL' ) );
		$codes     = array();
		for ( $i = 0; $i < 5000; $i++ ) {
			$codes[] = $generator->generate()->value;
		}
		self::assertCount( 5000, array_unique( $codes ) );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function invalid_formats(): array {
		return array(
			'no random group' => array( 'ABC-123' ),
			'unclosed group'  => array( '[A-Z{4}' ),
			'missing count'   => array( '[A-Z]' ),
			'zero count'      => array( '[A-Z]{0}' ),
			'too long group'  => array( '[A-Z]{33}' ),
			'symbols only'    => array( '[#$]{4}' ),
			'bad literal'     => array( 'AL<[A-Z]{4}' ),
			'too long code'   => array( str_repeat( '[A-Z]{30}', 3 ) ),
			'empty'           => array( '' ),
		);
	}

	#[DataProvider( 'invalid_formats' )]
	public function test_rejects_unreadable_format( string $pattern ): void {
		$this->expectException( InvalidCodeFormat::class );
		CodeFormat::parse( $pattern );
	}

	public function test_code_input_is_normalised(): void {
		$code = VoucherCode::from_input( "  al abcd\tefgh " );
		self::assertSame( 'ALABCDEFGH', $code->key );
		self::assertTrue( $code->equals( VoucherCode::from_string( 'AL-ABCD-EFGH' ) ) );
		self::assertTrue( CodeFormat::parse( 'AL-[A-H]{4}-[A-H]{4}' )->matches( $code ) );
		self::assertFalse( CodeFormat::parse( 'AL-[A-H]{4}-[A-H]{3}' )->matches( $code ) );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function invalid_codes(): array {
		return array(
			'empty'      => array( '' ),
			'separators' => array( '---' ),
			'html'       => array( '<script>' ),
			'newline'    => array( "AL-ABCD\nX" ),
			'too long'   => array( str_repeat( 'A', 65 ) ),
			'sql'        => array( "' OR 1=1 --" ),
		);
	}

	#[DataProvider( 'invalid_codes' )]
	public function test_rejects_malformed_code( string $input ): void {
		$this->expectException( InvalidCode::class );
		VoucherCode::from_string( $input );
	}
}

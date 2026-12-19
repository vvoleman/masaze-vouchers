<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit;

use Vvoleman\Vouchers\Domain\Validity;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidityTest extends TestCase {

	/**
	 * @return iterable<string, array{mixed, int}>
	 */
	public static function values(): iterable {
		yield 'číslo' => array( 6, 6 );
		yield 'text z formuláře' => array( '24', 24 );
		yield 'prázdné' => array( '', Validity::DEFAULT_MONTHS );
		yield 'nesmysl' => array( 'rok', Validity::DEFAULT_MONTHS );
		yield 'pod minimem' => array( 0, Validity::MIN_MONTHS );
		yield 'nad maximem' => array( 999, Validity::MAX_MONTHS );
	}

	#[DataProvider( 'values' )]
	public function test_from_mixed( mixed $value, int $months ): void {
		self::assertSame( $months, Validity::from_mixed( $value )->months );
	}

	public function test_until(): void {
		$until = Validity::from_mixed( 12 )->until( new DateTimeImmutable( '2026-12-19' ) );

		self::assertSame( '2027-12-19', $until->format( 'Y-m-d' ) );
	}
}

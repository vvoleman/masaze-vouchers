<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\CzechHolidays;

final class CzechHolidaysTest extends TestCase {

	/**
	 * @return iterable<string, array{0: string, 1: bool}>
	 */
	public static function days(): iterable {
		// Velký pátek a Velikonoční pondělí v různých letech.
		foreach ( array( '2024-03-29', '2024-04-01', '2025-04-18', '2025-04-21', '2026-04-03', '2026-04-06', '2027-03-26', '2027-03-29', '2038-04-23', '2038-04-26' ) as $day ) {
			yield $day => array( $day, true );
		}
		foreach ( array( '2026-01-01', '2026-05-01', '2026-05-08', '2026-07-05', '2026-07-06', '2026-09-28', '2026-10-28', '2026-11-17', '2026-12-24', '2026-12-25', '2026-12-26' ) as $day ) {
			yield $day => array( $day, true );
		}
		foreach ( array( '2026-04-02', '2026-04-07', '2026-12-23', '2026-12-28', '2026-12-31', '2027-01-02' ) as $day ) {
			yield $day => array( $day, false );
		}
	}

	#[DataProvider( 'days' )]
	public function test_holidays( string $day, bool $holiday ): void {
		self::assertSame( $holiday, CzechHolidays::includes( CalendarDate::from_string( $day ) ) );
	}
}

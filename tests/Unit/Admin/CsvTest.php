<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Admin\Csv;

final class CsvTest extends TestCase {

	public function test_quotes_and_neutralises_formulas(): void {
		self::assertSame( "\"AB-1\";\"Jana \"\"J\"\" Nová\";\"'=HYPERLINK(1)\";\"'-5\";\"-5\";\"\"\r\n", Csv::line( array( 'AB-1', 'Jana "J" Nová', '=HYPERLINK(1)', '-5', -5, '' ) ) );
	}
}

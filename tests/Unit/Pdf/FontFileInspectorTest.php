<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Pdf;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Infrastructure\Pdf\FontFileInspector;

final class FontFileInspectorTest extends TestCase {

	public function test_reads_family_and_weight(): void {
		$info = FontFileInspector::inspect( dirname( __DIR__, 3 ) . '/assets/fonts/Montserrat-Bold.ttf' );

		self::assertSame( 'Montserrat', $info['family'] );
		self::assertSame( 700, $info['weight'] );
		self::assertFalse( $info['italic'] );
	}

	public function test_rejects_files_that_are_not_fonts(): void {
		$file = tempnam( sys_get_temp_dir(), 'font' );
		file_put_contents( $file, str_repeat( '<?php echo 1; ?>', 20 ) );
		try {
			$this->expectException( InvalidValue::class );
			FontFileInspector::inspect( $file );
		} finally {
			unlink( $file );
		}
	}

	public function test_rejects_tiny_files(): void {
		$this->expectException( InvalidValue::class );
		FontFileInspector::inspect( __FILE__ . '.missing' );
	}
}

<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Pdf;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Application\Document\PdfFile;
use Vvoleman\Vouchers\Application\Document\ZipFile;
use ZipArchive;

final class ZipFileTest extends TestCase {

	public function test_archive_opens_with_all_files(): void {
		$zip = ZipFile::of( array( new PdfFile( 'voucher-A.pdf', '%PDF one' ), new PdfFile( 'voucher-A.pdf', '%PDF two' ), new PdfFile( 'č/../x.pdf', '' ) ) );

		$path = tempnam( sys_get_temp_dir(), 'zip' );
		self::assertIsString( $path );
		file_put_contents( $path, $zip );
		$archive = new ZipArchive();
		self::assertTrue( $archive->open( $path, ZipArchive::CHECKCONS ) );
		self::assertSame( 3, $archive->numFiles );
		self::assertSame( '%PDF one', $archive->getFromName( 'voucher-A.pdf' ) );
		self::assertSame( '%PDF two', $archive->getFromName( 'voucher-A-2.pdf' ) );
		self::assertSame( '-..-x.pdf', $archive->getNameIndex( 2 ) );
		$archive->close();
		unlink( $path );
	}
}

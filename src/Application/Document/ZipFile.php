<?php
/**
 * ZIP poskládaný v paměti (bez komprese, PDF se stejně skoro nezmenší). Nic se nezapisuje
 * na disk, takže hromadné stažení PDF neporušuje pravidlo „PDF se nikam neukládá“.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Document;

final class ZipFile {

	/**
	 * @param list<PdfFile> $files Soubory (stejné názvy dostanou pořadové číslo).
	 */
	public static function of( array $files ): string {
		$local           = '';
		$central         = '';
		$names           = array();
		[ $time, $date ] = self::dos_time();
		foreach ( $files as $file ) {
			$name = self::unique( $file->filename, $names );
			$crc  = crc32( $file->content );
			$size = strlen( $file->content );
			$head = pack( 'vvvvvVVVv', 20, 0x0800, 0, $time, $date, $crc, $size, $size, strlen( $name ) );

			$central .= pack( 'Vv', 0x02014b50, 20 ) . $head . pack( 'vvvvVV', 0, 0, 0, 0, 0, strlen( $local ) ) . $name;
			$local   .= pack( 'V', 0x04034b50 ) . $head . pack( 'v', 0 ) . $name . $file->content;
		}
		$count = count( $files );
		return $local . $central . pack( 'VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen( $central ), strlen( $local ), 0 );
	}

	/**
	 * @param string             $name  Požadovaný název.
	 * @param array<string,bool> $names Už použité názvy.
	 */
	private static function unique( string $name, array &$names ): string {
		$base      = preg_replace( '/[^A-Za-z0-9._-]+/', '-', $name ) ?? 'file';
		$candidate = $base;
		for ( $i = 2; isset( $names[ $candidate ] ); $i++ ) {
			$candidate = (string) preg_replace( '/(\.[^.]*)?$/', '-' . $i . '$1', $base, 1 );
		}
		$names[ $candidate ] = true;
		return $candidate;
	}

	/**
	 * @return array{0: int, 1: int}
	 */
	private static function dos_time(): array {
		$now = getdate();
		return array(
			( $now['hours'] << 11 ) | ( $now['minutes'] << 5 ) | intdiv( $now['seconds'], 2 ),
			( ( $now['year'] - 1980 ) << 9 ) | ( $now['mon'] << 5 ) | $now['mday'],
		);
	}
}

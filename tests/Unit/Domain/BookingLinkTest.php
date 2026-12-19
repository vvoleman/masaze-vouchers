<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\BookingLink;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final class BookingLinkTest extends TestCase {

	public function test_matches_path_only_when_target_is_set(): void {
		$link = BookingLink::of( '/Rezervace/', 'https://booking.example.com/salon?x=1' );
		self::assertSame( 'rezervace', $link->path );
		self::assertTrue( $link->matches( 'rezervace/' ) );
		self::assertTrue( $link->matches( 'REZERVACE' ) );
		self::assertFalse( $link->matches( 'rezervace/x' ) );
		self::assertFalse( BookingLink::of( '', '' )->matches( 'rezervace' ) );
		self::assertSame( 'objednat/online', BookingLink::of( 'objednat/online', '' )->path );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function invalid(): array {
		return array(
			'http'       => array( 'rezervace', 'http://booking.example.com' ),
			'javascript' => array( 'rezervace', 'javascript:alert(1)' ),
			'no host'    => array( 'rezervace', 'https:///x' ),
			'userinfo'   => array( 'rezervace', 'https://a:b@example.com' ),
			'quote'      => array( 'rezervace', 'https://example.com/"x' ),
			'bad path'   => array( '../wp-admin', 'https://example.com' ),
			'space path' => array( 're zervace', 'https://example.com' ),
		);
	}

	#[DataProvider( 'invalid' )]
	public function test_rejects( string $path, string $target ): void {
		$this->expectException( InvalidValue::class );
		BookingLink::of( $path, $target );
	}
}

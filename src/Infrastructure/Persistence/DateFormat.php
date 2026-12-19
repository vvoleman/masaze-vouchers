<?php
/**
 * Převod okamžiků mezi PHP a sloupci DATETIME (vždy UTC).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

use DateTimeImmutable;
use DateTimeZone;

final class DateFormat {

	public const SQL = 'Y-m-d H:i:s';

	public static function to_sql( ?DateTimeImmutable $moment ): ?string {
		return $moment?->setTimezone( new DateTimeZone( 'UTC' ) )->format( self::SQL );
	}

	public static function from_sql( mixed $value ): ?DateTimeImmutable {
		if ( ! is_string( $value ) || '' === $value || str_starts_with( $value, '0000' ) ) {
			return null;
		}
		$moment = DateTimeImmutable::createFromFormat( self::SQL, $value, new DateTimeZone( 'UTC' ) );
		return false === $moment ? null : $moment;
	}

	public static function required( mixed $value ): DateTimeImmutable {
		return self::from_sql( $value ) ?? throw new DatabaseError( 'Missing datetime in a stored row.' );
	}
}

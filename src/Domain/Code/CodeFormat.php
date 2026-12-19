<?php
/**
 * Formát kódu poukazu nastavitelný správcem.
 *
 * Zápis: pevné znaky a skupiny náhodných znaků `[třída]{počet}`, např. `AL-[A-Z0-9]{4}-[A-Z0-9]{4}`.
 * Třída povoluje rozsahy (A-Z, 0-9) i výčet znaků. Kódy jsou nezávislé na velikosti písmen,
 * proto se třídy převádí na velká písmena. Plugin žádný formát nezakazuje, jen spočítá
 * počet kombinací, aby ho správce viděl v nastavení.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Code;

use Vvoleman\Vouchers\Domain\Exception\InvalidCodeFormat;

final readonly class CodeFormat {

	/** Abeceda bez zaměnitelných znaků (0/O, 1/I/L). */
	public const SAFE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

	public const MAX_LENGTH       = 64;
	public const MAX_GROUP_LENGTH = 32;

	/**
	 * @param string                    $pattern Původní zápis.
	 * @param list<string|CodeSegment>  $segments Pevné znaky (string) a náhodné skupiny.
	 */
	private function __construct( public string $pattern, public array $segments ) {}

	/**
	 * Výchozí formát: prefix + 2 × 4 znaky z bezpečné abecedy.
	 *
	 * @param string $prefix Pevný začátek kódu (může být prázdný).
	 */
	public static function default( string $prefix ): self {
		$group = '[' . self::SAFE_ALPHABET . ']{4}';
		return self::parse( ( '' === $prefix ? '' : $prefix . '-' ) . $group . '-' . $group );
	}

	/**
	 * @param string $pattern Zápis formátu.
	 * @throws InvalidCodeFormat Když zápis nejde přečíst.
	 */
	public static function parse( string $pattern ): self {
		$segments = array();
		$literal  = '';
		$length   = 0;
		$random   = 0;
		$offset   = 0;
		$total    = strlen( $pattern );

		while ( $offset < $total ) {
			$char = $pattern[ $offset ];
			if ( '[' === $char ) {
				if ( 1 !== preg_match( '/\G\[([^\]]+)\]\{(\d{1,2})\}/', $pattern, $match, 0, $offset ) ) {
					throw InvalidCodeFormat::because( 'A group must look like [A-Z0-9]{4}.' );
				}
				$count = (int) $match[2];
				if ( $count < 1 || $count > self::MAX_GROUP_LENGTH ) {
					throw InvalidCodeFormat::because( 'A group must have 1 to 32 characters.' );
				}
				if ( '' !== $literal ) {
					$segments[] = $literal;
					$literal    = '';
				}
				$segments[] = new CodeSegment( self::expand_class( $match[1] ), $count );
				$length    += $count;
				$random    += $count;
				$offset    += strlen( $match[0] );
				continue;
			}
			if ( 1 !== preg_match( '/^[A-Za-z0-9\-_\/.]$/', $char ) ) {
				throw InvalidCodeFormat::because( 'Fixed characters may be letters, digits, - _ / and dots.' );
			}
			$literal .= strtoupper( $char );
			++$length;
			++$offset;
		}
		if ( '' !== $literal ) {
			$segments[] = $literal;
		}
		if ( 0 === $random ) {
			throw InvalidCodeFormat::because( 'The format needs at least one group of random characters.' );
		}
		if ( $length > self::MAX_LENGTH ) {
			throw InvalidCodeFormat::because( 'A code can have at most 64 characters.' );
		}
		return new self( $pattern, $segments );
	}

	/**
	 * Počet možných kódů (jako float, u dlouhých formátů přesahuje int).
	 */
	public function combinations(): float {
		$total = 1.0;
		foreach ( $this->segments as $segment ) {
			if ( $segment instanceof CodeSegment ) {
				$total *= strlen( $segment->alphabet ) ** $segment->length;
			}
		}
		return $total;
	}

	/**
	 * Odpovídá kód formátu? Porovnává normalizovaný klíč (bez oddělovačů, velká písmena).
	 *
	 * @param VoucherCode $code Kód.
	 */
	public function matches( VoucherCode $code ): bool {
		$regex = '';
		foreach ( $this->segments as $segment ) {
			$regex .= $segment instanceof CodeSegment
				? '[' . preg_quote( $segment->alphabet, '/' ) . ']{' . $segment->length . '}'
				: preg_quote( VoucherCode::key_of( $segment ), '/' );
		}
		return 1 === preg_match( '/^' . $regex . '\z/', $code->key );
	}

	/**
	 * @param string $spec Obsah hranatých závorek.
	 * @throws InvalidCodeFormat Když třída nemá žádný platný znak.
	 */
	private static function expand_class( string $spec ): string {
		$chars  = array();
		$spec   = strtoupper( $spec );
		$length = strlen( $spec );
		for ( $i = 0; $i < $length; $i++ ) {
			if ( $i + 2 < $length && '-' === $spec[ $i + 1 ] ) {
				foreach ( range( $spec[ $i ], $spec[ $i + 2 ] ) as $char ) {
					$chars[ (string) $char ] = true;
				}
				$i += 2;
				continue;
			}
			$chars[ $spec[ $i ] ] = true;
		}
		$alphabet = implode( '', array_keys( array_filter( $chars, static fn( $v, $c ): bool => 1 === preg_match( '/^[A-Z0-9]$/', (string) $c ), ARRAY_FILTER_USE_BOTH ) ) );
		if ( '' === $alphabet ) {
			throw InvalidCodeFormat::because( 'A group may contain only letters and digits.' );
		}
		return $alphabet;
	}
}

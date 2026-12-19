<?php
/**
 * Přísné čtení hodnot z pole definice šablony (JSON z editoru nebo importu).
 * Co neodpovídá typu nebo rozsahu, skončí výjimkou; nic se tiše neopravuje.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

use BackedEnum;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final class Input {

	/**
	 * @param array<mixed> $data Data.
	 * @param string       $key  Klíč.
	 * @param float        $min  Minimum.
	 * @param float        $max  Maximum.
	 * @throws InvalidValue Když hodnota chybí nebo je mimo rozsah.
	 */
	public static function number( array $data, string $key, float $min, float $max, ?float $fallback = null ): float {
		$value = $data[ $key ] ?? $fallback;
		if ( ! is_int( $value ) && ! is_float( $value ) ) {
			throw InvalidValue::because( sprintf( 'Template field "%s" must be a number.', $key ) );
		}
		if ( $value < $min || $value > $max ) {
			throw InvalidValue::because( sprintf( 'Template field "%s" must be between %s and %s.', $key, $min, $max ) );
		}
		return round( (float) $value, 2 );
	}

	/**
	 * @param array<mixed> $data     Data.
	 * @param string       $key      Klíč.
	 * @param int          $max      Maximální délka.
	 * @param string       $fallback Výchozí hodnota.
	 * @throws InvalidValue Když hodnota není text nebo je příliš dlouhá.
	 */
	public static function text( array $data, string $key, int $max, string $fallback = '' ): string {
		$value = $data[ $key ] ?? $fallback;
		if ( ! is_string( $value ) ) {
			throw InvalidValue::because( sprintf( 'Template field "%s" must be a string.', $key ) );
		}
		if ( mb_strlen( $value ) > $max ) {
			throw InvalidValue::too_long( $max );
		}
		return $value;
	}

	/**
	 * @param array<mixed> $data     Data.
	 * @param string       $key      Klíč.
	 * @param bool         $fallback Výchozí hodnota.
	 * @throws InvalidValue Když hodnota není bool.
	 */
	public static function flag( array $data, string $key, bool $fallback = false ): bool {
		$value = $data[ $key ] ?? $fallback;
		if ( ! is_bool( $value ) ) {
			throw InvalidValue::because( sprintf( 'Template field "%s" must be true or false.', $key ) );
		}
		return $value;
	}

	/**
	 * Kladné ID (příloha z knihovny médií) nebo null.
	 *
	 * @param array<mixed> $data Data.
	 * @param string       $key  Klíč.
	 * @throws InvalidValue Když hodnota není kladné celé číslo.
	 */
	public static function id( array $data, string $key ): ?int {
		$value = $data[ $key ] ?? null;
		if ( null === $value ) {
			return null;
		}
		if ( ! is_int( $value ) || $value < 1 ) {
			throw InvalidValue::because( sprintf( 'Template field "%s" must be a positive integer.', $key ) );
		}
		return $value;
	}

	/**
	 * @template T of BackedEnum
	 * @param array<mixed>    $data     Data.
	 * @param string          $key      Klíč.
	 * @param class-string<T> $type     Výčet.
	 * @param T               $fallback Výchozí hodnota.
	 * @return T
	 * @throws InvalidValue Když hodnota do výčtu nepatří.
	 */
	public static function choice( array $data, string $key, string $type, BackedEnum $fallback ): BackedEnum {
		$value = $data[ $key ] ?? $fallback->value;
		$case  = is_string( $value ) || is_int( $value ) ? $type::tryFrom( $value ) : null;
		if ( null === $case ) {
			throw InvalidValue::because( sprintf( 'Template field "%s" has an unknown value.', $key ) );
		}
		return $case;
	}

	/**
	 * @param array<mixed> $data Data.
	 * @param string       $key  Klíč.
	 * @return array<mixed>
	 * @throws InvalidValue Když hodnota není pole.
	 */
	public static function map( array $data, string $key ): array {
		$value = $data[ $key ] ?? array();
		if ( ! is_array( $value ) ) {
			throw InvalidValue::because( sprintf( 'Template field "%s" must be an object or a list.', $key ) );
		}
		return $value;
	}

	/**
	 * Barva ve tvaru #rrggbb (malými písmeny).
	 *
	 * @param array<mixed> $data     Data.
	 * @param string       $key      Klíč.
	 * @param string       $fallback Výchozí barva.
	 * @throws InvalidValue Když hodnota není barva.
	 */
	public static function color( array $data, string $key, string $fallback ): string {
		$value = $data[ $key ] ?? $fallback;
		if ( ! is_string( $value ) || 1 !== preg_match( '/^#[0-9a-fA-F]{6}$/', $value ) ) {
			throw InvalidValue::because( sprintf( 'Template field "%s" must be a color like #c2187a.', $key ) );
		}
		return strtolower( $value );
	}

	/**
	 * Ověří barvu #rrggbb (malými písmeny) v konstruktorech hodnot.
	 *
	 * @param string $color Barva.
	 * @throws InvalidValue Když to není barva v kanonickém tvaru.
	 */
	public static function assert_color( string $color ): void {
		if ( 1 !== preg_match( '/^#[0-9a-f]{6}$/', $color ) ) {
			throw InvalidValue::because( 'Color must look like #c2187a.' );
		}
	}
}

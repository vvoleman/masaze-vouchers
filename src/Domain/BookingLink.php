<?php
/**
 * Krátký odkaz na rezervace (<web>/rezervace): na poukazu je jen tahle adresa a web
 * přesměruje na rezervační systém z nastavení. Vytištěné poukazy tak přežijí změnu systému.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class BookingLink {

	public const DEFAULT_PATH = 'rezervace';

	private function __construct( public string $path, public string $target ) {}

	/**
	 * @param string $path   Cesta na webu bez lomítek (malá písmena, číslice, pomlčky, lomítka uvnitř).
	 * @param string $target Cílová adresa (https), prázdná = přesměrování vypnuté.
	 * @throws InvalidValue Při neplatné cestě nebo cíli.
	 */
	public static function of( string $path, string $target ): self {
		return new self( self::path( $path ), self::target( $target ) );
	}

	/**
	 * @throws InvalidValue Při neplatné cestě.
	 */
	public static function path( string $path ): string {
		$path = trim( strtolower( trim( $path ) ), '/' );
		if ( '' === $path ) {
			return self::DEFAULT_PATH;
		}
		if ( 1 !== preg_match( '#^[a-z0-9][a-z0-9-]{0,39}(/[a-z0-9][a-z0-9-]{0,39}){0,2}$#', $path ) ) {
			throw InvalidValue::because( 'The short link may contain lowercase letters, digits, hyphens and slashes.' );
		}
		return $path;
	}

	/**
	 * @throws InvalidValue Když cíl není adresa https.
	 */
	public static function target( string $target ): string {
		$target = trim( $target );
		if ( '' === $target ) {
			return '';
		}
		$parts = parse_url( $target ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- čistá doména bez WordPressu.
		if ( strlen( $target ) > 2000 || false === $parts || 'https' !== ( $parts['scheme'] ?? '' ) || '' === ( $parts['host'] ?? '' ) || isset( $parts['user'] ) || 1 === preg_match( '/[\s<>"]/', $target ) ) {
			throw InvalidValue::because( 'The booking address must start with https://.' );
		}
		return $target;
	}

	public function is_active(): bool {
		return '' !== $this->target;
	}

	/**
	 * Vede požadavek na krátký odkaz?
	 *
	 * @param string $request Cesta požadavku bez domény a parametrů (např. „rezervace/“).
	 */
	public function matches( string $request ): bool {
		return $this->is_active() && strtolower( trim( $request, '/' ) ) === $this->path;
	}
}

<?php
/**
 * Tvar ID rodiny fontu (např. montserrat, custom-3).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

use Vvoleman\Vouchers\Domain\Ascii;

final class FontFamilyId {

	public const PATTERN = '/^[a-z0-9][a-z0-9-]{0,39}$/';

	/**
	 * ID z názvu rodiny: malá písmena bez diakritiky, mezery jako pomlčky.
	 *
	 * @param string $name Název rodiny.
	 */
	public static function from_name( string $name ): string {
		$ascii = strtolower( Ascii::from( $name ) );
		$slug  = trim( (string) preg_replace( '/[^a-z0-9]+/', '-', $ascii ), '-' );
		return '' === $slug ? 'font' : substr( $slug, 0, 40 );
	}
}

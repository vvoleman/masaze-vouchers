<?php
/**
 * Formát stránky poukazu v milimetrech (na výšku).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

// phpcs:disable PHPCompatibility -- enum s metodou, sniffy PHPCompatibility enumy neznají.
enum PageSize: string {

	case A4 = 'A4';
	case A5 = 'A5';
	case A6 = 'A6';
	case DL = 'DL';

	/**
	 * Šířka a výška v mm pro danou orientaci.
	 *
	 * @param Orientation $orientation Orientace.
	 * @return array{0: float, 1: float}
	 */
	public function dimensions( Orientation $orientation ): array {
		[ $width, $height ] = match ( $this ) {
			self::A4 => array( 210.0, 297.0 ),
			self::A5 => array( 148.0, 210.0 ),
			self::A6 => array( 105.0, 148.0 ),
			self::DL => array( 99.0, 210.0 ),
		};
		return Orientation::Landscape === $orientation ? array( $height, $width ) : array( $width, $height );
	}
}
// phpcs:enable

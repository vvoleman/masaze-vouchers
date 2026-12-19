<?php
/**
 * Fonty přibalené k pluginu (s češtinou, otevřené licence). DejaVu Sans je součástí Dompdf.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Pdf;

use Vvoleman\Vouchers\Application\Port\FontLibrary;
use Vvoleman\Vouchers\Domain\Template\FontFace;

final readonly class BundledFonts implements FontLibrary {

	private const FILES = array(
		array( 'montserrat', 'Montserrat', 300, 'Montserrat-Light.ttf' ),
		array( 'montserrat', 'Montserrat', 400, 'Montserrat-Regular.ttf' ),
		array( 'montserrat', 'Montserrat', 700, 'Montserrat-Bold.ttf' ),
		array( 'open-sans', 'Open Sans', 400, 'OpenSans-Regular.ttf' ),
		array( 'open-sans', 'Open Sans', 700, 'OpenSans-Bold.ttf' ),
		array( 'roboto-slab', 'Roboto Slab', 400, 'RobotoSlab-Regular.ttf' ),
		array( 'roboto-slab', 'Roboto Slab', 700, 'RobotoSlab-Bold.ttf' ),
	);

	/**
	 * @param string $fonts_dir  Složka assets/fonts pluginu.
	 * @param string $dejavu_dir Složka fontů Dompdf (DejaVu Sans).
	 */
	public function __construct( private string $fonts_dir, private string $dejavu_dir ) {}

	public function faces(): array {
		$faces = array();
		foreach ( self::FILES as [ $family, $label, $weight, $file ] ) {
			$faces[] = new FontFace( $family, $label, $weight, false, $this->fonts_dir . '/' . $file );
		}
		$faces[] = new FontFace( 'dejavu-sans', 'DejaVu Sans', 400, false, $this->dejavu_dir . '/DejaVuSans.ttf' );
		$faces[] = new FontFace( 'dejavu-sans', 'DejaVu Sans', 700, false, $this->dejavu_dir . '/DejaVuSans-Bold.ttf' );
		return $faces;
	}
}

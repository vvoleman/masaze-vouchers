<?php
/**
 * PDF přes Dompdf, celé v paměti. Vzdálené zdroje, PHP i JavaScript jsou vypnuté;
 * obrázky přicházejí jako data URI, fonty se registrují ze známých souborů.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Pdf;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;
use Vvoleman\Vouchers\Application\Port\DocumentRenderer;
use Vvoleman\Vouchers\Application\Port\FontLibrary;
use Vvoleman\Vouchers\Application\Port\GlyphMetrics;
use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Domain\Template\Text\FaceChooser;

final readonly class DompdfRenderer implements DocumentRenderer {

	private const POINTS_PER_MM = 72 / 25.4;

	/**
	 * @param FontLibrary $fonts     Fonty.
	 * @param ImageSource  $images    Obrázky.
	 * @param GlyphMetrics $metrics   Šířky znaků pro sazbu textu.
	 * @param string       $cache_dir Zapisovatelná složka pro metriky fontů Dompdf (ne veřejná data).
	 */
	public function __construct(
		private FontLibrary $fonts,
		private ImageSource $images,
		private GlyphMetrics $metrics,
		private string $cache_dir,
	) {}

	public function render( TemplateDefinition $definition, Placeholders $values ): string {
		return $this->pdf( $definition, $this->html( $definition, $values ) );
	}

	public function html( TemplateDefinition $definition, Placeholders $values ): string {
		$families = array_values( array_unique( array_map( static fn( $face ): string => $face->family, $this->fonts->faces() ) ) );
		return ( new HtmlLayout( $this->images, $this->metrics, $families ) )->html( $definition, $values );
	}

	private function pdf( TemplateDefinition $definition, string $html ): string {
		if ( ! is_dir( $this->cache_dir ) && ! mkdir( $this->cache_dir, 0755, true ) && ! is_dir( $this->cache_dir ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- složku cache vytváří i testy bez WordPressu.
			throw new RuntimeException( 'Cannot create the PDF font cache directory.' );
		}
		$faces  = $this->fonts->faces();
		$wanted = array_unique( array_merge( $definition->font_ids(), array( HtmlLayout::FALLBACK_FONT ) ) );
		$slots  = array();
		foreach ( $wanted as $family ) {
			foreach ( array( false, true ) as $bold ) {
				foreach ( array( false, true ) as $italic ) {
					$face = FaceChooser::pick( $faces, $family, $bold, $italic );
					if ( null !== $face && is_readable( $face->path ) ) {
						$slots[] = array( $family, $bold, $italic, $face->path );
					}
				}
			}
		}

		$options = new Options();
		$options->setIsRemoteEnabled( false );
		$options->setIsPhpEnabled( false );
		$options->setIsJavascriptEnabled( false );
		$options->setIsHtml5ParserEnabled( true );
		$options->setIsFontSubsettingEnabled( true );
		$options->setDefaultFont( HtmlLayout::FALLBACK_FONT );
		$options->setFontDir( $this->cache_dir );
		$options->setFontCache( $this->cache_dir );
		$options->setTempDir( $this->cache_dir );
		$options->setChroot( array_values( array_unique( array_merge( array( $this->cache_dir ), array_map( static fn( array $slot ): string => dirname( $slot[3] ), $slots ) ) ) ) );
		$options->setDpi( 96 );

		$dompdf  = new Dompdf( $options );
		$metrics = $dompdf->getFontMetrics();
		// Každé místo rodiny (normal, bold, italic, bold_italic) dostane soubor podle FaceChooser, stejný jako při měření textu.
		foreach ( $slots as [ $family, $bold, $italic, $path ] ) {
			$metrics->registerFont(
				array(
					'family' => $family,
					'weight' => $bold ? 'bold' : 'normal',
					'style'  => $italic ? 'italic' : 'normal',
				),
				'file://' . $path
			);
		}

		[ $width, $height ] = $definition->dimensions();
		$dompdf->setPaper( array( 0.0, 0.0, $width * self::POINTS_PER_MM, $height * self::POINTS_PER_MM ) );
		$dompdf->loadHtml( $html, 'UTF-8' );
		$dompdf->render();
		return (string) $dompdf->output();
	}
}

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
use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;

final readonly class DompdfRenderer implements DocumentRenderer {

	private const POINTS_PER_MM = 72 / 25.4;

	/**
	 * @param FontLibrary $fonts     Fonty.
	 * @param ImageSource $images    Obrázky.
	 * @param string      $cache_dir Zapisovatelná složka pro metriky fontů Dompdf (ne veřejná data).
	 */
	public function __construct(
		private FontLibrary $fonts,
		private ImageSource $images,
		private string $cache_dir,
	) {}

	public function render( TemplateDefinition $definition, Placeholders $values ): string {
		return $this->pdf( $definition, $this->html( $definition, $values ) );
	}

	public function html( TemplateDefinition $definition, Placeholders $values ): string {
		$families = array_values( array_unique( array_map( static fn( $face ): string => $face->family, $this->fonts->faces() ) ) );
		return ( new HtmlLayout( $this->images, $families ) )->html( $definition, $values );
	}

	private function pdf( TemplateDefinition $definition, string $html ): string {
		if ( ! is_dir( $this->cache_dir ) && ! mkdir( $this->cache_dir, 0755, true ) && ! is_dir( $this->cache_dir ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- složku cache vytváří i testy bez WordPressu.
			throw new RuntimeException( 'Cannot create the PDF font cache directory.' );
		}
		$wanted = array_merge( $definition->font_ids(), array( HtmlLayout::FALLBACK_FONT ) );
		$faces  = array_values( array_filter( $this->fonts->faces(), static fn( $face ): bool => in_array( $face->family, $wanted, true ) && is_readable( $face->path ) ) );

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
		$options->setChroot( array_values( array_unique( array_merge( array( $this->cache_dir ), array_map( static fn( $face ): string => dirname( $face->path ), $faces ) ) ) ) );
		$options->setDpi( 96 );

		$dompdf  = new Dompdf( $options );
		$metrics = $dompdf->getFontMetrics();
		foreach ( $faces as $face ) {
			$metrics->registerFont(
				array(
					'family' => $face->family,
					'weight' => (string) $face->weight,
					'style'  => $face->italic ? 'italic' : 'normal',
				),
				'file://' . $face->path
			);
		}

		[ $width, $height ] = $definition->dimensions();
		$dompdf->setPaper( array( 0.0, 0.0, $width * self::POINTS_PER_MM, $height * self::POINTS_PER_MM ) );
		$dompdf->loadHtml( $html, 'UTF-8' );
		$dompdf->render();
		return (string) $dompdf->output();
	}
}

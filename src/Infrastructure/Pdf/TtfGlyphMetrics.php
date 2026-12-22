<?php
/**
 * Šířky znaků přímo ze souboru TTF (tabulky cmap, hmtx a head), zaokrouhlené na tisíciny em
 * stejně jako metriky, které si z fontu sestaví Dompdf, a výška písma z tabulky hhea. Znak, který font nemá, má šířku
 * znaku U+FFFD, a když chybí i ten, šířku mezery (stejně jako Cpdf::getTextWidth).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Pdf;

use FontLib\Font;
use FontLib\TrueType\File;
use RuntimeException;
use Vvoleman\Vouchers\Application\Port\FontLibrary;
use Vvoleman\Vouchers\Application\Port\GlyphMetrics;
use Vvoleman\Vouchers\Domain\Template\FontFace;
use Vvoleman\Vouchers\Domain\Template\Text\FaceChooser;
use Vvoleman\Vouchers\Domain\Template\Text\GlyphWidths;

final class TtfGlyphMetrics implements GlyphMetrics {

	/** @var array<string, array{GlyphWidths, float}> Načtené soubory podle cesty (šířky, výška). */
	private array $loaded = array();

	public function __construct( private readonly FontLibrary $fonts ) {}

	public function widths( string $family, bool $bold, bool $italic ): GlyphWidths {
		return $this->of_face( $this->face( $family, $bold, $italic ) );
	}

	public function height( string $family, bool $bold, bool $italic ): float {
		return $this->load( $this->face( $family, $bold, $italic ) )[1];
	}

	/**
	 * Soubor, který pro rodinu a řez použije PDF (neznámá rodina dostane náhradní font).
	 *
	 * @param string $family Rodina.
	 * @param bool   $bold   Tučné.
	 * @param bool   $italic Kurzíva.
	 * @throws RuntimeException Když chybí i náhradní font.
	 */
	public function face( string $family, bool $bold, bool $italic ): FontFace {
		$faces = $this->fonts->faces();
		$face  = FaceChooser::pick( $faces, $family, $bold, $italic ) ?? FaceChooser::pick( $faces, HtmlLayout::FALLBACK_FONT, $bold, $italic );
		if ( null === $face ) {
			throw new RuntimeException( 'The fallback font is missing.' );
		}
		return $face;
	}

	public function of_face( FontFace $face ): GlyphWidths {
		return $this->load( $face )[0];
	}

	/**
	 * @param FontFace $face Řez.
	 * @return array{GlyphWidths, float}
	 */
	private function load( FontFace $face ): array {
		return $this->loaded[ $face->path ] ??= self::read( $face->path );
	}

	/**
	 * @param string $path Soubor TTF.
	 * @return array{GlyphWidths, float} Šířky znaků a výška písma v em.
	 * @throws RuntimeException Když soubor nejde přečíst.
	 */
	private static function read( string $path ): array {
		$font = is_readable( $path ) ? Font::load( $path ) : null;
		if ( ! $font instanceof File ) {
			throw new RuntimeException( 'Cannot read the font file.' );
		}
		try {
			$font->parseTableEntries();
			$units = (int) $font->getData( 'head', 'unitsPerEm' );
			$hmtx  = (array) $font->getData( 'hmtx' );
			$hhea  = (array) $font->getData( 'hhea' );
			$map   = $font->getUnicodeCharMap();
		} finally {
			$font->close();
		}
		$width  = static function ( int $code ) use ( $map, $hmtx, $units ): ?int {
			if ( ! isset( $map[ $code ] ) || $units <= 0 ) {
				return null;
			}
			$metric = $hmtx[ $map[ $code ] ] ?? $hmtx[0] ?? array( 0 );
			return (int) round( (int) $metric[0] * 1000 / $units );
		};
		$widths = array();
		foreach ( GlyphWidths::RANGES as [ $from, $to ] ) {
			for ( $code = $from; $code <= $to; $code++ ) {
				$value = $width( $code );
				if ( null !== $value ) {
					$widths[ $code ] = $value;
				}
			}
		}
		$height = $units > 0 ? ( (int) ( $hhea['ascent'] ?? 0 ) - (int) ( $hhea['descent'] ?? 0 ) ) / $units : 0.0;
		return array( new GlyphWidths( $widths, $width( 0xFFFD ) ?? $widths[0x20] ?? 500 ), $height > 0 ? $height : 1.0 );
	}
}

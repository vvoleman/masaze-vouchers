<?php
/**
 * Převede definici šablony s dosazenými údaji na HTML pro Dompdf.
 * Prvky jsou absolutně umístěné v milimetrech; každý text se escapuje.
 * Text vysází TextFitter (stejně jako editor) a každý řádek dostane vlastní pozici,
 * takže Dompdf nic nezalamuje ani nezarovnává podle sebe.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Pdf;

use Vvoleman\Vouchers\Application\Port\GlyphMetrics;
use Vvoleman\Vouchers\Domain\Template\Element;
use Vvoleman\Vouchers\Domain\Template\ElementType;
use Vvoleman\Vouchers\Domain\Template\Page;
use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Domain\Template\Text\FaceChooser;
use Vvoleman\Vouchers\Domain\Template\Text\FitBox;
use Vvoleman\Vouchers\Domain\Template\Text\TextFitter;
use Vvoleman\Vouchers\Domain\Template\TextStyle;

final readonly class HtmlLayout {

	public const FALLBACK_FONT = 'dejavu-sans';

	/**
	 * Kde má být účaří řádku: 0,8 výšky řádku od jeho horního okraje (stejně v editoru).
	 */
	private const BASELINE = 0.8;

	/**
	 * Kam účaří klade Dompdf: 0,8 (FrameReflower\Block) × 1,1 (Options::$fontHeightRatio)
	 * × výška písma v em × výška řádku. Změřeno na Montserrat, Open Sans i DejaVu Sans.
	 */
	private const DOMPDF_BASELINE = 0.8 * 1.1;

	/**
	 * @param ImageSource  $images  Obrázky z knihovny médií.
	 * @param GlyphMetrics $metrics Šířky znaků pro sazbu.
	 * @param list<string> $fonts   Dostupné rodiny fontů (neznámá se nahradí DejaVu Sans).
	 */
	public function __construct( private ImageSource $images, private GlyphMetrics $metrics, private array $fonts ) {}

	public function html( TemplateDefinition $definition, Placeholders $values ): string {
		[ $width, $height ] = $definition->dimensions();
		$pages              = array();
		foreach ( $definition->pages as $index => $page ) {
			$pages[] = $this->page( $page, $values, $width, $height, 0 === $index );
		}
		return '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
			. '@page{margin:0}'
			. 'html,body{margin:0;padding:0}'
			. '.page{position:relative;overflow:hidden;width:' . self::mm( $width ) . ';height:' . self::mm( $height ) . '}'
			. '.next{page-break-before:always}'
			. '.el{position:absolute;overflow:hidden}'
			. '.el img{display:block;width:100%;height:100%}'
			. '.tx{overflow:visible}'
			. '.ln{position:absolute;white-space:pre}'
			. '</style></head><body>' . implode( '', $pages ) . '</body></html>';
	}

	private function page( Page $page, Placeholders $values, float $width, float $height, bool $first ): string {
		$html = '<div class="page' . ( $first ? '' : ' next' ) . '" style="background-color:' . $page->background_color . '">';
		if ( null !== $page->background_image ) {
			$html .= $this->cover( $page, $width, $height );
		}
		foreach ( $page->elements as $element ) {
			$html .= $this->element( $element, $values );
		}
		return $html . '</div>';
	}

	private function element( Element $element, Placeholders $values ): string {
		if ( ElementType::Image !== $element->type && $element->hide_if_empty && $values->has_empty( $element->content ) ) {
			return '';
		}
		$box = 'left:' . self::mm( $element->box->x ) . ';top:' . self::mm( $element->box->y ) . ';width:' . self::mm( $element->box->width ) . ';height:' . self::mm( $element->box->height );
		return match ( $element->type ) {
			ElementType::Text  => $this->text( $element, $values, $box ),
			ElementType::Image => $this->image( (int) $element->image_id, $box ),
			ElementType::Qr    => $this->qr( $element, $values ),
		};
	}

	private function text( Element $element, Placeholders $values, string $box ): string {
		$style  = $element->style ?? new TextStyle();
		$bold   = FaceChooser::is_bold( $style->weight );
		$glyphs = $this->metrics->widths( $this->family( $style ), $bold, $style->italic );
		$area   = FitBox::of( $element->box, $style );
		$fit    = TextFitter::fit( $values->fill( $element->content ), $glyphs, $area );
		$line   = $fit->size * $style->line_height;
		$shift  = $line * ( self::BASELINE - self::DOMPDF_BASELINE * $this->metrics->height( $this->family( $style ), $bold, $style->italic ) );
		$height = self::number( $line ) . 'pt';
		$css    = array(
			"font-family:'" . $this->family( $style ) . "'",
			'font-size:' . self::number( $fit->size ) . 'pt',
			'font-weight:' . ( $bold ? '700' : '400' ),
			'font-style:' . ( $style->italic ? 'italic' : 'normal' ),
			'color:' . $style->color,
			'letter-spacing:' . self::number( $style->letter_spacing ) . 'pt',
			'line-height:' . $height,
		);
		$html   = '<div class="el tx" style="' . $box . ';' . implode( ';', $css ) . '">';
		foreach ( TextFitter::place( $fit, $glyphs, $area, $style->align, $style->valign ) as $placed ) {
			$html .= '<div class="ln" style="left:' . self::number( $placed['x'] ) . 'pt;top:' . self::number( $placed['y'] + $shift ) . 'pt;height:' . $height . '">' . self::escape( $placed['text'] ) . '</div>';
		}
		return $html . '</div>';
	}

	private function family( TextStyle $style ): string {
		return in_array( $style->font, $this->fonts, true ) ? $style->font : self::FALLBACK_FONT;
	}

	/**
	 * QR kód je vždy čtverec (kratší strana oblasti), zarovnaný doleva nahoru.
	 *
	 * @param Element      $element Prvek.
	 * @param Placeholders $values  Údaje.
	 */
	private function qr( Element $element, Placeholders $values ): string {
		$side = min( $element->box->width, $element->box->height );
		$box  = 'left:' . self::mm( $element->box->x ) . ';top:' . self::mm( $element->box->y ) . ';width:' . self::mm( $side ) . ';height:' . self::mm( $side );
		return '<div class="el" style="' . $box . '"><img src="' . self::attr( QrImage::data_uri( $values->fill( $element->content ), $element->color ) ) . '" alt=""></div>';
	}

	private function image( int $image_id, string $box ): string {
		$image = $this->images->image( $image_id );
		return null === $image ? '' : '<div class="el" style="' . $box . '"><img src="' . self::attr( $image->data_uri ) . '" alt=""></div>';
	}

	/**
	 * Fotka přes celou stranu: zachová poměr stran, vyplní stranu a přesah ořízne podle posunu
	 * ořezu (jako object-fit: cover a object-position v editoru).
	 *
	 * @param Page  $page   Strana s fotkou.
	 * @param float $width  Šířka strany v mm.
	 * @param float $height Výška strany v mm.
	 */
	private function cover( Page $page, float $width, float $height ): string {
		$image = $this->images->image( (int) $page->background_image );
		if ( null === $image || $image->width <= 0 || $image->height <= 0 ) {
			return '';
		}
		$scale = max( $width / $image->width, $height / $image->height );
		$w     = $image->width * $scale;
		$h     = $image->height * $scale;
		$box   = 'left:' . self::mm( ( $width - $w ) * $page->focus_x ) . ';top:' . self::mm( ( $height - $h ) * $page->focus_y ) . ';width:' . self::mm( $w ) . ';height:' . self::mm( $h );
		return '<div class="el" style="' . $box . '"><img src="' . self::attr( $image->data_uri ) . '" alt=""></div>';
	}

	private static function mm( float $value ): string {
		return self::number( $value ) . 'mm';
	}

	private static function number( float $value ): string {
		return rtrim( rtrim( number_format( $value, 3, '.', '' ), '0' ), '.' );
	}

	private static function escape( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8' );
	}

	private static function attr( string $value ): string {
		return htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8' );
	}
}

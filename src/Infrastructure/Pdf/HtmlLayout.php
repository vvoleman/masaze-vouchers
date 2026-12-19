<?php
/**
 * Převede definici šablony s dosazenými údaji na HTML pro Dompdf.
 * Prvky jsou absolutně umístěné v milimetrech; každý text se escapuje.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Pdf;

use Vvoleman\Vouchers\Domain\Template\Element;
use Vvoleman\Vouchers\Domain\Template\ElementType;
use Vvoleman\Vouchers\Domain\Template\Page;
use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Domain\Template\TextStyle;

final readonly class HtmlLayout {

	public const FALLBACK_FONT = 'dejavu-sans';

	/**
	 * @param ImageSource  $images Obrázky z knihovny médií.
	 * @param list<string> $fonts  Dostupné rodiny fontů (neznámá se nahradí DejaVu Sans).
	 */
	public function __construct( private ImageSource $images, private array $fonts ) {}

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
			. '.el img,.bg{display:block;width:100%;height:100%}'
			. '</style></head><body>' . implode( '', $pages ) . '</body></html>';
	}

	private function page( Page $page, Placeholders $values, float $width, float $height, bool $first ): string {
		$html = '<div class="page' . ( $first ? '' : ' next' ) . '" style="background-color:' . $page->background_color . '">';
		if ( null !== $page->background_image ) {
			$uri = $this->images->data_uri( $page->background_image );
			if ( null !== $uri ) {
				$html .= '<div class="el" style="left:0;top:0;width:' . self::mm( $width ) . ';height:' . self::mm( $height ) . '"><img class="bg" src="' . self::attr( $uri ) . '" alt=""></div>';
			}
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
			ElementType::Text  => '<div class="el" style="' . $box . ';' . $this->text_css( $element->style ?? new TextStyle() ) . '">' . nl2br( self::text( $values->fill( $element->content ) ), false ) . '</div>',
			ElementType::Image => $this->image( (int) $element->image_id, $box ),
			ElementType::Qr    => '<div class="el" style="' . $box . '"><img src="' . self::attr( QrImage::data_uri( $values->fill( $element->content ), $element->color ) ) . '" alt=""></div>',
		};
	}

	private function image( int $image_id, string $box ): string {
		$uri = $this->images->data_uri( $image_id );
		return null === $uri ? '' : '<div class="el" style="' . $box . '"><img src="' . self::attr( $uri ) . '" alt=""></div>';
	}

	private function text_css( TextStyle $style ): string {
		$font = in_array( $style->font, $this->fonts, true ) ? $style->font : self::FALLBACK_FONT;
		return implode(
			';',
			array(
				"font-family:'" . $font . "'",
				'font-size:' . self::number( $style->size ) . 'pt',
				'font-weight:' . $style->weight,
				'font-style:' . ( $style->italic ? 'italic' : 'normal' ),
				'color:' . $style->color,
				'text-align:' . $style->align->value,
				'letter-spacing:' . self::number( $style->letter_spacing ) . 'pt',
				'line-height:' . self::number( $style->line_height ),
				'text-transform:' . ( $style->uppercase ? 'uppercase' : 'none' ),
			)
		);
	}

	private static function mm( float $value ): string {
		return self::number( $value ) . 'mm';
	}

	private static function number( float $value ): string {
		return rtrim( rtrim( number_format( $value, 2, '.', '' ), '0' ), '.' );
	}

	private static function text( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8' );
	}

	private static function attr( string $value ): string {
		return htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8' );
	}
}

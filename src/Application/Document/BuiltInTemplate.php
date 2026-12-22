<?php
/**
 * Vestavěná jednoduchá šablona pro případ, že v administraci žádná není.
 * Texty dodá volající v jazyce webu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Document;

use Vvoleman\Vouchers\Domain\Template\Box;
use Vvoleman\Vouchers\Domain\Template\Element;
use Vvoleman\Vouchers\Domain\Template\Orientation;
use Vvoleman\Vouchers\Domain\Template\Page;
use Vvoleman\Vouchers\Domain\Template\PageSize;
use Vvoleman\Vouchers\Domain\Template\RegionKind;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Domain\Template\TextAlign;
use Vvoleman\Vouchers\Domain\Template\TextStyle;
use Vvoleman\Vouchers\Domain\Template\VerticalAlign;

final class BuiltInTemplate {

	/**
	 * @param string $title       Nadpis (např. „Dárkový poukaz“).
	 * @param string $for_line    Řádek „pro {recipient}“.
	 * @param string $valid_until Řádek „Platí do {valid_until}“.
	 * @param string $code_label  Popisek kódu.
	 */
	public static function definition( string $title, string $for_line, string $valid_until, string $code_label ): TemplateDefinition {
		$accent = '#c2187a';
		$dark   = '#222222';
		$center = static fn( float $size, int $weight = 400, string $color = '#222222', bool $upper = false, float $spacing = 0.0, ?float $min = null ): TextStyle
			=> new TextStyle( 'montserrat', $size, $weight, false, $color, TextAlign::Center, $spacing, 1.2, $upper, $min, VerticalAlign::Center );
		return new TemplateDefinition(
			PageSize::A5,
			Orientation::Landscape,
			array(
				new Page(
					array(
						Element::text( new Box( 15, 22, 180, 10 ), $title, $center( 13, 700, $accent, true, 3 ), kind: RegionKind::Title ),
						Element::text( new Box( 15, 40, 180, 22 ), '{service}', $center( 26, 400, $dark, min: 14 ), kind: RegionKind::Service ),
						Element::text( new Box( 15, 62, 180, 10 ), '{variant}', $center( 14, 400, $dark, min: 10 ), true ),
						Element::text( new Box( 15, 78, 180, 10 ), $for_line, $center( 13, 400, $dark, min: 9 ), true, RegionKind::Recipient ),
						Element::text( new Box( 15, 100, 120, 6 ), $code_label, new TextStyle( 'open-sans', 8, 400, false, '#666666', TextAlign::Left, 1, 1.2, true ) ),
						Element::text( new Box( 15, 106, 120, 12 ), '{code}', new TextStyle( 'montserrat', 20, 700, false, $accent, TextAlign::Left, 2, min_size: 12 ), kind: RegionKind::Code ),
						Element::text( new Box( 15, 121, 120, 6 ), $valid_until, new TextStyle( 'open-sans', 9, 400, false, $dark ), kind: RegionKind::ValidUntil ),
						Element::text( new Box( 15, 128, 120, 5 ), '{shop_name}', new TextStyle( 'open-sans', 8, 700, false, '#666666' ) ),
						Element::text( new Box( 15, 133, 120, 5 ), '{shop_web}', new TextStyle( 'open-sans', 8, 400, false, '#666666' ), true ),
						Element::qr( new Box( 167, 100, 28, 28 ), '{booking_url}', $dark ),
					)
				),
			),
		);
	}
}

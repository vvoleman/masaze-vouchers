<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Template\Box;
use Vvoleman\Vouchers\Domain\Template\Element;
use Vvoleman\Vouchers\Domain\Template\ElementType;
use Vvoleman\Vouchers\Domain\Template\FontFamilyId;
use Vvoleman\Vouchers\Domain\Template\Orientation;
use Vvoleman\Vouchers\Domain\Template\Page;
use Vvoleman\Vouchers\Domain\Template\PageSize;
use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Domain\Template\TextAlign;
use Vvoleman\Vouchers\Domain\Template\TextStyle;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class TemplateDefinitionTest extends TestCase {

	public function test_json_round_trip_keeps_everything(): void {
		$definition = new TemplateDefinition(
			PageSize::DL,
			Orientation::Portrait,
			array(
				new Page(
					array(
						Element::text( new Box( 10, 20.5, 80, 12 ), "Pro {recipient}\nS láskou", new TextStyle( 'montserrat', 14, 700, false, '#c2187a', TextAlign::Center, 1.5, 1.1, true ), true ),
						Element::image( new Box( 5, 5, 30, 10 ), 42 ),
						Element::qr( new Box( 60, 170, 30, 30 ), '{booking_url}', '#111111' ),
					),
					'#fdf3f8',
					7
				),
				new Page( array(), '#ffffff' ),
			)
		);

		$copy = TemplateDefinition::from_json( $definition->to_json() );

		self::assertEquals( $definition->to_array(), $copy->to_array() );
		self::assertSame( '#c2187a', $copy->pages[0]->elements[0]->style?->color );
		self::assertSame( array( 7, 42 ), $copy->pages[0]->image_ids() );
		self::assertSame( array( 99.0, 210.0 ), $copy->dimensions() );
		self::assertSame( array( 'montserrat' ), $copy->font_ids() );
	}

	public function test_defaults_fill_missing_style_values(): void {
		$definition = TemplateDefinition::from_array(
			array(
				'pages' => array(
					array(
						'elements' => array(
							array(
								'type'    => 'text',
								'box'     => array( 'x' => 0, 'y' => 0, 'width' => 10, 'height' => 10 ),
								'content' => 'Hi',
							),
						),
					),
				),
			)
		);

		self::assertSame( PageSize::A5, $definition->size );
		self::assertSame( Orientation::Landscape, $definition->orientation );
		self::assertSame( array( 210.0, 148.0 ), $definition->dimensions() );
		self::assertSame( TextStyle::DEFAULT_FONT, $definition->pages[0]->elements[0]->style?->font );
	}

	public function test_built_in_template_is_valid(): void {
		$definition = Fixture::built_in();
		self::assertEquals( $definition->to_array(), TemplateDefinition::from_json( $definition->to_json() )->to_array() );
	}

	/**
	 * @return iterable<string, array{0: array<mixed>}>
	 */
	public static function invalid(): iterable {
		$box  = array( 'x' => 0, 'y' => 0, 'width' => 10, 'height' => 10 );
		$page = static fn( array $element ): array => array( 'pages' => array( array( 'elements' => array( $element ) ) ) );
		yield 'no pages' => array( array( 'pages' => array() ) );
		yield 'three pages' => array( array( 'pages' => array( array(), array(), array() ) ) );
		yield 'bad size' => array( array( 'size' => 'B5', 'pages' => array( array() ) ) );
		yield 'bad color' => array( array( 'pages' => array( array( 'background_color' => 'red' ) ) ) );
		yield 'css injection in color' => array( array( 'pages' => array( array( 'background_color' => '#fff;}body{' ) ) ) );
		yield 'string number' => array( $page( array( 'type' => 'text', 'box' => array( 'x' => '1', 'y' => 0, 'width' => 10, 'height' => 10 ) ) ) );
		yield 'zero width' => array( $page( array( 'type' => 'text', 'box' => array( 'x' => 0, 'y' => 0, 'width' => 0, 'height' => 10 ) ) ) );
		yield 'image without id' => array( $page( array( 'type' => 'image', 'box' => $box ) ) );
		yield 'qr without content' => array( $page( array( 'type' => 'qr', 'box' => $box ) ) );
		yield 'font with quote' => array( $page( array( 'type' => 'text', 'box' => $box, 'style' => array( 'font' => "x'; color:red" ) ) ) );
		yield 'odd weight' => array( $page( array( 'type' => 'text', 'box' => $box, 'style' => array( 'weight' => 450 ) ) ) );
		yield 'unknown type' => array( $page( array( 'type' => 'video', 'box' => $box ) ) );
		yield 'element not object' => array( array( 'pages' => array( array( 'elements' => array( 'x' ) ) ) ) );
	}

	/**
	 * @param array<mixed> $data Data.
	 */
	#[DataProvider( 'invalid' )]
	public function test_rejects_invalid_definitions( array $data ): void {
		$this->expectException( InvalidValue::class );
		TemplateDefinition::from_array( $data );
	}

	public function test_rejects_invalid_json(): void {
		$this->expectException( InvalidValue::class );
		TemplateDefinition::from_json( '{"pages":' );
	}

	public function test_constructor_rejects_non_canonical_color(): void {
		$this->expectException( InvalidValue::class );
		new TextStyle( color: '#C2187A' );
	}

	public function test_too_many_elements(): void {
		$this->expectException( InvalidValue::class );
		new Page( array_fill( 0, 101, Element::text( new Box( 0, 0, 1, 1 ), 'x' ) ) );
	}

	public function test_placeholders(): void {
		$values = new Placeholders(
			array(
				'recipient' => '',
				'code'      => 'AB-1234',
			)
		);

		self::assertSame( 'Code AB-1234 {unknown}', $values->fill( 'Code {code} {unknown}' ) );
		self::assertTrue( $values->has_empty( 'for {recipient}' ) );
		self::assertFalse( $values->has_empty( '{code} {unknown}' ) );
		self::assertSame( ElementType::Qr, Element::qr( new Box( 0, 0, 1, 1 ), '{code}' )->type );
	}

	public function test_font_family_id_from_name(): void {
		self::assertSame( 'zluty-kun-sans', FontFamilyId::from_name( 'Žlutý Kůň Sans' ) );
		self::assertSame( 'font', FontFamilyId::from_name( '***' ) );
	}
}

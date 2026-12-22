<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Pdf;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Application\Port\GlyphMetrics;
use Vvoleman\Vouchers\Domain\Template\Box;
use Vvoleman\Vouchers\Domain\Template\Element;
use Vvoleman\Vouchers\Domain\Template\Orientation;
use Vvoleman\Vouchers\Domain\Template\Page;
use Vvoleman\Vouchers\Domain\Template\PageSize;
use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Domain\Template\Text\GlyphWidths;
use Vvoleman\Vouchers\Domain\Template\TextAlign;
use Vvoleman\Vouchers\Domain\Template\TextStyle;
use Vvoleman\Vouchers\Domain\Template\VerticalAlign;
use Vvoleman\Vouchers\Infrastructure\Pdf\BundledFonts;
use Vvoleman\Vouchers\Infrastructure\Pdf\DompdfRenderer;
use Vvoleman\Vouchers\Infrastructure\Pdf\EmbeddedImage;
use Vvoleman\Vouchers\Infrastructure\Pdf\HtmlLayout;
use Vvoleman\Vouchers\Infrastructure\Pdf\ImageSource;
use Vvoleman\Vouchers\Infrastructure\Pdf\TtfGlyphMetrics;
use Vvoleman\Vouchers\Infrastructure\Pdf\QrImage;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class RendererTest extends TestCase {

	private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

	private static function images(): ImageSource {
		return new class() implements ImageSource {
			public function image( int $image_id ): ?EmbeddedImage {
				return 1 === $image_id ? new EmbeddedImage( RendererTest::png(), 2, 1 ) : null;
			}
		};
	}

	/** Každý znak 500/1000 em, výška písma 0,8/0,88 em (Dompdf pak klade účaří přesně na 0,8 řádku, bez posunu). */
	private static function mono(): GlyphMetrics {
		return new class() implements GlyphMetrics {
			public function widths( string $family, bool $bold, bool $italic ): GlyphWidths {
				return new GlyphWidths( array(), 500 );
			}

			public function height( string $family, bool $bold, bool $italic ): float {
				return 0.8 / 0.88;
			}
		};
	}

	private static function fonts( string $root ): BundledFonts {
		return new BundledFonts( $root . '/assets/fonts', $root . '/vendor/dompdf/dompdf/lib/fonts' );
	}

	public static function png(): string {
		return self::PNG;
	}

	private static function values(): Placeholders {
		return new Placeholders(
			array(
				'code'        => 'AB-7K3P-9QXM',
				'service'     => 'Thajská masáž',
				'variant'     => '60 min',
				'recipient'   => '<script>alert(1)</script> & "Jana"',
				'valid_until' => '15. 6. 2027',
				'shop_name'   => 'Salon',
				'shop_web'    => '',
				'booking_url' => 'https://spa.test/rezervace',
			)
		);
	}

	public function test_html_escapes_values_and_places_elements(): void {
		$definition = new TemplateDefinition(
			PageSize::A6,
			Orientation::Portrait,
			array(
				new Page(
					array(
						Element::text( new Box( 10, 12.5, 80, 10 ), "Pro {recipient}\n{code}", new TextStyle( 'unknown-font', 10.5 ) ),
						Element::text( new Box( 0, 0, 10, 10 ), 'web {shop_web}', hide_if_empty: true ),
						Element::image( new Box( 1, 1, 5, 5 ), 1 ),
						Element::image( new Box( 1, 1, 5, 5 ), 2 ),
					),
					'#fdf3f8',
					1
				),
				new Page( array( Element::qr( new Box( 5, 5, 20, 20 ), '{booking_url}' ) ) ),
			)
		);

		$html = ( new HtmlLayout( self::images(), self::mono(), array( 'montserrat' ) ) )->html( $definition, self::values() );

		self::assertStringContainsString( '>Pro &lt;script&gt;alert(1)&lt;/script&gt; &amp; &quot;Jana&quot;</div>', $html );
		self::assertStringContainsString( 'left:0pt;top:12.6pt;height:12.6pt">AB-7K3P-9QXM</div>', $html );
		self::assertStringNotContainsString( '<script>', $html );
		self::assertStringContainsString( 'left:10mm;top:12.5mm;width:80mm;height:10mm', $html );
		self::assertStringContainsString( "font-family:'dejavu-sans'", $html );
		self::assertStringContainsString( 'font-size:10.5pt', $html );
		self::assertStringNotContainsString( 'web ', $html );
		self::assertSame( 2, substr_count( $html, self::PNG ) );
		// Fotka 2 × 1 px na stranu 105 × 148 mm: výška vyplní stranu, boky se oříznou.
		self::assertStringContainsString( 'left:-95.5mm;top:0mm;width:296mm;height:148mm', $html );
		self::assertStringContainsString( 'width:105mm;height:148mm', $html );
		self::assertStringContainsString( 'class="page next"', $html );
		self::assertStringContainsString( 'background-color:#fdf3f8', $html );
		self::assertStringContainsString( 'data:image/', $html );
	}

	public function test_text_is_shrunk_aligned_and_the_qr_code_stays_square(): void {
		$style      = new TextStyle( 'montserrat', 20, align: TextAlign::Right, min_size: 8, valign: VerticalAlign::Bottom );
		$definition = new TemplateDefinition(
			PageSize::A6,
			Orientation::Portrait,
			array(
				new Page(
					array(
						// 25,4 × 12,7 mm = 72 × 36 bodů; 18 znaků se při 20 bodech nevejde, při 8 bodech ano (72 bodů).
						Element::text( new Box( 0, 0, 25.4, 12.7 ), 'abcdefghijklmnopqr', $style ),
						Element::qr( new Box( 5, 5, 30, 20 ), '{booking_url}' ),
					)
				),
			)
		);

		$html = ( new HtmlLayout( self::images(), self::mono(), array( 'montserrat' ) ) )->html( $definition, self::values() );

		self::assertStringContainsString( 'font-size:8pt', $html );
		self::assertStringContainsString( 'left:0pt;top:26.4pt;height:9.6pt">abcdefghijklmnopqr</div>', $html );
		self::assertStringContainsString( 'left:5mm;top:5mm;width:20mm;height:20mm', $html );
	}

	public function test_line_is_shifted_so_the_baseline_lands_where_the_editor_draws_it(): void {
		$metrics    = new class() implements GlyphMetrics {
			public function widths( string $family, bool $bold, bool $italic ): GlyphWidths {
				return new GlyphWidths( array(), 500 );
			}

			public function height( string $family, bool $bold, bool $italic ): float {
				return 1.25;
			}
		};
		$definition = new TemplateDefinition(
			PageSize::A6,
			Orientation::Portrait,
			array( new Page( array( Element::text( new Box( 0, 0, 50, 20 ), 'Ab', new TextStyle( 'montserrat', 10, line_height: 2.0 ) ) ) ) )
		);

		$html = ( new HtmlLayout( self::images(), $metrics, array( 'montserrat' ) ) )->html( $definition, self::values() );

		// Dompdf by dal účaří na 0,88 × 1,25 × 20 = 22 bodů, má být na 0,8 × 20 = 16 bodech: posun o −6.
		self::assertStringContainsString( 'left:0pt;top:-6pt;height:20pt">Ab</div>', $html );
	}

	public function test_qr_image_both_formats(): void {
		self::assertStringStartsWith( 'data:image/svg+xml;base64,', QrImage::data_uri( 'https://spa.test', '#c2187a', false ) );
		if ( extension_loaded( 'gd' ) ) {
			self::assertStringStartsWith( 'data:image/png;base64,', QrImage::data_uri( 'https://spa.test', '#c2187a', true ) );
		}
	}

	public function test_dompdf_renders_pdf_in_memory_with_czech_text(): void {
		$root     = dirname( __DIR__, 3 );
		$cache    = sys_get_temp_dir() . '/vvoleman-vouchers-test-' . getmypid();
		$fonts    = self::fonts( $root );
		$renderer = new DompdfRenderer( $fonts, self::images(), new TtfGlyphMetrics( $fonts ), $cache );

		$pdf = $renderer->render( Fixture::built_in(), self::values() );

		self::assertStringStartsWith( '%PDF-', $pdf );
		self::assertGreaterThan( 5000, strlen( $pdf ) );
		self::assertFileDoesNotExist( $cache . '/voucher.pdf' );

		$pdftotext = trim( (string) shell_exec( 'command -v pdftotext' ) );
		if ( '' === $pdftotext ) {
			return;
		}
		$file = tempnam( sys_get_temp_dir(), 'pdf' );
		file_put_contents( $file, $pdf );
		$text = (string) shell_exec( escapeshellarg( $pdftotext ) . ' ' . escapeshellarg( $file ) . ' -' );
		unlink( $file );
		self::assertStringContainsString( 'Thajská masáž', $text );
		self::assertStringContainsString( 'AB-7K3P-9QXM', $text );
	}
}

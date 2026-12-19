<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Pdf;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\Template\Box;
use Vvoleman\Vouchers\Domain\Template\Element;
use Vvoleman\Vouchers\Domain\Template\Orientation;
use Vvoleman\Vouchers\Domain\Template\Page;
use Vvoleman\Vouchers\Domain\Template\PageSize;
use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Domain\Template\TextStyle;
use Vvoleman\Vouchers\Infrastructure\Pdf\BundledFonts;
use Vvoleman\Vouchers\Infrastructure\Pdf\DompdfRenderer;
use Vvoleman\Vouchers\Infrastructure\Pdf\HtmlLayout;
use Vvoleman\Vouchers\Infrastructure\Pdf\ImageSource;
use Vvoleman\Vouchers\Infrastructure\Pdf\QrImage;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class RendererTest extends TestCase {

	private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

	private static function images(): ImageSource {
		return new class() implements ImageSource {
			public function data_uri( int $image_id ): ?string {
				return 1 === $image_id ? RendererTest::png() : null;
			}
		};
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

		$html = ( new HtmlLayout( self::images(), array( 'montserrat' ) ) )->html( $definition, self::values() );

		self::assertStringContainsString( 'Pro &lt;script&gt;alert(1)&lt;/script&gt; &amp; &quot;Jana&quot;<br>', $html );
		self::assertStringNotContainsString( '<script>', $html );
		self::assertStringContainsString( 'left:10mm;top:12.5mm;width:80mm;height:10mm', $html );
		self::assertStringContainsString( "font-family:'dejavu-sans'", $html );
		self::assertStringContainsString( 'font-size:10.5pt', $html );
		self::assertStringNotContainsString( 'web ', $html );
		self::assertSame( 2, substr_count( $html, self::PNG ) );
		self::assertStringContainsString( 'width:105mm;height:148mm', $html );
		self::assertStringContainsString( 'class="page next"', $html );
		self::assertStringContainsString( 'background-color:#fdf3f8', $html );
		self::assertStringContainsString( 'data:image/', $html );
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
		$renderer = new DompdfRenderer( new BundledFonts( $root . '/assets/fonts', $root . '/vendor/dompdf/dompdf/lib/fonts' ), self::images(), $cache );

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

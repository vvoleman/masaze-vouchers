<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Application;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Application\Document\TemplateResolver;
use Vvoleman\Vouchers\Application\OrderLine;
use Vvoleman\Vouchers\Application\UseCase\ManageTemplates;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Exception\TemplateInUse;
use Vvoleman\Vouchers\Domain\Exception\TemplateNotFound;
use Vvoleman\Vouchers\Domain\Money;
use Vvoleman\Vouchers\Domain\ProductVoucherConfig;
use Vvoleman\Vouchers\Domain\Template\Box;
use Vvoleman\Vouchers\Domain\Template\Element;
use Vvoleman\Vouchers\Domain\Template\Orientation;
use Vvoleman\Vouchers\Domain\Template\Page;
use Vvoleman\Vouchers\Domain\Template\PageSize;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Domain\VoucherType;
use Vvoleman\Vouchers\Tests\Support\Fixture;

final class TemplatesTest extends TestCase {

	private Fixture $f;

	private ManageTemplates $manage;

	private TemplateResolver $resolver;

	protected function setUp(): void {
		$this->f        = new Fixture();
		$this->manage   = $this->f->container->manage_templates;
		$this->resolver = $this->f->container->template_resolver;
	}

	private static function definition( PageSize $size = PageSize::A4, ?int $image = null ): TemplateDefinition {
		$elements = array( Element::text( new Box( 10, 10, 100, 10 ), '{code}' ) );
		if ( null !== $image ) {
			$elements[] = Element::image( new Box( 0, 0, 20, 20 ), $image );
		}
		return new TemplateDefinition( $size, Orientation::Portrait, array( new Page( $elements, '#ffffff', $image ) ) );
	}

	public function test_create_stores_first_revision(): void {
		$template = $this->manage->create( '  Classic  ', self::definition(), 5 );

		self::assertSame( 'Classic', $template->name );
		self::assertTrue( $template->enabled );
		self::assertNotNull( $template->revision_id );
		$revision = $this->f->templates->revision( $template->revision_id );
		self::assertSame( 5, $revision?->created_by );
		self::assertSame( PageSize::A4, $revision->definition->size );
	}

	public function test_update_creates_revision_only_when_design_changes(): void {
		$template = $this->manage->create( 'Classic', self::definition() );

		$renamed = $this->manage->update( (int) $template->id, 'Classic 2', self::definition() );
		self::assertSame( $template->revision_id, $renamed->revision_id );
		self::assertSame( 'Classic 2', $this->f->templates->find( (int) $template->id )?->name );

		$changed = $this->manage->update( (int) $template->id, 'Classic 2', self::definition( PageSize::A5 ) );
		self::assertNotSame( $template->revision_id, $changed->revision_id );
		self::assertCount( 2, $this->f->templates->revisions );
		self::assertSame( PageSize::A4, $this->f->templates->revision( (int) $template->revision_id )?->definition->size );
	}

	public function test_duplicate_and_toggle(): void {
		$template = $this->manage->create( 'Classic', self::definition( PageSize::A5 ) );
		$copy     = $this->manage->duplicate( (int) $template->id, 'Classic copy' );

		self::assertNotSame( $template->id, $copy->id );
		self::assertSame( PageSize::A5, $this->manage->definition_of( $copy )?->size );
		self::assertFalse( $this->manage->set_enabled( (int) $copy->id, false )->enabled );
	}

	public function test_delete_refuses_used_template(): void {
		$template = $this->manage->create( 'Classic', self::definition() );
		$this->f->template_usage->usage[ (int) $template->id ] = array( 'Thai massage' );
		$this->f->templates->voucher_counts[ (int) $template->id ] = 3;

		try {
			$this->manage->delete( (int) $template->id );
			self::fail( 'Expected TemplateInUse.' );
		} catch ( TemplateInUse $e ) {
			self::assertSame( array( 'Thai massage', '3 vouchers' ), $e->used_by );
		}
		self::assertNotNull( $this->f->templates->find( (int) $template->id ) );
	}

	public function test_delete_unused_template_with_revisions(): void {
		$template = $this->manage->create( 'Classic', self::definition() );
		$this->manage->delete( (int) $template->id );

		self::assertNull( $this->f->templates->find( (int) $template->id ) );
		self::assertSame( array(), $this->f->templates->revisions );
		$this->expectException( TemplateNotFound::class );
		$this->manage->delete( (int) $template->id );
	}

	public function test_export_import_drops_media_ids(): void {
		$template = $this->manage->create( 'With logo', self::definition( PageSize::A5, 9 ) );

		$json     = $this->manage->export( (int) $template->id );
		$imported = $this->manage->import( $json );
		$copy     = $this->manage->definition_of( $imported );

		self::assertSame( 'With logo', $imported->name );
		self::assertSame( PageSize::A5, $copy?->size );
		self::assertNull( $copy->pages[0]->background_image );
		self::assertCount( 1, $copy->pages[0]->elements );
	}

	public function test_import_rejects_foreign_files(): void {
		$this->expectException( InvalidValue::class );
		$this->manage->import( '{"name":"x","definition":{}}' );
	}

	public function test_resolver_prefers_product_then_default_then_built_in(): void {
		$product = $this->manage->create( 'Product', self::definition( PageSize::A4 ) );
		$default = $this->manage->create( 'Default', self::definition( PageSize::A6 ) );

		self::assertNull( $this->resolver->revision_for_issue( null ) );
		self::assertEquals( Fixture::built_in(), $this->resolver->definition( null ) );

		$this->f->issuance->template = (int) $default->id;
		self::assertSame( $product->revision_id, $this->resolver->revision_for_issue( (int) $product->id ) );
		self::assertSame( $default->revision_id, $this->resolver->revision_for_issue( 999 ) );

		$this->manage->set_enabled( (int) $product->id, false );
		self::assertSame( $default->revision_id, $this->resolver->revision_for_issue( (int) $product->id ) );
		self::assertSame( PageSize::A6, $this->resolver->definition( null )->size );
		self::assertSame( PageSize::A4, $this->resolver->definition( $product->revision_id )->size );
	}

	public function test_issued_voucher_remembers_revision(): void {
		$template = $this->manage->create( 'Product', self::definition() );
		$this->f->catalog->set( 10, 0, new ProductVoucherConfig( VoucherType::Voucher, template_id: (int) $template->id ) );
		$this->f->orders->orders[1] = array( new OrderLine( 1, 1, 10, 0, 1, Money::of( 100, 'CZK' ), 'Massage' ) );

		$this->f->issue->handle( 1 );
		$this->manage->update( (int) $template->id, 'Product', self::definition( PageSize::A5 ) );

		$voucher = $this->f->vouchers->find( 1 );
		self::assertSame( $template->revision_id, $voucher?->template_revision_id );
		self::assertSame( PageSize::A4, $this->resolver->definition( $voucher->template_revision_id )->size );
	}
}

<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\Template\Template;
use Vvoleman\Vouchers\Domain\Template\TemplateRevision;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbTemplateRepository;
use Vvoleman\Vouchers\Infrastructure\Persistence\DbVoucherRepository;
use Vvoleman\Vouchers\Tests\Support\Fixture;
use Vvoleman\Vouchers\Tests\Support\SqliteDatabase;

final class TemplateRepositoryTest extends TestCase {

	public function test_templates_and_revisions_on_database(): void {
		$db    = new SqliteDatabase();
		$repo  = new DbTemplateRepository( $db );
		$now   = new DateTimeImmutable( '2026-06-15 10:00:00', new DateTimeZone( 'UTC' ) );
		$added = $repo->add( new Template( null, 'Zebra', true, null, $now ) );
		$repo->add( new Template( null, 'Alpha', false, null, $now ) );

		$revision = $repo->add_revision( new TemplateRevision( null, (int) $added->id, Fixture::built_in(), $now, 3 ) );
		$repo->save( $added->with_revision( (int) $revision->id, $now ) );

		$found = $repo->find( (int) $added->id );
		self::assertSame( $revision->id, $found?->revision_id );
		self::assertTrue( $found->enabled );
		self::assertSame( array( 'Alpha', 'Zebra' ), array_map( static fn( Template $t ): string => $t->name, $repo->all() ) );
		self::assertEquals( Fixture::built_in()->to_array(), $repo->revision( (int) $revision->id )?->definition->to_array() );
		self::assertSame( 3, $repo->revision( (int) $revision->id )->created_by );

		$vouchers = new DbVoucherRepository( $db );
		$base     = Fixture::voucher();
		$vouchers->add( new Voucher( null, $base->code, $base->type, $base->entries_total, $base->status, $base->issued_at, $base->expires_on, $base->service, $base->recipient, $base->amount, $base->source, null, 0, 0, $revision->id ) );
		self::assertSame( 1, $repo->voucher_count( (int) $added->id ) );
		self::assertSame( 0, $repo->voucher_count( 999 ) );

		$repo->delete( (int) $added->id );
		self::assertNull( $repo->find( (int) $added->id ) );
		self::assertNull( $repo->revision( (int) $revision->id ) );
	}
}

<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Admin\VoucherForm;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final class VoucherFormTest extends TestCase {

	public function test_edit(): void {
		$edit = VoucherForm::edit(
			array(
				'recipient'       => '  Jana   Nová ',
				'expires_on'      => '2027-12-31',
				'service_name'    => 'Thai massage',
				'service_variant' => array( 'x' ),
			)
		);
		self::assertSame( 'Jana Nová', $edit->recipient?->name );
		self::assertSame( '2027-12-31', $edit->expires_on?->iso );
		self::assertSame( '', $edit->service?->variant );
	}

	public function test_edit_rejects_bad_date(): void {
		$this->expectException( InvalidValue::class );
		VoucherForm::edit(
			array(
				'expires_on'   => '31. 12. 2027',
				'service_name' => 'Thai',
			)
		);
	}

	public function test_edit_requires_service(): void {
		$this->expectException( InvalidValue::class );
		VoucherForm::edit( array( 'expires_on' => '2027-12-31' ) );
	}

	public function test_entries(): void {
		self::assertSame( 1, VoucherForm::entries( array() ) );
		self::assertSame( 3, VoucherForm::entries( array( 'entries' => '3' ) ) );
		$this->expectException( InvalidValue::class );
		VoucherForm::entries( array( 'entries' => '-1' ) );
	}

	public function test_key(): void {
		self::assertSame( 'admin:0f8fad5b-d9cb-469f-a165-70867728950e', VoucherForm::key( array( 'request_key' => '0f8fad5b-d9cb-469f-a165-70867728950e' ) ) );
		$this->expectException( InvalidValue::class );
		VoucherForm::key( array( 'request_key' => 'x' ) );
	}
}

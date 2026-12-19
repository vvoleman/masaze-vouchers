<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit;

use Vvoleman\Vouchers\Checkout\BillingWithoutAddress;
use PHPUnit\Framework\TestCase;

final class BillingWithoutAddressTest extends TestCase {

	public function test_hides_address_fields_and_keeps_others(): void {
		$fields = BillingWithoutAddress::without_address(
			array(
				'postcode'   => array(
					'label'    => 'PSČ',
					'required' => true,
				),
				'first_name' => array( 'required' => true ),
			)
		);

		self::assertSame(
			array(
				'label'    => 'PSČ',
				'required' => false,
				'hidden'   => true,
			),
			$fields['postcode']
		);
		self::assertSame( array( 'required' => true ), $fields['first_name'] );
		foreach ( BillingWithoutAddress::HIDDEN_FIELDS as $key ) {
			self::assertTrue( $fields[ $key ]['hidden'] );
		}
	}
}

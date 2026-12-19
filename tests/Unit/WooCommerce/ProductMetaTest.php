<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Unit\WooCommerce;

use PHPUnit\Framework\TestCase;
use Vvoleman\Vouchers\Domain\Code\CodePrefix;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\ProductVoucherConfig;
use Vvoleman\Vouchers\Domain\Validity;
use Vvoleman\Vouchers\Domain\VoucherType;
use Vvoleman\Vouchers\Settings\IssuanceOptions;
use Vvoleman\Vouchers\Tests\Support\FakeProductCatalog;
use Vvoleman\Vouchers\WooCommerce\CartLimit;
use Vvoleman\Vouchers\WooCommerce\ProductMeta;

final class ProductMetaTest extends TestCase {

	public function test_product_without_type_is_not_a_voucher(): void {
		self::assertNull( ProductMeta::config( array() ) );
		self::assertNull( ProductMeta::config( array( ProductMeta::TYPE => ProductMeta::TYPE_NONE ) ) );
		self::assertNull( ProductMeta::config( array( ProductMeta::TYPE => 'bogus' ) ) );
	}

	public function test_gift_voucher_ignores_entries(): void {
		$config = ProductMeta::config(
			array(
				ProductMeta::TYPE         => 'voucher',
				ProductMeta::ENTRIES      => '5',
				ProductMeta::VALIDITY     => '',
				ProductMeta::SERVICE_NAME => 'Thai',
			)
		);

		self::assertNotNull( $config );
		self::assertSame( VoucherType::Voucher, $config->type );
		self::assertSame( 1, $config->entries );
		self::assertNull( $config->validity );
		self::assertNull( $config->template_id );
		self::assertSame( 'Thai', $config->service_name );
	}

	public function test_pass_defaults_to_ten_entries_and_variation_overrides(): void {
		$product = array(
			ProductMeta::TYPE     => 'pass',
			ProductMeta::VALIDITY => '6',
			ProductMeta::TEMPLATE => '3',
		);

		$base = ProductMeta::config( $product );
		self::assertSame( 10, $base?->entries );
		self::assertSame( 6, $base->validity?->months );

		$variant = ProductMeta::config( $product, array( ProductMeta::ENTRIES => '5', ProductMeta::VALIDITY => '' ) );
		self::assertSame( 5, $variant?->entries );
		self::assertSame( 6, $variant->validity?->months );
		self::assertSame( 3, $variant->template_id );
	}

	public function test_entries_are_capped(): void {
		self::assertSame( 999, ProductMeta::config( array( ProductMeta::TYPE => 'pass', ProductMeta::ENTRIES => '5000' ) )?->entries );
	}

	public function test_sanitize(): void {
		self::assertSame( 'pass', ProductMeta::sanitize( ProductMeta::TYPE, 'pass' ) );
		self::assertSame( ProductMeta::TYPE_NONE, ProductMeta::sanitize( ProductMeta::TYPE, '<b>x' ) );
		self::assertSame( '12', ProductMeta::sanitize( ProductMeta::ENTRIES, '12' ) );
		self::assertSame( '', ProductMeta::sanitize( ProductMeta::ENTRIES, '-3' ) );
		self::assertSame( '', ProductMeta::sanitize( ProductMeta::ENTRIES, 'abc' ) );
		self::assertSame( '', ProductMeta::sanitize( ProductMeta::VALIDITY, '0' ) );
		self::assertSame( '24', ProductMeta::sanitize( ProductMeta::VALIDITY, '24' ) );
		self::assertSame( 'Thai', ProductMeta::sanitize( ProductMeta::SERVICE_NAME, '<script>x</script>Thai' ) );
		self::assertSame( '', ProductMeta::sanitize( '_other', 'x' ) );
	}

	public function test_config_rules(): void {
		$config = new ProductVoucherConfig( VoucherType::Voucher );
		self::assertSame( 1, $config->with_variation( 5, null, null )->entries );
		self::assertSame( 4, ( new ProductVoucherConfig( VoucherType::Pass, 10 ) )->with_variation( 4, Validity::of_months( 3 ), 2 )->entries );

		$this->expectException( InvalidValue::class );
		new ProductVoucherConfig( VoucherType::Voucher, 2 );
	}

	public function test_pass_needs_sane_entries(): void {
		$this->expectException( InvalidValue::class );
		new ProductVoucherConfig( VoucherType::Pass, 0 );
	}

	public function test_code_prefix_from_site_name(): void {
		self::assertSame( 'AL', CodePrefix::from_site_name( 'Anna Lou – thajské masáže' ) );
		self::assertSame( 'SM', CodePrefix::from_site_name( 'Štěstí masáže' ) );
		self::assertSame( 'SA', CodePrefix::from_site_name( 'Salon' ) );
		self::assertSame( 'VO', CodePrefix::from_site_name( '–' ) );
		self::assertSame( 'VO', CodePrefix::from_site_name( '' ) );
	}

	public function test_cart_limit_counts_only_voucher_units(): void {
		$catalog = new FakeProductCatalog();
		$catalog->set( 10, 11, new ProductVoucherConfig( VoucherType::Voucher ) );
		$limit = new CartLimit( $catalog, new IssuanceOptions() );

		$items = array(
			array( 'product_id' => 10, 'variation_id' => 11, 'quantity' => 3 ),
			array( 'product_id' => 10, 'variation_id' => 12, 'quantity' => 5 ),
			array( 'product_id' => 99, 'quantity' => 1 ),
		);

		self::assertSame( 3, $limit->count( $items ) );
		self::assertSame( 0, $limit->count( array() ) );
	}
}

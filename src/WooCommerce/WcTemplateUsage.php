<?php
/**
 * Kde je šablona nastavená: výchozí v nastavení, produkty a varianty.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce;

use Vvoleman\Vouchers\Application\Port\IssuanceSettings;
use Vvoleman\Vouchers\Application\Port\TemplateUsage;

final readonly class WcTemplateUsage implements TemplateUsage {

	public function __construct( private IssuanceSettings $settings ) {}

	public function used_by( int $template_id ): array {
		$used = array();
		if ( $this->settings->default_template_id() === $template_id ) {
			$used[] = __( 'default template in the settings', 'vvoleman-vouchers' );
		}
		$ids = get_posts(
			array(
				'post_type'      => array( 'product', 'product_variation' ),
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 20,
				'no_found_rows'  => true,
				'meta_key'       => ProductMeta::TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_key -- jen při mazání šablony.
				'meta_value'     => (string) $template_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_query_meta_value -- jen při mazání šablony.
			)
		);
		foreach ( $ids as $id ) {
			$used[] = get_the_title( (int) $id );
		}
		return $used;
	}
}

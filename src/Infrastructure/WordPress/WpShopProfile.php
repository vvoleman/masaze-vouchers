<?php
/**
 * Údaje obchodu z pluginu vvoleman-core (filtr vvoleman_vouchers/site_info), jinak z WordPressu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\WordPress;

use Vvoleman\Vouchers\Application\Port\ShopProfile;
use Vvoleman\Vouchers\Application\ShopDetails;
use Vvoleman\Vouchers\Settings\SiteOptions;

final class WpShopProfile implements ShopProfile {

	private ?ShopDetails $details = null;

	public function __construct( private readonly SiteOptions $options ) {}

	public function details(): ShopDetails {
		if ( null !== $this->details ) {
			return $this->details;
		}
		$site = apply_filters( 'vvoleman_vouchers/site_info', array() ); // Filtr plní vvoleman-core.
		$site = is_array( $site ) ? $site : array();
		// Pořadí: nastavení pluginu, pak vvoleman-core, pak WordPress a WooCommerce.
		$text = function ( string $key, string $fallback = '' ) use ( $site ): string {
			$own = $this->options->shop( $key );
			if ( '' !== $own ) {
				return $own;
			}
			$core = isset( $site[ $key ] ) && is_scalar( $site[ $key ] ) ? trim( wp_strip_all_tags( (string) $site[ $key ] ) ) : '';
			return '' !== $core ? $core : $fallback;
		};

		$this->details = new ShopDetails(
			$text( 'name', wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ) ),
			$text( 'web', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
			$text( 'phone' ),
			$text( 'email', (string) get_option( 'woocommerce_email_from_address', '' ) ),
			$text( 'address' ),
			home_url( '/' . $this->options->booking()->path ),
		);
		return $this->details;
	}
}

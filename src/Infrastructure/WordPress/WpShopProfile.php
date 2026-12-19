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

final class WpShopProfile implements ShopProfile {

	private ?ShopDetails $details = null;

	/**
	 * @param string $booking_path Cesta krátkého odkazu na rezervace (přesměrování z nastavení).
	 */
	public function __construct( private readonly string $booking_path = '/rezervace' ) {}

	public function details(): ShopDetails {
		if ( null !== $this->details ) {
			return $this->details;
		}
		$site = apply_filters( 'vvoleman_vouchers/site_info', array() ); // Filtr plní vvoleman-core.
		$site = is_array( $site ) ? $site : array();
		$text = static fn( string $key ): string => isset( $site[ $key ] ) && is_scalar( $site[ $key ] ) ? trim( wp_strip_all_tags( (string) $site[ $key ] ) ) : '';
		$name = $text( 'name' );

		$this->details = new ShopDetails(
			'' !== $name ? $name : wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			(string) wp_parse_url( home_url(), PHP_URL_HOST ),
			$text( 'phone' ),
			'' !== $text( 'email' ) ? $text( 'email' ) : (string) get_option( 'woocommerce_email_from_address', '' ),
			$text( 'address' ),
			home_url( $this->booking_path ),
		);
		return $this->details;
	}
}

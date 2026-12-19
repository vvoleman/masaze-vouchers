<?php
/**
 * Poukaz chodí e-mailem, takže pokladna bez poštovní adresy: jen e-mail, jméno, příjmení a telefon.
 *
 * Pole skrývá přes národní nastavení adres WooCommerce (locale), které respektuje klasická
 * i bloková pokladna včetně validace ve Store API. Jen když košík nepotřebuje dopravu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Checkout;

use Vvoleman\Vouchers\Contracts\Hookable;

final class BillingWithoutAddress implements Hookable {

	public const HIDDEN_FIELDS = array( 'address_1', 'address_2', 'city', 'postcode', 'state' );

	public function register(): void {
		add_filter( 'woocommerce_get_country_locale', $this->hide_in_locales( ... ) );
		add_filter( 'woocommerce_get_country_locale_default', $this->hide( ... ) );
	}

	/**
	 * @param array<string, array<string, array<string, mixed>>> $locales Nastavení polí podle zemí.
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	private function hide_in_locales( array $locales ): array {
		if ( ! $this->applies() ) {
			return $locales;
		}
		return array_map( self::without_address( ... ), $locales );
	}

	/**
	 * @param array<string, array<string, mixed>> $fields Výchozí nastavení polí.
	 * @return array<string, array<string, mixed>>
	 */
	private function hide( array $fields ): array {
		return $this->applies() ? self::without_address( $fields ) : $fields;
	}

	/**
	 * @param array<string, array<string, mixed>> $fields Nastavení polí jedné země.
	 * @return array<string, array<string, mixed>>
	 */
	public static function without_address( array $fields ): array {
		foreach ( self::HIDDEN_FIELDS as $key ) {
			$fields[ $key ] = array_merge(
				$fields[ $key ] ?? array(),
				array(
					'required' => false,
					'hidden'   => true,
				)
			);
		}
		return $fields;
	}

	private function applies(): bool {
		$cart = function_exists( 'WC' ) ? WC()->cart : null;
		return null !== $cart && ! $cart->is_empty() && ! $cart->needs_shipping();
	}
}

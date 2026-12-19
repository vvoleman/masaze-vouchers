<?php
/**
 * Nastavení poukazů ve WooCommerce → Nastavení → Produkty → Dárkové poukazy.
 *
 * Používá Settings API WooCommerce (oprávnění, nonce a uložení řeší WooCommerce).
 *
 * @package AnnaLou\Vouchers
 */

declare(strict_types=1);

namespace AnnaLou\Vouchers\Settings;

use AnnaLou\Vouchers\Contracts\Hookable;
use AnnaLou\Vouchers\Domain\Validity;

final class VoucherSettings implements Hookable {

	public const SECTION         = 'annalou_vouchers';
	public const OPTION_VALIDITY = 'annalou_vouchers_validity_months';

	public function register(): void {
		add_filter( 'woocommerce_get_sections_products', $this->add_section( ... ) );
		add_filter( 'woocommerce_get_settings_products', $this->settings( ... ), 10, 2 );
		add_filter( 'woocommerce_admin_settings_sanitize_option_' . self::OPTION_VALIDITY, $this->sanitize_validity( ... ) );
	}

	public function validity(): Validity {
		return Validity::from_mixed( get_option( self::OPTION_VALIDITY, Validity::DEFAULT_MONTHS ) );
	}

	/**
	 * @param array<string, string> $sections Sekce záložky Produkty.
	 * @return array<string, string>
	 */
	private function add_section( array $sections ): array {
		$sections[ self::SECTION ] = __( 'Dárkové poukazy', 'annalou-vouchers' );
		return $sections;
	}

	/**
	 * @param array<int, array<string, mixed>> $settings Pole nastavení sekce.
	 * @param string                           $section  Aktuální sekce.
	 * @return array<int, array<string, mixed>>
	 */
	private function settings( array $settings, string $section ): array {
		if ( self::SECTION !== $section ) {
			return $settings;
		}
		return array(
			array(
				'id'    => self::SECTION,
				'type'  => 'title',
				'title' => __( 'Dárkové poukazy', 'annalou-vouchers' ),
			),
			array(
				'id'                => self::OPTION_VALIDITY,
				'type'              => 'number',
				'title'             => __( 'Platnost poukazu (měsíce)', 'annalou-vouchers' ),
				'desc'              => __( 'Od zaplacení. Ukazuje se v náhledu poukazu a v častých dotazech na detailu produktu.', 'annalou-vouchers' ),
				'default'           => (string) Validity::DEFAULT_MONTHS,
				'custom_attributes' => array(
					'min'  => (string) Validity::MIN_MONTHS,
					'max'  => (string) Validity::MAX_MONTHS,
					'step' => '1',
				),
			),
			array(
				'id'   => self::SECTION,
				'type' => 'sectionend',
			),
		);
	}

	private function sanitize_validity( mixed $value ): int {
		return Validity::from_mixed( $value )->months;
	}
}

<?php
/**
 * Registrace záložky Poukazy v nastavení WooCommerce a sanitizace jejích hodnot.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Settings;

use Closure;
use Vvoleman\Vouchers\Application\Port\TemplateRepository;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\BookingLink;
use Vvoleman\Vouchers\Domain\Code\CodeFormat;
use Vvoleman\Vouchers\Domain\Exception\InvalidCodeFormat;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Validity;

final class VoucherSettings implements Hookable {

	public const TAB             = 'vvoleman_vouchers';
	public const OPTION_VALIDITY = 'vvoleman_vouchers_validity_months';

	public function __construct( private readonly TemplateRepository $templates ) {}

	public function register(): void {
		add_filter( 'woocommerce_get_settings_pages', $this->add_page( ... ) );
		$sanitize = array(
			self::OPTION_VALIDITY              => static fn( mixed $value ): int => Validity::from_mixed( $value )->months,
			IssuanceOptions::CODE_FORMAT       => self::code_format( ... ),
			IssuanceOptions::MAX_PER_ORDER     => static fn( mixed $value ): int => max( 1, min( 50, (int) $value ) ),
			IssuanceOptions::DEFAULT_TEMPLATE  => static fn( mixed $value ): int => max( 0, (int) $value ),
			IssuanceOptions::PAID_STATUSES     => self::keys( ... ),
			IssuanceOptions::PRINT_METHODS     => self::keys( ... ),
			SiteOptions::BOOKING_TARGET        => static fn( mixed $value ): string => self::checked( $value, BookingLink::target( ... ), SiteOptions::BOOKING_TARGET, __( 'The booking address must start with https://.', 'vvoleman-vouchers' ) ),
			SiteOptions::BOOKING_PATH          => static fn( mixed $value ): string => self::checked( $value, BookingLink::path( ... ), SiteOptions::BOOKING_PATH, __( 'The short link may contain lowercase letters, digits, hyphens and slashes.', 'vvoleman-vouchers' ) ),
			SiteOptions::SHOP_PREFIX . 'email' => static fn( mixed $value ): string => sanitize_email( is_string( $value ) ? $value : '' ),
		);
		foreach ( $sanitize as $option => $callback ) {
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . $option, $callback );
		}
		add_action( 'update_option_' . SiteOptions::BOOKING_PATH, static fn() => flush_rewrite_rules( false ) );
	}

	public function validity(): Validity {
		return Validity::from_mixed( get_option( self::OPTION_VALIDITY, Validity::DEFAULT_MONTHS ) );
	}

	/**
	 * @param array<int, \WC_Settings_Page> $pages Záložky.
	 * @return array<int, \WC_Settings_Page>
	 */
	private function add_page( array $pages ): array {
		$pages[] = new SettingsPage( new IssuanceOptions(), $this->templates );
		return $pages;
	}

	private static function code_format( mixed $value ): string {
		$pattern = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $pattern ) {
			return '';
		}
		try {
			return CodeFormat::parse( $pattern )->pattern;
		} catch ( InvalidCodeFormat $e ) {
			/* translators: %s: reason. */
			\WC_Admin_Settings::add_error( sprintf( __( 'The code format was not saved: %s', 'vvoleman-vouchers' ), $e->getMessage() ) );
			return (string) get_option( IssuanceOptions::CODE_FORMAT, '' );
		}
	}

	/**
	 * @param mixed                  $value    Hodnota z formuláře.
	 * @param Closure(string):string $validate Ověření (vyhodí InvalidValue).
	 * @param string                 $option   Volba (při chybě zůstane stará hodnota).
	 * @param string                 $error    Hláška při chybě.
	 */
	private static function checked( mixed $value, Closure $validate, string $option, string $error ): string {
		try {
			return $validate( is_string( $value ) ? $value : '' );
		} catch ( InvalidValue ) {
			\WC_Admin_Settings::add_error( $error );
			return (string) get_option( $option, '' );
		}
	}

	/**
	 * @param mixed $value Hodnota multiselectu.
	 * @return list<string>
	 */
	private static function keys( mixed $value ): array {
		return array_values( array_filter( array_map( static fn( mixed $v ): string => is_string( $v ) ? sanitize_key( $v ) : '', is_array( $value ) ? $value : array() ) ) );
	}
}

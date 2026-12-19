<?php
/**
 * Volby vystavování z nastavení WordPressu s rozumnými výchozími hodnotami.
 * Formulář nastavení je ve VoucherSettings; tady se hodnoty jen čtou a validují.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Settings;

use Vvoleman\Vouchers\Application\Port\IssuanceSettings;
use Vvoleman\Vouchers\Domain\Code\CodeFormat;
use Vvoleman\Vouchers\Domain\Code\CodePrefix;
use Vvoleman\Vouchers\Domain\Exception\InvalidCodeFormat;
use Vvoleman\Vouchers\Domain\Validity;

final class IssuanceOptions implements IssuanceSettings {

	public const CODE_FORMAT      = 'vvoleman_vouchers_code_format';
	public const DEFAULT_TEMPLATE = 'vvoleman_vouchers_default_template';
	public const PAID_STATUSES    = 'vvoleman_vouchers_paid_statuses';
	public const MAX_PER_ORDER    = 'vvoleman_vouchers_max_per_order';
	public const PRINT_METHODS    = 'vvoleman_vouchers_print_methods';
	public const COMPLETE_ORDER   = 'vvoleman_vouchers_complete_order';

	public const DEFAULT_PAID_STATUSES = array( 'processing', 'completed' );
	public const DEFAULT_MAX_PER_ORDER = 10;

	public function code_format(): CodeFormat {
		$pattern = get_option( self::CODE_FORMAT, '' );
		if ( is_string( $pattern ) && '' !== $pattern ) {
			try {
				return CodeFormat::parse( $pattern );
			} catch ( InvalidCodeFormat ) {
				// Neplatný formát se při uložení odmítne; kdyby se do databáze přesto dostal, platí výchozí.
				return $this->default_code_format();
			}
		}
		return $this->default_code_format();
	}

	public function default_code_format(): CodeFormat {
		return CodeFormat::default( CodePrefix::from_site_name( (string) get_bloginfo( 'name' ) ) );
	}

	public function default_validity(): Validity {
		return Validity::from_mixed( get_option( VoucherSettings::OPTION_VALIDITY, Validity::DEFAULT_MONTHS ) );
	}

	public function default_template_id(): ?int {
		$id = (int) get_option( self::DEFAULT_TEMPLATE, 0 );
		return $id > 0 ? $id : null;
	}

	/**
	 * Stavy objednávky (bez prefixu wc-), které znamenají „zaplaceno“.
	 *
	 * @return list<string>
	 */
	public function paid_statuses(): array {
		$statuses = get_option( self::PAID_STATUSES, self::DEFAULT_PAID_STATUSES );
		if ( ! is_array( $statuses ) || array() === $statuses ) {
			return self::DEFAULT_PAID_STATUSES;
		}
		return array_values( array_map( static fn( $s ): string => (string) preg_replace( '/^wc-/', '', (string) $s ), $statuses ) );
	}

	public function max_per_order(): int {
		$max = (int) get_option( self::MAX_PER_ORDER, self::DEFAULT_MAX_PER_ORDER );
		return max( 1, min( 50, $max ) );
	}

	/**
	 * Platební metody, u kterých jdou poukazy obchodu k tisku místo zákazníkovi.
	 *
	 * @return list<string>
	 */
	public function print_methods(): array {
		$methods = get_option( self::PRINT_METHODS, array() );
		return is_array( $methods ) ? array_values( array_filter( array_map( 'strval', $methods ) ) ) : array();
	}

	/**
	 * Po odeslání poukazů přepnout objednávku na Dokončeno.
	 */
	public function complete_order(): bool {
		return 'no' !== get_option( self::COMPLETE_ORDER, 'yes' );
	}
}

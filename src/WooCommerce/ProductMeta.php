<?php
/**
 * Meta produktu a varianty s nastavením poukazu a jejich převod na ProductVoucherConfig.
 * Převod je čistá funkce nad poli hodnot, takže jde testovat bez WooCommerce.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce;

use Vvoleman\Vouchers\Domain\ProductVoucherConfig;
use Vvoleman\Vouchers\Domain\Validity;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherType;

final class ProductMeta {

	public const TYPE         = '_vvoleman_vouchers_type';
	public const ENTRIES      = '_vvoleman_vouchers_entries';
	public const VALIDITY     = '_vvoleman_vouchers_validity';
	public const TEMPLATE     = '_vvoleman_vouchers_template';
	public const SERVICE_NAME = '_vvoleman_vouchers_service_name';

	public const TYPE_NONE = 'none';

	/**
	 * @param array<string, mixed> $product   Meta produktu (klíč => hodnota).
	 * @param array<string, mixed> $variation Meta varianty (prázdné = bez varianty).
	 */
	public static function config( array $product, array $variation = array() ): ?ProductVoucherConfig {
		$type = VoucherType::tryFrom( is_string( $product[ self::TYPE ] ?? null ) ? $product[ self::TYPE ] : '' );
		if ( null === $type ) {
			return null;
		}
		$config = new ProductVoucherConfig(
			$type,
			VoucherType::Pass === $type ? ( self::entries( $product[ self::ENTRIES ] ?? null ) ?? 10 ) : 1,
			self::validity( $product[ self::VALIDITY ] ?? null ),
			self::positive_int( $product[ self::TEMPLATE ] ?? null ),
			self::text( $product[ self::SERVICE_NAME ] ?? null ),
		);
		if ( array() === $variation ) {
			return $config;
		}
		return $config->with_variation(
			self::entries( $variation[ self::ENTRIES ] ?? null ),
			self::validity( $variation[ self::VALIDITY ] ?? null ),
			self::positive_int( $variation[ self::TEMPLATE ] ?? null ),
		);
	}

	/**
	 * Sanitizace hodnot z formuláře produktu před uložením. Prázdné = nepřepisovat / výchozí.
	 *
	 * @param string $key   Klíč meta.
	 * @param mixed  $value Hodnota z formuláře (už bez lomítek).
	 */
	public static function sanitize( string $key, mixed $value ): string {
		return match ( $key ) {
			self::TYPE         => null !== VoucherType::tryFrom( is_string( $value ) ? $value : '' ) ? (string) $value : self::TYPE_NONE,
			self::ENTRIES      => (string) ( self::entries( $value ) ?? '' ),
			self::VALIDITY     => null === self::validity( $value ) ? '' : (string) self::validity( $value )->months,
			self::TEMPLATE     => (string) ( self::positive_int( $value ) ?? '' ),
			self::SERVICE_NAME => self::text( $value ),
			default            => '',
		};
	}

	private static function entries( mixed $value ): ?int {
		$entries = self::positive_int( $value );
		return null === $entries ? null : min( $entries, Voucher::MAX_ENTRIES );
	}

	private static function validity( mixed $value ): ?Validity {
		return null === self::positive_int( $value ) ? null : Validity::from_mixed( $value );
	}

	private static function positive_int( mixed $value ): ?int {
		if ( is_int( $value ) ) {
			return $value > 0 ? $value : null;
		}
		if ( is_string( $value ) && 1 === preg_match( '/^\s*[1-9]\d{0,8}\s*$/', $value ) ) {
			return (int) $value;
		}
		return null;
	}

	private static function text( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$text = trim( (string) preg_replace( '/[\x00-\x1F\x7F]|\s+/u', ' ', self::strip_tags( $value ) ) );
		return mb_substr( $text, 0, 190 );
	}

	/**
	 * Odstraní HTML značky; ve WordPressu přes wp_strip_all_tags, v unit testech přes strip_tags.
	 *
	 * @param string $text Text.
	 */
	private static function strip_tags( string $text ): string {
		if ( function_exists( 'wp_strip_all_tags' ) ) {
			return wp_strip_all_tags( $text );
		}
		return strip_tags( (string) preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- záloha mimo WordPress.
	}
}

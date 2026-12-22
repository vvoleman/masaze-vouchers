<?php
/**
 * Co oblast na poukazu tiskne. Určuje popisek v editoru a výchozí text; samotný text
 * se zástupnými symboly je v prvku, takže jde upravit (např. „Platí do {valid_until}“).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

// phpcs:disable PHPCompatibility -- enum s metodou, sniffy PHPCompatibility enumy neznají.
enum RegionKind: string {

	case Title      = 'title';
	case Service    = 'service';
	case Recipient  = 'recipient';
	case Code       = 'code';
	case ValidUntil = 'valid_until';
	case Entries    = 'entries';
	case Price      = 'price';
	case Custom     = 'custom';
	case Qr         = 'qr';
	case Image      = 'image';

	public static function default_for( ElementType $type ): self {
		return match ( $type ) {
			ElementType::Text  => self::Custom,
			ElementType::Qr    => self::Qr,
			ElementType::Image => self::Image,
		};
	}

	public function fits( ElementType $type ): bool {
		return match ( $this ) {
			self::Qr    => ElementType::Qr === $type,
			self::Image => ElementType::Image === $type,
			default     => ElementType::Text === $type,
		};
	}
}
// phpcs:enable

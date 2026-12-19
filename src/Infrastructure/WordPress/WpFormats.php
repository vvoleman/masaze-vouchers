<?php
/**
 * Datum podle formátu webu, cena podle nastavení WooCommerce (jako prostý text).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\WordPress;

use DateTimeImmutable;
use Vvoleman\Vouchers\Application\Port\Formats;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\Money;

final class WpFormats implements Formats {

	public function date( CalendarDate|DateTimeImmutable $date ): string {
		$format = (string) get_option( 'date_format', 'j. n. Y' );
		if ( $date instanceof CalendarDate ) {
			$date = new DateTimeImmutable( $date->iso . ' 12:00:00', wp_timezone() );
		}
		return (string) wp_date( $format, $date->getTimestamp() );
	}

	public function money( Money $amount ): string {
		$html = wc_price( (float) $amount->decimal(), array( 'currency' => $amount->currency ) );
		return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}
}

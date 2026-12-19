<?php
/**
 * Počítadlo v transientech WordPressu (s objektovou cache běží v paměti).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\WordPress;

use Vvoleman\Vouchers\Application\Port\Counter;

final class TransientCounter implements Counter {

	private const PREFIX = 'vvoleman_vouchers_count_';

	public function get( string $key ): int {
		$value = get_transient( self::PREFIX . md5( $key ) );
		return is_array( $value ) && (int) ( $value['until'] ?? 0 ) > time() ? (int) ( $value['count'] ?? 0 ) : 0;
	}

	public function increment( string $key, int $seconds ): int {
		$name  = self::PREFIX . md5( $key );
		$value = get_transient( $name );
		$now   = time();
		if ( ! is_array( $value ) || (int) ( $value['until'] ?? 0 ) <= $now ) {
			$value = array(
				'count' => 0,
				'until' => $now + $seconds,
			);
		}
		++$value['count'];
		set_transient( $name, $value, max( 1, (int) $value['until'] - $now ) );
		return (int) $value['count'];
	}
}

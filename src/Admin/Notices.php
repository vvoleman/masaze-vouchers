<?php
/**
 * Krátká hlášení po akci v administraci (přežijí přesměrování, jen pro aktuálního uživatele).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

final class Notices {

	private const KEY = 'vvoleman_vouchers_notice_';

	public static function add( string $message, string $type = 'success' ): void {
		set_transient(
			self::KEY . get_current_user_id(),
			array(
				'message' => $message,
				'type'    => $type,
			),
			MINUTE_IN_SECONDS
		);
	}

	public static function render(): void {
		$key    = self::KEY . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! is_array( $notice ) ) {
			return;
		}
		delete_transient( $key );
		$type = in_array( $notice['type'] ?? '', array( 'success', 'error', 'warning' ), true ) ? $notice['type'] : 'success';
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $type ), esc_html( (string) ( $notice['message'] ?? '' ) ) );
	}
}

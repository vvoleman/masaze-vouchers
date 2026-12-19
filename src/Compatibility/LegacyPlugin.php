<?php
/**
 * Starý plugin wordpress-plugin-voucher má stejný hlavní soubor i text domain (vvoleman-vouchers).
 * Oba současně běžet nesmí: když je starý aktivní, tento plugin se nespustí a ukáže upozornění.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Compatibility;

final class LegacyPlugin {

	public const MAIN_FILE = 'vvoleman-vouchers.php';

	/**
	 * Aktivní plugin se stejným hlavním souborem v jiné složce (např. wordpress-plugin-voucher/vvoleman-vouchers.php).
	 *
	 * @param array<mixed> $active Aktivní pluginy (basename, např. složka/soubor.php).
	 * @param string       $own    Basename tohoto pluginu.
	 */
	public static function find_active( array $active, string $own ): ?string {
		foreach ( $active as $plugin ) {
			if ( is_string( $plugin ) && $plugin !== $own && self::MAIN_FILE === basename( $plugin ) ) {
				return $plugin;
			}
		}
		return null;
	}

	/**
	 * Z nastavení WordPressu (včetně pluginů aktivních pro celou síť).
	 */
	public static function active_in_wordpress( string $own ): ?string {
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		return self::find_active( $active, $own );
	}

	public static function notice( string $legacy ): void {
		add_action(
			'admin_notices',
			static function () use ( $legacy ): void {
				printf(
					'<div class="notice notice-error"><p>%s</p></div>',
					esc_html(
						sprintf(
							/* translators: %s: plugin file of the old voucher plugin. */
							__( 'Vvoleman Vouchers is paused: the old voucher plugin (%s) is active. Both use the same text domain and must not run together. Deactivate the old plugin.', 'vvoleman-vouchers' ),
							$legacy
						)
					)
				);
			}
		);
	}
}

<?php
/**
 * Překlad pluginu vendidero ze složky tohoto pluginu, takže přežije jeho aktualizaci.
 * Má přednost i před jazykovým balíčkem z WordPress.org, aby se texty tlačítek samy nezměnily.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Integration\Vendidero;

use Vvoleman\Vouchers\Contracts\Hookable;
use WP_Textdomain_Registry;

final readonly class VendideroTranslations implements Hookable {

	public const DOMAIN = 'eu-order-withdrawal-button-for-woocommerce';

	/**
	 * @param string $dir Složka s překlady, s lomítkem na konci.
	 */
	public function __construct( private string $dir ) {}

	public function register(): void {
		global $wp_textdomain_registry;
		if ( $wp_textdomain_registry instanceof WP_Textdomain_Registry ) {
			$wp_textdomain_registry->set_custom_path( self::DOMAIN, $this->dir );
		}
		add_filter( 'lang_dir_for_domain', $this->lang_dir( ... ), 10, 3 );
	}

	/**
	 * @param string|false $path   Složka, kterou našel WordPress.
	 * @param string       $domain Text domain.
	 * @param string       $locale Jazyk.
	 * @return string|false
	 */
	private function lang_dir( $path, string $domain, string $locale ) {
		return self::DOMAIN === $domain && is_readable( $this->dir . $domain . '-' . $locale . '.mo' ) ? $this->dir : $path;
	}
}

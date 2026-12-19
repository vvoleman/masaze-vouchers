<?php
/**
 * Překlady pluginu: PHP (.mo) a skripty bloků (JSON) ze složky languages/ pluginu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\I18n;

use Vvoleman\Vouchers\Contracts\Hookable;
use WP_Block_Type_Registry;

final readonly class Translations implements Hookable {

	public const DOMAIN = 'vvoleman-vouchers';

	/**
	 * @param string $languages_dir         Absolutní cesta ke složce languages/.
	 * @param string $languages_rel_plugins Cesta ke složce languages/ relativně k WP_PLUGIN_DIR.
	 */
	public function __construct(
		private string $languages_dir,
		private string $languages_rel_plugins,
	) {}

	public function register(): void {
		add_action( 'init', $this->load_textdomain( ... ), 1 );
		add_action( 'init', $this->set_script_translations( ... ), 20 );
	}

	private function load_textdomain(): void {
		load_plugin_textdomain( self::DOMAIN, false, $this->languages_rel_plugins );
	}

	/**
	 * Bloky registrované z block.json hledají JSON překlady jen ve WP_LANG_DIR; přidá cestu pluginu.
	 */
	private function set_script_translations(): void {
		foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type ) {
			if ( ! str_starts_with( $name, self::DOMAIN . '/' ) ) {
				continue;
			}
			foreach ( array_merge( $type->editor_script_handles, $type->view_script_handles ) as $handle ) {
				wp_set_script_translations( $handle, self::DOMAIN, $this->languages_dir );
			}
		}
	}
}

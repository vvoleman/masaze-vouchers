<?php
/**
 * Vytvoří a aktualizuje tabulky pluginu (při aktivaci a po aktualizaci pluginu).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\WordPress;

use Vvoleman\Vouchers\Admin\Capabilities;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Infrastructure\Persistence\Schema;
use wpdb;

final readonly class Installer implements Hookable {

	public function __construct( private wpdb $wpdb ) {}

	public function register(): void {
		add_action( 'init', $this->maybe_upgrade( ... ), 1 );
	}

	/**
	 * Po aktualizaci pluginu (bez nové aktivace) doplní změny schématu.
	 */
	public function maybe_upgrade(): void {
		if ( Schema::VERSION !== get_option( Schema::OPTION ) ) {
			$this->install();
		}
	}

	public function install(): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		foreach ( Schema::statements( $this->wpdb->prefix, $this->wpdb->get_charset_collate() ) as $statement ) {
			dbDelta( $statement );
		}
		Capabilities::grant();
		update_option( Schema::OPTION, Schema::VERSION, true );
	}
}

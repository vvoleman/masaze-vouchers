<?php
/**
 * Plugin Name:          Anna Lou – Dárkové poukazy
 * Plugin URI:           https://masazeusti.cz/
 * Description:          Po potvrzení platby převodem vytvoří dárkový poukaz, vygeneruje PDF a pošle ho zákazníkovi.
 * Version:              0.1.0
 * Requires at least:    6.8
 * Requires PHP:         8.2
 * Requires Plugins:     woocommerce
 * WC requires at least: 10.0
 * Author:               Vojtěch Voleman
 * License:              GPL-2.0-or-later
 * Text Domain:          annalou-vouchers
 * Domain Path:          /languages
 *
 * @package AnnaLou\Vouchers
 */

declare(strict_types=1);

namespace AnnaLou\Vouchers;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';
const FILE    = __FILE__;

$annalou_vouchers_autoload = __DIR__ . '/vendor/autoload.php';
if ( ! is_readable( $annalou_vouchers_autoload ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Anna Lou – poukazy: chybí vendor/. Spusť composer install, nebo nainstaluj release ZIP.', 'annalou-vouchers' ) . '</p></div>';
		}
	);
	return;
}
require_once $annalou_vouchers_autoload;

// Kompatibilita s HPOS (vlastní tabulky objednávek) a s blokovým košíkem/pokladnou.
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );

<?php
/**
 * Plugin Name:          Vvoleman Vouchers
 * Plugin URI:           https://github.com/vvoleman/masaze-vouchers
 * Description:          Gift vouchers and multi-entry passes for WooCommerce: issued after payment, rendered as PDF and sent by e-mail.
 * Version:              0.1.0
 * Requires at least:    6.8
 * Requires PHP:         8.2
 * Requires Plugins:     woocommerce
 * WC requires at least: 10.0
 * Author:               Vojtěch Voleman
 * License:              GPL-2.0-or-later
 * Text Domain:          vvoleman-vouchers
 * Domain Path:          /languages
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';
const FILE    = __FILE__;

$vvoleman_vouchers_autoload = __DIR__ . '/vendor/autoload.php';
if ( ! is_readable( $vvoleman_vouchers_autoload ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Vvoleman Vouchers: the vendor/ directory is missing. Run composer install or install the release ZIP.', 'vvoleman-vouchers' ) . '</p></div>';
		}
	);
	return;
}
require_once $vvoleman_vouchers_autoload;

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

register_activation_hook( FILE, array( Plugin::class, 'activate' ) );
register_deactivation_hook( FILE, array( Plugin::class, 'deactivate' ) );
add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );

<?php
/**
 * Odinstalace: data se mažou jen tehdy, když to správce zapnul v nastavení
 * (WooCommerce → Nastavení → Poukazy → Pokladna a data). Jinak zůstanou pro případný návrat.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( 'yes' !== get_option( 'vvoleman_vouchers_delete_data', 'no' ) ) {
	return;
}

global $wpdb;

foreach ( array( 'vvoleman_voucher_template_revisions', 'vvoleman_voucher_templates', 'vvoleman_voucher_events', 'vvoleman_voucher_redemptions', 'vvoleman_vouchers' ) as $vvoleman_vouchers_table ) {
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $vvoleman_vouchers_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange -- odinstalace vlastních tabulek.
}

$vvoleman_vouchers_options = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", 'vvoleman\_vouchers\_%', 'woocommerce\_vvoleman\_vouchers\_%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
foreach ( $vvoleman_vouchers_options as $vvoleman_vouchers_option ) {
	delete_option( (string) $vvoleman_vouchers_option );
}

$vvoleman_vouchers_caps = array( 'vvoleman_vouchers_view', 'vvoleman_vouchers_redeem', 'vvoleman_vouchers_manage', 'vvoleman_vouchers_issue', 'vvoleman_vouchers_templates', 'vvoleman_vouchers_export' );
foreach ( wp_roles()->role_objects as $vvoleman_vouchers_role ) {
	foreach ( $vvoleman_vouchers_caps as $vvoleman_vouchers_cap ) {
		$vvoleman_vouchers_role->remove_cap( $vvoleman_vouchers_cap );
	}
}
remove_role( 'vvoleman_vouchers_reception' );

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( '', array(), 'vvoleman-vouchers' );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
$vvoleman_vouchers_dir = wp_upload_dir( null, false )['basedir'] . '/vvoleman-vouchers';
if ( is_dir( $vvoleman_vouchers_dir ) && WP_Filesystem() ) {
	global $wp_filesystem;
	$wp_filesystem->delete( $vvoleman_vouchers_dir, true );
}

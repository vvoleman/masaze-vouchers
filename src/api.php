<?php
/**
 * Globální vstup do veřejného PHP API pluginu.
 *
 * Použití v jiném pluginu: if ( function_exists( 'vvoleman_vouchers' ) ) { $view = vvoleman_vouchers()->lookup( $code ); }
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

use Vvoleman\Vouchers\Api\VoucherApi;
use Vvoleman\Vouchers\Plugin;

// Mimo WordPress (přímý přístup, nástroje Composeru) soubor nic nedefinuje.
if ( ! defined( 'ABSPATH' ) ) {
	return;
}

if ( ! function_exists( 'vvoleman_vouchers' ) ) {
	/**
	 * Veřejné PHP API poukazů (lookup, consume, hold, extend_hold, consume_hold, release, revert).
	 */
	function vvoleman_vouchers(): VoucherApi {
		return Plugin::container()->api;
	}
}

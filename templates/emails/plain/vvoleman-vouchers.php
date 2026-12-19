<?php
/**
 * E-mail s poukazy (prostý text).
 *
 * @package Vvoleman\Vouchers
 *
 * @var WC_Order                    $order
 * @var string                      $email_heading
 * @var string                      $additional_content
 * @var list<array<string, string>> $vouchers
 * @var string                      $redeem_text
 * @var WC_Email                    $email
 */

defined( 'ABSPATH' ) || exit;

echo '= ' . esc_html( wp_strip_all_tags( $email_heading ) ) . " =\n\n";

/* translators: %s: customer first name. */
echo esc_html( sprintf( __( 'Hello %s,', 'vvoleman-vouchers' ), $order->get_billing_first_name() ) ) . "\n\n";
/* translators: %s: order number. */
echo esc_html( sprintf( _n( 'your voucher from order %s is attached to this email as a PDF.', 'your vouchers from order %s are attached to this email, each as a separate PDF.', count( $vouchers ), 'vvoleman-vouchers' ), $order->get_order_number() ) ) . "\n\n";

foreach ( $vouchers as $vvoleman_vouchers_item ) {
	$vvoleman_vouchers_lines = array_filter(
		array(
			trim( $vvoleman_vouchers_item['service'] . ' ' . $vvoleman_vouchers_item['variant'] ),
			/* translators: %s: voucher code. */
			sprintf( __( 'Code: %s', 'vvoleman-vouchers' ), $vvoleman_vouchers_item['code'] ),
			/* translators: %s: date. */
			sprintf( __( 'Valid until: %s', 'vvoleman-vouchers' ), $vvoleman_vouchers_item['valid_until'] ),
			/* translators: %s: number of entries. */
			'' !== $vvoleman_vouchers_item['entries'] ? sprintf( __( 'Entries: %s', 'vvoleman-vouchers' ), $vvoleman_vouchers_item['entries'] ) : '',
			/* translators: %s: recipient name. */
			'' !== $vvoleman_vouchers_item['recipient'] ? sprintf( __( 'For: %s', 'vvoleman-vouchers' ), $vvoleman_vouchers_item['recipient'] ) : '',
		)
	);
	echo esc_html( implode( "\n", $vvoleman_vouchers_lines ) ) . "\n\n";
}

if ( '' !== $redeem_text ) {
	echo esc_html( $redeem_text ) . "\n\n";
}

if ( '' !== $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtr WooCommerce.

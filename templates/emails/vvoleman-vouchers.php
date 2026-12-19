<?php
/**
 * E-mail s poukazy (HTML). Šablonu jde přepsat ve složce woocommerce/emails/ šablony webu.
 *
 * @package Vvoleman\Vouchers
 *
 * @var WC_Order                    $order
 * @var string                      $email_heading
 * @var string                      $additional_content
 * @var list<array<string, string>> $vouchers
 * @var string                      $redeem_text
 * @var bool                        $sent_to_admin
 * @var bool                        $plain_text
 * @var WC_Email                    $email
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook WooCommerce.
?>
<p>
	<?php
	/* translators: %s: customer first name. */
	echo esc_html( sprintf( __( 'Hello %s,', 'vvoleman-vouchers' ), $order->get_billing_first_name() ) );
	?>
</p>
<p>
	<?php
	/* translators: %s: order number. */
	echo esc_html( sprintf( _n( 'your voucher from order %s is attached to this email as a PDF.', 'your vouchers from order %s are attached to this email, each as a separate PDF.', count( $vouchers ), 'vvoleman-vouchers' ), $order->get_order_number() ) );
	?>
</p>

<table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%;margin-bottom:24px;">
	<thead>
		<tr>
			<th class="td" scope="col" style="text-align:left;"><?php esc_html_e( 'Voucher', 'vvoleman-vouchers' ); ?></th>
			<th class="td" scope="col" style="text-align:left;"><?php esc_html_e( 'Code', 'vvoleman-vouchers' ); ?></th>
			<th class="td" scope="col" style="text-align:left;"><?php esc_html_e( 'Valid until', 'vvoleman-vouchers' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $vouchers as $vvoleman_vouchers_item ) : ?>
			<tr>
				<td class="td" style="text-align:left;">
					<strong><?php echo esc_html( $vvoleman_vouchers_item['service'] ); ?></strong>
					<?php if ( '' !== $vvoleman_vouchers_item['variant'] ) : ?>
						<br><?php echo esc_html( $vvoleman_vouchers_item['variant'] ); ?>
					<?php endif; ?>
					<?php if ( '' !== $vvoleman_vouchers_item['entries'] ) : ?>
						<br>
						<?php
						/* translators: %s: number of entries. */
						echo esc_html( sprintf( __( 'Entries: %s', 'vvoleman-vouchers' ), $vvoleman_vouchers_item['entries'] ) );
						?>
					<?php endif; ?>
					<?php if ( '' !== $vvoleman_vouchers_item['recipient'] ) : ?>
						<br>
						<?php
						/* translators: %s: recipient name. */
						echo esc_html( sprintf( __( 'For: %s', 'vvoleman-vouchers' ), $vvoleman_vouchers_item['recipient'] ) );
						?>
					<?php endif; ?>
				</td>
				<td class="td" style="text-align:left;"><strong><?php echo esc_html( $vvoleman_vouchers_item['code'] ); ?></strong></td>
				<td class="td" style="text-align:left;"><?php echo esc_html( $vvoleman_vouchers_item['valid_until'] ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>

<?php if ( '' !== $redeem_text ) : ?>
	<p><?php echo wp_kses_post( nl2br( esc_html( $redeem_text ) ) ); ?></p>
<?php endif; ?>

<?php
if ( '' !== $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- hook WooCommerce.

<?php
/**
 * Šablona bloku „Poděkování a platba převodem“. Proměnné připraví Blocks\OrderPayment.
 *
 * @package Vvoleman\Vouchers
 *
 * @var string               $vvoleman_vouchers_wrapper Atributy obalu z get_block_wrapper_attributes().
 * @var array<string, mixed> $vvoleman_vouchers_view    Data objednávky.
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/** @var \Vvoleman\Vouchers\Domain\PaymentRequest|null $vvoleman_vouchers_payment */
$vvoleman_vouchers_payment  = $vvoleman_vouchers_view['payment'];
$vvoleman_vouchers_awaiting = (bool) $vvoleman_vouchers_view['awaiting_payment'];
$vvoleman_vouchers_rows     = array();
if ( null !== $vvoleman_vouchers_payment ) {
	$vvoleman_vouchers_rows = array_filter(
		array(
			__( 'Account number', 'vvoleman-vouchers' )  => $vvoleman_vouchers_payment->account->local(),
			__( 'IBAN', 'vvoleman-vouchers' )            => '' === $vvoleman_vouchers_payment->account->local() ? $vvoleman_vouchers_payment->account->iban : '',
			__( 'Amount', 'vvoleman-vouchers' )          => (string) $vvoleman_vouchers_view['amount'],
			__( 'Variable symbol', 'vvoleman-vouchers' ) => $vvoleman_vouchers_payment->variable_symbol,
			__( 'Message for recipient', 'vvoleman-vouchers' ) => $vvoleman_vouchers_payment->message,
		)
	);
}
$vvoleman_vouchers_steps = array(
	array( __( 'Order received', 'vvoleman-vouchers' ), __( 'Just now.', 'vvoleman-vouchers' ), true ),
	array( __( 'Pay by bank transfer', 'vvoleman-vouchers' ), __( 'Use the details above or the QR code. We match the payment by the variable symbol.', 'vvoleman-vouchers' ), ! $vvoleman_vouchers_awaiting ),
	array( __( 'Receive the PDF voucher', 'vvoleman-vouchers' ), __( 'By e-mail, usually within 1 business day after the payment arrives.', 'vvoleman-vouchers' ), false ),
);
?>
<div <?php echo $vvoleman_vouchers_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapováno jádrem (get_block_wrapper_attributes). ?>>
	<p class="vvoleman-order-payment__tag">
		<?php
		/* translators: %s: order number. */
		echo esc_html( sprintf( __( 'Order no. %s has been received', 'vvoleman-vouchers' ), $vvoleman_vouchers_view['number'] ) );
		?>
	</p>
	<h1 class="vvoleman-order-payment__title">
		<?php
		echo $vvoleman_vouchers_awaiting
			? wp_kses( __( 'Thank you! Now just <strong>pay</strong>', 'vvoleman-vouchers' ), array( 'strong' => array() ) )
			: wp_kses( __( 'Thank you for your <strong>order</strong>', 'vvoleman-vouchers' ), array( 'strong' => array() ) );
		?>
	</h1>
	<p class="vvoleman-order-payment__lead">
		<?php
		if ( $vvoleman_vouchers_awaiting ) {
			/* translators: %s: customer e-mail. */
			$vvoleman_vouchers_lead = __( 'We sent the same details to <strong>%s</strong>. We will send the voucher as a PDF once the payment arrives, usually within 1 business day.', 'vvoleman-vouchers' );
		} else {
			/* translators: %s: customer e-mail. */
			$vvoleman_vouchers_lead = __( 'We sent the confirmation to <strong>%s</strong>.', 'vvoleman-vouchers' );
		}
		echo wp_kses( sprintf( $vvoleman_vouchers_lead, esc_html( (string) $vvoleman_vouchers_view['email'] ) ), array( 'strong' => array() ) );
		?>
	</p>

	<?php if ( array() !== $vvoleman_vouchers_rows ) : ?>
		<div class="vvoleman-order-payment__box">
			<dl class="vvoleman-order-payment__details">
				<?php foreach ( $vvoleman_vouchers_rows as $vvoleman_vouchers_label => $vvoleman_vouchers_value ) : ?>
					<div class="vvoleman-order-payment__row">
						<dt><?php echo esc_html( $vvoleman_vouchers_label ); ?></dt>
						<dd>
							<strong><?php echo esc_html( $vvoleman_vouchers_value ); ?></strong>
							<button type="button" class="vvoleman-order-payment__copy" data-copy="<?php echo esc_attr( $vvoleman_vouchers_value ); ?>"><?php esc_html_e( 'Copy', 'vvoleman-vouchers' ); ?></button>
						</dd>
					</div>
				<?php endforeach; ?>
			</dl>
			<?php if ( '' !== $vvoleman_vouchers_view['qr'] ) : ?>
				<figure class="vvoleman-order-payment__qr">
					<img src="<?php echo esc_attr( (string) $vvoleman_vouchers_view['qr'] ); ?>" width="180" height="180" alt="<?php esc_attr_e( 'QR code for bank transfer', 'vvoleman-vouchers' ); ?>">
					<figcaption><?php esc_html_e( 'QR payment', 'vvoleman-vouchers' ); ?><br><?php esc_html_e( 'scan it in your banking app', 'vvoleman-vouchers' ); ?></figcaption>
				</figure>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<ol class="vvoleman-order-payment__steps">
		<?php foreach ( $vvoleman_vouchers_steps as $vvoleman_vouchers_index => $vvoleman_vouchers_step ) : ?>
			<li class="<?php echo $vvoleman_vouchers_step[2] ? 'is-done' : ''; ?>">
				<span class="vvoleman-order-payment__step-number" aria-hidden="true"><?php echo $vvoleman_vouchers_step[2] ? '✓' : esc_html( (string) ( $vvoleman_vouchers_index + 1 ) ); ?></span>
				<strong><?php echo esc_html( $vvoleman_vouchers_step[0] ); ?></strong>
				<span><?php echo esc_html( $vvoleman_vouchers_step[1] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ol>
</div>

<?php
/**
 * Šablona bloku „Poděkování a platba převodem“. Proměnné připraví Blocks\OrderPayment.
 *
 * @package AnnaLou\Vouchers
 *
 * @var string               $annalou_vouchers_wrapper Atributy obalu z get_block_wrapper_attributes().
 * @var array<string, mixed> $annalou_vouchers_view    Data objednávky.
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/** @var \AnnaLou\Vouchers\Domain\PaymentRequest|null $annalou_vouchers_payment */
$annalou_vouchers_payment  = $annalou_vouchers_view['payment'];
$annalou_vouchers_awaiting = (bool) $annalou_vouchers_view['awaiting_payment'];
$annalou_vouchers_rows     = array();
if ( null !== $annalou_vouchers_payment ) {
	$annalou_vouchers_rows = array_filter(
		array(
			__( 'Číslo účtu', 'annalou-vouchers' )        => $annalou_vouchers_payment->account->local(),
			__( 'IBAN', 'annalou-vouchers' )              => '' === $annalou_vouchers_payment->account->local() ? $annalou_vouchers_payment->account->iban : '',
			__( 'Částka', 'annalou-vouchers' )            => (string) $annalou_vouchers_view['amount'],
			__( 'Variabilní symbol', 'annalou-vouchers' ) => $annalou_vouchers_payment->variable_symbol,
			__( 'Zpráva pro příjemce', 'annalou-vouchers' ) => $annalou_vouchers_payment->message,
		)
	);
}
$annalou_vouchers_steps = array(
	array( __( 'Objednávka přijata', 'annalou-vouchers' ), __( 'Právě teď.', 'annalou-vouchers' ), true ),
	array( __( 'Zaplaťte převodem', 'annalou-vouchers' ), __( 'Údaje výše nebo QR kód. Platbu spárujeme podle variabilního symbolu.', 'annalou-vouchers' ), ! $annalou_vouchers_awaiting ),
	array( __( 'Přijde PDF poukaz', 'annalou-vouchers' ), __( 'Na váš e-mail, obvykle do 1 pracovního dne od připsání platby.', 'annalou-vouchers' ), false ),
);
?>
<div <?php echo $annalou_vouchers_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapováno jádrem (get_block_wrapper_attributes). ?>>
	<p class="annalou-order-payment__tag">
		<?php
		/* translators: %s: číslo objednávky. */
		echo esc_html( sprintf( __( 'Objednávka č. %s je přijata', 'annalou-vouchers' ), $annalou_vouchers_view['number'] ) );
		?>
	</p>
	<h1 class="annalou-order-payment__title">
		<?php
		echo $annalou_vouchers_awaiting
			? wp_kses( __( 'Děkujeme! Teď už jen <strong>zaplatit</strong>', 'annalou-vouchers' ), array( 'strong' => array() ) )
			: wp_kses( __( 'Děkujeme za <strong>objednávku</strong>', 'annalou-vouchers' ), array( 'strong' => array() ) );
		?>
	</h1>
	<p class="annalou-order-payment__lead">
		<?php
		echo wp_kses(
			sprintf(
				$annalou_vouchers_awaiting
					/* translators: %s: e-mail zákazníka. */
					? __( 'Stejné údaje jsme poslali na <strong>%s</strong>. Poukaz vám pošleme jako PDF, jakmile platba dorazí, obvykle do 1 pracovního dne.', 'annalou-vouchers' )
					/* translators: %s: e-mail zákazníka. */
					: __( 'Potvrzení jsme poslali na <strong>%s</strong>.', 'annalou-vouchers' ),
				esc_html( (string) $annalou_vouchers_view['email'] )
			),
			array( 'strong' => array() )
		);
		?>
	</p>

	<?php if ( array() !== $annalou_vouchers_rows ) : ?>
		<div class="annalou-order-payment__box">
			<dl class="annalou-order-payment__details">
				<?php foreach ( $annalou_vouchers_rows as $annalou_vouchers_label => $annalou_vouchers_value ) : ?>
					<div class="annalou-order-payment__row">
						<dt><?php echo esc_html( $annalou_vouchers_label ); ?></dt>
						<dd>
							<strong><?php echo esc_html( $annalou_vouchers_value ); ?></strong>
							<button type="button" class="annalou-order-payment__copy" data-copy="<?php echo esc_attr( $annalou_vouchers_value ); ?>"><?php esc_html_e( 'Kopírovat', 'annalou-vouchers' ); ?></button>
						</dd>
					</div>
				<?php endforeach; ?>
			</dl>
			<?php if ( '' !== $annalou_vouchers_view['qr'] ) : ?>
				<figure class="annalou-order-payment__qr">
					<img src="<?php echo esc_attr( (string) $annalou_vouchers_view['qr'] ); ?>" width="180" height="180" alt="<?php esc_attr_e( 'QR kód pro platbu převodem', 'annalou-vouchers' ); ?>">
					<figcaption><?php esc_html_e( 'QR platba', 'annalou-vouchers' ); ?><br><?php esc_html_e( 'naskenujte v bance', 'annalou-vouchers' ); ?></figcaption>
				</figure>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<ol class="annalou-order-payment__steps">
		<?php foreach ( $annalou_vouchers_steps as $annalou_vouchers_index => $annalou_vouchers_step ) : ?>
			<li class="<?php echo $annalou_vouchers_step[2] ? 'is-done' : ''; ?>">
				<span class="annalou-order-payment__step-number" aria-hidden="true"><?php echo $annalou_vouchers_step[2] ? '✓' : esc_html( (string) ( $annalou_vouchers_index + 1 ) ); ?></span>
				<strong><?php echo esc_html( $annalou_vouchers_step[0] ); ?></strong>
				<span><?php echo esc_html( $annalou_vouchers_step[1] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ol>
</div>

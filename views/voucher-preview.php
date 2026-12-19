<?php
/**
 * Šablona náhledu poukazu. Proměnné připraví Blocks\VoucherPreview.
 *
 * @package Vvoleman\Vouchers
 *
 * @var string                $vvoleman_vouchers_wrapper Atributy obalu z get_block_wrapper_attributes().
 * @var array<string, mixed>  $vvoleman_vouchers_view    Data náhledu.
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;
?>
<figure <?php echo $vvoleman_vouchers_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapováno jádrem (get_block_wrapper_attributes). ?>>
	<div class="vvoleman-voucher-preview__stage">
		<div class="vvoleman-voucher" aria-hidden="true">
			<div class="vvoleman-voucher__body">
				<div class="vvoleman-voucher__top">
					<?php echo wp_kses_post( $vvoleman_vouchers_view['logo'] ); ?>
					<span class="vvoleman-voucher__kicker"><?php esc_html_e( 'Gift voucher', 'vvoleman-vouchers' ); ?></span>
				</div>
				<span class="vvoleman-voucher__for"><?php esc_html_e( 'Voucher for', 'vvoleman-vouchers' ); ?></span>
				<span class="vvoleman-voucher__title">
					<?php echo esc_html( $vvoleman_vouchers_view['name'] ); ?>
					<strong data-voucher="duration"><?php echo esc_html( $vvoleman_vouchers_view['duration'] ); ?></strong>
				</span>
				<span class="vvoleman-voucher__recipient">
					<?php esc_html_e( 'for', 'vvoleman-vouchers' ); ?>
					<strong data-voucher="recipient"><?php esc_html_e( 'Jane Doe', 'vvoleman-vouchers' ); ?></strong>
				</span>
			</div>
			<svg class="vvoleman-voucher__arc" viewBox="0 0 600 60" preserveAspectRatio="none" focusable="false">
				<path d="M0,50 C120,10 220,0 320,8 C430,18 520,52 600,34 L600,60 L0,60 Z" fill="currentColor"/>
				<path d="M0,40 C120,2 220,-6 320,2 C430,12 520,44 600,24" fill="none" stroke="#F38BC0" stroke-width="2" vector-effect="non-scaling-stroke"/>
			</svg>
			<div class="vvoleman-voucher__foot">
				<span>
					<?php esc_html_e( 'Voucher code', 'vvoleman-vouchers' ); ?><br>
					<strong class="vvoleman-voucher__code"><?php echo esc_html( $vvoleman_vouchers_view['code'] ); ?></strong><br>
					<?php echo esc_html( $vvoleman_vouchers_view['valid_until'] ); ?>
				</span>
				<span class="vvoleman-voucher__contact">
					<?php foreach ( $vvoleman_vouchers_view['contact'] as $vvoleman_vouchers_line ) : ?>
						<span><?php echo esc_html( $vvoleman_vouchers_line ); ?></span>
					<?php endforeach; ?>
				</span>
			</div>
		</div>
	</div>
	<figcaption><?php esc_html_e( 'This is how the voucher will look. The name and code are filled in automatically.', 'vvoleman-vouchers' ); ?></figcaption>
</figure>

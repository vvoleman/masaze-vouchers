<?php
/**
 * Šablona náhledu poukazu. Proměnné připraví Blocks\VoucherPreview.
 *
 * @package AnnaLou\Vouchers
 *
 * @var string                $annalou_vouchers_wrapper Atributy obalu z get_block_wrapper_attributes().
 * @var array<string, mixed>  $annalou_vouchers_view    Data náhledu.
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;
?>
<figure <?php echo $annalou_vouchers_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapováno jádrem (get_block_wrapper_attributes). ?>>
	<div class="annalou-voucher-preview__stage">
		<div class="annalou-voucher" aria-hidden="true">
			<div class="annalou-voucher__body">
				<div class="annalou-voucher__top">
					<?php echo wp_kses_post( $annalou_vouchers_view['logo'] ); ?>
					<span class="annalou-voucher__kicker"><?php esc_html_e( 'Dárkový poukaz', 'annalou-vouchers' ); ?></span>
				</div>
				<span class="annalou-voucher__for"><?php esc_html_e( 'Poukaz na', 'annalou-vouchers' ); ?></span>
				<span class="annalou-voucher__title">
					<?php echo esc_html( $annalou_vouchers_view['name'] ); ?>
					<strong data-voucher="duration"><?php echo esc_html( $annalou_vouchers_view['duration'] ); ?></strong>
				</span>
				<span class="annalou-voucher__recipient">
					<?php esc_html_e( 'pro', 'annalou-vouchers' ); ?>
					<strong data-voucher="recipient"><?php esc_html_e( 'Jana Nováková', 'annalou-vouchers' ); ?></strong>
				</span>
			</div>
			<svg class="annalou-voucher__arc" viewBox="0 0 600 60" preserveAspectRatio="none" focusable="false">
				<path d="M0,50 C120,10 220,0 320,8 C430,18 520,52 600,34 L600,60 L0,60 Z" fill="currentColor"/>
				<path d="M0,40 C120,2 220,-6 320,2 C430,12 520,44 600,24" fill="none" stroke="#F38BC0" stroke-width="2" vector-effect="non-scaling-stroke"/>
			</svg>
			<div class="annalou-voucher__foot">
				<span>
					<?php esc_html_e( 'Kód poukazu', 'annalou-vouchers' ); ?><br>
					<strong class="annalou-voucher__code"><?php echo esc_html( $annalou_vouchers_view['code'] ); ?></strong><br>
					<?php echo esc_html( $annalou_vouchers_view['valid_until'] ); ?>
				</span>
				<span class="annalou-voucher__contact">
					<?php foreach ( $annalou_vouchers_view['contact'] as $annalou_vouchers_line ) : ?>
						<span><?php echo esc_html( $annalou_vouchers_line ); ?></span>
					<?php endforeach; ?>
				</span>
			</div>
		</div>
	</div>
	<figcaption><?php esc_html_e( 'Takhle bude poukaz vypadat. Jméno a kód se doplní automaticky.', 'annalou-vouchers' ); ?></figcaption>
</figure>

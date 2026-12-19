<?php
/**
 * Blok „Náhled dárkového poukazu“ pro detail produktu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Blocks;

use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Settings\VoucherSettings;
use DateTimeImmutable;
use WC_Product;
use WC_Product_Variable;
use WC_Product_Variation;
use WP_Block;

final readonly class VoucherPreview implements Hookable {

	/** Ukázkový kód; skutečný vznikne až po zaplacení (CodeGenerator). */
	private const SAMPLE_CODE = 'AL-7K3P-9QXM';

	/**
	 * @param VoucherSettings $settings  Nastavení poukazů (platnost).
	 * @param string          $block_dir Složka s block.json.
	 * @param string          $view      Šablona náhledu.
	 */
	public function __construct(
		private VoucherSettings $settings,
		private string $block_dir,
		private string $view,
	) {}

	public function register(): void {
		add_action( 'init', $this->register_block( ... ) );
	}

	private function register_block(): void {
		register_block_type( $this->block_dir, array( 'render_callback' => $this->render( ... ) ) );
	}

	/**
	 * @param array<string, mixed> $attributes Atributy bloku.
	 * @param string               $content    Vnitřní obsah (nepoužívá se).
	 * @param WP_Block             $block      Instance bloku.
	 */
	private function render( array $attributes, string $content, WP_Block $block ): string {
		$product = wc_get_product( (int) ( $block->context['postId'] ?? get_the_ID() ) );

		$vvoleman_vouchers_wrapper = get_block_wrapper_attributes( array( 'class' => 'vvoleman-voucher-preview' ) );
		$vvoleman_vouchers_view    = $this->data( $product instanceof WC_Product ? $product : null );

		ob_start();
		require $this->view;
		return (string) ob_get_clean();
	}

	/**
	 * @return array{logo: string, name: string, duration: string, code: string, valid_until: string, contact: list<string>}
	 */
	private function data( ?WC_Product $product ): array {
		/** @var array<string, string> $site */
		$site = (array) apply_filters( 'vvoleman_vouchers/site_info', array() ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- název filtru používá masaze-core.

		$contact = array_filter(
			array(
				isset( $site['phone'] ) && '' !== $site['phone']
					/* translators: %s: shop phone number. */
					? sprintf( __( 'Booking: %s', 'vvoleman-vouchers' ), $site['phone'] )
					: '',
				$site['address'] ?? '',
				(string) wp_parse_url( home_url(), PHP_URL_HOST ),
			)
		);

		return array(
			'logo'        => (string) wp_get_attachment_image( (int) get_theme_mod( 'custom_logo' ), 'medium', false, array( 'alt' => '' ) ),
			'name'        => $product ? $product->get_name() : __( 'Thai oil massage', 'vvoleman-vouchers' ),
			'duration'    => $product ? $this->default_duration( $product ) : __( '60 min', 'vvoleman-vouchers' ),
			'code'        => self::SAMPLE_CODE,
			/* translators: %s: expiry date. */
			'valid_until' => sprintf( __( 'Valid until %s', 'vvoleman-vouchers' ), wp_date( (string) get_option( 'date_format' ), $this->settings->validity()->until( new DateTimeImmutable() )->getTimestamp() ) ),
			'contact'     => array_values( $contact ),
		);
	}

	/**
	 * Délka, kterou formulář předvybere: výchozí varianta, jinak první.
	 */
	private function default_duration( WC_Product $product ): string {
		if ( ! $product instanceof WC_Product_Variable ) {
			return '';
		}
		$default = array_filter( $product->get_default_attributes() );
		if ( array() !== $default ) {
			return implode( ', ', $default );
		}
		foreach ( $product->get_visible_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( $variation instanceof WC_Product_Variation ) {
				return wc_get_formatted_variation( $variation, true, false );
			}
		}
		return '';
	}
}

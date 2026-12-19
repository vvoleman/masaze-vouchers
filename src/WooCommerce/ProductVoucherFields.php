<?php
/**
 * Záložka „Poukaz“ v editaci produktu a pole u variant.
 *
 * Ukládá se přes hooky WooCommerce, které už ověřily nonce a oprávnění k úpravě produktu.
 * Rozšíření (např. budoucí napojení na rezervace) přidají vlastní pole akcemi
 * vvoleman_vouchers/admin/product_fields a vvoleman_vouchers/admin/variation_fields.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce;

use Vvoleman\Vouchers\Application\Port\TemplateRepository;
use Vvoleman\Vouchers\Contracts\Hookable;
use WC_Product;
use WP_Post;

final readonly class ProductVoucherFields implements Hookable {

	public const TAB = 'vvoleman_vouchers';

	public function __construct( private TemplateRepository $templates ) {}

	public function register(): void {
		add_filter( 'woocommerce_product_data_tabs', $this->add_tab( ... ) );
		add_action( 'woocommerce_product_data_panels', $this->render_panel( ... ) );
		add_action( 'woocommerce_admin_process_product_object', $this->save_product( ... ) );
		add_action( 'woocommerce_product_after_variable_attributes', $this->render_variation( ... ), 10, 3 );
		add_action( 'woocommerce_admin_process_variation_object', $this->save_variation( ... ), 10, 2 );
	}

	/**
	 * @param array<string, array<string, mixed>> $tabs Záložky.
	 * @return array<string, array<string, mixed>>
	 */
	private function add_tab( array $tabs ): array {
		$tabs[ self::TAB ] = array(
			'label'    => __( 'Voucher', 'vvoleman-vouchers' ),
			'target'   => 'vvoleman_vouchers_product_data',
			'class'    => array(),
			'priority' => 65,
		);
		return $tabs;
	}

	private function render_panel(): void {
		global $product_object;
		$product = $product_object instanceof WC_Product ? $product_object : null;
		echo '<div id="vvoleman_vouchers_product_data" class="panel woocommerce_options_panel hidden"><div class="options_group">';
		woocommerce_wp_select(
			array(
				'id'      => ProductMeta::TYPE,
				'label'   => __( 'Voucher type', 'vvoleman-vouchers' ),
				'value'   => ProductMeta::sanitize( ProductMeta::TYPE, $product?->get_meta( ProductMeta::TYPE ) ),
				'options' => array(
					ProductMeta::TYPE_NONE => __( 'Not a voucher', 'vvoleman-vouchers' ),
					'voucher'              => __( 'Gift voucher (one entry)', 'vvoleman-vouchers' ),
					'pass'                 => __( 'Pass (several entries)', 'vvoleman-vouchers' ),
				),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => ProductMeta::ENTRIES,
				'label'             => __( 'Entries (pass)', 'vvoleman-vouchers' ),
				'type'              => 'number',
				'value'             => $product?->get_meta( ProductMeta::ENTRIES ),
				'placeholder'       => '10',
				'custom_attributes' => array(
					'min'  => '1',
					'max'  => '999',
					'step' => '1',
				),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'                => ProductMeta::VALIDITY,
				'label'             => __( 'Validity (months)', 'vvoleman-vouchers' ),
				'type'              => 'number',
				'value'             => $product?->get_meta( ProductMeta::VALIDITY ),
				'description'       => __( 'Empty = default from the settings.', 'vvoleman-vouchers' ),
				'desc_tip'          => true,
				'custom_attributes' => array(
					'min'  => '1',
					'max'  => '60',
					'step' => '1',
				),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => ProductMeta::TEMPLATE,
				'label'   => __( 'Template', 'vvoleman-vouchers' ),
				'value'   => (string) $product?->get_meta( ProductMeta::TEMPLATE ),
				'options' => $this->template_options( __( 'Default template', 'vvoleman-vouchers' ) ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => ProductMeta::SERVICE_NAME,
				'label'       => __( 'Service name on the voucher', 'vvoleman-vouchers' ),
				'value'       => $product?->get_meta( ProductMeta::SERVICE_NAME ),
				'description' => __( 'Empty = product name.', 'vvoleman-vouchers' ),
				'desc_tip'    => true,
			)
		);
		/**
		 * Vlastní pole v záložce Poukaz (např. mapování na služby rezervačního systému).
		 *
		 * @param WC_Product|null $product Upravovaný produkt.
		 */
		do_action( 'vvoleman_vouchers/admin/product_fields', $product );
		echo '</div></div>';
	}

	private function save_product( WC_Product $product ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce a oprávnění ověřil WooCommerce před woocommerce_admin_process_product_object.
		foreach ( array( ProductMeta::TYPE, ProductMeta::ENTRIES, ProductMeta::VALIDITY, ProductMeta::TEMPLATE, ProductMeta::SERVICE_NAME ) as $key ) {
			$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
			$product->update_meta_data( $key, ProductMeta::sanitize( $key, $value ) );
		}
		// phpcs:enable
	}

	/**
	 * @param int     $loop           Pořadí varianty ve formuláři.
	 * @param mixed   $variation_data Data varianty.
	 * @param WP_Post $variation      Varianta.
	 */
	private function render_variation( int $loop, mixed $variation_data, WP_Post $variation ): void {
		$product = wc_get_product( $variation->ID );
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		echo '<div class="vvoleman-vouchers-variation">';
		woocommerce_wp_text_input(
			array(
				'id'            => ProductMeta::ENTRIES . '_' . $loop,
				'name'          => ProductMeta::ENTRIES . '[' . $loop . ']',
				'label'         => __( 'Entries (pass)', 'vvoleman-vouchers' ),
				'type'          => 'number',
				'value'         => $product->get_meta( ProductMeta::ENTRIES ),
				'placeholder'   => __( 'From the product', 'vvoleman-vouchers' ),
				'wrapper_class' => 'form-row form-row-first',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'            => ProductMeta::VALIDITY . '_' . $loop,
				'name'          => ProductMeta::VALIDITY . '[' . $loop . ']',
				'label'         => __( 'Validity (months)', 'vvoleman-vouchers' ),
				'type'          => 'number',
				'value'         => $product->get_meta( ProductMeta::VALIDITY ),
				'placeholder'   => __( 'From the product', 'vvoleman-vouchers' ),
				'wrapper_class' => 'form-row form-row-last',
			)
		);
		woocommerce_wp_select(
			array(
				'id'            => ProductMeta::TEMPLATE . '_' . $loop,
				'name'          => ProductMeta::TEMPLATE . '[' . $loop . ']',
				'label'         => __( 'Template', 'vvoleman-vouchers' ),
				'value'         => (string) $product->get_meta( ProductMeta::TEMPLATE ),
				'options'       => $this->template_options( __( 'From the product', 'vvoleman-vouchers' ) ),
				'wrapper_class' => 'form-row form-row-full',
			)
		);
		/**
		 * Vlastní pole u varianty.
		 *
		 * @param WC_Product $product Varianta.
		 * @param int        $loop    Pořadí ve formuláři (pro názvy polí).
		 */
		do_action( 'vvoleman_vouchers/admin/variation_fields', $product, $loop );
		echo '</div>';
	}

	/**
	 * @param WC_Product $variation Varianta.
	 * @param int        $index     Pořadí ve formuláři.
	 */
	private function save_variation( WC_Product $variation, int $index ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce a oprávnění ověřil WooCommerce (ukládání variant).
		foreach ( array( ProductMeta::ENTRIES, ProductMeta::VALIDITY, ProductMeta::TEMPLATE ) as $key ) {
			$value = isset( $_POST[ $key ][ $index ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ][ $index ] ) ) : '';
			$variation->update_meta_data( $key, ProductMeta::sanitize( $key, $value ) );
		}
		// phpcs:enable
	}

	/**
	 * Zapnuté šablony pro výběr; vypnutá zůstane vidět, pokud je už nastavená.
	 *
	 * @param string $placeholder Popisek prázdné volby.
	 * @return array<int|string, string>
	 */
	private function template_options( string $placeholder ): array {
		$options = array( '' => $placeholder );
		foreach ( $this->templates->all() as $template ) {
			/* translators: %s: template name. */
			$disabled                          = sprintf( __( '%s (disabled)', 'vvoleman-vouchers' ), $template->name );
			$options[ (string) $template->id ] = $template->enabled ? $template->name : $disabled;
		}
		return $options;
	}
}

<?php
/**
 * Nepovinné pole „Pro koho je poukaz“: formulář produktu → položka košíku → položka objednávky.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Cart;

use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\Recipient;
use WC_Order_Item_Product;

final class RecipientField implements Hookable {

	public const FIELD    = 'vvoleman_recipient';
	public const META_KEY = 'vvoleman_recipient';

	public function register(): void {
		add_action( 'woocommerce_before_add_to_cart_button', $this->render( ... ) );
		add_filter( 'woocommerce_add_cart_item_data', $this->add_to_cart_item( ... ) );
		add_filter( 'woocommerce_get_item_data', $this->show_in_cart( ... ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', $this->save_to_order_item( ... ), 10, 3 );
		add_filter( 'woocommerce_order_item_display_meta_key', $this->label_order_meta( ... ), 10, 2 );
	}

	public static function label(): string {
		return __( 'Recipient', 'vvoleman-vouchers' );
	}

	private function render(): void {
		?>
		<p class="vvoleman-recipient">
			<label for="vvoleman-recipient">
				<?php esc_html_e( 'Who is the voucher for', 'vvoleman-vouchers' ); ?>
				<span class="vvoleman-recipient__hint"><?php esc_html_e( '(optional, printed on the voucher)', 'vvoleman-vouchers' ); ?></span>
			</label>
			<input type="text" id="vvoleman-recipient" name="<?php echo esc_attr( self::FIELD ); ?>" maxlength="<?php echo esc_attr( (string) Recipient::MAX_LENGTH ); ?>" placeholder="<?php esc_attr_e( 'e.g. Jane Doe', 'vvoleman-vouchers' ); ?>" autocomplete="off">
		</p>
		<?php
	}

	/**
	 * @param array<string, mixed> $cart_item_data Data položky košíku.
	 * @return array<string, mixed>
	 */
	private function add_to_cart_item( array $cart_item_data ): array {
		// Formulář „Do košíku“ ve WooCommerce nonce nemá; hodnota je jen text na poukaz a čistí se.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw       = isset( $_POST[ self::FIELD ] ) && is_string( $_POST[ self::FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) ) : '';
		$recipient = Recipient::from_input( $raw );
		if ( ! $recipient->is_empty() ) {
			$cart_item_data[ self::META_KEY ] = $recipient->name;
		}
		return $cart_item_data;
	}

	/**
	 * @param array<int, array<string, mixed>> $item_data Řádky pod názvem položky v košíku.
	 * @param array<string, mixed>             $cart_item Položka košíku.
	 * @return array<int, array<string, mixed>>
	 */
	private function show_in_cart( array $item_data, array $cart_item ): array {
		$name = $cart_item[ self::META_KEY ] ?? '';
		if ( is_string( $name ) && '' !== $name ) {
			$item_data[] = array(
				'key'   => self::label(),
				'value' => esc_html( $name ),
			);
		}
		return $item_data;
	}

	/**
	 * @param WC_Order_Item_Product $item          Nová položka objednávky.
	 * @param string                $cart_item_key Klíč položky košíku.
	 * @param array<string, mixed>  $values        Položka košíku.
	 */
	private function save_to_order_item( WC_Order_Item_Product $item, string $cart_item_key, array $values ): void {
		$name = $values[ self::META_KEY ] ?? '';
		if ( is_string( $name ) && '' !== $name ) {
			$item->add_meta_data( self::META_KEY, $name, true );
		}
	}

	/**
	 * @param string        $display_key Popisek metadat v objednávce.
	 * @param \WC_Meta_Data $meta        Metadata.
	 */
	private function label_order_meta( string $display_key, \WC_Meta_Data $meta ): string {
		return self::META_KEY === $meta->key ? self::label() : $display_key;
	}
}

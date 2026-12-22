<?php
/**
 * Ruční vystavení: vytvoří běžnou zaplacenou objednávku WooCommerce (1 kus) ve stavu „Dokončeno“ a hned
 * k ní vystaví poukazy, aby šlo PDF rovnou stáhnout. Bez e-mailu zákazník nic nedostane
 * (ani standardní e-mail WooCommerce o dokončení).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce;

use Vvoleman\Vouchers\Admin\Labels;
use Vvoleman\Vouchers\Admin\ManualSaleRequest;
use Vvoleman\Vouchers\Application\IssueResult;
use Vvoleman\Vouchers\Application\Port\ProductCatalog;
use Vvoleman\Vouchers\Cart\RecipientField;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use WC_Order;
use WC_Order_Item_Product;
use WC_Product;

final readonly class ManualSale implements Hookable {

	public const CREATED_VIA = 'vvoleman-vouchers';
	public const NO_EMAIL    = '_vvoleman_vouchers_no_email';

	public function __construct( private ProductCatalog $catalog, private OrderVouchers $order_vouchers ) {}

	public function register(): void {
		add_filter( 'woocommerce_email_enabled_customer_completed_order', $this->completed_email( ... ), 10, 2 );
	}

	public static function sends_email( WC_Order $order ): bool {
		return 'yes' !== $order->get_meta( self::NO_EMAIL );
	}

	/**
	 * Produkty a varianty, které jsou poukazem: "produkt:varianta" => název s cenou.
	 *
	 * @return array<string, string>
	 */
	public function products(): array {
		$options  = array();
		$products = wc_get_products(
			array(
				'status' => 'publish',
				'limit'  => 200,
				'type'   => array( 'simple', 'variable' ),
			)
		);
		foreach ( is_array( $products ) ? $products : array() as $product ) {
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$id = $product->get_id();
			if ( $product->is_type( 'variable' ) ) {
				foreach ( $product->get_children() as $variation_id ) {
					$variation = wc_get_product( $variation_id );
					if ( $variation instanceof WC_Product && null !== $this->catalog->voucher_config( $id, (int) $variation_id ) ) {
						$options[ $id . ':' . $variation_id ] = self::label( $variation );
					}
				}
			} elseif ( null !== $this->catalog->voucher_config( $id, 0 ) ) {
				$options[ $id . ':0' ] = self::label( $product );
			}
		}
		return $options;
	}

	private static function label( WC_Product $product ): string {
		$price = html_entity_decode( wp_strip_all_tags( wc_price( (float) $product->get_price() ) ), ENT_QUOTES, 'UTF-8' );
		return sprintf( '%s (%s)', wp_strip_all_tags( $product->get_name() ), $price );
	}

	/**
	 * @param ManualSaleRequest $request Ověřený formulář.
	 * @param string            $user    Kdo poukaz v administraci vystavil.
	 * @return array{0: int, 1: IssueResult} ID objednávky a vystavené poukazy.
	 * @throws InvalidValue Když produkt není poukaz.
	 */
	public function create( ManualSaleRequest $request, string $user ): array {
		if ( null === $this->catalog->voucher_config( $request->product_id, $request->variation_id ) ) {
			throw InvalidValue::because( 'The product is not a voucher.' );
		}
		$product = wc_get_product( $request->variation_id > 0 ? $request->variation_id : $request->product_id );
		if ( ! $product instanceof WC_Product || ( $request->variation_id > 0 && $product->get_parent_id() !== $request->product_id ) ) {
			throw InvalidValue::because( 'The product does not exist.' );
		}

		$order = wc_create_order( array( 'created_via' => self::CREATED_VIA ) );
		if ( ! $order instanceof WC_Order ) {
			throw InvalidValue::because( 'The order could not be created.' );
		}
		$item_id = $order->add_product( $product, 1 );
		$item    = $order->get_item( $item_id );
		if ( $item instanceof WC_Order_Item_Product && ! $request->recipient->is_empty() ) {
			$item->add_meta_data( RecipientField::META_KEY, $request->recipient->name, true );
			$item->save();
		}

		$order->set_billing_first_name( $request->first_name );
		$order->set_billing_last_name( $request->last_name );
		$order->set_billing_email( $request->email );
		$order->set_billing_phone( $request->phone );
		$order->set_payment_method( $request->payment->value );
		$order->set_payment_method_title( Labels::payment( $request->payment ) );
		if ( ! $request->send_email ) {
			$order->update_meta_data( self::NO_EMAIL, 'yes' );
		}
		$order->calculate_totals( false );
		$order->save();

		/* translators: %s: name of the staff member. */
		$order->add_order_note( sprintf( __( 'Created manually in the voucher administration by %s.', 'vvoleman-vouchers' ), $user ) );
		if ( '' !== $request->seller ) {
			/* translators: %s: name of the person who sold the voucher. */
			$order->add_order_note( sprintf( __( 'Sold by %s.', 'vvoleman-vouchers' ), $request->seller ) );
		}
		if ( '' !== $request->note ) {
			$order->add_order_note( $request->note );
		}
		$order->set_date_paid( time() );
		$order->update_status( 'completed' );

		return array( $order->get_id(), $this->order_vouchers->issue( $order->get_id() ) );
	}

	/**
	 * @param bool          $enabled Zapnuto.
	 * @param WC_Order|null $order   Objednávka.
	 */
	private function completed_email( bool $enabled, $order ): bool {
		return $enabled && ( ! $order instanceof WC_Order || self::sends_email( $order ) );
	}
}

<?php
/**
 * Ruční vystavení poukazu (prodej na místě, dárek, reklamace).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Throwable;
use Vvoleman\Vouchers\Container;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\WooCommerce\ManualSale;

final readonly class IssuePage implements Hookable {

	public const SLUG   = 'vvoleman-vouchers-issue';
	public const ACTION = 'vvoleman_vouchers_issue';

	public function __construct( private Container $container, private ManualSale $sale ) {}

	public function register(): void {
		add_action( 'admin_menu', $this->menu( ... ) );
		add_action( 'admin_post_' . self::ACTION, $this->handle( ... ) );
		add_filter( 'vvoleman_vouchers/admin/list_links', $this->list_link( ... ) );
	}

	private function menu(): void {
		add_submenu_page( VouchersPage::SLUG, __( 'Issue voucher', 'vvoleman-vouchers' ), __( 'Issue voucher', 'vvoleman-vouchers' ), Capabilities::ISSUE, self::SLUG, $this->render( ... ), 2 );
	}

	/**
	 * @param array<string, string> $links Odkazy vedle nadpisu seznamu.
	 * @return array<string, string>
	 */
	private function list_link( array $links ): array {
		if ( current_user_can( Capabilities::ISSUE ) ) {
			$links[ __( 'Issue voucher', 'vvoleman-vouchers' ) ] = add_query_arg( 'page', self::SLUG, admin_url( 'admin.php' ) );
		}
		return $links;
	}

	private function render(): void {
		if ( ! current_user_can( Capabilities::ISSUE ) ) {
			wp_die( esc_html__( 'You are not allowed to issue vouchers.', 'vvoleman-vouchers' ), 403 );
		}
		echo '<div class="wrap vvoleman-vouchers"><h1>' . esc_html__( 'Issue voucher', 'vvoleman-vouchers' ) . '</h1>';
		Notices::render();
		echo '<p>' . esc_html__( 'For sales at the counter, gifts and complaints. Creates a completed order with the voucher, so it shows up in the shop reports.', 'vvoleman-vouchers' ) . '</p>';

		$products = $this->sale->products();
		if ( array() === $products ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'No product is set up as a voucher yet. Choose the voucher type in the product\'s Voucher tab.', 'vvoleman-vouchers' ) . '</p></div></div>';
			return;
		}

		printf( '<form method="post" action="%s"><input type="hidden" name="action" value="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( self::ACTION ) );
		wp_nonce_field( self::ACTION );
		echo '<table class="form-table" role="presentation">';

		$this->row( 'product', __( 'Product', 'vvoleman-vouchers' ), $this->select( 'product', $products, true ) );
		$this->row( 'quantity', __( 'Quantity', 'vvoleman-vouchers' ), '<input id="vvoleman-quantity" name="quantity" type="number" min="1" max="50" value="1" class="small-text">' );
		$this->row( 'price', __( 'Price per piece', 'vvoleman-vouchers' ), '<input id="vvoleman-price" name="price" type="text" inputmode="decimal" class="small-text"> <span class="description">' . esc_html__( 'Empty = product price. Enter 0 for a gift or a complaint.', 'vvoleman-vouchers' ) . '</span>' );
		$this->row( 'recipient', __( 'For', 'vvoleman-vouchers' ), '<input id="vvoleman-recipient" name="recipient" type="text" maxlength="60" class="regular-text">' );
		$this->row( 'first_name', __( 'Customer first name', 'vvoleman-vouchers' ), '<input id="vvoleman-first_name" name="first_name" type="text" maxlength="100" class="regular-text" autocomplete="off">' );
		$this->row( 'last_name', __( 'Customer last name', 'vvoleman-vouchers' ), '<input id="vvoleman-last_name" name="last_name" type="text" maxlength="100" class="regular-text" autocomplete="off">' );
		$this->row( 'email', __( 'Customer email', 'vvoleman-vouchers' ), '<input id="vvoleman-email" name="email" type="email" maxlength="190" class="regular-text" autocomplete="off">' );
		$this->row( 'phone', __( 'Customer phone', 'vvoleman-vouchers' ), '<input id="vvoleman-phone" name="phone" type="tel" maxlength="40" class="regular-text" autocomplete="off">' );
		$this->row( 'payment_method', __( 'Payment', 'vvoleman-vouchers' ), $this->select( 'payment_method', array( '' => __( 'Not paid (gift, complaint)', 'vvoleman-vouchers' ) ) + ManualSale::payment_methods(), false ) );
		$this->row( 'send_email', __( 'Email', 'vvoleman-vouchers' ), '<label><input id="vvoleman-send_email" name="send_email" type="checkbox" value="1"> ' . esc_html__( 'Send the PDF to the customer', 'vvoleman-vouchers' ) . '</label>' );
		$this->row( 'note', __( 'Note', 'vvoleman-vouchers' ), '<textarea id="vvoleman-note" name="note" rows="2" maxlength="500" class="large-text"></textarea>' );

		echo '</table>';
		submit_button( __( 'Issue voucher', 'vvoleman-vouchers' ) );
		echo '</form></div>';
	}

	/**
	 * @param string $name  Pole.
	 * @param string $label Popisek.
	 * @param string $html  Escapovaný ovládací prvek.
	 */
	private function row( string $name, string $label, string $html ): void {
		printf( '<tr><th scope="row"><label for="vvoleman-%s">%s</label></th><td>%s</td></tr>', esc_attr( $name ), esc_html( $label ), $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $html skládají metody této třídy s escapováním.
	}

	/**
	 * @param string                $name     Pole.
	 * @param array<string, string> $options  Hodnota => popisek.
	 * @param bool                  $required Povinné.
	 */
	private function select( string $name, array $options, bool $required ): string {
		$html = sprintf( '<select id="vvoleman-%1$s" name="%1$s"%2$s>', esc_attr( $name ), $required ? ' required' : '' );
		if ( $required ) {
			$html .= '<option value="">' . esc_html__( 'Choose…', 'vvoleman-vouchers' ) . '</option>';
		}
		foreach ( $options as $value => $label ) {
			$html .= sprintf( '<option value="%s">%s</option>', esc_attr( (string) $value ), esc_html( $label ) );
		}
		return $html . '</select>';
	}

	private function handle(): void {
		if ( ! current_user_can( Capabilities::ISSUE ) ) {
			wp_die( esc_html__( 'You are not allowed to issue vouchers.', 'vvoleman-vouchers' ), 403 );
		}
		check_admin_referer( self::ACTION );
		try {
			$user         = wp_get_current_user();
			[ $order_id ] = $this->sale->create( ManualSaleRequest::from_input( wp_unslash( $_POST ) ), $user->display_name );
			$vouchers     = $this->container->ports->vouchers->for_order( $order_id );
			Notices::add( _n( 'Voucher issued.', 'Vouchers issued.', max( 1, count( $vouchers ) ), 'vvoleman-vouchers' ) );
			$target = 1 === count( $vouchers ) ? VouchersPage::detail_url( (int) $vouchers[0]->id ) : add_query_arg( 's', '#' . $order_id, VouchersPage::list_url() );
		} catch ( Throwable $e ) {
			Notices::add( Labels::error( $e ), 'error' );
			$target = add_query_arg( 'page', self::SLUG, admin_url( 'admin.php' ) );
		}
		wp_safe_redirect( $target );
		exit;
	}
}

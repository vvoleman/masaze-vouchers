<?php
/**
 * Box „Poukazy“ v detailu objednávky (s HPOS i bez): poukazy objednávky a akce
 * Vystavit, Odeslat znovu, Stáhnout PDF. Detail objednávky je jeden velký formulář,
 * proto tlačítka posílají vlastní skrytý formulář přes admin-post (POST + nonce).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Automattic\WooCommerce\Utilities\OrderUtil;
use Throwable;
use Vvoleman\Vouchers\Application\Document\ZipFile;
use Vvoleman\Vouchers\Container;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\WooCommerce\OrderVouchers;
use WC_Order;
use WP_Post;

final readonly class OrderBox implements Hookable {

	public const ACTION = 'vvoleman_vouchers_order';

	public function __construct( private Container $container, private OrderVouchers $order_vouchers ) {}

	public function register(): void {
		add_action( 'add_meta_boxes', $this->add( ... ) );
		add_action( 'admin_post_' . self::ACTION, $this->handle( ... ) );
		add_action( 'admin_notices', $this->notices( ... ) );
	}

	private function notices(): void {
		$screen = get_current_screen();
		if ( null !== $screen && in_array( $screen->id, array( 'shop_order', wc_get_page_screen_id( 'shop-order' ) ), true ) ) {
			Notices::render();
		}
	}

	private function add(): void {
		if ( ! current_user_can( Capabilities::VIEW ) ) {
			return;
		}
		$screen = class_exists( OrderUtil::class ) && OrderUtil::custom_orders_table_usage_is_enabled() ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		add_meta_box( 'vvoleman-vouchers-order', __( 'Vouchers', 'vvoleman-vouchers' ), $this->render( ... ), $screen, 'side', 'high' );
	}

	/**
	 * @param WP_Post|WC_Order $subject Objednávka (HPOS) nebo příspěvek objednávky.
	 */
	private function render( $subject ): void {
		$order_id = $subject instanceof WC_Order ? $subject->get_id() : (int) $subject->ID;
		$vouchers = $this->container->ports->vouchers->for_order( $order_id );
		$today    = $this->container->ports->clock->today();

		if ( array() === $vouchers ) {
			echo '<p>' . esc_html__( 'No vouchers issued yet. They are issued automatically once the order is paid.', 'vvoleman-vouchers' ) . '</p>';
		} else {
			echo '<ul>';
			foreach ( $vouchers as $voucher ) {
				$state = $voucher->state( $this->container->ports->redemptions->balance( $voucher ), $today );
				printf(
					'<li><a href="%s"><code>%s</code></a> %s<br><span class="description">%s</span></li>',
					esc_url( VouchersPage::detail_url( (int) $voucher->id ) ),
					esc_html( $voucher->code->value ),
					VouchersPage::state_badge( $state->value ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapované uvnitř.
					esc_html( implode( ', ', array_filter( array( trim( $voucher->service->name . ' ' . $voucher->service->variant ), $voucher->recipient->name ) ) ) )
				);
			}
			echo '</ul>';
		}

		echo '<p>';
		if ( current_user_can( Capabilities::MANAGE ) ) {
			$this->button( 'issue', $order_id, array() === $vouchers ? __( 'Issue vouchers', 'vvoleman-vouchers' ) : __( 'Issue missing vouchers', 'vvoleman-vouchers' ) );
			if ( array() !== $vouchers ) {
				$this->button( 'send', $order_id, __( 'Send again', 'vvoleman-vouchers' ) );
			}
		}
		if ( array() !== $vouchers ) {
			$this->button( 'pdf', $order_id, __( 'Download PDF', 'vvoleman-vouchers' ) );
		}
		echo '</p>';
		$this->script();
	}

	private function button( string $operation, int $order_id, string $label ): void {
		printf(
			'<button type="button" class="button vvoleman-order-action" data-url="%s" data-operation="%s" data-order="%d" data-nonce="%s">%s</button> ',
			esc_url( admin_url( 'admin-post.php' ) ),
			esc_attr( $operation ),
			(int) $order_id,
			esc_attr( wp_create_nonce( self::nonce( $operation, $order_id ) ) ),
			esc_html( $label )
		);
	}

	private function script(): void {
		$action = (string) wp_json_encode( self::ACTION );
		?>
		<script>
		document.querySelectorAll( '.vvoleman-order-action' ).forEach( ( button ) => {
			button.addEventListener( 'click', () => {
				const form = document.createElement( 'form' );
				form.method = 'post';
				form.action = button.dataset.url;
				const fields = { action: <?php echo $action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON. ?>, operation: button.dataset.operation, order: button.dataset.order, _wpnonce: button.dataset.nonce };
				for ( const [ name, value ] of Object.entries( fields ) ) {
					const input = document.createElement( 'input' );
					input.type = 'hidden';
					input.name = name;
					input.value = value;
					form.appendChild( input );
				}
				document.body.appendChild( form );
				form.submit();
				form.remove();
			} );
		} );
		</script>
		<?php
	}

	private static function nonce( string $operation, int $order_id ): string {
		return self::ACTION . '_' . $operation . '_' . $order_id;
	}

	private function handle(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce se ověří níž, závisí na operaci a objednávce.
		$operation = isset( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		$order_id  = isset( $_POST['order'] ) ? absint( $_POST['order'] ) : 0;
		// phpcs:enable
		$capability = 'pdf' === $operation ? Capabilities::VIEW : Capabilities::MANAGE;
		if ( ! in_array( $operation, array( 'issue', 'send', 'pdf' ), true ) || ! current_user_can( $capability ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'vvoleman-vouchers' ), 403 );
		}
		check_admin_referer( self::nonce( $operation, $order_id ) );
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			wp_die( esc_html__( 'The order does not exist.', 'vvoleman-vouchers' ), 404 );
		}

		try {
			match ( $operation ) {
				'issue' => $this->issue( $order_id ),
				'send'  => $this->send( $order_id ),
				'pdf'   => $this->download( $order_id ),
			};
		} catch ( Throwable $e ) {
			Notices::add( Labels::error( $e ), 'error' );
		}
		wp_safe_redirect( $order->get_edit_order_url() );
		exit;
	}

	private function issue( int $order_id ): void {
		$result = $this->order_vouchers->issue( $order_id );
		Notices::add(
			array() === $result->issued
				? __( 'No vouchers were missing.', 'vvoleman-vouchers' )
				/* translators: %d: number of vouchers. */
				: sprintf( _n( '%d voucher issued. It will be emailed shortly.', '%d vouchers issued. They will be emailed shortly.', count( $result->issued ), 'vvoleman-vouchers' ), count( $result->issued ) )
		);
	}

	private function send( int $order_id ): void {
		$sent = $this->container->send->handle( $order_id, false, get_current_user_id() );
		match ( $sent ) {
			null    => Notices::add( __( 'The email could not be sent. Check the email settings.', 'vvoleman-vouchers' ), 'error' ),
			0       => Notices::add( __( 'The order has no valid vouchers to send.', 'vvoleman-vouchers' ), 'warning' ),
			default => Notices::add( __( 'Vouchers sent to the customer.', 'vvoleman-vouchers' ) ),
		};
	}

	private function download( int $order_id ): void {
		$ids   = array_map( static fn( Voucher $v ): int => (int) $v->id, $this->container->ports->vouchers->for_order( $order_id ) );
		$files = $this->container->download->handle( $ids, new RedemptionContext( Channel::admin(), reference: 'order:' . $order_id, user_id: get_current_user_id() ) );
		if ( 1 === count( $files ) ) {
			VouchersPage::send_pdf( $files[0] );
		}
		$zip = ZipFile::of( $files );
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="vouchers-' . $order_id . '.zip"' );
		header( 'Content-Length: ' . strlen( $zip ) );
		header( 'X-Content-Type-Options: nosniff' );
		echo $zip; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binární ZIP.
		exit;
	}
}

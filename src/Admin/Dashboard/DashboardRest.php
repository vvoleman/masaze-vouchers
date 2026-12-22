<?php
/**
 * REST trasy widgetů nástěnky: ověřit kód, uplatnit, vrátit uplatnění a vystavit poukaz.
 * Jen POST, jen pro přihlášené s oprávněním (cookie + nonce wp_rest), žádná veřejná trasa.
 * Odpověď je hotové HTML karty, aby vzhled a překlady zůstaly na jednom místě v PHP.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin\Dashboard;

use Throwable;
use Vvoleman\Vouchers\Admin\Capabilities;
use Vvoleman\Vouchers\Admin\Labels;
use Vvoleman\Vouchers\Admin\ManualSaleRequest;
use Vvoleman\Vouchers\Admin\TemplatesRest;
use Vvoleman\Vouchers\Admin\VoucherForm;
use Vvoleman\Vouchers\Application\RedemptionView;
use Vvoleman\Vouchers\Application\Throttle;
use Vvoleman\Vouchers\Application\UndoWindow;
use Vvoleman\Vouchers\Container;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Exception\InvalidCode;
use Vvoleman\Vouchers\Domain\Exception\RedemptionNotFound;
use Vvoleman\Vouchers\Domain\Exception\VoucherNotFound;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\WooCommerce\ManualSale;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

final readonly class DashboardRest implements Hookable {

	public function __construct(
		private Container $container,
		private ManualSale $sale,
		private Throttle $throttle,
		private UndoWindow $undo,
		private CheckVoucherWidget $check,
		private IssueVoucherWidget $issue,
	) {}

	public function register(): void {
		add_action( 'rest_api_init', $this->routes( ... ) );
	}

	private function routes(): void {
		$routes = array(
			'check'  => array( Capabilities::VIEW, $this->check( ... ) ),
			'redeem' => array( Capabilities::REDEEM, $this->redeem( ... ) ),
			'undo'   => array( Capabilities::REDEEM, $this->undo( ... ) ),
			'issue'  => array( Capabilities::ISSUE, $this->issue( ... ) ),
		);
		foreach ( $routes as $route => [ $capability, $callback ] ) {
			register_rest_route(
				TemplatesRest::NAMESPACE,
				'/dashboard/' . $route,
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => $callback,
					'permission_callback' => static fn(): bool => current_user_can( $capability ),
				)
			);
		}
	}

	private function check( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		if ( ! $this->throttle->attempt( (string) get_current_user_id() ) ) {
			return self::failure( __( 'Too many checks in a short time. Wait a few minutes and try again.', 'vvoleman-vouchers' ), 429 );
		}
		try {
			$view = $this->container->api->lookup( VoucherForm::text( self::input( $request ), 'code' ) );
			return self::html( $this->check->result( $this->container->show->handle( $view->id ) ) );
		} catch ( Throwable $e ) {
			$not_found = $e instanceof VoucherNotFound || $e instanceof InvalidCode;
			return self::html( CheckVoucherWidget::error( $not_found ? __( 'No voucher with this code exists.', 'vvoleman-vouchers' ) : Labels::error( $e ), $not_found ) );
		}
	}

	private function redeem( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$input = self::input( $request );
		try {
			$voucher_id = absint( VoucherForm::text( $input, 'voucher' ) );
			$code       = $this->container->show->handle( $voucher_id )->voucher->code;
			$redeemed   = $this->container->api->consume( $code, 1, new RedemptionContext( Channel::reception(), VoucherForm::key( $input ), user_id: get_current_user_id() ) );
			return self::html( $this->check->result( $this->container->show->handle( $voucher_id ), $redeemed ) );
		} catch ( Throwable $e ) {
			return self::failure( Labels::error( $e ) );
		}
	}

	private function undo( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$input = self::input( $request );
		try {
			$voucher_id    = absint( VoucherForm::text( $input, 'voucher' ) );
			$redemption_id = absint( VoucherForm::text( $input, 'redemption' ) );
			$own           = array_filter(
				$this->container->show->handle( $voucher_id )->redemptions,
				fn( RedemptionView $r ): bool => $r->id === $redemption_id && $this->undo->allows( $r, get_current_user_id() )
			);
			if ( array() === $own ) {
				throw RedemptionNotFound::create();
			}
			$reason = __( 'Undone at the reception right after redeeming.', 'vvoleman-vouchers' );
			$this->container->change->revert( $redemption_id, new RedemptionContext( Channel::reception(), user_id: get_current_user_id(), note: $reason ) );
			return self::html( $this->check->result( $this->container->show->handle( $voucher_id ), null, __( 'Redemption undone.', 'vvoleman-vouchers' ) ) );
		} catch ( Throwable $e ) {
			return self::failure( Labels::error( $e ) );
		}
	}

	private function issue( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		try {
			$sale         = ManualSaleRequest::from_input( self::input( $request ) );
			[ $order_id ] = $this->sale->create( $sale, wp_get_current_user()->display_name );
			$vouchers     = $this->container->ports->vouchers->for_order( $order_id );
			if ( array() === $vouchers ) {
				return self::failure( __( 'The order was created, but no voucher was issued. Check the product settings.', 'vvoleman-vouchers' ) );
			}
			$view = $this->container->show->handle( (int) $vouchers[0]->id )->voucher;
			return self::html( $this->issue->issued( $view, $sale->send_email ? $sale->email : '' ) );
		} catch ( Throwable $e ) {
			return self::failure( Labels::error( $e ) );
		}
	}

	/**
	 * @param WP_REST_Request $request Požadavek.
	 * @return array<array-key, mixed>
	 */
	private static function input( WP_REST_Request $request ): array {
		$params = $request->get_body_params();
		return array() === $params ? (array) $request->get_json_params() : $params;
	}

	private static function html( string $html ): WP_REST_Response {
		return new WP_REST_Response( array( 'html' => $html ) );
	}

	private static function failure( string $message, int $status = 400 ): WP_Error {
		return new WP_Error( 'vvoleman_vouchers_dashboard', $message, array( 'status' => $status ) );
	}
}

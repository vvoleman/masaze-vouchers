<?php
/**
 * Recepce: ověření kódu a načerpání vstupu (stránka v menu Poukazy a widget na nástěnce).
 * Ověření jde přes POST s nonce a je omezené na 20 pokusů za 10 minut na uživatele.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Throwable;
use Vvoleman\Vouchers\Application\RedemptionView;
use Vvoleman\Vouchers\Application\Throttle;
use Vvoleman\Vouchers\Application\VoucherDetail;
use Vvoleman\Vouchers\Container;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\VoucherState;

final readonly class ReceptionPage implements Hookable {

	public const SLUG   = 'vvoleman-vouchers-reception';
	public const ACTION = 'vvoleman_vouchers_reception';
	private const NONCE = 'vvoleman_vouchers_lookup';

	public function __construct( private Container $container, private Throttle $throttle ) {}

	public function register(): void {
		add_action( 'admin_menu', $this->menu( ... ) );
		add_action( 'wp_dashboard_setup', $this->dashboard( ... ) );
		add_action( 'admin_post_' . self::ACTION, $this->redeem( ... ) );
		add_filter( 'gettext_with_context_default', $this->role_name( ... ), 10, 3 );
		// WooCommerce pouští do administrace jen správce obchodu; recepce tam potřebuje taky.
		add_filter( 'woocommerce_prevent_admin_access', static fn( bool $prevent ): bool => $prevent && ! current_user_can( Capabilities::VIEW ) );
		add_filter( 'woocommerce_disable_admin_bar', static fn( bool $disable ): bool => $disable && ! current_user_can( Capabilities::VIEW ) );
		add_filter( 'login_redirect', $this->login_redirect( ... ), 10, 3 );
	}

	/**
	 * Recepci po přihlášení rovnou na stránku Recepce.
	 *
	 * @param string            $redirect  Cíl.
	 * @param string            $requested Požadovaný cíl.
	 * @param \WP_User|\WP_Error $user      Uživatel.
	 */
	private function login_redirect( string $redirect, string $requested, $user ): string {
		$default = '' === $requested || admin_url() === $requested;
		return $default && $user instanceof \WP_User && in_array( Capabilities::RECEPTION_ROLE, $user->roles, true ) ? self::url() : $redirect;
	}

	public static function url( int $voucher_id = 0 ): string {
		$url = add_query_arg( 'page', self::SLUG, admin_url( 'admin.php' ) );
		return $voucher_id > 0 ? add_query_arg( 'voucher', $voucher_id, $url ) : $url;
	}

	private function menu(): void {
		add_submenu_page( VouchersPage::SLUG, __( 'Reception', 'vvoleman-vouchers' ), __( 'Reception', 'vvoleman-vouchers' ), Capabilities::VIEW, self::SLUG, $this->render( ... ), 1 );
	}

	private function dashboard(): void {
		if ( current_user_can( Capabilities::VIEW ) ) {
			wp_add_dashboard_widget( 'vvoleman_vouchers_reception', __( 'Check a voucher', 'vvoleman-vouchers' ), $this->render_form( ... ) );
		}
	}

	/**
	 * Popisek role v administraci v jazyce webu.
	 *
	 * @param string $translation Překlad.
	 * @param string $text        Původní text.
	 * @param string $context     Kontext.
	 */
	private function role_name( string $translation, string $text, string $context ): string {
		return 'User role' === $context && 'Reception' === $text ? __( 'Reception', 'vvoleman-vouchers' ) : $translation;
	}

	private function render(): void {
		if ( ! current_user_can( Capabilities::VIEW ) ) {
			wp_die( esc_html__( 'You are not allowed to view vouchers.', 'vvoleman-vouchers' ), 403 );
		}
		echo '<div class="wrap vvoleman-vouchers"><h1>' . esc_html__( 'Reception', 'vvoleman-vouchers' ) . '</h1>';
		Notices::render();
		$this->render_form();

		$detail = null;
		$error  = '';
		if ( isset( $_POST['code'] ) ) {
			check_admin_referer( self::NONCE );
			if ( ! $this->throttle->attempt( (string) get_current_user_id() ) ) {
				$error = __( 'Too many checks in a short time. Wait a few minutes and try again.', 'vvoleman-vouchers' );
			} else {
				try {
					$view   = $this->container->api->lookup( sanitize_text_field( wp_unslash( $_POST['code'] ) ) );
					$detail = $this->container->show->handle( $view->id );
				} catch ( Throwable $e ) {
					$error = Labels::error( $e );
				}
			}
		} elseif ( isset( $_GET['voucher'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- jen zobrazení po načerpání, oprávnění VIEW stačí i na detail.
			try {
				$detail = $this->container->show->handle( absint( $_GET['voucher'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			} catch ( Throwable $e ) {
				$error = Labels::error( $e );
			}
		}

		if ( '' !== $error ) {
			echo '<div class="notice notice-error inline vvoleman-reception-result"><p>' . esc_html( $error ) . '</p></div>';
		}
		if ( null !== $detail ) {
			$this->render_result( $detail );
		}
		echo '</div>';
	}

	private function render_form(): void {
		printf( '<form method="post" action="%s" class="vvoleman-lookup">', esc_url( self::url() ) );
		wp_nonce_field( self::NONCE );
		printf(
			'<p><label for="vvoleman-code">%s</label><br><input id="vvoleman-code" type="text" name="code" required maxlength="64" autocomplete="off" autocapitalize="characters" spellcheck="false" class="regular-text code"> ',
			esc_html__( 'Voucher code', 'vvoleman-vouchers' )
		);
		submit_button( __( 'Check', 'vvoleman-vouchers' ), 'primary', 'submit', false );
		echo '</p></form>';
	}

	private function render_result( VoucherDetail $detail ): void {
		$v = $detail->voucher;
		echo '<div class="postbox vvoleman-reception-result"><div class="inside">';
		printf( '<h2><code>%s</code> %s</h2>', esc_html( $v->code ), VouchersPage::state_badge( $v->state ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapované uvnitř.
		echo '<table class="vvoleman-facts">';
		$rows = array(
			__( 'Service', 'vvoleman-vouchers' )      => trim( $v->service_name . ' ' . $v->service_variant ),
			__( 'For', 'vvoleman-vouchers' )          => $v->recipient,
			__( 'Entries left', 'vvoleman-vouchers' ) => $v->entries_remaining . ' / ' . $v->entries_total,
			__( 'Valid until', 'vvoleman-vouchers' )  => VouchersPage::date( $v->expires_on ),
		);
		foreach ( $rows as $label => $value ) {
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
		}
		echo '</table>';

		$holds = array_filter( $detail->redemptions, static fn( RedemptionView $r ): bool => RedemptionState::Held->value === $r->state );
		foreach ( $holds as $hold ) {
			/* translators: 1: number of entries, 2: reference such as a booking ID. */
			echo '<p>' . esc_html( sprintf( _n( '%1$d entry reserved (%2$s)', '%1$d entries reserved (%2$s)', $hold->entries, 'vvoleman-vouchers' ), $hold->entries, '' === $hold->reference ? Labels::channel( $hold->channel ) : $hold->reference ) ) . '</p>';
		}

		echo '<p>';
		if ( VoucherState::Valid->value === $v->state && current_user_can( Capabilities::REDEEM ) ) {
			printf( '<form method="post" action="%s" style="display:inline">', esc_url( admin_url( 'admin-post.php' ) ) );
			printf( '<input type="hidden" name="action" value="%s"><input type="hidden" name="voucher" value="%d"><input type="hidden" name="request_key" value="%s">', esc_attr( self::ACTION ), (int) $v->id, esc_attr( wp_generate_uuid4() ) );
			wp_nonce_field( self::ACTION . '_' . $v->id );
			submit_button( __( 'Redeem 1 entry', 'vvoleman-vouchers' ), 'primary large', 'submit', false );
			echo '</form> ';
		}
		printf( '<a class="button button-large" href="%s">%s</a>', esc_url( VouchersPage::detail_url( $v->id ) ), esc_html__( 'Voucher detail', 'vvoleman-vouchers' ) );
		echo '</p>';
		/**
		 * Blok pod výsledkem ověření na recepci (např. „Vytvořit rezervaci“ z bridge pluginu).
		 *
		 * @param VoucherDetail $detail Ověřený poukaz.
		 */
		do_action( 'vvoleman_vouchers/admin/reception_result', $detail );
		echo '</div></div>';
	}

	private function redeem(): void {
		$voucher_id = isset( $_POST['voucher'] ) ? absint( $_POST['voucher'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce hned níž, závisí na ID.
		if ( ! current_user_can( Capabilities::REDEEM ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'vvoleman-vouchers' ), 403 );
		}
		check_admin_referer( self::ACTION . '_' . $voucher_id );
		try {
			$code = $this->container->show->handle( $voucher_id )->voucher->code;
			$this->container->api->consume( $code, 1, new RedemptionContext( Channel::reception(), VoucherForm::key( wp_unslash( $_POST ) ), user_id: get_current_user_id() ) );
			Notices::add( __( 'Entry redeemed.', 'vvoleman-vouchers' ) );
		} catch ( Throwable $e ) {
			Notices::add( Labels::error( $e ), 'error' );
		}
		wp_safe_redirect( self::url( $voucher_id ) );
		exit;
	}
}

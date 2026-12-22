<?php
/**
 * Nástěnka administrace: widgety „Ověřit poukaz“ a „Vystavit poukaz“ podle oprávnění.
 * Recepce vidí na nástěnce jen tyto dva widgety a po přihlášení jde rovnou sem.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin\Dashboard;

use Vvoleman\Vouchers\Admin\Capabilities;
use Vvoleman\Vouchers\Contracts\Hookable;

final readonly class Dashboard implements Hookable {

	/**
	 * @param CheckVoucherWidget $check       Ověření a uplatnění.
	 * @param IssueVoucherWidget $issue       Vystavení.
	 * @param string             $plugin_file Hlavní soubor pluginu (kvůli URL skriptů).
	 */
	public function __construct( private CheckVoucherWidget $check, private IssueVoucherWidget $issue, private string $plugin_file ) {}

	public function register(): void {
		add_action( 'wp_dashboard_setup', $this->widgets( ... ), 20 );
		add_action( 'admin_enqueue_scripts', $this->assets( ... ) );
		add_filter( 'gettext_with_context_default', $this->role_name( ... ), 10, 3 );
		// WooCommerce pouští do administrace jen správce obchodu; recepce tam potřebuje taky.
		add_filter( 'woocommerce_prevent_admin_access', static fn( bool $prevent ): bool => $prevent && ! current_user_can( Capabilities::VIEW ) );
		add_filter( 'woocommerce_disable_admin_bar', static fn( bool $disable ): bool => $disable && ! current_user_can( Capabilities::VIEW ) );
		add_filter( 'vvoleman_vouchers/admin/list_links', $this->list_link( ... ) );
		add_filter( 'login_redirect', $this->login_redirect( ... ), 10, 3 );
	}

	/**
	 * Odkaz „Vystavit poukaz“ vedle nadpisu seznamu poukazů.
	 *
	 * @param array<string, string> $links Popisek => URL.
	 * @return array<string, string>
	 */
	private function list_link( array $links ): array {
		if ( current_user_can( Capabilities::ISSUE ) ) {
			$links[ __( 'Issue voucher', 'vvoleman-vouchers' ) ] = admin_url( 'index.php#' . IssueVoucherWidget::ID );
		}
		return $links;
	}

	private function widgets(): void {
		if ( self::is_reception() ) {
			self::remove_other_widgets();
		}
		if ( current_user_can( Capabilities::VIEW ) ) {
			wp_add_dashboard_widget( CheckVoucherWidget::ID, $this->check->title(), $this->check->render( ... ), null, null, 'normal', 'high' );
		}
		if ( current_user_can( Capabilities::ISSUE ) ) {
			wp_add_dashboard_widget( IssueVoucherWidget::ID, $this->issue->title(), $this->issue->render( ... ), null, null, 'side', 'high' );
		}
		self::move_to_top( 'normal', CheckVoucherWidget::ID );
		self::move_to_top( 'side', IssueVoucherWidget::ID );
	}

	/**
	 * Widget poukazů první ve sloupci (WooCommerce přidává své widgety se stejnou prioritou).
	 *
	 * @param string $context Sloupec.
	 * @param string $id      Widget.
	 */
	private static function move_to_top( string $context, string $id ): void {
		global $wp_meta_boxes;
		$boxes = $wp_meta_boxes['dashboard'][ $context ]['high'] ?? array();
		if ( isset( $boxes[ $id ] ) ) {
			$wp_meta_boxes['dashboard'][ $context ]['high'] = array( $id => $boxes[ $id ] ) + $boxes; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- jen pořadí widgetů.
		}
	}

	private static function remove_other_widgets(): void {
		global $wp_meta_boxes;
		remove_action( 'welcome_panel', 'wp_welcome_panel' );
		$wp_meta_boxes['dashboard'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- recepce má mít na nástěnce jen poukazy.
	}

	private static function is_reception(): bool {
		return in_array( Capabilities::RECEPTION_ROLE, wp_get_current_user()->roles, true ) && ! current_user_can( 'manage_woocommerce' );
	}

	private function assets( string $hook ): void {
		if ( 'index.php' !== $hook || ! current_user_can( Capabilities::VIEW ) ) {
			return;
		}
		$dir = dirname( $this->plugin_file );
		wp_enqueue_style( 'vvoleman-vouchers-dashboard', plugins_url( 'assets/dashboard.css', $this->plugin_file ), array(), (string) filemtime( $dir . '/assets/dashboard.css' ) );
		wp_enqueue_script( 'vvoleman-vouchers-dashboard', plugins_url( 'assets/dashboard.js', $this->plugin_file ), array( 'wp-api-fetch' ), (string) filemtime( $dir . '/assets/dashboard.js' ), true );
		wp_localize_script(
			'vvoleman-vouchers-dashboard',
			'vvolemanVouchersDashboard',
			array(
				'path'  => '/vvoleman-vouchers/v1/dashboard/',
				'error' => __( 'Something went wrong. Please try again.', 'vvoleman-vouchers' ),
			)
		);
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

	/**
	 * Recepci po přihlášení na nástěnku (WordPress by ji bez práva psát poslal do profilu).
	 *
	 * @param string             $redirect  Cíl.
	 * @param string             $requested Požadovaný cíl.
	 * @param \WP_User|\WP_Error $user      Uživatel.
	 */
	private function login_redirect( string $redirect, string $requested, $user ): string {
		$default = '' === $requested || admin_url() === $requested;
		return $default && $user instanceof \WP_User && in_array( Capabilities::RECEPTION_ROLE, $user->roles, true ) ? admin_url( 'index.php' ) : $redirect;
	}
}

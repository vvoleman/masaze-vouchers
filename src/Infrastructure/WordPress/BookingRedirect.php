<?php
/**
 * Přesměrování krátkého odkazu <web>/rezervace na rezervační systém z nastavení.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\WordPress;

use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Settings\SiteOptions;
use WP;

final readonly class BookingRedirect implements Hookable {

	public function __construct( private SiteOptions $options ) {}

	public function register(): void {
		add_action( 'parse_request', $this->redirect( ... ), 1 );
	}

	private function redirect( WP $wp ): void {
		$link = $this->options->booking();
		if ( ! $link->matches( $wp->request ) ) {
			return;
		}
		nocache_headers();
		// Cíl je ověřená adresa https z nastavení, ne z požadavku.
		wp_redirect( $link->target, 302, 'vvoleman-vouchers' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- externí cíl z nastavení správce.
		exit;
	}
}

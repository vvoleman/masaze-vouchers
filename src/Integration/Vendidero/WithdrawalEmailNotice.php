<?php
/**
 * Upozornění v e-mailu obchodu o nové žádosti: použité poukazy a pozdní žádost.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Integration\Vendidero;

use Throwable;
use Vendidero\OrderWithdrawalButton\WithdrawalOrder;
use Vvoleman\Vouchers\Application\UseCase\ApplyWithdrawals;
use Vvoleman\Vouchers\Contracts\Hookable;
use WC_Email;

final readonly class WithdrawalEmailNotice implements Hookable {

	private const EMAIL_ID = 'new_withdrawal_request';

	public function __construct( private ApplyWithdrawals $apply, private WithdrawalMessages $messages ) {}

	public function register(): void {
		// Před souhrnem žádosti (priorita 10), aby upozornění nezapadlo.
		add_action( 'eu_owb_woocommerce_withdrawal_request_details', $this->render( ... ), 5, 5 );
	}

	/**
	 * @param mixed $order         Objednávka nebo žádost.
	 * @param bool  $sent_to_admin E-mail obchodu.
	 * @param bool  $plain_text    Textová verze.
	 * @param mixed $email         E-mail WooCommerce.
	 * @param mixed $withdrawal    Žádost.
	 */
	private function render( $order, $sent_to_admin, $plain_text, $email, $withdrawal ): void {
		if ( ! $email instanceof WC_Email || self::EMAIL_ID !== $email->id || ! $withdrawal instanceof WithdrawalOrder || ! VendideroWithdrawals::is_trusted( $withdrawal ) ) {
			return;
		}
		foreach ( $this->notices( $withdrawal ) as $notice ) {
			if ( $plain_text ) {
				echo "\n" . esc_html( $notice ) . "\n";
			} else {
				echo '<p style="border-left:4px solid #b32d2e;padding-left:12px"><strong>' . esc_html( $notice ) . '</strong></p>';
			}
		}
	}

	/**
	 * @return list<string>
	 */
	private function notices( WithdrawalOrder $withdrawal ): array {
		try {
			// Srovnání už proběhlo při přijetí žádosti, opakované volání jen vrátí použité poukazy.
			$notices = $this->messages->in_use( $this->apply->handle( $withdrawal->get_parent_id() ) );
			$late    = $this->messages->late( $withdrawal );
			return '' === $late ? $notices : array( $late, ...$notices );
		} catch ( Throwable $e ) {
			wc_get_logger()->error( $e->getMessage(), array( 'source' => 'vvoleman-vouchers' ) );
			return array();
		}
	}
}

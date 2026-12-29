<?php
/**
 * Widget nástěnky „Ověřit poukaz“: formulář s kódem a karta s výsledkem.
 * Kartu vrací i REST (DashboardRest), takže se po ověření nebo uplatnění stránka nenačítá znovu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin\Dashboard;

use Vvoleman\Vouchers\Admin\Capabilities;
use Vvoleman\Vouchers\Admin\Labels;
use Vvoleman\Vouchers\Admin\VouchersPage;
use Vvoleman\Vouchers\Application\RedemptionView;
use Vvoleman\Vouchers\Application\UndoWindow;
use Vvoleman\Vouchers\Application\VoucherDetail;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\VoucherState;
use Vvoleman\Vouchers\Domain\VoucherType;

final readonly class CheckVoucherWidget {

	public const ID = 'vvoleman_vouchers_check';

	/** Víc vstupů už se jako tečky nekreslí, stačí text. */
	private const MAX_DOTS = 12;

	public function __construct( private UndoWindow $undo ) {}

	public function title(): string {
		return __( 'Check a voucher', 'vvoleman-vouchers' );
	}

	public function render(): void {
		echo '<div class="vvoleman-widget" data-vvoleman-widget>';
		echo '<form class="vvoleman-widget__check" data-vvoleman-route="check" novalidate>';
		printf( '<label for="vvoleman-check-code" class="vvoleman-widget__label">%s</label>', esc_html__( 'Voucher code', 'vvoleman-vouchers' ) );
		echo '<div class="vvoleman-widget__row">';
		printf(
			'<input id="vvoleman-check-code" name="code" type="text" required maxlength="64" autocomplete="off" autocapitalize="characters" spellcheck="false" class="vvoleman-code-input" placeholder="%s">',
			/* translators: example voucher code in the placeholder. */
			esc_attr__( 'e.g. AL-T6G8-MTJM', 'vvoleman-vouchers' )
		);
		printf( '<button type="submit" class="vvoleman-button">%s</button>', esc_html__( 'Check', 'vvoleman-vouchers' ) );
		echo '</div>';
		printf( '<p class="vvoleman-widget__hint">%s</p>', esc_html__( 'Letter case and dashes do not matter.', 'vvoleman-vouchers' ) );
		echo '</form>';
		echo '<div data-vvoleman-output aria-live="polite"></div>';
		echo '</div>';
	}

	/**
	 * Karta ověřeného poukazu.
	 *
	 * @param VoucherDetail       $detail   Poukaz.
	 * @param RedemptionView|null $redeemed Právě provedené uplatnění (ukáže se stav a „Vrátit“).
	 * @param string              $notice   Krátká zpráva nad tlačítky (např. po vrácení).
	 */
	public function result( VoucherDetail $detail, ?RedemptionView $redeemed = null, string $notice = '' ): string {
		$v     = $detail->voucher;
		$html  = '<div class="vvoleman-card">';
		$html .= '<div class="vvoleman-card__head"><div>';
		$html .= sprintf( '<div class="vvoleman-card__code">%s</div>', esc_html( $v->code ) );
		$html .= sprintf( '<div class="vvoleman-card__kind">%s</div>', esc_html( Labels::type( $v->type ) ) );
		$html .= '</div>' . self::badge( $v->state ) . '</div>';

		$html .= '<dl class="vvoleman-card__facts">';
		$html .= self::fact( __( 'Service', 'vvoleman-vouchers' ), '<strong>' . esc_html( trim( $v->service_name . ', ' . $v->service_variant, ', ' ) ) . '</strong>' );
		$html .= self::fact( __( 'For', 'vvoleman-vouchers' ), esc_html( '' === $v->recipient ? __( 'Anyone with the code', 'vvoleman-vouchers' ) : $v->recipient ) );
		$html .= self::fact( __( 'Entries', 'vvoleman-vouchers' ), self::entries( $v->entries_remaining, $v->entries_total ) );
		$html .= self::fact( __( 'Valid until', 'vvoleman-vouchers' ), esc_html( VouchersPage::date( $v->expires_on ) ) );
		if ( $v->order_id > 0 ) {
			$html .= self::fact( __( 'Order', 'vvoleman-vouchers' ), self::order( $v->order_id ) );
		}
		$html .= '</dl>';

		foreach ( $detail->redemptions as $hold ) {
			if ( $hold->is_block() ) {
				/* translators: %d: number of entries. */
				$html .= '<p class="vvoleman-card__note"><strong>' . esc_html( sprintf( _n( 'Blocked, the customer has withdrawn from the contract (%d entry).', 'Blocked, the customer has withdrawn from the contract (%d entries).', $hold->entries, 'vvoleman-vouchers' ), $hold->entries ) ) . '</strong></p>';
			} elseif ( RedemptionState::Held->value === $hold->state ) {
				/* translators: 1: number of entries, 2: reference such as a booking ID. */
				$html .= '<p class="vvoleman-card__note">' . esc_html( sprintf( _n( '%1$d entry reserved (%2$s)', '%1$d entries reserved (%2$s)', $hold->entries, 'vvoleman-vouchers' ), $hold->entries, '' === $hold->reference ? Labels::channel( $hold->channel ) : $hold->reference ) ) . '</p>';
			}
		}

		if ( null !== $redeemed ) {
			$html .= $this->redeemed( $redeemed );
		} elseif ( '' !== $notice ) {
			$html .= sprintf( '<p class="vvoleman-card__note" role="status">%s</p>', esc_html( $notice ) );
		}

		$html .= '<div class="vvoleman-card__actions">';
		if ( null === $redeemed && VoucherState::Valid->value === $v->state && current_user_can( Capabilities::REDEEM ) ) {
			$html .= '<form data-vvoleman-route="redeem">';
			$html .= sprintf( '<input type="hidden" name="voucher" value="%d"><input type="hidden" name="request_key" value="%s">', (int) $v->id, esc_attr( wp_generate_uuid4() ) );
			$label = VoucherType::Pass->value === $v->type ? __( 'Redeem 1 entry', 'vvoleman-vouchers' ) : __( 'Redeem voucher', 'vvoleman-vouchers' );
			$html .= sprintf( '<button type="submit" class="vvoleman-button">%s</button></form>', esc_html( $label ) );
		}
		$html .= sprintf( '<a class="vvoleman-button vvoleman-button--outline" href="%s">%s</a>', esc_url( VouchersPage::detail_url( $v->id ) ), esc_html__( 'Voucher detail', 'vvoleman-vouchers' ) );
		$html .= '</div>';

		ob_start();
		/**
		 * Blok pod výsledkem ověření na recepci (např. „Vytvořit rezervaci“ z napojení na rezervace).
		 *
		 * @param VoucherDetail $detail Ověřený poukaz.
		 */
		do_action( 'vvoleman_vouchers/admin/reception_result', $detail );
		$html .= (string) ob_get_clean();

		return $html . '</div>';
	}

	public static function error( string $message, bool $not_found = false ): string {
		$hint = $not_found ? ' ' . esc_html__( 'Check the code on the voucher, especially 0 and O.', 'vvoleman-vouchers' ) : '';
		return sprintf( '<div class="vvoleman-alert" role="alert"><strong>%s</strong>%s</div>', esc_html( $message ), $hint );
	}

	private function redeemed( RedemptionView $redemption ): string {
		$user = wp_get_current_user();
		$text = sprintf(
			/* translators: 1: time, 2: name of the staff member. */
			__( 'today at %1$s, recorded by %2$s.', 'vvoleman-vouchers' ),
			VouchersPage::time( $redemption->created_at ),
			$user->display_name
		);
		$html  = '<div class="vvoleman-status" role="status">';
		$html .= '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5 10 17 19 7"/></svg>';
		$html .= sprintf( '<span><strong>%s</strong> %s', esc_html_x( 'Redeemed', 'dashboard status', 'vvoleman-vouchers' ), esc_html( $text ) );
		if ( $this->undo->allows( $redemption, get_current_user_id() ) ) {
			$html .= sprintf(
				' <form data-vvoleman-route="undo" class="vvoleman-inline"><input type="hidden" name="voucher" value="%d"><input type="hidden" name="redemption" value="%d"><button type="submit" class="vvoleman-link">%s</button></form>',
				(int) $redemption->voucher_id,
				(int) $redemption->id,
				esc_html_x( 'Undo', 'revert a redemption', 'vvoleman-vouchers' )
			);
		}
		return $html . '</span></div>';
	}

	private static function badge( string $state ): string {
		return sprintf( '<span class="vvoleman-badge vvoleman-badge--%s">%s</span>', esc_attr( $state ), esc_html( Labels::state( $state ) ) );
	}

	private static function fact( string $label, string $value_html ): string {
		return sprintf( '<dt>%s</dt><dd>%s</dd>', esc_html( $label ), $value_html );
	}

	private static function entries( int $remaining, int $total ): string {
		/* translators: 1: remaining entries, 2: all entries. */
		$html = sprintf( '<span class="vvoleman-entries"><strong>%s</strong>', esc_html( sprintf( __( '%1$d of %2$d left', 'vvoleman-vouchers' ), $remaining, $total ) ) );
		if ( $total > 1 && $total <= self::MAX_DOTS ) {
			$html .= '<span class="vvoleman-dots" aria-hidden="true">';
			for ( $i = 0; $i < $total; $i++ ) {
				$html .= $i < $total - $remaining ? '<span class="is-used"></span>' : '<span></span>';
			}
			$html .= '</span>';
		}
		return $html . '</span>';
	}

	private static function order( int $order_id ): string {
		/* translators: %d: order number. */
		$label = esc_html( sprintf( __( 'Order no. %d', 'vvoleman-vouchers' ), $order_id ) );
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return $label;
		}
		return sprintf( '<a href="%s">%s</a>', esc_url( VouchersPage::order_url( $order_id ) ), $label );
	}
}

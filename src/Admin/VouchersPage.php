<?php
/**
 * Menu Poukazy: seznam poukazů a detail s akcemi. Akce jdou přes admin-post (POST, nonce
 * vázaná na operaci a poukaz, kontrola oprávnění), pak přesměrování zpět s hlášením.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Automattic\WooCommerce\Utilities\OrderUtil;
use DateTimeImmutable;
use Throwable;
use Vvoleman\Vouchers\Application\Document\PdfFile;
use Vvoleman\Vouchers\Application\HistoryEntry;
use Vvoleman\Vouchers\Application\Port\Formats;
use Vvoleman\Vouchers\Application\Port\VoucherSearch;
use Vvoleman\Vouchers\Application\RedemptionView;
use Vvoleman\Vouchers\Application\VoucherDetail;
use Vvoleman\Vouchers\Container;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Exception\RedemptionNotFound;
use Vvoleman\Vouchers\Domain\Exception\VoucherNotFound;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\Withdrawal\WithdrawalStatus;
use Vvoleman\Vouchers\Domain\VoucherState;
use Vvoleman\Vouchers\Domain\VoucherType;

final readonly class VouchersPage implements Hookable {

	/** Pevný slug nadřazené stránky: doplňky sem přidávají vlastní podstránky. */
	public const SLUG   = 'vvoleman-vouchers';
	public const ACTION = 'vvoleman_vouchers_voucher';

	private const PER_PAGE = 20;

	/**
	 * @param Container     $container   Služby.
	 * @param VoucherSearch $search      Hledání pro seznam.
	 * @param string        $plugin_file Hlavní soubor pluginu (kvůli URL stylů).
	 */
	public function __construct( private Container $container, private VoucherSearch $search, private string $plugin_file ) {}

	public function register(): void {
		add_action( 'admin_menu', $this->menu( ... ), 9 );
		add_action( 'admin_post_' . self::ACTION, $this->handle( ... ) );
		add_action( 'admin_enqueue_scripts', $this->styles( ... ) );
	}

	public static function list_url(): string {
		return add_query_arg( 'page', self::SLUG, admin_url( 'admin.php' ) );
	}

	public static function detail_url( int $voucher_id ): string {
		return add_query_arg( 'voucher', $voucher_id, self::list_url() );
	}

	private function menu(): void {
		add_menu_page(
			__( 'Vouchers', 'vvoleman-vouchers' ),
			__( 'Vouchers', 'vvoleman-vouchers' ),
			Capabilities::VIEW,
			self::SLUG,
			$this->render( ... ),
			'dashicons-tickets-alt',
			56
		);
		add_submenu_page( self::SLUG, __( 'Vouchers', 'vvoleman-vouchers' ), __( 'All vouchers', 'vvoleman-vouchers' ), Capabilities::VIEW, self::SLUG );
	}

	private function styles( string $hook ): void {
		$screen = get_current_screen();
		$order  = null !== $screen && in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true );
		if ( ! str_contains( $hook, self::SLUG ) && ! $order ) {
			return;
		}
		wp_enqueue_style( 'vvoleman-vouchers-admin', plugins_url( 'assets/admin.css', $this->plugin_file ), array(), (string) filemtime( dirname( $this->plugin_file ) . '/assets/admin.css' ) );
	}

	private function render(): void {
		if ( ! current_user_can( Capabilities::VIEW ) ) {
			wp_die( esc_html__( 'You are not allowed to view vouchers.', 'vvoleman-vouchers' ), 403 );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- jen výběr obrazovky.
		$voucher_id = isset( $_GET['voucher'] ) ? absint( $_GET['voucher'] ) : 0;
		echo '<div class="wrap vvoleman-vouchers">';
		if ( $voucher_id > 0 ) {
			$this->render_detail( $voucher_id );
		} else {
			$this->render_list();
		}
		echo '</div>';
	}

	private function render_list(): void {
		printf( '<h1 class="wp-heading-inline">%s</h1>', esc_html__( 'Vouchers', 'vvoleman-vouchers' ) );
		/**
		 * Odkazy vedle nadpisu seznamu (např. ruční vystavení, export).
		 *
		 * @param array<string, string> $links Popisek => URL.
		 */
		$links = (array) apply_filters( 'vvoleman_vouchers/admin/list_links', array() );
		foreach ( $links as $label => $url ) {
			printf( ' <a href="%s" class="page-title-action">%s</a>', esc_url( (string) $url ), esc_html( (string) $label ) );
		}
		echo '<hr class="wp-header-end">';
		Notices::render();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- filtr seznamu, nic se nemění.
		$query = wp_unslash( $_GET );
		try {
			$filter = VoucherTable::filter_from( $query, self::PER_PAGE );
		} catch ( Throwable ) {
			$filter = VoucherTable::filter_from( array(), self::PER_PAGE );
		}
		$table = new VoucherTable( $this->search, $filter, $this->container->ports->clock->today() );
		$table->prepare_items();
		echo '<form method="get"><input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '">';
		$table->search_box( __( 'Search vouchers', 'vvoleman-vouchers' ), 'vvoleman-vouchers-search' );
		$table->display();
		echo '</form>';
	}

	private function render_detail( int $voucher_id ): void {
		try {
			$detail = $this->container->show->handle( $voucher_id );
		} catch ( VoucherNotFound ) {
			printf( '<h1>%s</h1><p><a href="%s">%s</a></p>', esc_html__( 'Voucher not found', 'vvoleman-vouchers' ), esc_url( self::list_url() ), esc_html__( 'Back to vouchers', 'vvoleman-vouchers' ) );
			return;
		}
		$v = $detail->voucher;

		printf(
			'<p class="vvoleman-back"><a href="%s">&larr; %s</a></p><h1 class="wp-heading-inline"><code>%s</code></h1> %s<hr class="wp-header-end">',
			esc_url( self::list_url() ),
			esc_html__( 'All vouchers', 'vvoleman-vouchers' ),
			esc_html( $v->code ),
			self::state_badge( $v->state ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapované uvnitř.
		);
		Notices::render();

		echo '<div class="vvoleman-columns"><div class="vvoleman-main">';
		$this->render_facts( $detail );
		if ( current_user_can( Capabilities::MANAGE ) && VoucherState::Cancelled->value !== $v->state ) {
			$this->render_edit( $detail );
		}
		$this->render_redemptions( $detail );
		$this->render_history( $detail->history );
		/**
		 * Vlastní panel v detailu poukazu (např. rezervace z bridge pluginu).
		 *
		 * @param VoucherDetail $detail Detail poukazu.
		 */
		do_action( 'vvoleman_vouchers/admin/voucher_panels', $detail );
		echo '</div><div class="vvoleman-side">';
		$this->render_actions( $detail );
		echo '</div></div>';
	}

	private function render_facts( VoucherDetail $detail ): void {
		$v    = $detail->voucher;
		$rows = array(
			__( 'Type', 'vvoleman-vouchers' )        => esc_html( Labels::type( $v->type ) ),
			__( 'Service', 'vvoleman-vouchers' )     => esc_html( $v->service_name ),
			__( 'Variant', 'vvoleman-vouchers' )     => esc_html( $v->service_variant ),
			__( 'For', 'vvoleman-vouchers' )         => esc_html( $v->recipient ),
			__( 'Entries', 'vvoleman-vouchers' )     => esc_html(
				sprintf(
					/* translators: 1: remaining, 2: total, 3: used, 4: reserved entries. */
					__( '%1$d of %2$d left (%3$d used, %4$d reserved)', 'vvoleman-vouchers' ),
					$v->entries_remaining,
					$v->entries_total,
					$v->entries_consumed,
					$v->entries_held
				)
			),
			__( 'Issued', 'vvoleman-vouchers' )      => esc_html( self::datetime( $v->issued_at ) ),
			__( 'Valid until', 'vvoleman-vouchers' ) => esc_html( self::date( $v->expires_on ) ),
			__( 'Price', 'vvoleman-vouchers' )       => esc_html( $detail->amount->minor > 0 ? $this->formats()->money( $detail->amount ) : '' ),
			__( 'Order', 'vvoleman-vouchers' )       => self::order_link( $v->order_id ),
		);
		if ( null !== $detail->cancelled_at ) {
			$rows[ __( 'Cancelled', 'vvoleman-vouchers' ) ] = esc_html( self::datetime( $detail->cancelled_at ) );
		}
		echo '<div class="postbox"><div class="inside"><table class="vvoleman-facts">';
		foreach ( $rows as $label => $html ) {
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . $html . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hodnoty escapované výše.
		}
		echo '</table></div></div>';
	}

	private function render_edit( VoucherDetail $detail ): void {
		$v = $detail->voucher;
		echo '<details class="postbox vvoleman-edit"><summary class="hndle">' . esc_html__( 'Edit details', 'vvoleman-vouchers' ) . '</summary><div class="inside">';
		self::form_open( 'edit', $v->id );
		$fields = array(
			'recipient'       => array( __( 'For', 'vvoleman-vouchers' ), 'text', $v->recipient, 'maxlength="60"' ),
			'expires_on'      => array( __( 'Valid until', 'vvoleman-vouchers' ), 'date', $v->expires_on, 'required' ),
			'service_name'    => array( __( 'Service', 'vvoleman-vouchers' ), 'text', $v->service_name, 'required maxlength="190"' ),
			'service_variant' => array( __( 'Variant', 'vvoleman-vouchers' ), 'text', $v->service_variant, 'maxlength="190"' ),
		);
		echo '<table class="form-table" role="presentation">';
		foreach ( $fields as $name => [ $label, $type, $value, $attributes ] ) {
			printf(
				'<tr><th scope="row"><label for="vvoleman-%1$s">%2$s</label></th><td><input id="vvoleman-%1$s" name="%1$s" type="%3$s" value="%4$s" class="regular-text" %5$s></td></tr>',
				esc_attr( $name ),
				esc_html( $label ),
				esc_attr( $type ),
				esc_attr( $value ),
				$attributes // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pevné atributy výše.
			);
		}
		echo '</table><p class="description">' . esc_html__( 'Changes are recorded in the history with the old and the new value. A new PDF uses the new values.', 'vvoleman-vouchers' ) . '</p>';
		submit_button( __( 'Save changes', 'vvoleman-vouchers' ), 'primary', 'submit', false );
		echo '</form></div></details>';
	}

	private function render_actions( VoucherDetail $detail ): void {
		$v      = $detail->voucher;
		$active = VoucherState::Cancelled->value !== $v->state;

		if ( current_user_can( Capabilities::REDEEM ) && VoucherState::Valid->value === $v->state ) {
			echo '<div class="postbox"><h2 class="hndle">' . esc_html__( 'Redeem', 'vvoleman-vouchers' ) . '</h2><div class="inside">';
			self::form_open( 'redeem', $v->id );
			printf( '<input type="hidden" name="request_key" value="%s">', esc_attr( wp_generate_uuid4() ) );
			if ( VoucherType::Pass->value === $v->type ) {
				printf(
					'<p><label>%s <input type="number" name="entries" value="1" min="1" max="%d" step="1" class="small-text"></label></p>',
					esc_html__( 'Entries', 'vvoleman-vouchers' ),
					(int) $v->entries_remaining
				);
			}
			printf( '<p><label>%s<br><input type="text" name="note" maxlength="255" class="widefat"></label></p>', esc_html__( 'Note (optional)', 'vvoleman-vouchers' ) );
			submit_button( VoucherType::Pass->value === $v->type ? __( 'Redeem entries', 'vvoleman-vouchers' ) : __( 'Redeem voucher', 'vvoleman-vouchers' ), 'primary', 'submit', false );
			echo '</form></div></div>';
		}

		echo '<div class="postbox"><h2 class="hndle">' . esc_html__( 'Actions', 'vvoleman-vouchers' ) . '</h2><div class="inside vvoleman-actions">';
		self::form_open( 'pdf', $v->id );
		submit_button( __( 'Download PDF', 'vvoleman-vouchers' ), 'secondary', 'submit', false );
		echo '</form>';
		if ( current_user_can( Capabilities::MANAGE ) && $active && $v->order_id > 0 ) {
			self::form_open( 'resend', $v->id );
			submit_button( __( 'Send to customer again', 'vvoleman-vouchers' ), 'secondary', 'submit', false );
			echo '</form>';
		}
		/**
		 * Další tlačítka v detailu poukazu.
		 *
		 * @param array<string, string> $links  Popisek => URL.
		 * @param VoucherDetail         $detail Detail poukazu.
		 */
		$links = (array) apply_filters( 'vvoleman_vouchers/admin/voucher_actions', array(), $detail );
		foreach ( $links as $label => $url ) {
			printf( '<a class="button" href="%s">%s</a>', esc_url( (string) $url ), esc_html( (string) $label ) );
		}
		echo '</div></div>';

		if ( current_user_can( Capabilities::MANAGE ) && $active ) {
			echo '<details class="postbox vvoleman-danger"><summary class="hndle">' . esc_html__( 'Cancel voucher', 'vvoleman-vouchers' ) . '</summary><div class="inside">';
			self::form_open( 'cancel', $v->id );
			printf( '<p><label>%s<br><input type="text" name="reason" required maxlength="255" class="widefat"></label></p>', esc_html__( 'Reason', 'vvoleman-vouchers' ) );
			echo '<p class="description">' . esc_html__( 'A cancelled voucher cannot be redeemed. Reservations are released, past redemptions stay in the history.', 'vvoleman-vouchers' ) . '</p>';
			submit_button( __( 'Cancel voucher', 'vvoleman-vouchers' ), 'delete', 'submit', false );
			echo '</form></div></details>';
		}
	}

	private function render_redemptions( VoucherDetail $detail ): void {
		echo '<h2>' . esc_html__( 'Redemptions', 'vvoleman-vouchers' ) . '</h2>';
		if ( array() === $detail->redemptions ) {
			echo '<p>' . esc_html__( 'Not redeemed yet.', 'vvoleman-vouchers' ) . '</p>';
			return;
		}
		$can_revert = current_user_can( Capabilities::MANAGE );
		echo '<table class="widefat striped"><thead><tr>';
		foreach ( array( __( 'Date', 'vvoleman-vouchers' ), __( 'Entries', 'vvoleman-vouchers' ), __( 'Status', 'vvoleman-vouchers' ), __( 'Source', 'vvoleman-vouchers' ), __( 'By', 'vvoleman-vouchers' ), __( 'Note', 'vvoleman-vouchers' ), '' ) as $heading ) {
			echo '<th scope="col">' . esc_html( $heading ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $detail->redemptions as $redemption ) {
			$is_block = $redemption->is_block();
			$status   = $is_block ? __( 'Blocked', 'vvoleman-vouchers' ) : Labels::redemption( $redemption->state );
			if ( RedemptionState::Held->value === $redemption->state && null !== $redemption->held_until ) {
				/* translators: %s: date and time. */
				$status .= ' ' . sprintf( __( 'until %s', 'vvoleman-vouchers' ), self::datetime( $redemption->held_until ) );
			}
			echo '<tr><td>' . esc_html( self::datetime( $redemption->created_at ) ) . '</td><td>' . (int) $redemption->entries . '</td><td>' . esc_html( $status ) . '</td><td>' . esc_html( Labels::channel( $redemption->channel ) ) . ' ' . self::reference( $redemption ) . '</td><td>' . esc_html( self::user( $redemption->user_id ) ) . '</td><td>' . esc_html( $redemption->note ) . '</td><td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- reference() escapuje.
			if ( $can_revert && RedemptionState::Consumed->value === $redemption->state ) {
				echo '<details><summary class="button button-small">' . esc_html__( 'Revert', 'vvoleman-vouchers' ) . '</summary>';
				self::form_open( 'revert', $detail->voucher->id, $redemption->id );
				printf( '<input type="text" name="reason" required maxlength="255" placeholder="%s"> ', esc_attr__( 'Reason', 'vvoleman-vouchers' ) );
				submit_button( __( 'Revert redemption', 'vvoleman-vouchers' ), 'small', 'submit', false );
				echo '</form></details>';
			}
			if ( $can_revert && $is_block && ! $this->has_open_withdrawal( $detail->voucher->order_id ) ) {
				self::form_open( 'unblock', $detail->voucher->id, $redemption->id );
				submit_button( __( 'Unblock', 'vvoleman-vouchers' ), 'small', 'submit', false );
				echo '</form>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Dokud obchod žádost nevyřídí, blokace drží. Odblokovat jde až po potvrzení odstoupení.
	 *
	 * @param int $order_id Objednávka.
	 */
	private function has_open_withdrawal( int $order_id ): bool {
		foreach ( $this->container->ports->withdrawals->for_order( $order_id ) as $withdrawal ) {
			if ( WithdrawalStatus::Open === $withdrawal->status ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param list<HistoryEntry> $history Historie.
	 */
	private function render_history( array $history ): void {
		echo '<h2>' . esc_html__( 'History', 'vvoleman-vouchers' ) . '</h2><table class="widefat striped"><thead><tr>';
		foreach ( array( __( 'Date', 'vvoleman-vouchers' ), __( 'Event', 'vvoleman-vouchers' ), __( 'By', 'vvoleman-vouchers' ), __( 'Details', 'vvoleman-vouchers' ) ) as $heading ) {
			echo '<th scope="col">' . esc_html( $heading ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $history as $entry ) {
			$details = array();
			foreach ( (array) ( $entry->data['changes'] ?? array() ) as $field => $change ) {
				$details[] = sprintf( '%s: %s → %s', Labels::field( (string) $field ), (string) ( $change['old'] ?? '' ), (string) ( $change['new'] ?? '' ) );
			}
			if ( isset( $entry->data['entries'] ) ) {
				/* translators: %d: number of entries. */
				$details[] = sprintf( _n( '%d entry', '%d entries', (int) $entry->data['entries'], 'vvoleman-vouchers' ), (int) $entry->data['entries'] );
			}
			if ( '' !== $entry->note ) {
				$details[] = $entry->note;
			}
			$by = self::user( $entry->user_id );
			if ( '' !== $entry->channel ) {
				$by = trim( $by . ' (' . Labels::channel( $entry->channel ) . ')' );
			}
			printf(
				'<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
				esc_html( self::datetime( $entry->created_at->format( DATE_ATOM ) ) ),
				esc_html( Labels::event( $entry->type ) ),
				esc_html( $by ),
				esc_html( implode( '; ', $details ) )
			);
		}
		echo '</tbody></table>';
	}

	/**
	 * Začátek formuláře akce nad poukazem (s nonce). Používá ho i nástěnka (stažení PDF).
	 *
	 * @param string $operation     Akce (pdf, redeem, …).
	 * @param int    $voucher_id    Poukaz.
	 * @param int    $redemption_id Čerpání.
	 */
	public static function form_open( string $operation, int $voucher_id, int $redemption_id = 0 ): void {
		printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
		printf(
			'<input type="hidden" name="action" value="%s"><input type="hidden" name="operation" value="%s"><input type="hidden" name="voucher" value="%d"><input type="hidden" name="redemption" value="%d">',
			esc_attr( self::ACTION ),
			esc_attr( $operation ),
			(int) $voucher_id,
			(int) $redemption_id
		);
		wp_nonce_field( self::nonce( $operation, $voucher_id, $redemption_id ) );
	}

	private static function nonce( string $operation, int $voucher_id, int $redemption_id ): string {
		return self::ACTION . '_' . $operation . '_' . $voucher_id . '_' . $redemption_id;
	}

	private function handle(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce se ověří hned, jak známe operaci a ID.
		$operation  = isset( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		$voucher_id = isset( $_POST['voucher'] ) ? absint( $_POST['voucher'] ) : 0;
		$redemption = isset( $_POST['redemption'] ) ? absint( $_POST['redemption'] ) : 0;
		// phpcs:enable
		$capability = match ( $operation ) {
			'pdf'    => Capabilities::VIEW,
			'redeem' => Capabilities::REDEEM,
			'edit', 'cancel', 'revert', 'unblock', 'resend' => Capabilities::MANAGE,
			default  => null,
		};
		if ( null === $capability ) {
			wp_die( esc_html__( 'Unknown action.', 'vvoleman-vouchers' ), 400 );
		}
		if ( ! current_user_can( $capability ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'vvoleman-vouchers' ), 403 );
		}
		check_admin_referer( self::nonce( $operation, $voucher_id, $redemption ) );
		$input = wp_unslash( $_POST );
		$user  = get_current_user_id();

		try {
			match ( $operation ) {
				'pdf'    => $this->send_pdf( $this->container->download->handle( array( $voucher_id ), new RedemptionContext( Channel::admin(), user_id: $user ) )[0] ),
				'redeem' => $this->redeem( $voucher_id, $input, $user ),
				'edit'   => $this->edit( $voucher_id, $input, $user ),
				'cancel' => $this->cancel( $voucher_id, $input, $user ),
				'revert' => $this->revert( $voucher_id, $redemption, $input, $user ),
				'unblock' => $this->unblock( $voucher_id, $redemption, $user ),
				'resend' => $this->resend( $voucher_id, $user ),
			};
		} catch ( Throwable $e ) {
			Notices::add( Labels::error( $e ), 'error' );
		}
		wp_safe_redirect( self::detail_url( $voucher_id ) );
		exit;
	}

	/**
	 * @param int                     $voucher_id Poukaz.
	 * @param array<array-key, mixed> $input      Formulář.
	 * @param int                     $user       Uživatel.
	 */
	private function redeem( int $voucher_id, array $input, int $user ): void {
		$code    = $this->container->show->handle( $voucher_id )->voucher->code;
		$entries = VoucherForm::entries( $input );
		$this->container->api->consume( $code, $entries, new RedemptionContext( Channel::admin(), VoucherForm::key( $input ), user_id: $user, note: VoucherForm::text( $input, 'note' ) ) );
		/* translators: %d: number of entries. */
		Notices::add( sprintf( _n( '%d entry redeemed.', '%d entries redeemed.', $entries, 'vvoleman-vouchers' ), $entries ) );
	}

	/**
	 * @param int                     $voucher_id Poukaz.
	 * @param array<array-key, mixed> $input      Formulář.
	 * @param int                     $user       Uživatel.
	 */
	private function edit( int $voucher_id, array $input, int $user ): void {
		$this->container->manage->update( $voucher_id, VoucherForm::edit( $input ), new RedemptionContext( Channel::admin(), user_id: $user ) );
		Notices::add( __( 'Voucher saved.', 'vvoleman-vouchers' ) );
	}

	/**
	 * @param int                     $voucher_id Poukaz.
	 * @param array<array-key, mixed> $input      Formulář.
	 * @param int                     $user       Uživatel.
	 */
	private function cancel( int $voucher_id, array $input, int $user ): void {
		$this->container->manage->cancel( $voucher_id, new RedemptionContext( Channel::admin(), user_id: $user, note: VoucherForm::text( $input, 'reason' ) ) );
		Notices::add( __( 'Voucher cancelled.', 'vvoleman-vouchers' ) );
	}

	/**
	 * @param int                     $voucher_id    Poukaz.
	 * @param int                     $redemption_id Čerpání.
	 * @param array<array-key, mixed> $input         Formulář.
	 * @param int                     $user          Uživatel.
	 */
	private function revert( int $voucher_id, int $redemption_id, array $input, int $user ): void {
		$belongs = array_filter( $this->container->show->handle( $voucher_id )->redemptions, static fn( RedemptionView $r ): bool => $r->id === $redemption_id );
		if ( array() === $belongs ) {
			throw RedemptionNotFound::create();
		}
		$this->container->change->revert( $redemption_id, new RedemptionContext( Channel::admin(), user_id: $user, note: VoucherForm::text( $input, 'reason' ) ) );
		Notices::add( __( 'Redemption reverted.', 'vvoleman-vouchers' ) );
	}

	private function unblock( int $voucher_id, int $redemption_id, int $user ): void {
		$voucher = $this->container->show->handle( $voucher_id );
		$blocks  = array_filter( $voucher->redemptions, static fn( RedemptionView $r ): bool => $r->id === $redemption_id && $r->is_block() );
		if ( array() === $blocks || $this->has_open_withdrawal( $voucher->voucher->order_id ) ) {
			throw RedemptionNotFound::create();
		}
		$this->container->change->release( $redemption_id, new RedemptionContext( Channel::admin(), user_id: $user ) );
		Notices::add( __( 'Voucher unblocked.', 'vvoleman-vouchers' ) );
	}

	private function resend( int $voucher_id, int $user ): void {
		$sent = $this->container->send->resend( $voucher_id, $user );
		match ( $sent ) {
			null    => Notices::add( __( 'The email could not be sent. Check the email settings.', 'vvoleman-vouchers' ), 'error' ),
			0       => Notices::add( __( 'This voucher cannot be sent.', 'vvoleman-vouchers' ), 'warning' ),
			default => Notices::add( __( 'Voucher sent to the customer.', 'vvoleman-vouchers' ) ),
		};
	}

	/**
	 * Pošle PDF prohlížeči. Soubor vzniká v paměti a nikam se neukládá.
	 *
	 * @param PdfFile $file Soubor.
	 */
	public static function send_pdf( PdfFile $file ): never {
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="' . $file->filename . '"' );
		header( 'Content-Length: ' . strlen( $file->content ) );
		header( 'X-Content-Type-Options: nosniff' );
		echo $file->content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binární PDF.
		exit;
	}

	public static function state_badge( string $state ): string {
		return sprintf( '<span class="vvoleman-state vvoleman-state-%s">%s</span>', esc_attr( $state ), esc_html( Labels::state( $state ) ) );
	}

	public static function order_link( int $order_id ): string {
		if ( $order_id < 1 ) {
			return '';
		}
		return sprintf( '<a href="%s">#%d</a>', esc_url( self::order_url( $order_id ) ), (int) $order_id );
	}

	public static function order_url( int $order_id ): string {
		return class_exists( OrderUtil::class ) ? OrderUtil::get_order_admin_edit_url( $order_id ) : admin_url( 'post.php?post=' . $order_id . '&action=edit' );
	}

	public static function date( string $iso ): string {
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', CalendarDate::from_string( $iso )->iso, wp_timezone() );
		return false === $date ? $iso : (string) wp_date( (string) get_option( 'date_format' ), $date->modify( '+12 hours' )->getTimestamp() );
	}

	public static function datetime( string $atom, bool $with_time = true ): string {
		$format = (string) get_option( 'date_format' ) . ( $with_time ? ' ' . (string) get_option( 'time_format' ) : '' );
		return (string) wp_date( $format, ( new DateTimeImmutable( $atom ) )->getTimestamp() );
	}

	/**
	 * Čas (bez data) v časovém pásmu a formátu webu.
	 *
	 * @param string $atom Okamžik (ISO 8601).
	 */
	public static function time( string $atom ): string {
		return (string) wp_date( (string) get_option( 'time_format' ), ( new DateTimeImmutable( $atom ) )->getTimestamp() );
	}

	private static function user( ?int $user_id ): string {
		if ( null === $user_id || 0 === $user_id ) {
			return '';
		}
		$user = get_userdata( $user_id );
		return false === $user ? '#' . $user_id : $user->display_name;
	}

	private static function reference( RedemptionView $redemption ): string {
		if ( '' === $redemption->reference ) {
			return '';
		}
		/**
		 * Odkaz na cizí záznam čerpání (např. rezervaci v bookingu). Prázdné = jen text.
		 *
		 * @param string         $url        URL.
		 * @param RedemptionView $redemption Čerpání.
		 */
		$url = (string) apply_filters( 'vvoleman_vouchers/reference_url', '', $redemption );
		return '' === $url ? '<code>' . esc_html( $redemption->reference ) . '</code>' : '<a href="' . esc_url( $url ) . '"><code>' . esc_html( $redemption->reference ) . '</code></a>';
	}

	private function formats(): Formats {
		return $this->container->ports->formats;
	}
}

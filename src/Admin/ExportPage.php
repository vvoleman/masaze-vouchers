<?php
/**
 * Export do CSV za období: vystavené poukazy a načerpané vstupy.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use DateTimeImmutable;
use DateTimeZone;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\VoucherSearch;
use Vvoleman\Vouchers\Application\Query\VoucherFilter;
use Vvoleman\Vouchers\Application\Query\VoucherSort;
use Vvoleman\Vouchers\Contracts\Hookable;

final readonly class ExportPage implements Hookable {

	public const SLUG   = 'vvoleman-vouchers-export';
	public const ACTION = 'vvoleman_vouchers_export';

	private const MAX_ROWS = 50000;

	public function __construct( private VoucherSearch $search, private Clock $clock ) {}

	public function register(): void {
		add_action( 'admin_menu', $this->menu( ... ) );
		add_action( 'admin_post_' . self::ACTION, $this->handle( ... ) );
	}

	private function menu(): void {
		add_submenu_page( VouchersPage::SLUG, __( 'Export', 'vvoleman-vouchers' ), __( 'Export', 'vvoleman-vouchers' ), Capabilities::EXPORT, self::SLUG, $this->render( ... ) );
	}

	private function render(): void {
		if ( ! current_user_can( Capabilities::EXPORT ) ) {
			wp_die( esc_html__( 'You are not allowed to export vouchers.', 'vvoleman-vouchers' ), 403 );
		}
		$today = $this->clock->today()->iso;
		$first = substr( $today, 0, 8 ) . '01';
		echo '<div class="wrap vvoleman-vouchers"><h1>' . esc_html__( 'Export', 'vvoleman-vouchers' ) . '</h1>';
		Notices::render();
		printf( '<form method="post" action="%s"><input type="hidden" name="action" value="%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( self::ACTION ) );
		wp_nonce_field( self::ACTION );
		echo '<table class="form-table" role="presentation">';
		printf(
			'<tr><th scope="row">%s</th><td><label><input type="radio" name="kind" value="issued" checked> %s</label><br><label><input type="radio" name="kind" value="redeemed"> %s</label></td></tr>',
			esc_html__( 'What', 'vvoleman-vouchers' ),
			esc_html__( 'Vouchers issued in the period', 'vvoleman-vouchers' ),
			esc_html__( 'Entries redeemed in the period', 'vvoleman-vouchers' )
		);
		printf(
			'<tr><th scope="row"><label for="vvoleman-from">%s</label></th><td><input id="vvoleman-from" type="date" name="from" value="%s" required> %s <input type="date" name="to" value="%s" required></td></tr>',
			esc_html__( 'From', 'vvoleman-vouchers' ),
			esc_attr( $first ),
			esc_html__( 'to', 'vvoleman-vouchers' ),
			esc_attr( $today )
		);
		echo '</table><p class="description">' . esc_html__( 'CSV for Excel (semicolon separated, UTF-8). Both days are included.', 'vvoleman-vouchers' ) . '</p>';
		submit_button( __( 'Download CSV', 'vvoleman-vouchers' ) );
		echo '</form></div>';
	}

	private function handle(): void {
		if ( ! current_user_can( Capabilities::EXPORT ) ) {
			wp_die( esc_html__( 'You are not allowed to export vouchers.', 'vvoleman-vouchers' ), 403 );
		}
		check_admin_referer( self::ACTION );
		$kind = isset( $_POST['kind'] ) && 'redeemed' === $_POST['kind'] ? 'redeemed' : 'issued';
		$from = self::day( isset( $_POST['from'] ) ? sanitize_text_field( wp_unslash( $_POST['from'] ) ) : '' );
		$to   = self::day( isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '' );
		if ( null === $from || null === $to || $to < $from ) {
			Notices::add( __( 'Choose a valid period.', 'vvoleman-vouchers' ), 'error' );
			wp_safe_redirect( add_query_arg( 'page', self::SLUG, admin_url( 'admin.php' ) ) );
			exit;
		}
		$before = $to->modify( '+1 day' );
		$utc    = new DateTimeZone( 'UTC' );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="vouchers-' . $kind . '-' . $from->format( 'Y-m-d' ) . '-' . $to->format( 'Y-m-d' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo Csv::BOM; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV.
		if ( 'issued' === $kind ) {
			$this->issued( $from->setTimezone( $utc ), $before->setTimezone( $utc ) );
		} else {
			$this->redeemed( $from->setTimezone( $utc ), $before->setTimezone( $utc ) );
		}
		exit;
	}

	private function issued( DateTimeImmutable $from, DateTimeImmutable $before ): void {
		self::out( array( __( 'Code', 'vvoleman-vouchers' ), __( 'Type', 'vvoleman-vouchers' ), __( 'Service', 'vvoleman-vouchers' ), __( 'Variant', 'vvoleman-vouchers' ), __( 'For', 'vvoleman-vouchers' ), __( 'Entries', 'vvoleman-vouchers' ), __( 'Used', 'vvoleman-vouchers' ), __( 'Reserved', 'vvoleman-vouchers' ), __( 'Left', 'vvoleman-vouchers' ), __( 'Status', 'vvoleman-vouchers' ), __( 'Issued', 'vvoleman-vouchers' ), __( 'Valid until', 'vvoleman-vouchers' ), __( 'Order', 'vvoleman-vouchers' ) ) );
		$filter = new VoucherFilter( issued_from: $from, issued_before: $before, per_page: VoucherFilter::MAX_PER_PAGE, sort: VoucherSort::Issued, descending: false );
		$today  = $this->clock->today();
		for ( $page = 1; $page * VoucherFilter::MAX_PER_PAGE <= self::MAX_ROWS + VoucherFilter::MAX_PER_PAGE; $page++ ) {
			$result = $this->search->search( $filter->with_page( $page ), $today );
			foreach ( $result->items as $v ) {
				self::out( array( $v->code, Labels::type( $v->type ), $v->service_name, $v->service_variant, $v->recipient, $v->entries_total, $v->entries_consumed, $v->entries_held, $v->entries_remaining, Labels::state( $v->state ), VouchersPage::datetime( $v->issued_at ), VouchersPage::date( $v->expires_on ), $v->order_id > 0 ? $v->order_id : '' ) );
			}
			if ( count( $result->items ) < VoucherFilter::MAX_PER_PAGE ) {
				return;
			}
		}
	}

	private function redeemed( DateTimeImmutable $from, DateTimeImmutable $before ): void {
		self::out( array( __( 'Date', 'vvoleman-vouchers' ), __( 'Code', 'vvoleman-vouchers' ), __( 'Type', 'vvoleman-vouchers' ), __( 'Service', 'vvoleman-vouchers' ), __( 'Variant', 'vvoleman-vouchers' ), __( 'For', 'vvoleman-vouchers' ), __( 'Entries', 'vvoleman-vouchers' ), __( 'Source', 'vvoleman-vouchers' ), __( 'Reference', 'vvoleman-vouchers' ), __( 'By', 'vvoleman-vouchers' ), __( 'Note', 'vvoleman-vouchers' ) ) );
		foreach ( $this->search->consumed_between( $from, $before, self::MAX_ROWS ) as $row ) {
			$r    = $row->redemption;
			$user = null === $r->user_id ? false : get_userdata( $r->user_id );
			self::out( array( VouchersPage::datetime( $r->updated_at ), $row->code, Labels::type( $row->type ), $row->service_name, $row->service_variant, $row->recipient, $r->entries, Labels::channel( $r->channel ), $r->reference, false === $user ? '' : $user->display_name, $r->note ) );
		}
	}

	/**
	 * @param list<string|int> $cells Buňky.
	 */
	private static function out( array $cells ): void {
		echo Csv::line( $cells ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV, ne HTML.
	}

	private static function day( string $value ): ?DateTimeImmutable {
		if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return null;
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );
		return false === $date ? null : $date;
	}
}

<?php
/**
 * Tabulka poukazů (WP_List_Table): jen zobrazení, data dodá VoucherSearch.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Vvoleman\Vouchers\Application\Port\VoucherSearch;
use Vvoleman\Vouchers\Application\Query\VoucherFilter;
use Vvoleman\Vouchers\Application\Query\VoucherSort;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\VoucherState;
use Vvoleman\Vouchers\Domain\VoucherType;

if ( ! class_exists( \WP_List_Table::class ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

final class VoucherTable extends \WP_List_Table {

	public function __construct( private readonly VoucherSearch $search, private readonly VoucherFilter $filter, private readonly CalendarDate $today ) {
		parent::__construct(
			array(
				'singular' => 'voucher',
				'plural'   => 'vouchers',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Filtr z parametrů adresy seznamu.
	 *
	 * @param array<array-key, mixed> $query Parametry ($_GET bez lomítek).
	 * @param int                     $per_page Počet na stránku.
	 */
	public static function filter_from( array $query, int $per_page ): VoucherFilter {
		$text = static fn( string $name ): string => is_string( $query[ $name ] ?? null ) ? trim( $query[ $name ] ) : '';
		$zone = wp_timezone();
		$date = static function ( string $value, string $modify ) use ( $zone ): ?\DateTimeImmutable {
			if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
				return null;
			}
			$local = \DateTimeImmutable::createFromFormat( '!Y-m-d', $value, $zone );
			return false === $local ? null : $local->modify( $modify )->setTimezone( new \DateTimeZone( 'UTC' ) );
		};
		return new VoucherFilter(
			$text( 's' ),
			VoucherType::tryFrom( $text( 'type' ) ),
			VoucherState::tryFrom( $text( 'state' ) ),
			$date( $text( 'from' ), '+0 days' ),
			$date( $text( 'to' ), '+1 day' ),
			max( 1, min( 100000, (int) $text( 'paged' ) ) ),
			$per_page,
			VoucherSort::tryFrom( $text( 'orderby' ) ) ?? VoucherSort::Issued,
			'asc' !== $text( 'order' ),
		);
	}

	public function prepare_items(): void {
		$page                  = $this->search->search( $this->filter, $this->today );
		$this->items           = $page->items;
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'code' );
		$this->set_pagination_args(
			array(
				'total_items' => $page->total,
				'per_page'    => $this->filter->per_page,
			)
		);
	}

	/**
	 * @return array<string, string>
	 */
	public function get_columns(): array {
		return array(
			'code'      => __( 'Code', 'vvoleman-vouchers' ),
			'type'      => __( 'Type', 'vvoleman-vouchers' ),
			'service'   => __( 'Service', 'vvoleman-vouchers' ),
			'recipient' => __( 'For', 'vvoleman-vouchers' ),
			'remaining' => __( 'Entries left', 'vvoleman-vouchers' ),
			'state'     => __( 'Status', 'vvoleman-vouchers' ),
			'issued'    => __( 'Issued', 'vvoleman-vouchers' ),
			'expires'   => __( 'Valid until', 'vvoleman-vouchers' ),
			'order'     => __( 'Order', 'vvoleman-vouchers' ),
		);
	}

	/**
	 * @return array<string, array{0: string, 1: bool}>
	 */
	protected function get_sortable_columns(): array {
		return array(
			'code'    => array( VoucherSort::Code->value, false ),
			'issued'  => array( VoucherSort::Issued->value, true ),
			'expires' => array( VoucherSort::Expires->value, false ),
		);
	}

	public function no_items(): void {
		esc_html_e( 'No vouchers found.', 'vvoleman-vouchers' );
	}

	/**
	 * @param VoucherView $item        Poukaz.
	 * @param string      $column_name Sloupec.
	 */
	protected function column_default( $item, $column_name ): string {
		return match ( $column_name ) {
			'code'      => sprintf( '<strong><a class="row-title" href="%s"><code>%s</code></a></strong>', esc_url( VouchersPage::detail_url( $item->id ) ), esc_html( $item->code ) ),
			'type'      => esc_html( Labels::type( $item->type ) ),
			'service'   => esc_html( trim( $item->service_name . ' ' . $item->service_variant ) ),
			'recipient' => esc_html( $item->recipient ),
			'remaining' => esc_html( $item->entries_remaining . ' / ' . $item->entries_total ),
			'state'     => VouchersPage::state_badge( $item->state ),
			'issued'    => esc_html( VouchersPage::datetime( $item->issued_at, false ) ),
			'expires'   => esc_html( VouchersPage::date( $item->expires_on ) ),
			'order'     => VouchersPage::order_link( $item->order_id ),
			default     => '',
		};
	}

	/**
	 * @param string $which top | bottom.
	 */
	protected function extra_tablenav( $which ): void {
		if ( 'top' !== $which ) {
			return;
		}
		echo '<div class="alignleft actions">';
		$this->select(
			'type',
			__( 'All types', 'vvoleman-vouchers' ),
			array(
				VoucherType::Voucher->value => Labels::type( VoucherType::Voucher->value ),
				VoucherType::Pass->value    => Labels::type( VoucherType::Pass->value ),
			),
			$this->filter->type?->value
		);
		$states = array();
		foreach ( VoucherState::cases() as $state ) {
			$states[ $state->value ] = Labels::state( $state->value );
		}
		$this->select( 'state', __( 'All statuses', 'vvoleman-vouchers' ), $states, $this->filter->state?->value );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- jen hodnoty filtru zpět do formuláře.
		$from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
		$to   = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		// phpcs:enable
		printf(
			'<label>%s <input type="date" name="from" value="%s"></label> <label>%s <input type="date" name="to" value="%s"></label> ',
			esc_html__( 'Issued from', 'vvoleman-vouchers' ),
			esc_attr( $from ),
			esc_html__( 'to', 'vvoleman-vouchers' ),
			esc_attr( $to )
		);
		submit_button( __( 'Filter', 'vvoleman-vouchers' ), '', 'filter_action', false );
		echo '</div>';
	}

	/**
	 * @param string                $name     Parametr.
	 * @param string                $all      Popisek „vše“.
	 * @param array<string, string> $options  Hodnoty.
	 * @param string|null           $selected Vybraná.
	 */
	private function select( string $name, string $all, array $options, ?string $selected ): void {
		printf( '<select name="%s"><option value="">%s</option>', esc_attr( $name ), esc_html( $all ) );
		foreach ( $options as $value => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $selected, $value, false ), esc_html( $label ) );
		}
		echo '</select> ';
	}
}

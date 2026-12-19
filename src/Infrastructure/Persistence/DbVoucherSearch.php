<?php
/**
 * Hledání v poukazech jedním dotazem: bilance vstupů se počítá v SQL, aby šlo filtrovat
 * i podle stavu (vyčerpaný, propadlý) a stránkovat bez načítání všeho do paměti.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

use DateTimeImmutable;
use Vvoleman\Vouchers\Application\Port\VoucherSearch;
use Vvoleman\Vouchers\Application\Query\RedemptionRow;
use Vvoleman\Vouchers\Application\RedemptionView;
use Vvoleman\Vouchers\Application\Query\VoucherFilter;
use Vvoleman\Vouchers\Application\Query\VoucherPage;
use Vvoleman\Vouchers\Application\Query\VoucherSort;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\Code\VoucherCode;
use Vvoleman\Vouchers\Domain\EntryBalance;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\VoucherState;
use Vvoleman\Vouchers\Domain\VoucherStatus;

final readonly class DbVoucherSearch implements VoucherSearch {

	private const REMAINING = '(v.entries_total - COALESCE(b.consumed, 0) - COALESCE(b.held, 0))';

	public function __construct( private Database $db ) {}

	public function search( VoucherFilter $filter, CalendarDate $today ): VoucherPage {
		$params = array(
			$this->db->table( Tables::VOUCHERS ),
			RedemptionState::Consumed->value,
			RedemptionState::Held->value,
			$this->db->table( Tables::REDEMPTIONS ),
			RedemptionState::Consumed->value,
			RedemptionState::Held->value,
		);
		$from   = ' FROM %i v LEFT JOIN (SELECT voucher_id, SUM(CASE WHEN state = %s THEN entries ELSE 0 END) AS consumed,'
			. ' SUM(CASE WHEN state = %s THEN entries ELSE 0 END) AS held FROM %i WHERE state IN (%s, %s) GROUP BY voucher_id) b'
			. ' ON b.voucher_id = v.id WHERE 1 = 1';

		[ $where, $where_params ] = $this->conditions( $filter, $today );
		$params                   = array_merge( $params, $where_params );

		$count = $this->db->row( 'SELECT COUNT(*) AS total' . $from . $where, $params );
		$rows  = $this->db->rows(
			'SELECT v.*, COALESCE(b.consumed, 0) AS consumed, COALESCE(b.held, 0) AS held' . $from . $where . self::order( $filter ) . ' LIMIT %d OFFSET %d',
			array_merge( $params, array( $filter->per_page, $filter->offset() ) )
		);

		$items = array();
		foreach ( $rows as $row ) {
			$voucher = DbVoucherRepository::hydrate( $row );
			$items[] = VoucherView::of( $voucher, new EntryBalance( $voucher->entries_total, (int) $row['consumed'], (int) $row['held'] ), $today );
		}
		return new VoucherPage( $items, (int) ( $count['total'] ?? 0 ) );
	}

	public function consumed_between( DateTimeImmutable $from, DateTimeImmutable $before, int $limit ): array {
		$rows = $this->db->rows(
			'SELECT r.*, v.code AS voucher_code, v.type AS voucher_type, v.service_name, v.service_variant, v.recipient FROM %i r JOIN %i v ON v.id = r.voucher_id'
			. ' WHERE r.state = %s AND r.updated_at >= %s AND r.updated_at < %s ORDER BY r.updated_at, r.id LIMIT %d',
			array(
				$this->db->table( Tables::REDEMPTIONS ),
				$this->db->table( Tables::VOUCHERS ),
				RedemptionState::Consumed->value,
				(string) DateFormat::to_sql( $from ),
				(string) DateFormat::to_sql( $before ),
				$limit,
			)
		);
		return array_map(
			static fn( array $row ): RedemptionRow => new RedemptionRow(
				RedemptionView::of( DbRedemptionRepository::hydrate( $row ) ),
				(string) $row['voucher_code'],
				(string) $row['voucher_type'],
				(string) $row['service_name'],
				(string) $row['service_variant'],
				(string) $row['recipient'],
			),
			$rows
		);
	}

	/**
	 * @param VoucherFilter $filter Filtr.
	 * @param CalendarDate  $today  Dnešek.
	 * @return array{0: literal-string, 1: list<int|string>}
	 */
	private function conditions( VoucherFilter $filter, CalendarDate $today ): array {
		$sql    = '';
		$params = array();

		if ( '' !== $filter->search ) {
			$like     = '%' . self::escape_like( $filter->search ) . '%';
			$key      = VoucherCode::key_of( $filter->search );
			$sql     .= " AND (v.recipient LIKE %s ESCAPE '!'";
			$params[] = $like;
			if ( '' !== $key ) {
				$sql     .= " OR v.code_key LIKE %s ESCAPE '!'";
				$params[] = '%' . self::escape_like( $key ) . '%';
			}
			if ( 1 === preg_match( '/^#?(\d{1,18})$/', $filter->search, $match ) ) {
				$sql     .= ' OR v.order_id = %d';
				$params[] = (int) $match[1];
			}
			$sql .= ')';
		}
		if ( null !== $filter->type ) {
			$sql     .= ' AND v.type = %s';
			$params[] = $filter->type->value;
		}
		if ( null !== $filter->issued_from ) {
			$sql     .= ' AND v.issued_at >= %s';
			$params[] = (string) DateFormat::to_sql( $filter->issued_from );
		}
		if ( null !== $filter->issued_before ) {
			$sql     .= ' AND v.issued_at < %s';
			$params[] = (string) DateFormat::to_sql( $filter->issued_before );
		}
		if ( null !== $filter->state ) {
			$cancelled = VoucherStatus::Cancelled->value;
			switch ( $filter->state ) {
				case VoucherState::Cancelled:
					$sql     .= ' AND v.status = %s';
					$params[] = $cancelled;
					break;
				case VoucherState::Exhausted:
					$sql     .= ' AND v.status <> %s AND ' . self::REMAINING . ' <= 0';
					$params[] = $cancelled;
					break;
				case VoucherState::Expired:
					$sql     .= ' AND v.status <> %s AND ' . self::REMAINING . ' > 0 AND v.expires_on < %s';
					$params[] = $cancelled;
					$params[] = $today->iso;
					break;
				case VoucherState::Valid:
					$sql     .= ' AND v.status <> %s AND ' . self::REMAINING . ' > 0 AND v.expires_on >= %s';
					$params[] = $cancelled;
					$params[] = $today->iso;
					break;
			}
		}
		return array( $sql, $params );
	}

	/**
	 * @return literal-string
	 */
	private static function order( VoucherFilter $filter ): string {
		$direction = $filter->descending ? ' DESC' : ' ASC';
		$column    = match ( $filter->sort ) {
			VoucherSort::Issued  => 'v.issued_at',
			VoucherSort::Expires => 'v.expires_on',
			VoucherSort::Code    => 'v.code_key',
		};
		return ' ORDER BY ' . $column . $direction . ', v.id' . $direction;
	}

	private static function escape_like( string $text ): string {
		return str_replace( array( '!', '%', '_' ), array( '!!', '!%', '!_' ), $text );
	}
}

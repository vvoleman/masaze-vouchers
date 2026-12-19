<?php
/**
 * Historie poukazů ve vlastní tabulce. Plugin do ní jen zapisuje.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\HistoryEntry;
use Vvoleman\Vouchers\Application\Port\EventLog;

final readonly class DbEventLog implements EventLog {

	private string $table;

	public function __construct( private Database $db ) {
		$this->table = $db->table( Tables::EVENTS );
	}

	public function record( HistoryEntry $entry ): void {
		$this->db->insert(
			$this->table,
			array(
				'voucher_id'    => $entry->voucher_id,
				'type'          => $entry->type->value,
				'redemption_id' => $entry->redemption_id,
				'user_id'       => $entry->user_id,
				'channel'       => $entry->channel,
				'reference'     => $entry->reference,
				'note'          => $entry->note,
				// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- repozitář jde testovat bez WordPressu, data jsou jen skaláry.
				'data'          => array() === $entry->data ? null : json_encode( $entry->data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR ),
				'created_at'    => DateFormat::to_sql( $entry->created_at ),
			)
		);
	}

	public function for_voucher( int $voucher_id ): array {
		$rows = $this->db->rows( 'SELECT * FROM %i WHERE voucher_id = %d ORDER BY id', array( $this->table, $voucher_id ) );
		return array_map(
			static function ( array $row ): HistoryEntry {
				$data = is_string( $row['data'] ) ? json_decode( $row['data'], true ) : array();
				return new HistoryEntry(
					(int) $row['voucher_id'],
					EventType::from( (string) $row['type'] ),
					DateFormat::required( $row['created_at'] ),
					null === $row['user_id'] ? null : (int) $row['user_id'],
					(string) $row['channel'],
					(string) $row['reference'],
					(string) $row['note'],
					is_array( $data ) ? $data : array(),
					null === $row['redemption_id'] ? null : (int) $row['redemption_id'],
				);
			},
			$rows
		);
	}
}

<?php
/**
 * Čerpání a blokace ve vlastní tabulce.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

use DateTimeImmutable;
use Vvoleman\Vouchers\Application\Port\DuplicateIdempotencyKey;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\EntryBalance;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\Voucher;

final readonly class DbRedemptionRepository implements RedemptionRepository {

	private string $table;

	public function __construct( private Database $db ) {
		$this->table = $db->table( Tables::REDEMPTIONS );
	}

	public function find( int $id ): ?Redemption {
		$row = $this->db->row( 'SELECT * FROM %i WHERE id = %d', array( $this->table, $id ) );
		return null === $row ? null : self::from_row( $row );
	}

	public function find_by_key( string $idempotency_key ): ?Redemption {
		$row = $this->db->row( 'SELECT * FROM %i WHERE idempotency_key = %s', array( $this->table, $idempotency_key ) );
		return null === $row ? null : self::from_row( $row );
	}

	public function balance( Voucher $voucher ): EntryBalance {
		$rows   = $this->db->rows(
			'SELECT state, SUM(entries) AS entries FROM %i WHERE voucher_id = %d AND state IN (%s, %s) GROUP BY state',
			array( $this->table, (int) $voucher->id, RedemptionState::Consumed->value, RedemptionState::Held->value )
		);
		$totals = array(
			RedemptionState::Consumed->value => 0,
			RedemptionState::Held->value     => 0,
		);
		foreach ( $rows as $row ) {
			$totals[ (string) $row['state'] ] = (int) $row['entries'];
		}
		return new EntryBalance( $voucher->entries_total, $totals[ RedemptionState::Consumed->value ], $totals[ RedemptionState::Held->value ] );
	}

	public function for_voucher( int $voucher_id ): array {
		$rows = $this->db->rows( 'SELECT * FROM %i WHERE voucher_id = %d ORDER BY id DESC', array( $this->table, $voucher_id ) );
		return array_map( self::from_row( ... ), $rows );
	}

	public function expired_holds( DateTimeImmutable $now, int $limit ): array {
		$rows = $this->db->rows(
			'SELECT * FROM %i WHERE state = %s AND held_until <= %s ORDER BY held_until LIMIT %d',
			array( $this->table, RedemptionState::Held->value, (string) DateFormat::to_sql( $now ), max( 1, $limit ) )
		);
		return array_map( self::from_row( ... ), $rows );
	}

	public function add( Redemption $redemption ): Redemption {
		try {
			$id = $this->db->insert( $this->table, self::to_row( $redemption ) );
		} catch ( UniqueViolation $e ) {
			throw new DuplicateIdempotencyKey( '', 0, $e );
		}
		return $redemption->with_id( $id );
	}

	public function save( Redemption $redemption ): void {
		$this->db->update(
			$this->table,
			array(
				'state'      => $redemption->state->value,
				'held_until' => DateFormat::to_sql( $redemption->held_until ),
				'updated_at' => DateFormat::to_sql( $redemption->updated_at ),
			),
			array( 'id' => (int) $redemption->id )
		);
	}

	/**
	 * @return array<string, int|string|null>
	 */
	private static function to_row( Redemption $redemption ): array {
		return array(
			'voucher_id'      => $redemption->voucher_id,
			'entries'         => $redemption->entries,
			'state'           => $redemption->state->value,
			'channel'         => $redemption->channel->name,
			'reference'       => $redemption->reference,
			'idempotency_key' => $redemption->idempotency_key,
			'held_until'      => DateFormat::to_sql( $redemption->held_until ),
			'user_id'         => $redemption->user_id,
			'note'            => $redemption->note,
			'created_at'      => DateFormat::to_sql( $redemption->created_at ),
			'updated_at'      => DateFormat::to_sql( $redemption->updated_at ),
		);
	}

	/**
	 * @param array<string, mixed> $row Řádek z databáze.
	 */
	private static function from_row( array $row ): Redemption {
		return new Redemption(
			(int) $row['id'],
			(int) $row['voucher_id'],
			(int) $row['entries'],
			RedemptionState::from( (string) $row['state'] ),
			Channel::from_string( (string) $row['channel'] ),
			(string) $row['reference'],
			null === $row['idempotency_key'] ? null : (string) $row['idempotency_key'],
			DateFormat::from_sql( $row['held_until'] ),
			null === $row['user_id'] ? null : (int) $row['user_id'],
			(string) $row['note'],
			DateFormat::required( $row['created_at'] ),
			DateFormat::required( $row['updated_at'] ),
		);
	}
}

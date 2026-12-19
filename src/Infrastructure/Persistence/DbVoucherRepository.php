<?php
/**
 * Poukazy ve vlastní tabulce.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

use Vvoleman\Vouchers\Application\Port\DuplicateCode;
use Vvoleman\Vouchers\Application\Port\DuplicateOrderItem;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Domain\CalendarDate;
use Vvoleman\Vouchers\Domain\Code\VoucherCode;
use Vvoleman\Vouchers\Domain\Money;
use Vvoleman\Vouchers\Domain\OrderLink;
use Vvoleman\Vouchers\Domain\Recipient;
use Vvoleman\Vouchers\Domain\ServiceSnapshot;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherSource;
use Vvoleman\Vouchers\Domain\VoucherStatus;
use Vvoleman\Vouchers\Domain\VoucherType;

final readonly class DbVoucherRepository implements VoucherRepository {

	private string $table;

	public function __construct( private Database $db ) {
		$this->table = $db->table( Tables::VOUCHERS );
	}

	public function find( int $id ): ?Voucher {
		return $this->one( 'SELECT * FROM %i WHERE id = %d', array( $this->table, $id ) );
	}

	public function find_by_code( VoucherCode $code ): ?Voucher {
		return $this->one( 'SELECT * FROM %i WHERE code_key = %s', array( $this->table, $code->key ) );
	}

	public function lock( int $id ): ?Voucher {
		return $this->one( 'SELECT * FROM %i WHERE id = %d' . $this->db->lock_clause(), array( $this->table, $id ) );
	}

	public function for_order( int $order_id ): array {
		$rows = $this->db->rows( 'SELECT * FROM %i WHERE order_id = %d ORDER BY id', array( $this->table, $order_id ) );
		return array_map( self::from_row( ... ), $rows );
	}

	public function find_by_order_item( int $order_item_id, int $item_index ): ?Voucher {
		return $this->one( 'SELECT * FROM %i WHERE order_item_id = %d AND item_index = %d', array( $this->table, $order_item_id, $item_index ) );
	}

	public function add( Voucher $voucher ): Voucher {
		try {
			$id = $this->db->insert( $this->table, self::to_row( $voucher ) );
		} catch ( UniqueViolation $e ) {
			throw $e->involves( 'code_key' ) ? new DuplicateCode( '', 0, $e ) : new DuplicateOrderItem( '', 0, $e );
		}
		return $voucher->with_id( $id );
	}

	public function save( Voucher $voucher ): void {
		$row = self::to_row( $voucher );
		unset( $row['code'], $row['code_key'], $row['issued_at'] );
		$this->db->update( $this->table, $row, array( 'id' => (int) $voucher->id ) );
	}

	/**
	 * @param literal-string              $sql    Dotaz.
	 * @param list<int|string|float|null> $params Hodnoty.
	 */
	private function one( string $sql, array $params ): ?Voucher {
		$row = $this->db->row( $sql, $params );
		return null === $row ? null : self::from_row( $row );
	}

	/**
	 * @return array<string, int|string|null>
	 */
	private static function to_row( Voucher $voucher ): array {
		return array(
			'code'                 => $voucher->code->value,
			'code_key'             => $voucher->code->key,
			'type'                 => $voucher->type->value,
			'entries_total'        => $voucher->entries_total,
			'status'               => $voucher->status->value,
			'order_id'             => $voucher->order?->order_id,
			'order_item_id'        => $voucher->order?->order_item_id,
			'item_index'           => $voucher->order?->item_index,
			'product_id'           => $voucher->product_id,
			'variation_id'         => $voucher->variation_id,
			'service_name'         => $voucher->service->name,
			'service_variant'      => $voucher->service->variant,
			'recipient'            => $voucher->recipient->name,
			'amount_minor'         => $voucher->amount->minor,
			'currency'             => $voucher->amount->currency,
			'template_revision_id' => $voucher->template_revision_id,
			'issued_at'            => DateFormat::to_sql( $voucher->issued_at ),
			'expires_on'           => $voucher->expires_on->iso,
			'cancelled_at'         => DateFormat::to_sql( $voucher->cancelled_at ),
			'source'               => $voucher->source->value,
		);
	}

	/**
	 * @param array<string, mixed> $row Řádek z databáze.
	 */
	private static function from_row( array $row ): Voucher {
		$order = null;
		if ( null !== $row['order_item_id'] && (int) $row['order_item_id'] > 0 ) {
			$order = new OrderLink( (int) $row['order_id'], (int) $row['order_item_id'], (int) $row['item_index'] );
		}
		return new Voucher(
			(int) $row['id'],
			VoucherCode::from_string( (string) $row['code'] ),
			VoucherType::from( (string) $row['type'] ),
			(int) $row['entries_total'],
			VoucherStatus::from( (string) $row['status'] ),
			DateFormat::required( $row['issued_at'] ),
			CalendarDate::from_string( substr( (string) $row['expires_on'], 0, 10 ) ),
			ServiceSnapshot::of( (string) $row['service_name'], (string) $row['service_variant'] ),
			Recipient::from_input( (string) $row['recipient'] ),
			Money::of( (int) $row['amount_minor'], (string) $row['currency'] ),
			VoucherSource::from( (string) $row['source'] ),
			$order,
			(int) $row['product_id'],
			(int) $row['variation_id'],
			null === $row['template_revision_id'] ? null : (int) $row['template_revision_id'],
			DateFormat::from_sql( $row['cancelled_at'] ),
		);
	}
}

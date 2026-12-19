<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Port\DuplicateCode;
use Vvoleman\Vouchers\Application\Port\DuplicateOrderItem;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Domain\Code\VoucherCode;
use Vvoleman\Vouchers\Domain\Voucher;

final class InMemoryVoucherRepository implements VoucherRepository {

	/** @var array<int, Voucher> */
	public array $rows = array();

	public int $locks = 0;

	public function find( int $id ): ?Voucher {
		return $this->rows[ $id ] ?? null;
	}

	public function find_by_code( VoucherCode $code ): ?Voucher {
		foreach ( $this->rows as $voucher ) {
			if ( $voucher->code->equals( $code ) ) {
				return $voucher;
			}
		}
		return null;
	}

	public function lock( int $id ): ?Voucher {
		++$this->locks;
		return $this->find( $id );
	}

	public function for_order( int $order_id ): array {
		return array_values( array_filter( $this->rows, static fn( Voucher $v ): bool => $v->order?->order_id === $order_id ) );
	}

	public function find_by_order_item( int $order_item_id, int $item_index ): ?Voucher {
		foreach ( $this->rows as $voucher ) {
			if ( $voucher->order?->order_item_id === $order_item_id && $voucher->order->item_index === $item_index ) {
				return $voucher;
			}
		}
		return null;
	}

	public function add( Voucher $voucher ): Voucher {
		if ( null !== $this->find_by_code( $voucher->code ) ) {
			throw new DuplicateCode();
		}
		if ( null !== $voucher->order && null !== $this->find_by_order_item( $voucher->order->order_item_id, $voucher->order->item_index ) ) {
			throw new DuplicateOrderItem();
		}
		$voucher                  = $voucher->with_id( count( $this->rows ) + 1 );
		$this->rows[ $voucher->id ] = $voucher;
		return $voucher;
	}

	public function save( Voucher $voucher ): void {
		$this->rows[ (int) $voucher->id ] = $voucher;
	}
}

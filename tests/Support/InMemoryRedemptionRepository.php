<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use DateTimeImmutable;
use Vvoleman\Vouchers\Application\Port\DuplicateIdempotencyKey;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Domain\EntryBalance;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\Voucher;

final class InMemoryRedemptionRepository implements RedemptionRepository {

	/** @var array<int, Redemption> */
	public array $rows = array();

	public function find( int $id ): ?Redemption {
		return $this->rows[ $id ] ?? null;
	}

	public function find_by_key( string $idempotency_key ): ?Redemption {
		foreach ( $this->rows as $redemption ) {
			if ( $redemption->idempotency_key === $idempotency_key ) {
				return $redemption;
			}
		}
		return null;
	}

	public function balance( Voucher $voucher ): EntryBalance {
		$consumed = 0;
		$held     = 0;
		foreach ( $this->for_voucher( (int) $voucher->id ) as $redemption ) {
			match ( $redemption->state ) {
				RedemptionState::Consumed => $consumed += $redemption->entries,
				RedemptionState::Held     => $held     += $redemption->entries,
				default                   => null,
			};
		}
		return new EntryBalance( $voucher->entries_total, $consumed, $held );
	}

	public function for_voucher( int $voucher_id ): array {
		$rows = array_values( array_filter( $this->rows, static fn( Redemption $r ): bool => $r->voucher_id === $voucher_id ) );
		return array_reverse( $rows );
	}

	public function expired_holds( DateTimeImmutable $now, int $limit ): array {
		$rows = array_values( array_filter( $this->rows, static fn( Redemption $r ): bool => $r->is_expired_hold( $now ) ) );
		return array_slice( $rows, 0, $limit );
	}

	public function add( Redemption $redemption ): Redemption {
		if ( null !== $redemption->idempotency_key && null !== $this->find_by_key( $redemption->idempotency_key ) ) {
			throw new DuplicateIdempotencyKey();
		}
		$redemption                     = $redemption->with_id( count( $this->rows ) + 1 );
		$this->rows[ (int) $redemption->id ] = $redemption;
		return $redemption;
	}

	public function save( Redemption $redemption ): void {
		$this->rows[ (int) $redemption->id ] = $redemption;
	}
}

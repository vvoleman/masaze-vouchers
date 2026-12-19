<?php
/**
 * Najde poukaz podle kódu nebo ID a zamkne ho pro změnu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Domain\Code\VoucherCode;
use Vvoleman\Vouchers\Domain\Exception\VoucherNotFound;
use Vvoleman\Vouchers\Domain\Voucher;

final readonly class VoucherLocator {

	public function __construct( private VoucherRepository $vouchers ) {}

	/**
	 * @param string $code Kód, jak ho zadal člověk nebo rozšíření.
	 * @throws VoucherNotFound Když poukaz neexistuje.
	 */
	public function by_code( string $code ): Voucher {
		return $this->vouchers->find_by_code( VoucherCode::from_input( $code ) ) ?? throw VoucherNotFound::create();
	}

	/**
	 * Uvnitř transakce: zamkne řádek a vrátí čerstvou verzi poukazu.
	 *
	 * @param int $id ID poukazu.
	 * @throws VoucherNotFound Když poukaz neexistuje.
	 */
	public function lock( int $id ): Voucher {
		return $this->vouchers->lock( $id ) ?? throw VoucherNotFound::create();
	}

	/**
	 * @param string $code Kód.
	 * @throws VoucherNotFound Když poukaz neexistuje.
	 */
	public function lock_by_code( string $code ): Voucher {
		return $this->lock( (int) $this->by_code( $code )->id );
	}
}

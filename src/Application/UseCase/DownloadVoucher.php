<?php
/**
 * PDF poukazu ke stažení z administrace. Každé stažení se zapíše do historie.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use Vvoleman\Vouchers\Application\ChangeSet;
use Vvoleman\Vouchers\Application\Document\PdfFile;
use Vvoleman\Vouchers\Application\Document\VoucherDocuments;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Domain\Exception\VoucherNotFound;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\Voucher;

final readonly class DownloadVoucher {

	public function __construct(
		private UnitOfWork $work,
		private VoucherRepository $vouchers,
		private VoucherDocuments $documents,
	) {}

	/**
	 * @param list<int>         $voucher_ids Poukazy (jeden soubor za každý).
	 * @param RedemptionContext $context     Kdo stahuje.
	 * @return list<PdfFile>
	 * @throws VoucherNotFound Když některý poukaz neexistuje.
	 */
	public function handle( array $voucher_ids, RedemptionContext $context ): array {
		$vouchers = array_map( fn( int $id ): Voucher => $this->vouchers->find( $id ) ?? throw VoucherNotFound::create(), $voucher_ids );
		$files    = array_map( $this->documents->pdf( ... ), $vouchers );
		$this->work->run(
			static function ( ChangeSet $changes ) use ( $vouchers, $context ): void {
				foreach ( $vouchers as $voucher ) {
					$changes->record( EventType::PdfDownloaded, $voucher, null, $context );
				}
			}
		);
		return $files;
	}
}

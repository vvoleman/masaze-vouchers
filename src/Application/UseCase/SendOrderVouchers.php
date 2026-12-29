<?php
/**
 * Pošle platné poukazy objednávky e-mailem (každý jako samostatné PDF) a zapíše to do historie.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use Vvoleman\Vouchers\Application\ChangeSet;
use Vvoleman\Vouchers\Application\Document\VoucherDocuments;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\HistoryEntry;
use Vvoleman\Vouchers\Application\Port\EventLog;
use Vvoleman\Vouchers\Application\Port\VoucherMailer;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Application\Withdrawal\WithdrawalPlanner;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\Exception\VoucherNotFound;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherStatus;

final readonly class SendOrderVouchers {

	public function __construct(
		private UnitOfWork $work,
		private VoucherRepository $vouchers,
		private VoucherDocuments $documents,
		private VoucherMailer $mailer,
		private WithdrawalPlanner $withdrawals,
		private EventLog $log,
	) {}

	/**
	 * @param int      $order_id Objednávka.
	 * @param bool     $to_shop  Poslat obchodu k tisku.
	 * @param int|null $user_id  Kdo odeslání spustil (null = automaticky).
	 * @return int|null Počet odeslaných poukazů; 0 = objednávka žádné platné nemá; null = odeslání selhalo.
	 */
	public function handle( int $order_id, bool $to_shop = false, ?int $user_id = null ): ?int {
		return $this->deliver( $order_id, $this->sendable( $order_id ), $to_shop, $user_id );
	}

	/**
	 * Má objednávka platný poukaz, který ještě nikomu neodešel?
	 *
	 * @param int $order_id Objednávka.
	 */
	public function has_unsent( int $order_id ): bool {
		foreach ( $this->sendable( $order_id ) as $voucher ) {
			$emailed = array_filter( $this->log->for_voucher( (int) $voucher->id ), static fn( HistoryEntry $e ): bool => EventType::Emailed === $e->type );
			if ( array() === $emailed ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param int $order_id Objednávka.
	 * @return list<Voucher>
	 */
	private function sendable( int $order_id ): array {
		return array_values( array_filter( $this->vouchers->for_order( $order_id ), $this->is_sendable( ... ) ) );
	}

	/**
	 * Zrušený poukaz ani poukaz zablokovaný kvůli odstoupení od smlouvy se neposílá.
	 *
	 * @param Voucher $voucher Poukaz.
	 */
	private function is_sendable( Voucher $voucher ): bool {
		return VoucherStatus::Active === $voucher->status && array() === $this->withdrawals->usage( $voucher )->blocks;
	}

	/**
	 * Pošle znovu jeden poukaz zákazníkovi jeho objednávky.
	 *
	 * @param int      $voucher_id Poukaz.
	 * @param int|null $user_id    Kdo odeslání spustil.
	 * @return int|null 1 = odesláno; 0 = poukaz je zrušený, zablokovaný nebo nemá objednávku; null = odeslání selhalo.
	 * @throws VoucherNotFound Když poukaz neexistuje.
	 */
	public function resend( int $voucher_id, ?int $user_id ): ?int {
		$voucher = $this->vouchers->find( $voucher_id ) ?? throw VoucherNotFound::create();
		if ( null === $voucher->order || ! $this->is_sendable( $voucher ) ) {
			return 0;
		}
		return $this->deliver( $voucher->order->order_id, array( $voucher ), false, $user_id );
	}

	/**
	 * @param int           $order_id Objednávka.
	 * @param list<Voucher> $vouchers Poukazy k odeslání.
	 * @param bool          $to_shop  Poslat obchodu k tisku.
	 * @param int|null      $user_id  Kdo odeslání spustil.
	 */
	private function deliver( int $order_id, array $vouchers, bool $to_shop, ?int $user_id ): ?int {
		if ( array() === $vouchers ) {
			return 0;
		}
		$files     = array_map( $this->documents->pdf( ... ), $vouchers );
		$recipient = $this->mailer->send( $order_id, $vouchers, $files, $to_shop );
		if ( '' === $recipient ) {
			return null;
		}
		$context = new RedemptionContext( Channel::system(), reference: 'order:' . $order_id, user_id: $user_id, note: mb_substr( ( $to_shop ? 'Shop: ' : '' ) . $recipient, 0, 255 ) );
		$this->work->run(
			static function ( ChangeSet $changes ) use ( $vouchers, $context ): void {
				foreach ( $vouchers as $voucher ) {
					$changes->record( EventType::Emailed, $voucher, null, $context );
				}
			}
		);
		return count( $vouchers );
	}
}

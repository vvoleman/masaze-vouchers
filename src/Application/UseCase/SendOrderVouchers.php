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
use Vvoleman\Vouchers\Application\Port\VoucherMailer;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherStatus;

final readonly class SendOrderVouchers {

	public function __construct(
		private UnitOfWork $work,
		private VoucherRepository $vouchers,
		private VoucherDocuments $documents,
		private VoucherMailer $mailer,
	) {}

	/**
	 * @param int      $order_id Objednávka.
	 * @param bool     $to_shop  Poslat obchodu k tisku.
	 * @param int|null $user_id  Kdo odeslání spustil (null = automaticky).
	 * @return int|null Počet odeslaných poukazů; 0 = objednávka žádné platné nemá; null = odeslání selhalo.
	 */
	public function handle( int $order_id, bool $to_shop = false, ?int $user_id = null ): ?int {
		$vouchers = array_values( array_filter( $this->vouchers->for_order( $order_id ), static fn( Voucher $v ): bool => VoucherStatus::Active === $v->status ) );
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

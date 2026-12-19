<?php
/**
 * Veřejné PHP API pluginu pro šablonu webu a rozšíření (např. budoucí napojení na rezervace).
 * Dostupné přes vvoleman_vouchers(). Metody tohoto rozhraní jsou stabilní, ostatní třídy interní.
 *
 * API nekontroluje přihlášení ani oprávnění: to musí udělat vstupní bod (handler administrace,
 * webhook rozšíření). Stav poukazu jde měnit jen tudy, takže zámky, přechody stavů
 * a idempotence platí pro každého volajícího.
 *
 * Chyby jsou výjimky z Vvoleman\Vouchers\Domain\Exception (VoucherNotFound, NotEnoughEntries,
 * VoucherExpired, VoucherCancelled, IdempotencyConflict, InvalidTransition, InvalidValue, InvalidCode).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Api;

use DateTimeImmutable;
use Vvoleman\Vouchers\Application\RedemptionView;
use Vvoleman\Vouchers\Application\UseCase\ChangeRedemption;
use Vvoleman\Vouchers\Application\UseCase\LookupVoucher;
use Vvoleman\Vouchers\Application\UseCase\TakeEntries;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Domain\RedemptionContext;

final readonly class VoucherApi {

	public function __construct(
		private LookupVoucher $lookup,
		private TakeEntries $take,
		private ChangeRedemption $change,
	) {}

	/**
	 * Stav, typ, vstupy, platnost a služba poukazu.
	 *
	 * @param string $code Kód (toleruje malá písmena, mezery a chybějící oddělovače).
	 */
	public function lookup( string $code ): VoucherView {
		return $this->lookup->handle( $code );
	}

	/**
	 * Přímé čerpání (recepce, import).
	 *
	 * @param string            $code    Kód.
	 * @param int               $entries Počet vstupů.
	 * @param RedemptionContext $context Kanál, reference, idempotentní klíč (povinný), uživatel, poznámka.
	 */
	public function consume( string $code, int $entries, RedemptionContext $context ): RedemptionView {
		return $this->take->consume( $code, $entries, $context );
	}

	/**
	 * Zablokuje vstupy pro rezervaci.
	 *
	 * @param string            $code    Kód.
	 * @param int               $entries Počet vstupů.
	 * @param DateTimeImmutable $until   Do kdy blokace platí; pak ji plugin uvolní sám.
	 * @param RedemptionContext $context Kontext s idempotentním klíčem.
	 */
	public function hold( string $code, int $entries, DateTimeImmutable $until, RedemptionContext $context ): RedemptionView {
		return $this->take->hold( $code, $entries, $until, $context );
	}

	/**
	 * @param int               $hold_id ID blokace.
	 * @param DateTimeImmutable $until   Nový konec.
	 * @param RedemptionContext $context Kontext.
	 */
	public function extend_hold( int $hold_id, DateTimeImmutable $until, RedemptionContext $context ): RedemptionView {
		return $this->change->extend_hold( $hold_id, $until, $context );
	}

	/**
	 * Načerpá zablokované vstupy (funguje i po vypršení platnosti poukazu).
	 *
	 * @param int               $hold_id ID blokace.
	 * @param RedemptionContext $context Kontext.
	 */
	public function consume_hold( int $hold_id, RedemptionContext $context ): RedemptionView {
		return $this->change->consume_hold( $hold_id, $context );
	}

	/**
	 * @param int               $hold_id ID blokace.
	 * @param RedemptionContext $context Kontext.
	 */
	public function release( int $hold_id, RedemptionContext $context ): RedemptionView {
		return $this->change->release( $hold_id, $context );
	}

	/**
	 * Storno načerpání; důvod v poznámce kontextu je povinný.
	 *
	 * @param int               $redemption_id ID čerpání.
	 * @param RedemptionContext $context       Kontext s důvodem.
	 */
	public function revert( int $redemption_id, RedemptionContext $context ): RedemptionView {
		return $this->change->revert( $redemption_id, $context );
	}
}

<?php
/**
 * Poukaz nebo permanentka. Dárkový poukaz je permanentka s jedním vstupem,
 * takže oba typy mají stejné stavy i pravidla čerpání.
 *
 * Nemění se na místě: úprava vrací novou instanci (snáz se testuje a nehrozí,
 * že se změna propíše dřív, než ji repozitář uloží).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use DateTimeImmutable;
use Vvoleman\Vouchers\Domain\Code\VoucherCode;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\Exception\NotEnoughEntries;
use Vvoleman\Vouchers\Domain\Exception\VoucherCancelled;
use Vvoleman\Vouchers\Domain\Exception\VoucherExpired;

final readonly class Voucher {

	public const MAX_ENTRIES = 999;

	/**
	 * @param int|null               $id                   ID v databázi, null před uložením.
	 * @param VoucherCode            $code                 Kód.
	 * @param VoucherType            $type                 Typ.
	 * @param int                    $entries_total        Počet vstupů celkem.
	 * @param VoucherStatus          $status               Uložený stav.
	 * @param DateTimeImmutable      $issued_at            Vystaveno (UTC).
	 * @param CalendarDate           $expires_on           Poslední den platnosti.
	 * @param ServiceSnapshot        $service              Služba.
	 * @param Recipient              $recipient            Pro koho.
	 * @param Money                  $amount               Zaplacená cena kusu.
	 * @param VoucherSource          $source               Původ.
	 * @param OrderLink|null         $order                Vazba na objednávku.
	 * @param int                    $product_id           Produkt.
	 * @param int                    $variation_id         Varianta (0 = žádná).
	 * @param int|null               $template_revision_id Revize šablony pro PDF.
	 * @param DateTimeImmutable|null $cancelled_at         Zrušeno (UTC).
	 */
	public function __construct(
		public ?int $id,
		public VoucherCode $code,
		public VoucherType $type,
		public int $entries_total,
		public VoucherStatus $status,
		public DateTimeImmutable $issued_at,
		public CalendarDate $expires_on,
		public ServiceSnapshot $service,
		public Recipient $recipient,
		public Money $amount,
		public VoucherSource $source,
		public ?OrderLink $order = null,
		public int $product_id = 0,
		public int $variation_id = 0,
		public ?int $template_revision_id = null,
		public ?DateTimeImmutable $cancelled_at = null,
	) {
		if ( $entries_total < 1 || $entries_total > self::MAX_ENTRIES ) {
			throw InvalidValue::because( 'A voucher has 1 to 999 entries.' );
		}
		if ( VoucherType::Voucher === $type && 1 !== $entries_total ) {
			throw InvalidValue::because( 'A gift voucher has exactly one entry.' );
		}
		if ( $product_id < 0 || $variation_id < 0 ) {
			throw InvalidValue::because( 'Product IDs cannot be negative.' );
		}
	}

	/**
	 * Stav, jak ho vidí obsluha.
	 *
	 * @param EntryBalance $balance Bilance vstupů.
	 * @param CalendarDate $today   Dnešek v časovém pásmu webu.
	 */
	public function state( EntryBalance $balance, CalendarDate $today ): VoucherState {
		return match ( true ) {
			VoucherStatus::Cancelled === $this->status => VoucherState::Cancelled,
			0 === $balance->remaining                  => VoucherState::Exhausted,
			$this->is_expired( $today )                => VoucherState::Expired,
			default                                    => VoucherState::Valid,
		};
	}

	public function is_expired( CalendarDate $today ): bool {
		return $today->is_after( $this->expires_on );
	}

	/**
	 * Jde načerpat nebo zablokovat daný počet vstupů?
	 *
	 * @param EntryBalance $balance Bilance vstupů.
	 * @param int          $entries Počet vstupů.
	 * @param CalendarDate $today   Dnešek.
	 * @throws VoucherCancelled|VoucherExpired|NotEnoughEntries|InvalidValue Když ne.
	 */
	public function assert_can_take( EntryBalance $balance, int $entries, CalendarDate $today ): void {
		if ( $entries < 1 ) {
			throw InvalidValue::because( 'At least one entry is needed.' );
		}
		$this->assert_not_cancelled();
		if ( $this->is_expired( $today ) ) {
			throw VoucherExpired::create();
		}
		if ( $entries > $balance->remaining ) {
			throw NotEnoughEntries::of( $balance->remaining, $entries );
		}
	}

	/**
	 * Zablokované vstupy jde načerpat i po vypršení platnosti, ale ne u zrušeného poukazu.
	 *
	 * @throws VoucherCancelled Když je poukaz zrušený.
	 */
	public function assert_not_cancelled(): void {
		if ( VoucherStatus::Cancelled === $this->status ) {
			throw VoucherCancelled::create();
		}
	}

	/**
	 * @param DateTimeImmutable $at Kdy.
	 */
	public function cancel( DateTimeImmutable $at ): self {
		if ( VoucherStatus::Cancelled === $this->status ) {
			return $this;
		}
		return $this->copy( status: VoucherStatus::Cancelled, cancelled_at: $at );
	}

	public function with_id( int $id ): self {
		return $this->copy( id: $id );
	}

	public function with_code( VoucherCode $code ): self {
		return $this->copy( code: $code );
	}

	/**
	 * Úprava údajů v administraci. Vrací upravený poukaz a seznam skutečných změn pro historii.
	 *
	 * @param VoucherEdit $edit Požadované hodnoty.
	 * @return array{0: self, 1: list<VoucherChange>}
	 */
	public function edit( VoucherEdit $edit ): array {
		$changes = array();
		if ( null !== $edit->recipient && $edit->recipient->name !== $this->recipient->name ) {
			$changes[] = new VoucherChange( VoucherChange::RECIPIENT, $this->recipient->name, $edit->recipient->name );
		}
		if ( null !== $edit->expires_on && $edit->expires_on->iso !== $this->expires_on->iso ) {
			$changes[] = new VoucherChange( VoucherChange::EXPIRES_ON, $this->expires_on->iso, $edit->expires_on->iso );
		}
		if ( null !== $edit->service ) {
			if ( $edit->service->name !== $this->service->name ) {
				$changes[] = new VoucherChange( VoucherChange::SERVICE_NAME, $this->service->name, $edit->service->name );
			}
			if ( $edit->service->variant !== $this->service->variant ) {
				$changes[] = new VoucherChange( VoucherChange::SERVICE_VARIANT, $this->service->variant, $edit->service->variant );
			}
		}
		if ( array() === $changes ) {
			return array( $this, array() );
		}
		$edited = $this->copy(
			recipient: $edit->recipient ?? $this->recipient,
			expires_on: $edit->expires_on ?? $this->expires_on,
			service: $edit->service ?? $this->service,
		);
		return array( $edited, $changes );
	}

	/**
	 * Kopie se změněnými hodnotami (readonly třída v PHP 8.2 nejde klonovat se změnou).
	 *
	 * @param int|null               $id           Nové ID.
	 * @param VoucherCode|null       $code         Nový kód.
	 * @param VoucherStatus|null     $status       Nový stav.
	 * @param CalendarDate|null      $expires_on   Nová platnost.
	 * @param ServiceSnapshot|null   $service      Nová služba.
	 * @param Recipient|null         $recipient    Nový obdarovaný.
	 * @param DateTimeImmutable|null $cancelled_at Čas zrušení.
	 */
	private function copy(
		?int $id = null,
		?VoucherCode $code = null,
		?VoucherStatus $status = null,
		?CalendarDate $expires_on = null,
		?ServiceSnapshot $service = null,
		?Recipient $recipient = null,
		?DateTimeImmutable $cancelled_at = null,
	): self {
		return new self(
			$id ?? $this->id,
			$code ?? $this->code,
			$this->type,
			$this->entries_total,
			$status ?? $this->status,
			$this->issued_at,
			$expires_on ?? $this->expires_on,
			$service ?? $this->service,
			$recipient ?? $this->recipient,
			$this->amount,
			$this->source,
			$this->order,
			$this->product_id,
			$this->variation_id,
			$this->template_revision_id,
			$cancelled_at ?? $this->cancelled_at,
		);
	}
}

<?php
/**
 * Jeden záznam čerpání: načerpané nebo zablokované vstupy poukazu.
 *
 * Každé čerpání permanentky je samostatný záznam. Blokace (held) drží vstupy pro rezervaci,
 * dokud se nenačerpá, neuvolní nebo nevyprší. Blokace kvůli odstoupení od smlouvy nemá konec:
 * nevyprší sama a nejde načerpat, jen uvolnit.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use DateTimeImmutable;
use Vvoleman\Vouchers\Domain\Exception\InvalidTransition;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class Redemption {

	/**
	 * @param int|null               $id              ID v databázi.
	 * @param int                    $voucher_id      Poukaz.
	 * @param int                    $entries         Počet vstupů.
	 * @param RedemptionState        $state           Stav.
	 * @param Channel                $channel         Kanál.
	 * @param string                 $reference       Odkaz na cizí záznam.
	 * @param string|null            $idempotency_key Klíč operace, která záznam vytvořila.
	 * @param DateTimeImmutable|null $held_until      Do kdy platí blokace (UTC), null = bez konce.
	 * @param int|null               $user_id         Kdo záznam vytvořil.
	 * @param string                 $note            Poznámka.
	 * @param DateTimeImmutable      $created_at      Vytvořeno (UTC).
	 * @param DateTimeImmutable      $updated_at      Naposledy změněno (UTC).
	 */
	public function __construct(
		public ?int $id,
		public int $voucher_id,
		public int $entries,
		public RedemptionState $state,
		public Channel $channel,
		public string $reference,
		public ?string $idempotency_key,
		public ?DateTimeImmutable $held_until,
		public ?int $user_id,
		public string $note,
		public DateTimeImmutable $created_at,
		public DateTimeImmutable $updated_at,
	) {
		if ( $entries < 1 || $entries > Voucher::MAX_ENTRIES ) {
			throw InvalidValue::because( 'A redemption covers 1 to 999 entries.' );
		}
	}

	/**
	 * @param int               $voucher_id ID poukazu.
	 * @param int               $entries    Počet vstupů.
	 * @param RedemptionContext $context    Kontext.
	 * @param DateTimeImmutable $now        Teď.
	 */
	public static function consume( int $voucher_id, int $entries, RedemptionContext $context, DateTimeImmutable $now ): self {
		return new self( null, $voucher_id, $entries, RedemptionState::Consumed, $context->channel, $context->reference, $context->idempotency_key, null, $context->user_id, $context->note, $now, $now );
	}

	/**
	 * @param int               $voucher_id ID poukazu.
	 * @param int               $entries    Počet vstupů.
	 * @param DateTimeImmutable $until      Do kdy blokace platí.
	 * @param RedemptionContext $context    Kontext.
	 * @param DateTimeImmutable $now        Teď.
	 * @throws InvalidValue Když blokace končí v minulosti.
	 */
	public static function hold( int $voucher_id, int $entries, DateTimeImmutable $until, RedemptionContext $context, DateTimeImmutable $now ): self {
		if ( $until <= $now ) {
			throw InvalidValue::because( 'A hold must end in the future.' );
		}
		return new self( null, $voucher_id, $entries, RedemptionState::Held, $context->channel, $context->reference, $context->idempotency_key, $until, $context->user_id, $context->note, $now, $now );
	}

	/**
	 * Blokace kvůli odstoupení od smlouvy, bez konce platnosti.
	 *
	 * @param int               $voucher_id ID poukazu.
	 * @param int               $entries    Počet vstupů.
	 * @param RedemptionContext $context    Kontext s odkazem na žádost.
	 * @param DateTimeImmutable $now        Teď.
	 */
	public static function block( int $voucher_id, int $entries, RedemptionContext $context, DateTimeImmutable $now ): self {
		return new self( null, $voucher_id, $entries, RedemptionState::Held, Channel::withdrawal(), $context->reference, null, null, $context->user_id, $context->note, $now, $now );
	}

	/**
	 * Drží vstupy kvůli odstoupení od smlouvy?
	 */
	public function is_block(): bool {
		return RedemptionState::Held === $this->state && $this->is_from_withdrawal();
	}

	public function is_from_withdrawal(): bool {
		return Channel::WITHDRAWAL === $this->channel->name;
	}

	public function with_id( int $id ): self {
		return $this->copy( $this->state, $this->held_until, $this->updated_at, $id );
	}

	/**
	 * Přechod do jiného stavu. Přechod do stavu, ve kterém záznam už je, nic nemění (idempotence).
	 *
	 * @param RedemptionState   $target Cílový stav.
	 * @param DateTimeImmutable $now    Teď.
	 * @throws InvalidTransition Když přechod nejde.
	 */
	public function transition( RedemptionState $target, DateTimeImmutable $now ): self {
		if ( $this->state === $target ) {
			return $this;
		}
		if ( ! $this->state->can_become( $target ) || ( $this->is_block() && RedemptionState::Released !== $target ) ) {
			throw InvalidTransition::from( $this->state->value, $target->value );
		}
		return $this->copy( $target, $this->held_until, $now );
	}

	/**
	 * Posune konec blokace (přesunutí rezervace).
	 *
	 * @param DateTimeImmutable $until Nový konec.
	 * @param DateTimeImmutable $now   Teď.
	 * @throws InvalidTransition|InvalidValue Když záznam není blokace nebo konec je v minulosti.
	 */
	public function extend( DateTimeImmutable $until, DateTimeImmutable $now ): self {
		if ( RedemptionState::Held !== $this->state || $this->is_block() ) {
			throw InvalidTransition::from( $this->state->value, RedemptionState::Held->value );
		}
		if ( $until <= $now ) {
			throw InvalidValue::because( 'A hold must end in the future.' );
		}
		return $this->copy( RedemptionState::Held, $until, $now );
	}

	/**
	 * Vznikl záznam jako blokace (i když už je načerpaný nebo uvolněný)?
	 */
	public function started_as_hold(): bool {
		return null !== $this->held_until;
	}

	public function is_expired_hold( DateTimeImmutable $now ): bool {
		return RedemptionState::Held === $this->state && null !== $this->held_until && $this->held_until <= $now;
	}

	/**
	 * Odpovídá nové volání se stejným klíčem tomuto záznamu? Jinak jde o konflikt klíče.
	 *
	 * @param int  $voucher_id ID poukazu.
	 * @param int  $entries    Počet vstupů.
	 * @param bool $as_hold    Vytváří operace blokaci (jinak přímé čerpání)?
	 */
	public function matches_request( int $voucher_id, int $entries, bool $as_hold ): bool {
		return $this->voucher_id === $voucher_id && $this->entries === $entries && $this->started_as_hold() === $as_hold;
	}

	/**
	 * @param RedemptionState        $state      Stav.
	 * @param DateTimeImmutable|null $held_until Konec blokace.
	 * @param DateTimeImmutable      $updated_at Změněno.
	 * @param int|null               $id         ID.
	 */
	private function copy( RedemptionState $state, ?DateTimeImmutable $held_until, DateTimeImmutable $updated_at, ?int $id = null ): self {
		return new self( $id ?? $this->id, $this->voucher_id, $this->entries, $state, $this->channel, $this->reference, $this->idempotency_key, $held_until, $this->user_id, $this->note, $this->created_at, $updated_at );
	}
}

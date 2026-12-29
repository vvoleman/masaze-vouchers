<?php
/**
 * Údaje záznamu čerpání nebo blokace pro okolní kód.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Redemption;
use Vvoleman\Vouchers\Domain\RedemptionState;

final readonly class RedemptionView {

	/**
	 * @param int         $id         ID.
	 * @param int         $voucher_id Poukaz.
	 * @param int         $entries    Počet vstupů.
	 * @param string      $state      held | consumed | released | reverted.
	 * @param string      $channel    Kanál.
	 * @param string      $reference  Odkaz na cizí záznam.
	 * @param string|null $held_until Konec blokace (ISO 8601, UTC).
	 * @param int|null    $user_id    Kdo.
	 * @param string      $note       Poznámka.
	 * @param string      $created_at Vytvořeno (ISO 8601, UTC).
	 * @param string      $updated_at Změněno (ISO 8601, UTC).
	 */
	public function __construct(
		public int $id,
		public int $voucher_id,
		public int $entries,
		public string $state,
		public string $channel,
		public string $reference,
		public ?string $held_until,
		public ?int $user_id,
		public string $note,
		public string $created_at,
		public string $updated_at,
	) {}

	/**
	 * Drží vstupy kvůli odstoupení od smlouvy?
	 */
	public function is_block(): bool {
		return RedemptionState::Held->value === $this->state && Channel::WITHDRAWAL === $this->channel;
	}

	public static function of( Redemption $redemption ): self {
		return new self(
			(int) $redemption->id,
			$redemption->voucher_id,
			$redemption->entries,
			$redemption->state->value,
			$redemption->channel->name,
			$redemption->reference,
			$redemption->held_until?->format( DATE_ATOM ),
			$redemption->user_id,
			$redemption->note,
			$redemption->created_at->format( DATE_ATOM ),
			$redemption->updated_at->format( DATE_ATOM ),
		);
	}
}

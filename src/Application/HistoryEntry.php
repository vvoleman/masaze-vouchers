<?php
/**
 * Záznam historie poukazu: co se stalo, kdo, kdy, odkud a s jakými daty.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

use DateTimeImmutable;

final readonly class HistoryEntry {

	/**
	 * @param int                  $voucher_id    ID poukazu.
	 * @param EventType            $type          Druh.
	 * @param DateTimeImmutable    $created_at    Kdy (UTC).
	 * @param int|null             $user_id       Kdo.
	 * @param string               $channel       Kanál.
	 * @param string               $reference     Odkaz na cizí záznam.
	 * @param string               $note          Poznámka nebo důvod.
	 * @param array<string, mixed> $data          Podrobnosti (např. změny polí, ID čerpání).
	 * @param int|null             $redemption_id Související čerpání.
	 */
	public function __construct(
		public int $voucher_id,
		public EventType $type,
		public DateTimeImmutable $created_at,
		public ?int $user_id = null,
		public string $channel = '',
		public string $reference = '',
		public string $note = '',
		public array $data = array(),
		public ?int $redemption_id = null,
	) {}
}

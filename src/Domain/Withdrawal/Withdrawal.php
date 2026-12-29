<?php
/**
 * Žádost zákazníka o odstoupení od smlouvy: kolik kusů které položky objednávky vrací.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Withdrawal;

final readonly class Withdrawal {

	private const REFERENCE = 'withdrawal:';

	/**
	 * @param int              $id     ID žádosti.
	 * @param WithdrawalStatus $status Stav.
	 * @param array<int, int>  $units  ID položky objednávky => počet vrácených kusů.
	 */
	public function __construct( public int $id, public WithdrawalStatus $status, public array $units ) {}

	/**
	 * Odkaz na žádost v záznamech blokací a v historii poukazu.
	 */
	public function reference(): string {
		return self::REFERENCE . $this->id;
	}
}

<?php
/**
 * Recepce smí hned po uplatnění vrátit své vlastní uplatnění (překlep, špatný poukaz).
 * Starší čerpání nebo čerpání někoho jiného vrací jen správce v detailu poukazu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application;

use DateTimeImmutable;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\RedemptionState;

final readonly class UndoWindow {

	/**
	 * @param Clock $clock   Hodiny.
	 * @param int   $seconds Jak dlouho po uplatnění jde vrátit.
	 */
	public function __construct( private Clock $clock, private int $seconds = 15 * 60 ) {}

	/**
	 * @param RedemptionView $redemption Čerpání.
	 * @param int            $user_id    Kdo chce vrátit.
	 */
	public function allows( RedemptionView $redemption, int $user_id ): bool {
		$age = $this->clock->now()->getTimestamp() - ( new DateTimeImmutable( $redemption->created_at ) )->getTimestamp();
		return RedemptionState::Consumed->value === $redemption->state
			&& Channel::RECEPTION === $redemption->channel
			&& $user_id > 0
			&& $redemption->user_id === $user_id
			&& $age >= 0
			&& $age <= $this->seconds;
	}
}

<?php
/**
 * Uvolní blokace, kterým vypršel čas (rezervace nikdy nepotvrdila čerpání).
 * Spouští ji pravidelná úloha Action Scheduleru.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\RedemptionContext;

final readonly class ReleaseExpiredHolds {

	public function __construct(
		private ChangeRedemption $change,
		private RedemptionRepository $redemptions,
		private Clock $clock,
	) {}

	/**
	 * @param int $limit Kolik blokací nejvýš za jedno spuštění.
	 * @return int Počet uvolněných.
	 */
	public function handle( int $limit = 100 ): int {
		$context  = new RedemptionContext( Channel::system(), note: 'Hold expired.' );
		$released = 0;
		foreach ( $this->redemptions->expired_holds( $this->clock->now(), $limit ) as $hold ) {
			$this->change->release( (int) $hold->id, $context );
			++$released;
		}
		return $released;
	}
}

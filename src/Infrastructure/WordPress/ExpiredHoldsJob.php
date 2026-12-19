<?php
/**
 * Pravidelná úloha Action Scheduleru, která uvolní prošlé blokace (každých 15 minut).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\WordPress;

use Vvoleman\Vouchers\Application\UseCase\ReleaseExpiredHolds;
use Vvoleman\Vouchers\Contracts\Hookable;

final readonly class ExpiredHoldsJob implements Hookable {

	public const HOOK     = 'vvoleman_vouchers/release_expired_holds';
	public const GROUP    = 'vvoleman-vouchers';
	public const INTERVAL = 15 * MINUTE_IN_SECONDS;

	public function __construct( private ReleaseExpiredHolds $release ) {}

	public function register(): void {
		add_action( self::HOOK, $this->run( ... ) );
		add_action( 'action_scheduler_init', $this->schedule( ... ) );
	}

	public function schedule(): void {
		if ( function_exists( 'as_has_scheduled_action' ) && ! as_has_scheduled_action( self::HOOK, array(), self::GROUP ) ) {
			as_schedule_recurring_action( time() + self::INTERVAL, self::INTERVAL, self::HOOK, array(), self::GROUP, true );
		}
	}

	public function run(): void {
		$this->release->handle();
	}

	public static function unschedule(): void {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::HOOK, array(), self::GROUP );
		}
	}
}

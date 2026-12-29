<?php
/**
 * Náhrady funkcí WordPressu a tříd vendidera, které potřebuje test napojení (testy běží bez WordPressu).
 */

declare(strict_types=1);

namespace Vendidero\OrderWithdrawalButton {
	class WithdrawalOrder {

		public function __construct( private int $order_id, private bool $verified = true ) {}

		public function get_parent_id(): int {
			return $this->order_id;
		}

		public function has_verified_email(): bool {
			return $this->verified;
		}

		public function is_guest(): bool {
			return true;
		}

		public function get_date_received(): ?object {
			return null;
		}
	}
}

namespace Vvoleman\Vouchers\Tests\Support {
	final class Hooks {

		/** @var array<string, callable> */
		public static array $actions = array();
	}
}

namespace Vvoleman\Vouchers\Integration\Vendidero {

	use Vvoleman\Vouchers\Tests\Support\Hooks;

	function add_action( string $hook, callable $callback ): void {
		Hooks::$actions[ $hook ] = $callback;
	}

	function get_current_user_id(): int {
		return 0;
	}

	function get_option( string $name, mixed $fallback ): mixed {
		return $fallback;
	}

	function __( string $text ): string {
		return $text;
	}
}

namespace Vvoleman\Vouchers\WooCommerce {

	use Vvoleman\Vouchers\Tests\Support\Hooks;

	function __( string $text ): string {
		return $text;
	}

	function do_action( string $hook, mixed ...$args ): void {
		if ( isset( Hooks::$actions[ $hook ] ) ) {
			( Hooks::$actions[ $hook ] )( $args[0] );
		}
	}

	function wc_get_order(): bool {
		return false;
	}
}

<?php

declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Port\Counter;

final class InMemoryCounter implements Counter {

	/** @var array<string, int> */
	public array $values = array();

	public function get( string $key ): int {
		return $this->values[ $key ] ?? 0;
	}

	public function increment( string $key, int $seconds ): int {
		$this->values[ $key ] = $this->get( $key ) + 1;
		return $this->values[ $key ];
	}
}

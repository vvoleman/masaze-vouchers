<?php
/**
 * Služba, která se napojuje na hooky WordPressu.
 *
 * @package AnnaLou\Vouchers
 */

declare(strict_types=1);

namespace AnnaLou\Vouchers\Contracts;

interface Hookable {

	public function register(): void;
}

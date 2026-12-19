<?php
/**
 * Služba, která se napojuje na hooky WordPressu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Contracts;

interface Hookable {

	public function register(): void;
}

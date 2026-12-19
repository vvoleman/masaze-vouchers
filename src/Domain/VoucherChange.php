<?php
/**
 * Jedna změněná hodnota poukazu (pro historii: pole, stará a nová hodnota).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

final readonly class VoucherChange {

	public const RECIPIENT       = 'recipient';
	public const EXPIRES_ON      = 'expires_on';
	public const SERVICE_NAME    = 'service_name';
	public const SERVICE_VARIANT = 'service_variant';

	public function __construct( public string $field, public string $before, public string $after ) {}
}

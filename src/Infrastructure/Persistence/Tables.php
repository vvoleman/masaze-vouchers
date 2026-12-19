<?php
/**
 * Názvy tabulek pluginu (bez prefixu webu).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

final class Tables {

	public const VOUCHERS    = 'vvoleman_vouchers';
	public const REDEMPTIONS = 'vvoleman_voucher_redemptions';
	public const EVENTS      = 'vvoleman_voucher_events';
	public const TEMPLATES   = 'vvoleman_voucher_templates';
	public const REVISIONS   = 'vvoleman_voucher_template_revisions';
}

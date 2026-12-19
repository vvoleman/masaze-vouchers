<?php
/**
 * Orientace stránky.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

enum Orientation: string {

	case Portrait  = 'portrait';
	case Landscape = 'landscape';
}

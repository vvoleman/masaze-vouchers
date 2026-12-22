<?php
/**
 * Svislé zarovnání textu v oblasti.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

enum VerticalAlign: string {

	case Top    = 'top';
	case Center = 'center';
	case Bottom = 'bottom';
}

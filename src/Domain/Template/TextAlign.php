<?php
/**
 * Zarovnání textu v rámečku.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

enum TextAlign: string {

	case Left   = 'left';
	case Center = 'center';
	case Right  = 'right';
}

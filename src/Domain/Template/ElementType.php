<?php
/**
 * Druh prvku na stránce šablony.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

enum ElementType: string {

	case Text  = 'text';
	case Image = 'image';
	case Qr    = 'qr';
}

<?php
/**
 * Jak zákazník zaplatil poukaz vystavený na recepci. Hodnota je ID platební metody
 * uložené v objednávce WooCommerce (převod = brána „bacs“).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

enum ManualPayment: string {

	case Cash     = 'cash';
	case Card     = 'card';
	case Transfer = 'bacs';
}

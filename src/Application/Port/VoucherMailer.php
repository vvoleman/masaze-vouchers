<?php
/**
 * Odeslání poukazů objednávky e-mailem s PDF v příloze.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Application\Document\PdfFile;
use Vvoleman\Vouchers\Domain\Voucher;

interface VoucherMailer {

	/**
	 * @param int           $order_id Objednávka.
	 * @param list<Voucher> $vouchers Poukazy.
	 * @param list<PdfFile> $files    PDF ve stejném pořadí.
	 * @param bool          $to_shop  Poslat obchodu k tisku místo zákazníkovi.
	 * @return string Komu se poslalo (adresa), prázdné = neodesláno (e-mail vypnutý nebo selhal).
	 */
	public function send( int $order_id, array $vouchers, array $files, bool $to_shop ): string;
}

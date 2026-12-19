<?php
/**
 * Úložiště poukazů.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

use Vvoleman\Vouchers\Domain\Code\VoucherCode;
use Vvoleman\Vouchers\Domain\Voucher;

interface VoucherRepository {

	public function find( int $id ): ?Voucher;

	public function find_by_code( VoucherCode $code ): ?Voucher;

	/**
	 * Načte poukaz a zamkne jeho řádek do konce transakce (SELECT ... FOR UPDATE).
	 * Všechny změny čerpání poukazu jdou přes tento zámek, takže dva současné
	 * požadavky nenačerpají víc vstupů, než zbývá.
	 *
	 * @param int $id ID poukazu.
	 */
	public function lock( int $id ): ?Voucher;

	/**
	 * Poukazy objednávky v pořadí vystavení.
	 *
	 * @param int $order_id Objednávka.
	 * @return list<Voucher>
	 */
	public function for_order( int $order_id ): array;

	/**
	 * Poukaz vystavený za daný kus položky objednávky.
	 *
	 * @param int $order_item_id ID položky.
	 * @param int $item_index    Pořadí kusu od 1.
	 */
	public function find_by_order_item( int $order_item_id, int $item_index ): ?Voucher;

	/**
	 * Uloží nový poukaz a vrátí ho s ID.
	 *
	 * @param Voucher $voucher Poukaz bez ID.
	 * @throws DuplicateCode Když kód už existuje (volající vygeneruje jiný).
	 * @throws DuplicateOrderItem Když za stejný kus objednávky už poukaz existuje.
	 */
	public function add( Voucher $voucher ): Voucher;

	public function save( Voucher $voucher ): void;
}

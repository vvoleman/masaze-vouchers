<?php
/**
 * Transakce nad Database. Tabulky pluginu jsou InnoDB, takže zámky řádků a rollback fungují.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

use Throwable;
use Vvoleman\Vouchers\Application\Port\Transaction;

final class DatabaseTransaction implements Transaction {

	private int $depth = 0;

	public function __construct( private readonly Database $db ) {}

	public function run( callable $work ): mixed {
		// Vnořené volání běží uvnitř vnější transakce.
		if ( $this->depth > 0 ) {
			return $work();
		}
		$this->db->execute( 'START TRANSACTION' );
		++$this->depth;
		try {
			$result = $work();
			$this->db->execute( 'COMMIT' );
			return $result;
		} catch ( Throwable $e ) {
			$this->db->execute( 'ROLLBACK' );
			throw $e;
		} finally {
			--$this->depth;
		}
	}
}

<?php
/**
 * Vložení porušilo unikátní index. `column` říká, který (podle názvu sloupce v chybě databáze).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\Persistence;

final class UniqueViolation extends DatabaseError {

	public function involves( string $column ): bool {
		return str_contains( $this->getMessage(), $column );
	}
}

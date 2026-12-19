<?php
/**
 * Hledání a filtr v seznamu poukazů. Null = bez omezení.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Query;

use DateTimeImmutable;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;
use Vvoleman\Vouchers\Domain\VoucherState;
use Vvoleman\Vouchers\Domain\VoucherType;

final readonly class VoucherFilter {

	public const MAX_PER_PAGE = 500;

	public string $search;

	/**
	 * @param string                 $search        Kód (i bez pomlček), jméno obdarovaného nebo číslo objednávky.
	 * @param VoucherType|null       $type          Typ.
	 * @param VoucherState|null      $state         Stav, jak ho vidí obsluha.
	 * @param DateTimeImmutable|null $issued_from   Vystaveno od (včetně, UTC).
	 * @param DateTimeImmutable|null $issued_before Vystaveno před (UTC).
	 * @param int                    $page          Stránka od 1.
	 * @param int                    $per_page      Počet na stránku.
	 * @param VoucherSort            $sort          Řazení.
	 * @param bool                   $descending    Sestupně.
	 */
	public function __construct(
		string $search = '',
		public ?VoucherType $type = null,
		public ?VoucherState $state = null,
		public ?DateTimeImmutable $issued_from = null,
		public ?DateTimeImmutable $issued_before = null,
		public int $page = 1,
		public int $per_page = 20,
		public VoucherSort $sort = VoucherSort::Issued,
		public bool $descending = true,
	) {
		if ( $page < 1 || $per_page < 1 || $per_page > self::MAX_PER_PAGE ) {
			throw InvalidValue::because( 'Invalid page.' );
		}
		$this->search = mb_substr( trim( (string) preg_replace( '/\s+/u', ' ', $search ) ), 0, 100 );
	}

	public function offset(): int {
		return ( $this->page - 1 ) * $this->per_page;
	}

	public function with_page( int $page ): self {
		return new self( $this->search, $this->type, $this->state, $this->issued_from, $this->issued_before, $page, $this->per_page, $this->sort, $this->descending );
	}
}

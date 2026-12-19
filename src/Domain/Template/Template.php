<?php
/**
 * Šablona poukazu: název, zapnutí a aktuální revize. Vzhled je v neměnných revizích,
 * takže už vystavený poukaz se vykreslí vždy stejně.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Template;

use DateTimeImmutable;
use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class Template {

	public const MAX_NAME = 190;

	/**
	 * @param int|null          $id          ID (null = ještě neuložená).
	 * @param string            $name        Název pro administraci.
	 * @param bool              $enabled     Nabízí se u produktů a pro nové poukazy.
	 * @param int|null          $revision_id Aktuální revize.
	 * @param DateTimeImmutable $updated_at  Poslední změna.
	 * @throws InvalidValue Když je název prázdný nebo dlouhý.
	 */
	public function __construct(
		public ?int $id,
		public string $name,
		public bool $enabled,
		public ?int $revision_id,
		public DateTimeImmutable $updated_at,
	) {
		if ( '' === trim( $name ) ) {
			throw InvalidValue::because( 'A template needs a name.' );
		}
		if ( mb_strlen( $name ) > self::MAX_NAME ) {
			throw InvalidValue::too_long( self::MAX_NAME );
		}
	}

	public function with_id( int $id ): self {
		return new self( $id, $this->name, $this->enabled, $this->revision_id, $this->updated_at );
	}

	public function with_revision( int $revision_id, DateTimeImmutable $at ): self {
		return new self( $this->id, $this->name, $this->enabled, $revision_id, $at );
	}

	public function renamed( string $name, DateTimeImmutable $at ): self {
		return new self( $this->id, trim( $name ), $this->enabled, $this->revision_id, $at );
	}

	public function toggled( bool $enabled, DateTimeImmutable $at ): self {
		return new self( $this->id, $this->name, $enabled, $this->revision_id, $at );
	}
}

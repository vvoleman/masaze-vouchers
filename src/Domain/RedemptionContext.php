<?php
/**
 * Kdo a odkud mění čerpání: kanál, odkaz na cizí záznam (např. rezervaci), idempotentní klíč,
 * uživatel a poznámka. Zapisuje se do záznamu čerpání i do historie.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain;

use Vvoleman\Vouchers\Domain\Exception\InvalidValue;

final readonly class RedemptionContext {

	public const MAX_REFERENCE = 100;
	public const MAX_KEY       = 64;
	public const MAX_NOTE      = 255;

	public string $reference;
	public string $note;

	/**
	 * @param Channel     $channel         Kanál.
	 * @param string|null $idempotency_key Klíč, se kterým opakované volání nic nezdvojí.
	 * @param string      $reference       Odkaz na cizí záznam (např. „booking:42/1234“).
	 * @param int|null    $user_id         Přihlášený uživatel, null u systému a rozšíření bez uživatele.
	 * @param string      $note            Poznámka.
	 * @throws InvalidValue Když je některá hodnota příliš dlouhá nebo klíč obsahuje nepovolené znaky.
	 */
	public function __construct(
		public Channel $channel,
		public ?string $idempotency_key = null,
		string $reference = '',
		public ?int $user_id = null,
		string $note = '',
	) {
		if ( null !== $idempotency_key && 1 !== preg_match( '/^[A-Za-z0-9:_\-.\/]{1,64}\z/', $idempotency_key ) ) {
			throw InvalidValue::because( 'An idempotency key must be 1 to 64 characters: letters, digits and : _ - . /' );
		}
		$this->reference = self::clean( $reference, self::MAX_REFERENCE );
		$this->note      = self::clean( $note, self::MAX_NOTE );
	}

	public function requires_key(): string {
		return $this->idempotency_key ?? throw InvalidValue::because( 'This operation needs an idempotency key.' );
	}

	private static function clean( string $text, int $max ): string {
		$text = trim( (string) preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', $text ) );
		if ( mb_strlen( $text ) > $max ) {
			throw InvalidValue::too_long( $max );
		}
		return $text;
	}
}

<?php
/**
 * Generátor kódů poukazů podle formátu z nastavení.
 *
 * Náhoda jen z CSPRNG (random_int). Unikátnost hlídá unikátní index v databázi,
 * při kolizi volající vygeneruje kód znovu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Domain\Code;

final readonly class CodeGenerator {

	public function __construct( private CodeFormat $format ) {}

	public function generate(): VoucherCode {
		$code = '';
		foreach ( $this->format->segments as $segment ) {
			if ( ! $segment instanceof CodeSegment ) {
				$code .= $segment;
				continue;
			}
			$max = strlen( $segment->alphabet ) - 1;
			for ( $i = 0; $i < $segment->length; $i++ ) {
				$code .= $segment->alphabet[ random_int( 0, $max ) ];
			}
		}
		return VoucherCode::from_string( $code );
	}

	public function format(): CodeFormat {
		return $this->format;
	}
}

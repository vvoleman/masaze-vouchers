<?php
declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Port\IssuanceSettings;
use Vvoleman\Vouchers\Domain\Code\CodeFormat;
use Vvoleman\Vouchers\Domain\Validity;

final class FixedIssuanceSettings implements IssuanceSettings {

	public CodeFormat $format;

	public Validity $validity;

	public function __construct( string $pattern = 'TS-[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{6}', int $months = 12, public ?int $template = 7 ) {
		$this->format   = CodeFormat::parse( $pattern );
		$this->validity = Validity::of_months( $months );
	}

	public function code_format(): CodeFormat {
		return $this->format;
	}

	public function default_validity(): Validity {
		return $this->validity;
	}

	public function default_template_id(): ?int {
		return $this->template;
	}

	public function paid_statuses(): array {
		return array( 'processing', 'completed' );
	}
}

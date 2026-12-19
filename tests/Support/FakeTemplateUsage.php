<?php
declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Port\TemplateUsage;

final class FakeTemplateUsage implements TemplateUsage {

	/** @var array<int, list<string>> */
	public array $usage = array();

	public function used_by( int $template_id ): array {
		return $this->usage[ $template_id ] ?? array();
	}
}

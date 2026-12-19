<?php
/**
 * Kde všude je šablona nastavená mimo poukazy (produkty, varianty, výchozí v nastavení).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Port;

interface TemplateUsage {

	/**
	 * Popisy míst, která šablonu používají (např. názvy produktů). Prázdné = nepoužitá.
	 *
	 * @return list<string>
	 */
	public function used_by( int $template_id ): array;
}

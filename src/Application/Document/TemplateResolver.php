<?php
/**
 * Výběr šablony: při vystavení (produkt, jinak výchozí z nastavení) a při vykreslení (revize poukazu).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Document;

use Closure;
use Vvoleman\Vouchers\Application\Port\IssuanceSettings;
use Vvoleman\Vouchers\Application\Port\TemplateRepository;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;

final readonly class TemplateResolver {

	/**
	 * @param TemplateRepository            $templates Šablony.
	 * @param IssuanceSettings              $settings  Výchozí šablona.
	 * @param Closure(): TemplateDefinition $built_in  Záloha, když žádná šablona není (líně kvůli překladům).
	 */
	public function __construct(
		private TemplateRepository $templates,
		private IssuanceSettings $settings,
		private Closure $built_in,
	) {}

	/**
	 * Revize pro nový poukaz: šablona produktu, když je zapnutá, jinak výchozí, jinak null (vestavěná).
	 *
	 * @param int|null $template_id Šablona z produktu nebo varianty.
	 */
	public function revision_for_issue( ?int $template_id ): ?int {
		foreach ( array( $template_id, $this->settings->default_template_id() ) as $id ) {
			$template = null === $id ? null : $this->templates->find( $id );
			if ( null !== $template && $template->enabled && null !== $template->revision_id ) {
				return $template->revision_id;
			}
		}
		return null;
	}

	/**
	 * Vzhled pro vykreslení: uložená revize poukazu, jinak aktuální výchozí, jinak vestavěná.
	 *
	 * @param int|null $revision_id Revize uložená u poukazu.
	 */
	public function definition( ?int $revision_id ): TemplateDefinition {
		$revision_id ??= $this->revision_for_issue( null );
		return ( null === $revision_id ? null : $this->templates->revision( $revision_id )?->definition ) ?? ( $this->built_in )();
	}
}

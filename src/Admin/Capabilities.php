<?php
/**
 * Oprávnění pluginu a jejich přidělení rolím (specifikace B4).
 * Role Recepce přibude se stránkou recepce.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

final class Capabilities {

	public const VIEW      = 'vvoleman_vouchers_view';
	public const REDEEM    = 'vvoleman_vouchers_redeem';
	public const MANAGE    = 'vvoleman_vouchers_manage';
	public const ISSUE     = 'vvoleman_vouchers_issue';
	public const TEMPLATES = 'vvoleman_vouchers_templates';
	public const EXPORT    = 'vvoleman_vouchers_export';

	public const ALL = array( self::VIEW, self::REDEEM, self::MANAGE, self::ISSUE, self::TEMPLATES, self::EXPORT );

	/** Role pro recepci: vidí poukazy, čerpá a ručně vystavuje, nic víc. */
	public const RECEPTION_ROLE = 'vvoleman_vouchers_reception';

	public const RECEPTION = array( self::VIEW, self::REDEEM, self::ISSUE );

	/**
	 * Administrátor a správce obchodu dostanou vše. Volá se při aktivaci a změně verze schématu.
	 */
	public static function grant(): void {
		$reception = get_role( self::RECEPTION_ROLE ) ?? add_role( self::RECEPTION_ROLE, 'Reception', array( 'read' => true ) );
		foreach ( self::RECEPTION as $capability ) {
			$reception?->add_cap( $capability );
		}
		foreach ( array( 'administrator', 'shop_manager' ) as $name ) {
			$role = get_role( $name );
			if ( null === $role ) {
				continue;
			}
			foreach ( self::ALL as $capability ) {
				$role->add_cap( $capability );
			}
		}
	}
}

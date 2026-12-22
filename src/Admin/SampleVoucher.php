<?php
/**
 * Ukázkový poukaz pro náhled šablony (neukládá se).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\IssuanceSettings;
use Vvoleman\Vouchers\Domain\Code\CodeGenerator;
use Vvoleman\Vouchers\Domain\Money;
use Vvoleman\Vouchers\Domain\Recipient;
use Vvoleman\Vouchers\Domain\ServiceSnapshot;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherSource;
use Vvoleman\Vouchers\Domain\VoucherStatus;
use Vvoleman\Vouchers\Domain\VoucherType;

final class SampleVoucher {

	/**
	 * @param IssuanceSettings $settings Formát kódu a platnost.
	 * @param Clock            $clock    Čas.
	 * @param bool             $pass     Permanentka (ukáže počet vstupů).
	 */
	public static function create( IssuanceSettings $settings, Clock $clock, bool $pass = false ): Voucher {
		return self::build( $settings, $clock, $pass, ServiceSnapshot::of( __( 'Thai oil massage', 'vvoleman-vouchers' ), __( '60 min', 'vvoleman-vouchers' ) ), __( 'Jane Doe', 'vvoleman-vouchers' ) );
	}

	/**
	 * Permanentka s nejdelšími texty, jaké se v praxi objeví (kontrola, že se text vejde).
	 *
	 * @param IssuanceSettings $settings Formát kódu a platnost.
	 * @param Clock            $clock    Čas.
	 */
	public static function long( IssuanceSettings $settings, Clock $clock ): Voucher {
		return self::build(
			$settings,
			$clock,
			true,
			ServiceSnapshot::of( __( 'Thai aromatherapy full body massage with hot herbal compresses', 'vvoleman-vouchers' ), __( '90 minutes', 'vvoleman-vouchers' ) ),
			__( 'For dear Jane Doe for her 30th birthday, from Petra', 'vvoleman-vouchers' )
		);
	}

	private static function build( IssuanceSettings $settings, Clock $clock, bool $pass, ServiceSnapshot $service, string $recipient ): Voucher {
		return new Voucher(
			null,
			( new CodeGenerator( $settings->code_format() ) )->generate(),
			$pass ? VoucherType::Pass : VoucherType::Voucher,
			$pass ? 10 : 1,
			VoucherStatus::Active,
			$clock->now(),
			$settings->default_validity()->expires_on( $clock->today() ),
			$service,
			Recipient::from_input( $recipient ),
			Money::of( 129000, get_woocommerce_currency() ),
			VoucherSource::Manual,
		);
	}
}

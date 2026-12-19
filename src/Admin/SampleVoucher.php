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
		return new Voucher(
			null,
			( new CodeGenerator( $settings->code_format() ) )->generate(),
			$pass ? VoucherType::Pass : VoucherType::Voucher,
			$pass ? 10 : 1,
			VoucherStatus::Active,
			$clock->now(),
			$settings->default_validity()->expires_on( $clock->today() ),
			ServiceSnapshot::of( __( 'Thai oil massage', 'vvoleman-vouchers' ), __( '60 min', 'vvoleman-vouchers' ) ),
			Recipient::from_input( __( 'Jane Doe', 'vvoleman-vouchers' ) ),
			Money::of( 129000, get_woocommerce_currency() ),
			VoucherSource::Manual,
		);
	}
}

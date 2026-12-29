<?php
/**
 * Přeložené popisky stavů, typů, událostí a chyb pro administraci.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Throwable;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Exception\IdempotencyConflict;
use Vvoleman\Vouchers\Domain\Exception\InvalidCode;
use Vvoleman\Vouchers\Domain\Exception\InvalidTransition;
use Vvoleman\Vouchers\Domain\Exception\NotEnoughEntries;
use Vvoleman\Vouchers\Domain\Exception\RedemptionNotFound;
use Vvoleman\Vouchers\Domain\Exception\VoucherCancelled;
use Vvoleman\Vouchers\Domain\Exception\VoucherException;
use Vvoleman\Vouchers\Domain\Exception\VoucherExpired;
use Vvoleman\Vouchers\Domain\Exception\VoucherNotFound;
use Vvoleman\Vouchers\Domain\RedemptionState;
use Vvoleman\Vouchers\Domain\VoucherChange;
use Vvoleman\Vouchers\Domain\VoucherState;
use Vvoleman\Vouchers\Domain\VoucherType;

final class Labels {

	public static function type( string $type ): string {
		return match ( VoucherType::tryFrom( $type ) ) {
			VoucherType::Pass    => __( 'Pass', 'vvoleman-vouchers' ),
			VoucherType::Voucher => __( 'Gift voucher', 'vvoleman-vouchers' ),
			null                 => $type,
		};
	}

	public static function state( string $state ): string {
		return match ( VoucherState::tryFrom( $state ) ) {
			VoucherState::Valid     => __( 'Valid', 'vvoleman-vouchers' ),
			VoucherState::Exhausted => __( 'Used up', 'vvoleman-vouchers' ),
			VoucherState::Expired   => __( 'Expired', 'vvoleman-vouchers' ),
			VoucherState::Cancelled => __( 'Cancelled', 'vvoleman-vouchers' ),
			null                    => $state,
		};
	}

	public static function payment( ManualPayment $payment ): string {
		return match ( $payment ) {
			ManualPayment::Cash     => __( 'Cash', 'vvoleman-vouchers' ),
			ManualPayment::Card     => __( 'Card', 'vvoleman-vouchers' ),
			ManualPayment::Transfer => __( 'Bank transfer', 'vvoleman-vouchers' ),
		};
	}

	public static function redemption( string $state ): string {
		return match ( RedemptionState::tryFrom( $state ) ) {
			RedemptionState::Consumed => __( 'Redeemed', 'vvoleman-vouchers' ),
			RedemptionState::Held     => __( 'Reserved', 'vvoleman-vouchers' ),
			RedemptionState::Released => __( 'Released', 'vvoleman-vouchers' ),
			RedemptionState::Reverted => __( 'Reverted', 'vvoleman-vouchers' ),
			null                      => $state,
		};
	}

	public static function channel( string $channel ): string {
		return match ( $channel ) {
			Channel::RECEPTION => __( 'Reception', 'vvoleman-vouchers' ),
			Channel::BOOKING   => __( 'Booking', 'vvoleman-vouchers' ),
			Channel::IMPORT    => __( 'Import', 'vvoleman-vouchers' ),
			Channel::SYSTEM    => __( 'System', 'vvoleman-vouchers' ),
			Channel::ADMIN     => __( 'Administration', 'vvoleman-vouchers' ),
			Channel::WITHDRAWAL => __( 'Withdrawal from contract', 'vvoleman-vouchers' ),
			default            => $channel,
		};
	}

	public static function event( EventType $type ): string {
		return match ( $type ) {
			EventType::Issued             => __( 'Issued', 'vvoleman-vouchers' ),
			EventType::Emailed            => __( 'Emailed', 'vvoleman-vouchers' ),
			EventType::Redeemed           => __( 'Redeemed', 'vvoleman-vouchers' ),
			EventType::RedemptionReverted => __( 'Redemption reverted', 'vvoleman-vouchers' ),
			EventType::Held               => __( 'Reserved', 'vvoleman-vouchers' ),
			EventType::HoldExtended       => __( 'Reservation moved', 'vvoleman-vouchers' ),
			EventType::Released           => __( 'Reservation released', 'vvoleman-vouchers' ),
			EventType::Cancelled          => __( 'Cancelled', 'vvoleman-vouchers' ),
			EventType::Updated            => __( 'Edited', 'vvoleman-vouchers' ),
			EventType::PdfDownloaded      => __( 'PDF downloaded', 'vvoleman-vouchers' ),
			EventType::Imported           => __( 'Imported', 'vvoleman-vouchers' ),
			EventType::Blocked            => __( 'Blocked', 'vvoleman-vouchers' ),
			EventType::Unblocked          => __( 'Unblocked', 'vvoleman-vouchers' ),
		};
	}

	public static function field( string $field ): string {
		return match ( $field ) {
			VoucherChange::RECIPIENT       => __( 'For', 'vvoleman-vouchers' ),
			VoucherChange::EXPIRES_ON      => __( 'Valid until', 'vvoleman-vouchers' ),
			VoucherChange::SERVICE_NAME    => __( 'Service', 'vvoleman-vouchers' ),
			VoucherChange::SERVICE_VARIANT => __( 'Variant', 'vvoleman-vouchers' ),
			default                        => $field,
		};
	}

	/**
	 * Hláška pro obsluhu. Neznámé chyby neprozrazují podrobnosti.
	 *
	 * @param Throwable $error Chyba z aplikační vrstvy.
	 */
	public static function error( Throwable $error ): string {
		return match ( true ) {
			$error instanceof VoucherNotFound     => __( 'No voucher with this code exists.', 'vvoleman-vouchers' ),
			$error instanceof InvalidCode         => __( 'This is not a valid voucher code.', 'vvoleman-vouchers' ),
			$error instanceof VoucherExpired      => __( 'The voucher has expired.', 'vvoleman-vouchers' ),
			$error instanceof VoucherCancelled    => __( 'The voucher is cancelled.', 'vvoleman-vouchers' ),
			/* translators: %d: number of remaining entries. */
			$error instanceof NotEnoughEntries    => sprintf( _n( 'Only %d entry remains.', 'Only %d entries remain.', $error->remaining, 'vvoleman-vouchers' ), $error->remaining ),
			$error instanceof IdempotencyConflict => __( 'This form was already submitted with different values. Reload the page and try again.', 'vvoleman-vouchers' ),
			$error instanceof RedemptionNotFound  => __( 'The redemption does not exist.', 'vvoleman-vouchers' ),
			$error instanceof InvalidTransition   => __( 'This change is not possible in the current state.', 'vvoleman-vouchers' ),
			$error instanceof VoucherException    => $error->getMessage(),
			default                               => __( 'Something went wrong. Please try again.', 'vvoleman-vouchers' ),
		};
	}
}

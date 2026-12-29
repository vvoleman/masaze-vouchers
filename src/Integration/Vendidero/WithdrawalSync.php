<?php
/**
 * Po každé změně žádosti o odstoupení srovná poukazy objednávky a výsledek napíše do poznámky objednávky.
 *
 * Přijetí, potvrzení, zamítnutí a stažení se zpracuje hned (e-mail obchodu už zná výsledek). Ostatní změny
 * (koš, smazání, obnovení, přiřazení k jiné objednávce) až na konci požadavku, kdy je žádost celá uložená.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Integration\Vendidero;

use Throwable;
use Vendidero\OrderWithdrawalButton\WithdrawalOrder;
use Vvoleman\Vouchers\Application\Port\OrderGateway;
use Vvoleman\Vouchers\Application\UseCase\ApplyWithdrawals;
use Vvoleman\Vouchers\Application\Withdrawal\WithdrawalResult;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\WooCommerce\OrderVouchers;

final class WithdrawalSync implements Hookable {

	/** @var array<int, int> Objednávky, které se srovnají na konci požadavku. */
	private array $pending = array();

	public function __construct(
		private readonly ApplyWithdrawals $apply,
		private readonly OrderGateway $orders,
		private readonly OrderVouchers $order_vouchers,
		private readonly WithdrawalMessages $messages,
	) {}

	public function register(): void {
		add_action( 'eu_owb_woocommerce_withdrawal_request_created', $this->created( ... ), 10, 2 );
		add_action( 'eu_owb_woocommerce_withdrawal_request_confirmed', $this->confirmed( ... ), 10, 2 );
		add_action( 'eu_owb_woocommerce_withdrawal_request_rejected', $this->rejected( ... ), 10, 2 );
		// Od verze 2.5.0: zákazník vezme žádost zpět, obchod zapíše odstoupení ručně.
		add_action( 'eu_owb_woocommerce_withdrawal_request_retracted', $this->rejected( ... ), 10, 2 );
		add_action( 'eu_owb_woocommerce_manual_withdrawal_created', $this->confirmed( ... ), 10, 2 );
		add_action( 'eu_owb_woocommerce_withdrawal_request_deleted', $this->withdrawn( ... ) );

		add_action( 'woocommerce_before_order_object_save', $this->remember_parents( ... ) );
		add_action( 'eu_owb_woocommerce_before_trash_withdrawal', $this->remember( ... ), 10, 2 );
		add_action( 'eu_owb_woocommerce_before_delete_withdrawal', $this->remember( ... ), 10, 2 );
		add_action( 'shutdown', $this->sync_pending( ... ), 5 );

		// Žádost mohla přijít, zatímco se poukazy vystavovaly.
		add_action( 'vvoleman_vouchers/order_issued', $this->sync( ... ), 10, 1 );
	}

	/**
	 * @param mixed           $order      Objednávka, false u nenavázané žádosti.
	 * @param WithdrawalOrder $withdrawal Žádost.
	 */
	private function created( $order, WithdrawalOrder $withdrawal ): void {
		$order_id = $withdrawal->get_parent_id();
		if ( ! VendideroWithdrawals::is_trusted( $withdrawal ) ) {
			return;
		}
		$late = $this->messages->late( $withdrawal );
		if ( '' !== $late ) {
			$this->orders->add_note( $order_id, $late );
		}
		$this->sync( $order_id, true );
	}

	/**
	 * @param mixed           $order      Objednávka.
	 * @param WithdrawalOrder $withdrawal Žádost.
	 */
	private function confirmed( $order, WithdrawalOrder $withdrawal ): void {
		$this->sync( $withdrawal->get_parent_id(), true );
		// Po částečném odstoupení se vrátí původní stav objednávky a zbylé kusy se ještě můžou vystavit.
		$this->order_vouchers->resume( $withdrawal->get_parent_id() );
	}

	/**
	 * @param mixed           $order      Objednávka.
	 * @param WithdrawalOrder $withdrawal Žádost.
	 */
	private function rejected( $order, WithdrawalOrder $withdrawal ): void {
		$this->withdrawn( $withdrawal );
	}

	/**
	 * Žádost zanikla: poukazy se odblokují a vystaví nebo odešle se to, co kvůli ní čekalo.
	 *
	 * @param WithdrawalOrder $withdrawal Žádost.
	 */
	private function withdrawn( WithdrawalOrder $withdrawal ): void {
		$this->sync( $withdrawal->get_parent_id() );
		$this->order_vouchers->resume( $withdrawal->get_parent_id() );
	}

	/**
	 * Před uložením změněné žádosti: při přeřazení se srovná původní i nová objednávka.
	 *
	 * @param mixed $order Ukládaná objednávka nebo žádost.
	 */
	private function remember_parents( $order ): void {
		if ( ! $order instanceof WithdrawalOrder || $order->get_id() < 1 ) {
			return;
		}
		$saved = $order->get_base_data();
		$this->remember_order( (int) ( $saved['parent_id'] ?? 0 ) );
		$this->remember_order( $order->get_parent_id() );
	}

	private function remember( int $withdrawal_id, WithdrawalOrder $withdrawal ): void {
		$this->remember_order( $withdrawal->get_parent_id() );
	}

	private function remember_order( int $order_id ): void {
		if ( $order_id > 0 ) {
			$this->pending[ $order_id ] = $order_id;
		}
	}

	private function sync_pending(): void {
		foreach ( $this->pending as $order_id ) {
			$this->sync( $order_id );
		}
		$this->pending = array();
	}

	/**
	 * Chyba nesmí zastavit žádost: zákazník musí dostat potvrzení o přijetí. Obchod se o ní dozví z poznámky.
	 *
	 * @param int  $order_id Objednávka.
	 * @param bool $announce Připomenout použité poukazy, i když se nic nezměnilo.
	 */
	private function sync( int $order_id, bool $announce = false ): void {
		if ( $order_id < 1 ) {
			return;
		}
		try {
			$user   = get_current_user_id();
			$result = $this->apply->handle( $order_id, $user > 0 ? $user : null );
			if ( $announce || $result->changed() ) {
				$this->add_notes( $order_id, $result );
			}
		} catch ( Throwable $e ) {
			wc_get_logger()->error( $e->getMessage(), array( 'source' => 'vvoleman-vouchers' ) );
			$this->orders->add_note( $order_id, __( 'The vouchers could not be updated after the withdrawal request. Check them manually.', 'vvoleman-vouchers' ) );
		}
	}

	private function add_notes( int $order_id, WithdrawalResult $result ): void {
		foreach ( $this->messages->of( $result ) as $note ) {
			$this->orders->add_note( $order_id, $note );
		}
	}
}

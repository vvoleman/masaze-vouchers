<?php
/**
 * Vystaví poukazy za zaplacenou objednávku: jeden za každý kus každé poukazové položky.
 *
 * Idempotentní: kus, za který poukaz už existuje (unikátní dvojice položka + pořadí kusu),
 * se přeskočí. Opakované přepnutí stavu objednávky ani znovu spuštěná úloha tak nic nezdvojí.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\UseCase;

use RuntimeException;
use Vvoleman\Vouchers\Application\ChangeSet;
use Vvoleman\Vouchers\Application\Document\TemplateResolver;
use Vvoleman\Vouchers\Application\EventType;
use Vvoleman\Vouchers\Application\IssueResult;
use Vvoleman\Vouchers\Application\OrderLine;
use Vvoleman\Vouchers\Application\Port\Clock;
use Vvoleman\Vouchers\Application\Port\DuplicateCode;
use Vvoleman\Vouchers\Application\Port\IssuanceSettings;
use Vvoleman\Vouchers\Application\Port\OrderGateway;
use Vvoleman\Vouchers\Application\Port\ProductCatalog;
use Vvoleman\Vouchers\Application\Port\RedemptionRepository;
use Vvoleman\Vouchers\Application\Port\VoucherRepository;
use Vvoleman\Vouchers\Application\UnitOfWork;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\Application\Withdrawal\WithdrawalPlanner;
use Vvoleman\Vouchers\Domain\Channel;
use Vvoleman\Vouchers\Domain\Code\CodeGenerator;
use Vvoleman\Vouchers\Domain\OrderLink;
use Vvoleman\Vouchers\Domain\ProductVoucherConfig;
use Vvoleman\Vouchers\Domain\Recipient;
use Vvoleman\Vouchers\Domain\RedemptionContext;
use Vvoleman\Vouchers\Domain\ServiceSnapshot;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherSource;
use Vvoleman\Vouchers\Domain\VoucherStatus;

final readonly class IssueVouchersForOrder {

	/** Kolikrát zkusit nový kód při kolizi, než to vzdát. */
	public const CODE_ATTEMPTS = 5;

	public function __construct(
		private UnitOfWork $work,
		private VoucherRepository $vouchers,
		private RedemptionRepository $redemptions,
		private OrderGateway $orders,
		private ProductCatalog $catalog,
		private IssuanceSettings $settings,
		private TemplateResolver $templates,
		private Clock $clock,
		private WithdrawalPlanner $withdrawals,
	) {}

	/**
	 * @param int           $order_id Objednávka.
	 * @param VoucherSource $source   Původ (objednávka z e-shopu nebo ruční vystavení).
	 */
	public function handle( int $order_id, VoucherSource $source = VoucherSource::Order ): IssueResult {
		return $this->work->run(
			function ( ChangeSet $changes ) use ( $order_id, $source ): IssueResult {
				$issued    = array();
				$existing  = array();
				$generator = new CodeGenerator( $this->settings->code_format() );
				$plan      = $this->withdrawals->plan( $order_id, $this->vouchers->for_order( $order_id ) );
				foreach ( $this->orders->lines( $order_id ) as $line ) {
					$config = $this->catalog->voucher_config( $line->product_id, $line->variation_id );
					if ( null === $config ) {
						continue;
					}
					$missing = $plan->to_issue( $line->item_id );
					for ( $index = 1; $index <= $line->quantity; $index++ ) {
						$found = $this->vouchers->find_by_order_item( $line->item_id, $index );
						if ( null !== $found ) {
							$existing[] = $this->view( $found );
							continue;
						}
						// Kusy, od kterých zákazník odstoupil, se nevystavují.
						if ( $missing < 1 ) {
							continue;
						}
						--$missing;
						$voucher  = $this->add( $this->build( $line, $index, $config, $generator, $source ), $generator );
						$issued[] = $changes->record( EventType::Issued, $voucher, null, new RedemptionContext( Channel::system() ) );
					}
				}
				return new IssueResult( $issued, $existing );
			}
		);
	}

	/**
	 * @param OrderLine            $line      Položka.
	 * @param int                  $index     Pořadí kusu.
	 * @param ProductVoucherConfig $config    Nastavení produktu.
	 * @param CodeGenerator        $generator Generátor kódů.
	 * @param VoucherSource        $source    Původ.
	 */
	private function build( OrderLine $line, int $index, ProductVoucherConfig $config, CodeGenerator $generator, VoucherSource $source ): Voucher {
		$validity = $config->validity ?? $this->settings->default_validity();
		$name     = '' !== $config->service_name ? $config->service_name : $line->product_name;
		return new Voucher(
			null,
			$generator->generate(),
			$config->type,
			$config->entries,
			VoucherStatus::Active,
			$this->clock->now(),
			$validity->expires_on( $this->clock->today() ),
			ServiceSnapshot::of( $name, $line->variant_label ),
			Recipient::from_input( $line->recipient ),
			$line->unit_price,
			$source,
			new OrderLink( $line->order_id, $line->item_id, $index ),
			$line->product_id,
			$line->variation_id,
			$this->templates->revision_for_issue( $config->template_id ),
		);
	}

	/**
	 * Uloží poukaz; při kolizi kódu zkusí nový.
	 *
	 * @param Voucher       $voucher   Poukaz bez ID.
	 * @param CodeGenerator $generator Generátor.
	 * @throws RuntimeException Když se ani po několika pokusech nepodaří najít volný kód.
	 */
	private function add( Voucher $voucher, CodeGenerator $generator ): Voucher {
		for ( $attempt = 1; $attempt <= self::CODE_ATTEMPTS; $attempt++ ) {
			try {
				return $this->vouchers->add( $voucher );
			} catch ( DuplicateCode ) {
				$voucher = $voucher->with_code( $generator->generate() );
			}
		}
		throw new RuntimeException( 'No free voucher code found; the code format has too few combinations.' );
	}

	private function view( Voucher $voucher ): VoucherView {
		return VoucherView::of( $voucher, $this->redemptions->balance( $voucher ), $this->clock->today() );
	}
}

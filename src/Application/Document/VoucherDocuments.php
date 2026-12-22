<?php
/**
 * PDF poukazu: vybere revizi šablony, dosadí údaje a nechá vykreslit. Vše v paměti.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Application\Document;

use Closure;
use Vvoleman\Vouchers\Application\Port\DocumentRenderer;
use Vvoleman\Vouchers\Application\Port\Formats;
use Vvoleman\Vouchers\Application\Port\OrderGateway;
use Vvoleman\Vouchers\Application\Port\ShopProfile;
use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Voucher;
use Vvoleman\Vouchers\Domain\VoucherType;

final readonly class VoucherDocuments {

	/**
	 * @param TemplateResolver $templates       Výběr šablony.
	 * @param DocumentRenderer $renderer        Vykreslení.
	 * @param ShopProfile      $shop            Údaje obchodu.
	 * @param Formats          $formats         Formát data a ceny.
	 * @param OrderGateway     $orders          Číslo objednávky.
	 * @param Closure(): string $filename_prefix Začátek názvu souboru (v jazyce webu, líně kvůli překladům).
	 */
	public function __construct(
		private TemplateResolver $templates,
		private DocumentRenderer $renderer,
		private ShopProfile $shop,
		private Formats $formats,
		private OrderGateway $orders,
		private Closure $filename_prefix,
	) {}

	public function pdf( Voucher $voucher ): PdfFile {
		$content = $this->renderer->render( $this->templates->definition( $voucher->template_revision_id ), $this->placeholders( $voucher ) );
		return new PdfFile( $this->filename( $voucher ), $content );
	}

	public function placeholders( Voucher $voucher ): Placeholders {
		$shop = $this->shop->details();
		return new Placeholders(
			array(
				'code'         => $voucher->code->value,
				'service'      => $voucher->service->name,
				'variant'      => $voucher->service->variant,
				'service_line' => trim( $voucher->service->name . ', ' . $voucher->service->variant, ', ' ),
				'recipient'    => $voucher->recipient->name,
				'entries'      => VoucherType::Pass === $voucher->type ? (string) $voucher->entries_total : '',
				'valid_until'  => $this->formats->date( $voucher->expires_on ),
				'issued_on'    => $this->formats->date( $voucher->issued_at ),
				'price'        => $voucher->amount->minor > 0 ? $this->formats->money( $voucher->amount ) : '',
				'order_number' => null === $voucher->order ? '' : $this->orders->number( $voucher->order->order_id ),
				'shop_name'    => $shop->name,
				'shop_phone'   => $shop->phone,
				'shop_email'   => $shop->email,
				'shop_address' => $shop->address,
				'shop_web'     => $shop->web,
				'booking_url'  => $shop->booking_url,
			)
		);
	}

	private function filename( Voucher $voucher ): string {
		$prefix = trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( ( $this->filename_prefix )() ) ), '-' );
		$code   = (string) preg_replace( '/[^A-Za-z0-9-]+/', '', $voucher->code->value );
		return ( '' === $prefix ? 'voucher' : $prefix ) . '-' . $code . '.pdf';
	}
}

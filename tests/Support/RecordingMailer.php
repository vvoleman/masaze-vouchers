<?php
declare(strict_types=1);

namespace Vvoleman\Vouchers\Tests\Support;

use Vvoleman\Vouchers\Application\Document\PdfFile;
use Vvoleman\Vouchers\Application\Port\VoucherMailer;

final class RecordingMailer implements VoucherMailer {

	public bool $fail = false;

	/** @var list<array{order_id: int, codes: list<string>, files: list<PdfFile>, to_shop: bool}> */
	public array $sent = array();

	public function send( int $order_id, array $vouchers, array $files, bool $to_shop ): string {
		if ( $this->fail ) {
			return '';
		}
		$this->sent[] = array(
			'order_id' => $order_id,
			'codes'    => array_map( static fn( $v ): string => $v->code->value, $vouchers ),
			'files'    => $files,
			'to_shop'  => $to_shop,
		);
		return $to_shop ? 'shop@spa.test' : 'customer@example.com';
	}
}

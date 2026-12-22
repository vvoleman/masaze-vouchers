<?php
/**
 * Widget nástěnky „Vystavit poukaz“: prodej na recepci. Vznikne běžná zaplacená objednávka
 * WooCommerce s poukazem (ManualSale), PDF jde hned stáhnout k tisku.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin\Dashboard;

use Vvoleman\Vouchers\Admin\Labels;
use Vvoleman\Vouchers\Admin\ManualPayment;
use Vvoleman\Vouchers\Admin\VouchersPage;
use Vvoleman\Vouchers\Application\VoucherView;
use Vvoleman\Vouchers\WooCommerce\ManualSale;

final readonly class IssueVoucherWidget {

	public const ID = 'vvoleman_vouchers_issue';

	public function __construct( private ManualSale $sale ) {}

	public function title(): string {
		return __( 'Issue a voucher', 'vvoleman-vouchers' );
	}

	public function render(): void {
		echo '<div class="vvoleman-widget" data-vvoleman-widget>';
		$products = $this->sale->products();
		if ( array() === $products ) {
			echo '<p>' . esc_html__( 'No product is set up as a voucher yet. Choose the voucher type in the product\'s Voucher tab.', 'vvoleman-vouchers' ) . '</p></div>';
			return;
		}
		echo '<form class="vvoleman-widget__issue" data-vvoleman-route="issue" data-vvoleman-replace>';

		printf( '<fieldset class="vvoleman-fields"><legend>%s</legend>', esc_html__( 'Customer', 'vvoleman-vouchers' ) );
		self::input( 'first_name', __( 'First name', 'vvoleman-vouchers' ), 'text', true, 100 );
		self::input( 'last_name', __( 'Last name', 'vvoleman-vouchers' ), 'text', true, 100 );
		self::input( 'email', __( 'Email', 'vvoleman-vouchers' ), 'email', true, 190 );
		self::input( 'phone', __( 'Phone', 'vvoleman-vouchers' ), 'tel', false, 40, '+420' );
		echo '</fieldset>';

		printf( '<fieldset class="vvoleman-fields"><legend>%s</legend>', esc_html__( 'Voucher', 'vvoleman-vouchers' ) );
		self::select( 'product', __( 'Product', 'vvoleman-vouchers' ), array( '' => __( 'Choose…', 'vvoleman-vouchers' ) ) + $products, true );
		self::input( 'recipient', __( 'Dedication on the voucher', 'vvoleman-vouchers' ), 'text', false, 60, '', true );
		$payments = array();
		foreach ( ManualPayment::cases() as $payment ) {
			$payments[ $payment->value ] = Labels::payment( $payment );
		}
		self::select( 'payment', __( 'Payment', 'vvoleman-vouchers' ), $payments, true, false );
		self::input( 'seller', __( 'Sold by', 'vvoleman-vouchers' ), 'text', false, 100, '', false, wp_get_current_user()->display_name );
		printf(
			'<label class="vvoleman-field vvoleman-field--wide">%s<textarea name="note" rows="2" maxlength="500"></textarea></label>',
			esc_html__( 'Note', 'vvoleman-vouchers' )
		);
		echo '</fieldset>';

		printf( '<label class="vvoleman-check"><input type="checkbox" name="send_email" value="1" checked> %s</label>', esc_html__( 'Email the PDF to the customer', 'vvoleman-vouchers' ) );
		printf(
			'<div class="vvoleman-widget__row vvoleman-widget__submit"><button type="submit" class="vvoleman-button">%s</button><span class="vvoleman-widget__hint">%s</span></div>',
			esc_html__( 'Issue voucher', 'vvoleman-vouchers' ),
			esc_html__( 'Creates a regular paid WooCommerce order.', 'vvoleman-vouchers' )
		);
		echo '<div data-vvoleman-output aria-live="polite"></div>';
		echo '</form></div>';
	}

	/**
	 * Panel po vystavení: kód, služba, platnost a stažení PDF.
	 *
	 * @param VoucherView $voucher Vystavený poukaz.
	 * @param string      $emailed Na jaký e-mail šlo PDF ('' = neposílalo se).
	 */
	public function issued( VoucherView $voucher, string $emailed ): string {
		$headline = '' === $emailed
			? __( 'Voucher issued', 'vvoleman-vouchers' )
			/* translators: %s: customer email. */
			: sprintf( __( 'Voucher issued and sent to %s', 'vvoleman-vouchers' ), $emailed );
		$service = trim( $voucher->service_name . ', ' . $voucher->service_variant, ', ' );
		/* translators: 1: service, 2: date. */
		$summary = sprintf( __( '%1$s, valid until %2$s', 'vvoleman-vouchers' ), $service, VouchersPage::date( $voucher->expires_on ) );

		$html  = '<div class="vvoleman-issued">';
		$html .= sprintf( '<div class="vvoleman-card vvoleman-card--pad" role="status"><div class="vvoleman-widget__hint">%s</div>', esc_html( $headline ) );
		$html .= sprintf( '<div class="vvoleman-card__code vvoleman-card__code--big">%s</div><div>%s</div></div>', esc_html( $voucher->code ), esc_html( $summary ) );
		$html .= '<div class="vvoleman-card__actions">';
		ob_start();
		VouchersPage::form_open( 'pdf', $voucher->id );
		$html .= (string) ob_get_clean();
		$html .= sprintf( '<button type="submit" class="vvoleman-button">%s</button></form>', esc_html__( 'Download PDF to print', 'vvoleman-vouchers' ) );
		$html .= sprintf( '<button type="button" class="vvoleman-button vvoleman-button--outline" data-vvoleman-reset>%s</button>', esc_html__( 'Issue another', 'vvoleman-vouchers' ) );
		return $html . '</div></div>';
	}

	private static function input( string $name, string $label, string $type, bool $required, int $max, string $placeholder = '', bool $wide = false, string $value = '' ): void {
		printf(
			'<label class="vvoleman-field%s">%s%s<input name="%s" type="%s" maxlength="%d"%s%s value="%s" autocomplete="off"></label>',
			$wide ? ' vvoleman-field--wide' : '',
			esc_html( $label ),
			$required ? ' *' : '',
			esc_attr( $name ),
			esc_attr( $type ),
			(int) $max,
			$required ? ' required' : '',
			'' === $placeholder ? '' : ' placeholder="' . esc_attr( $placeholder ) . '"',
			esc_attr( $value )
		);
	}

	/**
	 * @param string                $name     Pole.
	 * @param string                $label    Popisek.
	 * @param array<string, string> $options  Hodnota => popisek.
	 * @param bool                  $required Povinné.
	 * @param bool                  $wide     Přes oba sloupce.
	 */
	private static function select( string $name, string $label, array $options, bool $required, bool $wide = true ): void {
		printf( '<label class="vvoleman-field%s">%s%s<select name="%s"%s>', $wide ? ' vvoleman-field--wide' : '', esc_html( $label ), $required ? ' *' : '', esc_attr( $name ), $required ? ' required' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%s">%s</option>', esc_attr( (string) $value ), esc_html( $text ) );
		}
		echo '</select></label>';
	}
}

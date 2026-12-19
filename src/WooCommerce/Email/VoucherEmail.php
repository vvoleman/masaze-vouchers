<?php
/**
 * Společný základ e-mailů s poukazy. PDF se přikládají z paměti (PHPMailer::addStringAttachment),
 * nikdy se neukládají na disk.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\WooCommerce\Email;

use PHPMailer\PHPMailer\PHPMailer;
use Vvoleman\Vouchers\Application\Document\PdfFile;
use WC_Email;
use WC_Order;

abstract class VoucherEmail extends WC_Email {

	/**
	 * Řádky poukazů pro šablonu e-mailu.
	 *
	 * @var list<array<string, string>>
	 */
	protected array $rows = array();

	/**
	 * @param string $template_base Složka templates/ pluginu.
	 */
	public function __construct( string $template_base ) {
		$this->template_html  = 'emails/vvoleman-vouchers.php';
		$this->template_plain = 'emails/plain/vvoleman-vouchers.php';
		$this->template_base  = $template_base;
		$this->placeholders   = array(
			'{order_number}' => '',
			'{order_date}'   => '',
		);
		parent::__construct();
	}

	/**
	 * @param WC_Order                    $order     Objednávka.
	 * @param list<array<string, string>> $rows      Poukazy (služba, varianta, pro koho, kód, vstupy, platnost).
	 * @param list<PdfFile>               $files     Přílohy.
	 * @param string                      $recipient Adresát (prázdné = výchozí podle typu e-mailu).
	 * @return string Adresát, prázdné = neodesláno.
	 */
	public function deliver( WC_Order $order, array $rows, array $files, string $recipient = '' ): string {
		$this->setup_locale();
		$this->object = $order;
		$this->rows   = $rows;
		if ( '' !== $recipient ) {
			$this->recipient = $recipient;
		}
		$this->placeholders['{order_number}'] = $order->get_order_number();
		$created                              = $order->get_date_created();
		$this->placeholders['{order_date}']   = null === $created ? '' : wc_format_datetime( $created );

		$to = $this->get_recipient();
		if ( ! $this->is_enabled() || '' === $to ) {
			$this->restore_locale();
			return '';
		}
		$attach = static function ( PHPMailer $mailer ) use ( $files ): void {
			foreach ( $files as $file ) {
				$mailer->addStringAttachment( $file->content, $file->filename, PHPMailer::ENCODING_BASE64, 'application/pdf' );
			}
		};
		add_action( 'phpmailer_init', $attach );
		try {
			$sent = $this->send( $to, $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		} finally {
			remove_action( 'phpmailer_init', $attach );
			$this->restore_locale();
		}
		return $sent ? $to : '';
	}

	public function get_content_html(): string {
		return wc_get_template_html( $this->template_html, $this->template_args( false ), '', $this->template_base );
	}

	public function get_content_plain(): string {
		return wc_get_template_html( $this->template_plain, $this->template_args( true ), '', $this->template_base );
	}

	public function init_form_fields(): void {
		parent::init_form_fields();
		$this->form_fields['redeem_text'] = array(
			'title'       => __( 'How to use the voucher', 'vvoleman-vouchers' ),
			'type'        => 'textarea',
			'css'         => 'width:400px; height: 75px;',
			'placeholder' => $this->default_redeem_text(),
			'default'     => '',
			'desc_tip'    => true,
			'description' => __( 'Shown below the list of vouchers.', 'vvoleman-vouchers' ),
		);
	}

	public function default_redeem_text(): string {
		return __( 'Book your visit in advance and bring the voucher with you, printed or on your phone.', 'vvoleman-vouchers' );
	}

	/**
	 * @param bool $plain Textová verze.
	 * @return array<string, mixed>
	 */
	private function template_args( bool $plain ): array {
		$redeem = trim( (string) $this->get_option( 'redeem_text', '' ) );
		return array(
			'order'              => $this->object,
			'email_heading'      => $this->get_heading(),
			'additional_content' => $this->get_additional_content(),
			'vouchers'           => $this->rows,
			'redeem_text'        => '' !== $redeem ? $this->format_string( $redeem ) : $this->default_redeem_text(),
			'sent_to_admin'      => ! $this->is_customer_email(),
			'plain_text'         => $plain,
			'email'              => $this,
		);
	}
}

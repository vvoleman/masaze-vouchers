<?php
/**
 * Záložka WooCommerce → Nastavení → Poukazy. Ukládá přes Settings API WooCommerce,
 * každá hodnota má vlastní sanitizaci (viz VoucherSettings).
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Settings;

use Vvoleman\Vouchers\Application\Port\TemplateRepository;
use Vvoleman\Vouchers\Domain\Code\CodeGenerator;
use Vvoleman\Vouchers\Domain\Validity;

final class SettingsPage extends \WC_Settings_Page {

	public function __construct( private readonly IssuanceOptions $issuance, private readonly TemplateRepository $templates ) {
		$this->id    = VoucherSettings::TAB;
		$this->label = __( 'Vouchers', 'vvoleman-vouchers' );
		parent::__construct();
	}

	/**
	 * @return array<string, string>
	 */
	protected function get_own_sections() {
		$sections = array(
			''         => __( 'General', 'vvoleman-vouchers' ),
			'issuance' => __( 'Issuing', 'vvoleman-vouchers' ),
			'shop'     => __( 'Details on the voucher', 'vvoleman-vouchers' ),
			'checkout' => __( 'Checkout and data', 'vvoleman-vouchers' ),
		);
		/**
		 * Další sekce záložky Poukazy (např. napojení na rezervace z bridge pluginu).
		 * Nastavení sekce dodá filtr vvoleman_vouchers/settings.
		 *
		 * @param array<string, string> $sections ID => název.
		 */
		return (array) apply_filters( 'vvoleman_vouchers/settings_sections', $sections );
	}

	/**
	 * @param string $current_section Sekce.
	 * @return array<int, array<string, mixed>>
	 */
	protected function get_settings_for_section_core( $current_section ) {
		$settings = match ( $current_section ) {
			''         => $this->general(),
			'issuance' => $this->issuing(),
			'shop'     => $this->shop(),
			'checkout' => $this->checkout(),
			default    => array(),
		};
		/**
		 * Pole sekce záložky Poukazy (formát Settings API WooCommerce).
		 *
		 * @param array<int, array<string, mixed>> $settings Pole.
		 * @param string                           $section  Sekce.
		 */
		return (array) apply_filters( 'vvoleman_vouchers/settings', $settings, $current_section );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function general(): array {
		$format    = $this->issuance->code_format();
		$templates = array( '0' => __( 'Built-in template', 'vvoleman-vouchers' ) );
		foreach ( $this->templates->all() as $template ) {
			if ( $template->enabled ) {
				$templates[ (string) $template->id ] = $template->name;
			}
		}
		return self::section(
			'general',
			__( 'Vouchers', 'vvoleman-vouchers' ),
			array(
				array(
					'id'          => IssuanceOptions::CODE_FORMAT,
					'type'        => 'text',
					'title'       => __( 'Code format', 'vvoleman-vouchers' ),
					'placeholder' => $this->issuance->default_code_format()->pattern,
					'desc'        => sprintf(
						/* translators: 1: example code, 2: number of combinations. */
						__( 'Fixed characters plus groups of random characters like [A-Z0-9]{4}. Example: %1$s, %2$s combinations. Changes affect new vouchers only; old codes stay valid.', 'vvoleman-vouchers' ),
						( new CodeGenerator( $format ) )->generate()->value,
						number_format_i18n( $format->combinations() )
					),
					'css'         => 'min-width: 320px;',
				),
				array(
					'id'                => VoucherSettings::OPTION_VALIDITY,
					'type'              => 'number',
					'title'             => __( 'Default validity (months)', 'vvoleman-vouchers' ),
					'desc'              => __( 'Counted from the day the voucher is issued. A product can set its own.', 'vvoleman-vouchers' ),
					'default'           => (string) Validity::DEFAULT_MONTHS,
					'custom_attributes' => array(
						'min'  => (string) Validity::MIN_MONTHS,
						'max'  => (string) Validity::MAX_MONTHS,
						'step' => '1',
					),
				),
				array(
					'id'      => IssuanceOptions::DEFAULT_TEMPLATE,
					'type'    => 'select',
					'title'   => __( 'Default template', 'vvoleman-vouchers' ),
					'options' => $templates,
					'default' => '0',
				),
				array(
					'id'                => IssuanceOptions::MAX_PER_ORDER,
					'type'              => 'number',
					'title'             => __( 'Maximum vouchers per order', 'vvoleman-vouchers' ),
					'default'           => (string) IssuanceOptions::DEFAULT_MAX_PER_ORDER,
					'custom_attributes' => array(
						'min'  => '1',
						'max'  => '50',
						'step' => '1',
					),
				),
			)
		);
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function issuing(): array {
		$statuses = array();
		foreach ( wc_get_order_statuses() as $key => $label ) {
			$statuses[ substr( (string) $key, 3 ) ] = (string) $label;
		}
		$methods = array();
		foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gateway ) {
			$methods[ (string) $id ] = wp_strip_all_tags( (string) $gateway->get_title() );
		}
		return self::section(
			'issuance',
			__( 'Issuing', 'vvoleman-vouchers' ),
			array(
				array(
					'id'      => IssuanceOptions::PAID_STATUSES,
					'type'    => 'multiselect',
					'class'   => 'wc-enhanced-select',
					'title'   => __( 'Paid order statuses', 'vvoleman-vouchers' ),
					'desc'    => __( 'Vouchers are issued when an order reaches one of these statuses.', 'vvoleman-vouchers' ),
					'options' => $statuses,
					'default' => IssuanceOptions::DEFAULT_PAID_STATUSES,
				),
				array(
					'id'      => IssuanceOptions::COMPLETE_ORDER,
					'type'    => 'checkbox',
					'title'   => __( 'Complete the order', 'vvoleman-vouchers' ),
					'desc'    => __( 'Mark the order as completed once the vouchers are sent', 'vvoleman-vouchers' ),
					'default' => 'yes',
				),
				array(
					'id'      => IssuanceOptions::PRINT_METHODS,
					'type'    => 'multiselect',
					'class'   => 'wc-enhanced-select',
					'title'   => __( 'Print in the shop', 'vvoleman-vouchers' ),
					'desc'    => __( 'For these payment methods the PDF goes to the shop to print instead of to the customer.', 'vvoleman-vouchers' ),
					'options' => $methods,
					'default' => array(),
				),
			)
		);
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function shop(): array {
		$labels = array(
			'name'    => __( 'Shop name', 'vvoleman-vouchers' ),
			'phone'   => __( 'Phone', 'vvoleman-vouchers' ),
			'email'   => __( 'Email', 'vvoleman-vouchers' ),
			'address' => __( 'Address', 'vvoleman-vouchers' ),
			'web'     => __( 'Website', 'vvoleman-vouchers' ),
		);
		$fields = array();
		foreach ( SiteOptions::SHOP_FIELDS as $field ) {
			$fields[] = array(
				'id'    => SiteOptions::SHOP_PREFIX . $field,
				'type'  => 'text',
				'title' => $labels[ $field ],
				'css'   => 'min-width: 320px;',
			);
		}
		$fields[] = array(
			'id'          => SiteOptions::BOOKING_TARGET,
			'type'        => 'url',
			'title'       => __( 'Booking address', 'vvoleman-vouchers' ),
			'desc'        => sprintf(
				/* translators: %s: short link on this website. */
				__( 'Vouchers show the short link %s, which redirects here. Empty = no redirect. Must start with https://.', 'vvoleman-vouchers' ),
				home_url( '/' . ( new SiteOptions() )->booking()->path )
			),
			'placeholder' => 'https://',
			'css'         => 'min-width: 420px;',
		);
		$fields[] = array(
			'id'          => SiteOptions::BOOKING_PATH,
			'type'        => 'text',
			'title'       => __( 'Short link', 'vvoleman-vouchers' ),
			'placeholder' => 'rezervace',
			'desc'        => __( 'Path on this website. Change it only before vouchers with the link are printed.', 'vvoleman-vouchers' ),
		);
		return self::section( 'shop', __( 'Details on the voucher', 'vvoleman-vouchers' ), $fields, __( 'Empty fields use the values from the site details (Vvoleman Core) or from WordPress and WooCommerce.', 'vvoleman-vouchers' ) );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function checkout(): array {
		$checkbox = static fn( string $id, string $title, string $desc, string $fallback ): array => array(
			'id'      => $id,
			'type'    => 'checkbox',
			'title'   => $title,
			'desc'    => $desc,
			'default' => $fallback,
		);
		return self::section(
			'checkout',
			__( 'Checkout and data', 'vvoleman-vouchers' ),
			array(
				$checkbox( SiteOptions::HIDE_ADDRESS, __( 'Postal address', 'vvoleman-vouchers' ), __( 'Hide the postal address at checkout (vouchers are sent by email)', 'vvoleman-vouchers' ), 'yes' ),
				$checkbox( SiteOptions::RECIPIENT, __( 'Recipient field', 'vvoleman-vouchers' ), __( 'Ask who the voucher is for on the product page', 'vvoleman-vouchers' ), 'yes' ),
				$checkbox( SiteOptions::QR_PAYMENT, __( 'QR payment', 'vvoleman-vouchers' ), __( 'Show a QR code for bank transfers in CZK after the order', 'vvoleman-vouchers' ), 'yes' ),
				$checkbox( SiteOptions::DELETE_DATA, __( 'Uninstall', 'vvoleman-vouchers' ), __( 'Delete all vouchers, templates and settings when the plugin is deleted', 'vvoleman-vouchers' ), 'no' ),
			)
		);
	}

	/**
	 * @param string                           $id     ID sekce.
	 * @param string                           $title  Nadpis.
	 * @param array<int, array<string, mixed>> $fields Pole.
	 * @param string                           $desc   Popis.
	 * @return array<int, array<string, mixed>>
	 */
	private static function section( string $id, string $title, array $fields, string $desc = '' ): array {
		return array_merge(
			array(
				array(
					'id'    => 'vvoleman_vouchers_' . $id,
					'type'  => 'title',
					'title' => $title,
					'desc'  => $desc,
				),
			),
			$fields,
			array(
				array(
					'id'   => 'vvoleman_vouchers_' . $id,
					'type' => 'sectionend',
				),
			)
		);
	}
}

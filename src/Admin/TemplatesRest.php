<?php
/**
 * REST trasy editoru šablon. Jen pro přihlášené s oprávněním vvoleman_vouchers_templates
 * (cookie + nonce wp_rest), žádná veřejná trasa.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Vvoleman\Vouchers\Container;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\Exception\TemplateNotFound;
use Vvoleman\Vouchers\Domain\Exception\VoucherException;
use Vvoleman\Vouchers\Domain\Template\FontFace;
use Vvoleman\Vouchers\Domain\Template\Template;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Application\Port\FontLibrary;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

final readonly class TemplatesRest implements Hookable {

	public const NAMESPACE = 'vvoleman-vouchers/v1';

	public function __construct( private Container $container, private FontLibrary $fonts ) {}

	public function register(): void {
		add_action( 'rest_api_init', $this->routes( ... ) );
	}

	private function routes(): void {
		$allowed = static fn(): bool => current_user_can( Capabilities::TEMPLATES );
		$id      = array(
			'id' => array(
				'type'     => 'integer',
				'minimum'  => 1,
				'required' => true,
			),
		);
		$body    = array(
			'name'       => array(
				'type'      => 'string',
				'required'  => true,
				'maxLength' => Template::MAX_NAME,
			),
			'definition' => array(
				'type'     => 'object',
				'required' => true,
			),
		);
		register_rest_route(
			self::NAMESPACE,
			'/templates',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => $this->create( ... ),
				'permission_callback' => $allowed,
				'args'                => $body,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/templates/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => $this->read( ... ),
					'permission_callback' => $allowed,
					'args'                => $id,
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => $this->update( ... ),
					'permission_callback' => $allowed,
					'args'                => $id + $body,
				),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/templates/preview',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => $this->preview( ... ),
				'permission_callback' => $allowed,
				'args'                => array(
					'definition' => $body['definition'],
					'pass'       => array(
						'type'    => 'boolean',
						'default' => false,
					),
					'sample'     => array(
						'type'    => 'string',
						'enum'    => array( 'short', 'long' ),
						'default' => 'short',
					),
				),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/fonts/(?P<index>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => $this->font( ... ),
				'permission_callback' => $allowed,
			)
		);
	}

	private function read( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$template = $this->container->ports->templates->find( (int) $request['id'] );
		if ( null === $template ) {
			return new WP_Error( 'vvoleman_vouchers_not_found', __( 'Template not found.', 'vvoleman-vouchers' ), array( 'status' => 404 ) );
		}
		return new WP_REST_Response( $this->payload( $template ) );
	}

	private function create( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return $this->guard(
			fn(): WP_REST_Response => new WP_REST_Response(
				$this->payload( $this->container->manage_templates->create( (string) $request['name'], self::definition( $request ), get_current_user_id() ) ),
				201
			)
		);
	}

	private function update( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return $this->guard(
			fn(): WP_REST_Response => new WP_REST_Response(
				$this->payload( $this->container->manage_templates->update( (int) $request['id'], (string) $request['name'], self::definition( $request ), get_current_user_id() ) )
			)
		);
	}

	/**
	 * Náhled: skutečné PDF s krátkými nebo dlouhými ukázkovými údaji (base64, editor z něj udělá blob).
	 *
	 * @param WP_REST_Request $request Požadavek.
	 */
	private function preview( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		return $this->guard(
			function () use ( $request ): WP_REST_Response {
				$c       = $this->container;
				$voucher = 'long' === $request['sample']
					? SampleVoucher::long( $c->ports->issuance, $c->ports->clock )
					: SampleVoucher::create( $c->ports->issuance, $c->ports->clock, (bool) $request['pass'] );
				$pdf     = $c->ports->renderer->render( self::definition( $request ), $c->documents->placeholders( $voucher ) );
				return new WP_REST_Response( array( 'pdf' => base64_encode( $pdf ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PDF v JSON odpovědi.
			}
		);
	}

	/**
	 * Soubor fontu pro náhled v editoru (nahrané fonty nejsou veřejně přístupné).
	 *
	 * @param WP_REST_Request $request Požadavek.
	 */
	private function font( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$face = $this->fonts->faces()[ (int) $request['index'] ] ?? null;
		if ( ! $face instanceof FontFace || ! is_readable( $face->path ) ) {
			return new WP_Error( 'vvoleman_vouchers_not_found', __( 'Font not found.', 'vvoleman-vouchers' ), array( 'status' => 404 ) );
		}
		$content = file_get_contents( $face->path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokální soubor fontu.
		return new WP_REST_Response( array( 'data' => base64_encode( (string) $content ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- font v JSON odpovědi.
	}

	/**
	 * @return array<string, mixed>
	 */
	private function payload( Template $template ): array {
		return array(
			'id'          => $template->id,
			'name'        => $template->name,
			'enabled'     => $template->enabled,
			'revision_id' => $template->revision_id,
			'definition'  => $this->container->manage_templates->definition_of( $template )?->to_array(),
		);
	}

	/**
	 * @param WP_REST_Request $request Požadavek s polem definition.
	 */
	private static function definition( WP_REST_Request $request ): TemplateDefinition {
		$definition = $request['definition'];
		return TemplateDefinition::from_array( is_array( $definition ) ? $definition : array() );
	}

	/**
	 * Doménové chyby vrátí jako 400 se zprávou (zprávy jsou bez osobních údajů).
	 *
	 * @param callable(): WP_REST_Response $action Akce.
	 */
	private function guard( callable $action ): WP_REST_Response|WP_Error {
		try {
			return $action();
		} catch ( TemplateNotFound $e ) {
			return new WP_Error( 'vvoleman_vouchers_not_found', $e->getMessage(), array( 'status' => 404 ) );
		} catch ( VoucherException $e ) {
			return new WP_Error( 'vvoleman_vouchers_invalid', $e->getMessage(), array( 'status' => 400 ) );
		}
	}
}

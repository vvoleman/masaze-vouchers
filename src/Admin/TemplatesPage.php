<?php
/**
 * WooCommerce → Šablony poukazů: seznam šablon a fontů, akce přes admin-post (POST + nonce)
 * a vizuální editor (React z @wordpress/components) pro jednu šablonu.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Admin;

use Vvoleman\Vouchers\Application\Port\FontLibrary;
use Vvoleman\Vouchers\Container;
use Vvoleman\Vouchers\Contracts\Hookable;
use Vvoleman\Vouchers\Domain\Exception\TemplateInUse;
use Vvoleman\Vouchers\Domain\Exception\VoucherException;
use Vvoleman\Vouchers\Domain\Template\Placeholders;
use Vvoleman\Vouchers\Domain\Template\Template;
use Vvoleman\Vouchers\Domain\Template\TemplateDefinition;
use Vvoleman\Vouchers\Infrastructure\WordPress\CustomFonts;
use Vvoleman\Vouchers\Settings\IssuanceOptions;

final readonly class TemplatesPage implements Hookable {

	public const SLUG   = 'vvoleman-vouchers-templates';
	public const ACTION = 'vvoleman_vouchers_templates';

	/**
	 * @param Container    $container Služby.
	 * @param FontLibrary  $fonts     Všechny fonty (přibalené i nahrané).
	 * @param CustomFonts  $custom    Nahrané fonty.
	 * @param string       $plugin_file Hlavní soubor pluginu (kvůli URL).
	 */
	public function __construct(
		private Container $container,
		private FontLibrary $fonts,
		private CustomFonts $custom,
		private string $plugin_file,
	) {}

	public function register(): void {
		add_action( 'admin_menu', $this->menu( ... ) );
		add_action( 'admin_post_' . self::ACTION, $this->handle( ... ) );
	}

	private function menu(): void {
		$hook = add_submenu_page(
			'woocommerce',
			__( 'Voucher templates', 'vvoleman-vouchers' ),
			__( 'Voucher templates', 'vvoleman-vouchers' ),
			Capabilities::TEMPLATES,
			self::SLUG,
			$this->render( ... )
		);
		if ( false !== $hook ) {
			add_action( 'load-' . $hook, $this->load( ... ) );
		}
	}

	private function load(): void {
		if ( null !== $this->editing() ) {
			$this->enqueue_editor();
		}
	}

	private function render(): void {
		if ( ! current_user_can( Capabilities::TEMPLATES ) ) {
			wp_die( esc_html__( 'You are not allowed to manage voucher templates.', 'vvoleman-vouchers' ), 403 );
		}
		echo '<div class="wrap">';
		Notices::render();
		if ( null !== $this->editing() ) {
			echo '<hr class="wp-header-end"><div id="vvoleman-vouchers-editor"><p>' . esc_html__( 'Loading the editor…', 'vvoleman-vouchers' ) . '</p></div></div>';
			return;
		}
		$this->render_list();
		echo '</div>';
	}

	/**
	 * ID upravované šablony, 0 = nová, null = seznam.
	 */
	private function editing(): ?int {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- jen výběr obrazovky, nic se nemění.
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
		$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		// phpcs:enable
		return 'edit' === $view ? $id : null;
	}

	private function render_list(): void {
		$templates = $this->container->ports->templates->all();
		$default   = $this->container->ports->issuance->default_template_id();
		$new_url   = add_query_arg(
			array(
				'page' => self::SLUG,
				'view' => 'edit',
			),
			admin_url( 'admin.php' )
		);

		printf(
			'<h1 class="wp-heading-inline">%s</h1> <a href="%s" class="page-title-action">%s</a><hr class="wp-header-end">',
			esc_html__( 'Voucher templates', 'vvoleman-vouchers' ),
			esc_url( $new_url ),
			esc_html__( 'Add template', 'vvoleman-vouchers' )
		);
		echo '<table class="widefat striped"><thead><tr>';
		foreach ( array( __( 'Name', 'vvoleman-vouchers' ), __( 'Status', 'vvoleman-vouchers' ), __( 'Last change', 'vvoleman-vouchers' ), __( 'Actions', 'vvoleman-vouchers' ) ) as $heading ) {
			echo '<th scope="col">' . esc_html( $heading ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		if ( array() === $templates ) {
			echo '<tr><td colspan="4">' . esc_html__( 'No templates yet. Vouchers use the built-in template until you add one.', 'vvoleman-vouchers' ) . '</td></tr>';
		}
		foreach ( $templates as $template ) {
			$this->render_row( $template, $template->id === $default );
		}
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Import template', 'vvoleman-vouchers' ) . '</h2>';
		$this->form_open( 'import', true );
		echo '<input type="file" name="template_file" accept=".json,application/json" required> ';
		submit_button( __( 'Import', 'vvoleman-vouchers' ), 'secondary', 'submit', false );
		echo '<p class="description">' . esc_html__( 'Images are not part of the export; choose them again after the import.', 'vvoleman-vouchers' ) . '</p></form>';

		$this->render_fonts();
	}

	private function render_row( Template $template, bool $is_default ): void {
		$id       = (int) $template->id;
		$edit_url = add_query_arg(
			array(
				'page' => self::SLUG,
				'view' => 'edit',
				'id'   => $id,
			),
			admin_url( 'admin.php' )
		);
		$status   = $template->enabled ? __( 'Enabled', 'vvoleman-vouchers' ) : __( 'Disabled', 'vvoleman-vouchers' );
		if ( $is_default ) {
			$status .= ', ' . __( 'default', 'vvoleman-vouchers' );
		}
		echo '<tr><td><strong><a href="' . esc_url( $edit_url ) . '">' . esc_html( $template->name ) . '</a></strong></td>';
		echo '<td>' . esc_html( $status ) . '</td>';
		echo '<td>' . esc_html( (string) wp_date( (string) get_option( 'date_format' ) . ' ' . (string) get_option( 'time_format' ), $template->updated_at->getTimestamp() ) ) . '</td><td>';
		echo '<a class="button button-small" href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit', 'vvoleman-vouchers' ) . '</a> ';
		$this->action_button( 'duplicate', $id, __( 'Duplicate', 'vvoleman-vouchers' ) );
		$this->action_button( 'toggle', $id, $template->enabled ? __( 'Disable', 'vvoleman-vouchers' ) : __( 'Enable', 'vvoleman-vouchers' ) );
		if ( ! $is_default && $template->enabled ) {
			$this->action_button( 'default', $id, __( 'Make default', 'vvoleman-vouchers' ) );
		}
		$this->action_button( 'export', $id, __( 'Export', 'vvoleman-vouchers' ) );
		$this->action_button( 'delete', $id, __( 'Delete', 'vvoleman-vouchers' ), true );
		echo '</td></tr>';
	}

	private function render_fonts(): void {
		echo '<h2>' . esc_html__( 'Fonts', 'vvoleman-vouchers' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Bundled fonts support Czech. Upload your own TTF (or OTF with TrueType outlines) for each weight you need.', 'vvoleman-vouchers' ) . '</p>';
		echo '<table class="widefat striped" style="max-width:720px"><thead><tr><th>' . esc_html__( 'Font', 'vvoleman-vouchers' ) . '</th><th>' . esc_html__( 'Weight', 'vvoleman-vouchers' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $this->fonts->faces() as $face ) {
			echo '<tr><td>' . esc_html( $face->label . ( $face->italic ? ' ' . __( '(italic)', 'vvoleman-vouchers' ) : '' ) ) . '</td><td>' . esc_html( (string) $face->weight ) . '</td><td>';
			if ( $face->custom ) {
				$this->form_open( 'font_delete' );
				printf(
					'<input type="hidden" name="family" value="%s"><input type="hidden" name="weight" value="%d"><input type="hidden" name="italic" value="%d">',
					esc_attr( $face->family ),
					(int) $face->weight,
					$face->italic ? 1 : 0
				);
				submit_button( __( 'Delete', 'vvoleman-vouchers' ), 'small link-delete', 'submit', false );
				echo '</form>';
			} else {
				esc_html_e( 'bundled', 'vvoleman-vouchers' );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';

		echo '<h3>' . esc_html__( 'Upload font', 'vvoleman-vouchers' ) . '</h3>';
		$this->form_open( 'font_upload', true );
		echo '<p><input type="file" name="font_file" accept=".ttf,.otf" required></p>';
		echo '<p><label>' . esc_html__( 'Family name', 'vvoleman-vouchers' ) . ' <input type="text" name="label" class="regular-text" placeholder="' . esc_attr__( 'From the file', 'vvoleman-vouchers' ) . '"></label></p>';
		echo '<p><label>' . esc_html__( 'Weight', 'vvoleman-vouchers' ) . ' <select name="weight"><option value="">' . esc_html__( 'From the file', 'vvoleman-vouchers' ) . '</option>';
		foreach ( range( 100, 900, 100 ) as $weight ) {
			echo '<option value="' . (int) $weight . '">' . (int) $weight . '</option>';
		}
		echo '</select></label> <label><input type="checkbox" name="italic" value="1"> ' . esc_html__( 'Italic', 'vvoleman-vouchers' ) . '</label></p>';
		submit_button( __( 'Upload font', 'vvoleman-vouchers' ), 'secondary', 'submit', false );
		echo '</form>';
	}

	private function form_open( string $operation, bool $upload = false ): void {
		printf(
			'<form method="post" action="%s"%s style="display:inline">',
			esc_url( admin_url( 'admin-post.php' ) ),
			$upload ? ' enctype="multipart/form-data"' : ''
		);
		printf( '<input type="hidden" name="action" value="%s"><input type="hidden" name="operation" value="%s">', esc_attr( self::ACTION ), esc_attr( $operation ) );
		wp_nonce_field( self::ACTION . '_' . $operation );
	}

	private function action_button( string $operation, int $id, string $label, bool $danger = false ): void {
		$this->form_open( $operation );
		printf( '<input type="hidden" name="id" value="%d">', (int) $id );
		$confirm = $danger ? ' onclick="return confirm(' . esc_attr( (string) wp_json_encode( __( 'Delete this template?', 'vvoleman-vouchers' ) ) ) . ')"' : '';
		printf( '<button type="submit" class="button button-small%s"%s>%s</button></form> ', $danger ? ' button-link-delete' : '', $confirm, esc_html( $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $confirm je escapovaný výše.
	}

	/**
	 * Všechny akce seznamu: oprávnění, nonce podle operace, pak přesměrování zpět s hlášením.
	 */
	private function handle(): void {
		$operation = isset( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
		if ( ! current_user_can( Capabilities::TEMPLATES ) ) {
			wp_die( esc_html__( 'You are not allowed to manage voucher templates.', 'vvoleman-vouchers' ), 403 );
		}
		check_admin_referer( self::ACTION . '_' . $operation );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		try {
			match ( $operation ) {
				'duplicate'   => $this->duplicate( $id ),
				'toggle'      => $this->toggle( $id ),
				'default'     => $this->make_default( $id ),
				'delete'      => $this->delete( $id ),
				'export'      => $this->export( $id ),
				'import'      => $this->import(),
				'font_upload' => $this->upload_font(),
				'font_delete' => $this->delete_font(),
				default       => wp_die( esc_html__( 'Unknown action.', 'vvoleman-vouchers' ), 400 ),
			};
		} catch ( TemplateInUse $e ) {
			/* translators: %s: comma-separated places where the template is used. */
			Notices::add( sprintf( __( 'The template is in use and cannot be deleted: %s. Disable it instead.', 'vvoleman-vouchers' ), implode( ', ', $e->used_by ) ), 'error' );
		} catch ( VoucherException $e ) {
			Notices::add( $e->getMessage(), 'error' );
		}
		wp_safe_redirect( add_query_arg( 'page', self::SLUG, admin_url( 'admin.php' ) ) );
		exit;
	}

	private function duplicate( int $id ): void {
		$name = $this->container->ports->templates->find( $id )->name ?? '';
		/* translators: %s: template name. */
		$this->container->manage_templates->duplicate( $id, sprintf( __( '%s (copy)', 'vvoleman-vouchers' ), $name ), get_current_user_id() );
		Notices::add( __( 'Template duplicated.', 'vvoleman-vouchers' ) );
	}

	private function toggle( int $id ): void {
		$template = $this->container->ports->templates->find( $id );
		if ( null !== $template ) {
			$this->container->manage_templates->set_enabled( $id, ! $template->enabled );
			Notices::add( $template->enabled ? __( 'Template disabled.', 'vvoleman-vouchers' ) : __( 'Template enabled.', 'vvoleman-vouchers' ) );
		}
	}

	private function make_default( int $id ): void {
		if ( null !== $this->container->ports->templates->find( $id ) ) {
			update_option( IssuanceOptions::DEFAULT_TEMPLATE, $id, false );
			Notices::add( __( 'Default template changed.', 'vvoleman-vouchers' ) );
		}
	}

	private function delete( int $id ): void {
		$this->container->manage_templates->delete( $id );
		Notices::add( __( 'Template deleted.', 'vvoleman-vouchers' ) );
	}

	private function export( int $id ): never {
		$json     = $this->container->manage_templates->export( $id );
		$name     = $this->container->ports->templates->find( $id )->name ?? 'template';
		$filename = sanitize_file_name( 'voucher-template-' . sanitize_title( $name ) . '.json' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON ke stažení, ne HTML.
		exit;
	}

	private function import(): void {
		$file = $this->uploaded( 'template_file' );
		if ( null === $file || $file['size'] > 1024 * 1024 ) {
			Notices::add( __( 'Choose an exported template file (JSON, up to 1 MB).', 'vvoleman-vouchers' ), 'error' );
			return;
		}
		$template = $this->container->manage_templates->import( (string) file_get_contents( $file['tmp_name'] ), get_current_user_id() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- dočasný soubor uploadu.
		/* translators: %s: template name. */
		Notices::add( sprintf( __( 'Template "%s" imported.', 'vvoleman-vouchers' ), $template->name ) );
	}

	private function upload_font(): void {
		$file = $this->uploaded( 'font_file' );
		if ( null === $file ) {
			Notices::add( __( 'Choose a font file.', 'vvoleman-vouchers' ), 'error' );
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce ověřen v handle().
		$label  = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
		$weight = isset( $_POST['weight'] ) && '' !== $_POST['weight'] ? absint( $_POST['weight'] ) : null;
		$italic = ! empty( $_POST['italic'] );
		// phpcs:enable
		$face = $this->custom->add( $file['tmp_name'], $file['name'], $label, $weight, $italic );
		/* translators: 1: font family, 2: weight. */
		Notices::add( sprintf( __( 'Font %1$s %2$d uploaded.', 'vvoleman-vouchers' ), $face->label, $face->weight ) );
	}

	private function delete_font(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce ověřen v handle().
		$family = isset( $_POST['family'] ) ? sanitize_key( wp_unslash( $_POST['family'] ) ) : '';
		$weight = isset( $_POST['weight'] ) ? absint( $_POST['weight'] ) : 0;
		$italic = ! empty( $_POST['italic'] );
		// phpcs:enable
		$this->custom->remove( $family, $weight, $italic );
		Notices::add( __( 'Font deleted. Texts using it fall back to DejaVu Sans.', 'vvoleman-vouchers' ) );
	}

	/**
	 * @param string $field Název pole.
	 * @return array{name: string, tmp_name: string, size: int}|null
	 */
	private function uploaded( string $field ): ?array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- nonce ověřen v handle(), tmp_name ověří is_uploaded_file.
		$file = $_FILES[ $field ] ?? null;
		if ( ! is_array( $file ) || UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_uploaded_file( (string) $file['tmp_name'] ) ) {
			return null;
		}
		return array(
			'name'     => sanitize_file_name( (string) $file['name'] ),
			'tmp_name' => (string) $file['tmp_name'],
			'size'     => (int) $file['size'],
		);
		// phpcs:enable
	}

	private function enqueue_editor(): void {
		$dir   = dirname( $this->plugin_file );
		$asset = $dir . '/build/template-editor/index.asset.php';
		if ( ! is_readable( $asset ) ) {
			return;
		}
		/** @var array{dependencies: list<non-empty-string>, version: string} $meta */
		$meta = require $asset;
		wp_enqueue_media();
		wp_enqueue_script( 'vvoleman-vouchers-editor', plugins_url( 'build/template-editor/index.js', $this->plugin_file ), $meta['dependencies'], $meta['version'], true );
		wp_set_script_translations( 'vvoleman-vouchers-editor', 'vvoleman-vouchers', $dir . '/languages' );
		if ( is_readable( $dir . '/build/template-editor/style-index.css' ) ) {
			wp_enqueue_style( 'vvoleman-vouchers-editor', plugins_url( 'build/template-editor/style-index.css', $this->plugin_file ), array( 'wp-components' ), $meta['version'] );
		} else {
			wp_enqueue_style( 'wp-components' );
		}
		wp_add_inline_script( 'vvoleman-vouchers-editor', 'window.vvolemanVouchersEditor = ' . wp_json_encode( $this->editor_data() ) . ';', 'before' );
	}

	/**
	 * @return array<string, mixed>
	 */
	private function editor_data(): array {
		$id           = (int) $this->editing();
		$template     = $id > 0 ? $this->container->ports->templates->find( $id ) : null;
		$definition   = null !== $template ? $this->container->manage_templates->definition_of( $template ) : null;
		$definition ??= $this->container->template_resolver->definition( null );
		$c            = $this->container;
		$sample       = $c->documents->placeholders( SampleVoucher::create( $c->ports->issuance, $c->ports->clock ) );

		$fonts = array();
		foreach ( $this->fonts->faces() as $index => $face ) {
			$fonts[] = array(
				'index'  => $index,
				'family' => $face->family,
				'label'  => $face->label,
				'weight' => $face->weight,
				'italic' => $face->italic,
				'url'    => $face->custom ? '' : $this->font_url( $face->path ),
			);
		}
		return array(
			'id'           => null !== $template ? $template->id : null,
			'name'         => null !== $template ? $template->name : __( 'New template', 'vvoleman-vouchers' ),
			'definition'   => $definition->to_array(),
			'images'       => $this->image_urls( $definition ),
			'fonts'        => $fonts,
			'placeholders' => array_combine( Placeholders::NAMES, array_map( static fn( string $name ): string => $sample->values[ $name ] ?? '', Placeholders::NAMES ) ),
			'listUrl'      => add_query_arg( 'page', self::SLUG, admin_url( 'admin.php' ) ),
			'editUrl'      => add_query_arg(
				array(
					'page' => self::SLUG,
					'view' => 'edit',
				),
				admin_url( 'admin.php' )
			),
		);
	}

	private function font_url( string $path ): string {
		$plugin_dir = dirname( $this->plugin_file );
		return str_starts_with( $path, $plugin_dir ) ? plugins_url( ltrim( substr( $path, strlen( $plugin_dir ) ), '/' ), $this->plugin_file ) : '';
	}

	/**
	 * @return array<int, string>
	 */
	private function image_urls( TemplateDefinition $definition ): array {
		$urls = array();
		foreach ( $definition->pages as $page ) {
			foreach ( $page->image_ids() as $image_id ) {
				$url = wp_get_attachment_image_url( $image_id, 'full' );
				if ( false !== $url ) {
					$urls[ $image_id ] = $url;
				}
			}
		}
		return $urls;
	}
}

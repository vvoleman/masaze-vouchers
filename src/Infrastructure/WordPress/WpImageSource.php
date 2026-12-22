<?php
/**
 * Obrázky šablony z knihovny médií jako data URI. Jen PNG a JPEG do 10 MB.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\WordPress;

use Vvoleman\Vouchers\Infrastructure\Pdf\EmbeddedImage;
use Vvoleman\Vouchers\Infrastructure\Pdf\ImageSource;

final class WpImageSource implements ImageSource {

	private const MAX_BYTES = 10 * 1024 * 1024;

	private const TYPES = array( 'image/png', 'image/jpeg' );

	/** @var array<int, EmbeddedImage|null> */
	private array $cache = array();

	public function image( int $image_id ): ?EmbeddedImage {
		if ( ! array_key_exists( $image_id, $this->cache ) ) {
			$this->cache[ $image_id ] = $this->load( $image_id );
		}
		return $this->cache[ $image_id ];
	}

	private function load( int $image_id ): ?EmbeddedImage {
		if ( 'attachment' !== get_post_type( $image_id ) ) {
			return null;
		}
		$path = get_attached_file( $image_id );
		if ( ! is_string( $path ) || ! is_readable( $path ) || filesize( $path ) > self::MAX_BYTES ) {
			return null;
		}
		$type = wp_check_filetype( $path )['type'];
		$info = getimagesize( $path );
		if ( ! in_array( $type, self::TYPES, true ) || false === $info || $info['mime'] !== $type ) {
			return null;
		}
		$content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokální soubor z knihovny médií.
		return false === $content ? null : new EmbeddedImage( 'data:' . $type . ';base64,' . base64_encode( $content ), (int) $info[0], (int) $info[1] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- data URI obrázku pro PDF.
	}
}

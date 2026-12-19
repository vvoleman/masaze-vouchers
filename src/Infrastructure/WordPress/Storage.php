<?php
/**
 * Složky pluginu v uploads (cache metrik fontů pro Dompdf, nahrané fonty).
 * Poukazy ani PDF se sem nikdy neukládají. Přímý přístup z webu je zakázaný.
 *
 * @package Vvoleman\Vouchers
 */

declare(strict_types=1);

namespace Vvoleman\Vouchers\Infrastructure\WordPress;

use RuntimeException;

final class Storage {

	public const ROOT = 'vvoleman-vouchers';

	/**
	 * Absolutní cesta k podsložce; vytvoří ji i s ochranou proti výpisu a přímému přístupu.
	 *
	 * @param string $name Podsložka (cache, fonts).
	 * @throws RuntimeException Když složku nejde vytvořit.
	 */
	public static function dir( string $name ): string {
		$base = wp_upload_dir( null, false )['basedir'] . '/' . self::ROOT;
		$dir  = $base . '/' . $name;
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			throw new RuntimeException( 'Cannot create the plugin storage directory.' );
		}
		foreach ( array( $base, $dir ) as $path ) {
			self::protect( $path );
		}
		return $dir;
	}

	private static function protect( string $dir ): void {
		$files = array(
			'index.php' => "<?php\n// Silence is golden.\n",
			'.htaccess' => "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
		);
		foreach ( $files as $file => $content ) {
			if ( ! file_exists( $dir . '/' . $file ) ) {
				file_put_contents( $dir . '/' . $file, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- ochranné soubory ve vlastní složce.
			}
		}
	}
}

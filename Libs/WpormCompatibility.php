<?php
/**
 * Composer build step for the bundled WPORM dependency.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Libs;

use Composer\Script\Event;
use RuntimeException;

/** Make the database argument explicitly nullable in the bundled WPORM constructor. */
final class WpormCompatibility {
	/**
	 * Handle both a fresh dependency install and a repeated autoload dump.
	 *
	 * @param Event $event Composer script event.
	 * @throws RuntimeException When the installed source cannot be patched.
	 */
	public static function apply( Event $event ): void {
		$vendor_dir = $event->getComposer()->getConfig()->get( 'vendor-dir' );
		$file       = $vendor_dir . '/mjkhajeh/wporm/SchemaBuilder.php';
		$original   = 'public function __construct(wpdb $db = null)';
		$fixed      = 'public function __construct(?wpdb $db = null)';
		// Composer runs before WordPress and reads the installed local package.
		$source = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( false === $source ) {
			throw new RuntimeException( 'Could not read the installed WPORM SchemaBuilder.' );
		}
		if ( 1 === substr_count( $source, $fixed ) && false === strpos( $source, $original ) ) {
			return;
		}
		if ( 1 !== substr_count( $source, $original ) || false !== strpos( $source, $fixed ) ) {
			throw new RuntimeException( 'WPORM SchemaBuilder has changed. Review its constructor before packaging.' );
		}
		$source = str_replace( $original, $fixed, $source );
		if ( strlen( $source ) !== file_put_contents( $file, $source, LOCK_EX ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Local Composer build, outside WordPress.
			throw new RuntimeException( 'Could not write the WPORM constructor compatibility fix.' );
		}
	}
}

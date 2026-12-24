<?php
/**
 * Sheyda Panel Loader.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Core;

/** Bootstrap the Composer mappings before client registration hooks run. */
final class Loader {
	/**
	 * Load dependencies from this copy of the framework.
	 *
	 * @param string $entry Framework entry file.
	 * @internal Called by Init.php with its own absolute filename.
	 * @return bool Whether a packaged loader is available.
	 */
	public static function load( string $entry ): bool {
		$autoload = dirname( $entry ) . '/Libs/vendor/autoload.php';
		$notice   = array( self::class, 'missing_dependencies' );
		if ( ! is_readable( $autoload ) ) {
			add_action( 'admin_notices', $notice );
			return false;
		}
		require_once $autoload;
		remove_action( 'admin_notices', $notice );
		return true;
	}

	/**
	 * Report a missing build to an administrator who can manage plugins.
	 */
	public static function missing_dependencies(): void {
		if ( current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' .
				esc_html__( 'Sheyda Panel is missing its PHP dependencies. Reinstall the packaged plugin or run composer install in Libs.', 'sheyda-panel' ) .
				'</p></div>';
		}
	}
}

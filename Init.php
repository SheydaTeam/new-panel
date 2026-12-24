<?php
/**
 * Plugin Name: Sheyda Panel
 * Version: 1.0.0.0
 * Plugin URI: https://wordpress.org/plugins/sheyda-panel/
 * Description: Modern and fast settings panel creator
 * Author: Sheyda Team
 * Author URI: https://www.rtl-theme.com/author/sheydateam/products/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: sheyda-panel
 * Domain Path: /languages
 * Requires PHP: 7.4
 * Requires at least: 6.0
 * Tested up to: 7.1
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Core\Loader;

defined( 'ABSPATH' ) || exit;

// Multiple Clients can bundle a copy. Use the first one with installed dependencies.
if ( defined( 'SHEYDA_PANEL_FILE' ) ) {
	return;
}
if ( ! class_exists( Loader::class, false ) ) {
	require_once __DIR__ . '/Core/Loader.php';
}
if ( ! Loader::load( __FILE__ ) ) {
	return;
}

define( 'SHEYDA_PANEL_FILE', __FILE__ );
define( 'SHEYDA_PANEL_VERSION', '1.0.0.0' );

// Retain the constants used by the existing public helpers and AJAX factory.
defined( 'SHEYDA_DIR' ) || define( 'SHEYDA_DIR', __DIR__ . '/' );
defined( 'SHEYDA_URI' ) || define( 'SHEYDA_URI', plugin_dir_url( __FILE__ ) );
defined( 'SHEYDA_VERSION' ) || define( 'SHEYDA_VERSION', SHEYDA_PANEL_VERSION );
defined( 'SHEYDA_DEV' ) || define( 'SHEYDA_DEV', true );
defined( 'SHEYDA_IS_LOCAL' ) || define( 'SHEYDA_IS_LOCAL', ! empty( $_SERVER['SERVER_NAME'] ) && 'localhost' === $_SERVER['SERVER_NAME'] );

// Conditional declaration lets clients include the entry file more than once.
if ( ! class_exists( Init::class, false ) ) {
	/** Backwards-compatible entry point for plugin and theme clients. */
	final class Init {
		/**
		 * Attach Core once per request.
		 */
		public static function init(): void {
			Application::instance()->init();
		}
	}
}

Init::init();
require_once SHEYDA_DIR . '/Examples/MixedPanel.php';

<?php
/**
 * Observe translation timing before WordPress loads the framework or its Clients.
 * Installed as a must-use plugin only in the private integration site.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Core;

use Sheyda\Panel\Core\Application;

if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) || ! defined( 'SHEYDA_PANEL_TEST_I18N' ) ) {
	return;
}

/**
 * Install a real language pack in the disposable site so JIT loading is observable.
 *
 * @throws \RuntimeException When the operation fails.
 */
function install_test_catalog(): void {
	$directory = WP_LANG_DIR . '/plugins';
	$file      = $directory . '/sheyda-panel-en_US.mo';
	if ( ! is_file( $file ) ) {
		require_once ABSPATH . WPINC . '/pomo/mo.php';
		$mo = new \MO();
		$mo->set_header( 'Content-Type', 'text/plain; charset=UTF-8' );
		$mo->add_entry(
			new \Translation_Entry(
				array(
					'singular'     => 'Brand settings',
					'translations' => array( 'Translated brand settings' ),
				)
			)
		);
		if ( ! wp_mkdir_p( $directory ) || ! $mo->export_to_file( $file ) ) {
			throw new \RuntimeException( 'Could not install the test translation catalog.' );
		}
	}
}

install_test_catalog();

$sheyda_timing_domains = array( 'sheyda-panel', 'mj-whitebox' );
add_action(
	'load_textdomain',
	static function ( $domain ) use ( $sheyda_timing_domains ) {
		if ( in_array( $domain, $sheyda_timing_domains, true ) && ! did_action( 'init' ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Early translation timing diagnostic before WordPress boot.
			throw new \RuntimeException( "Early textdomain load: $domain" );
		}
	}
);
foreach ( $sheyda_timing_domains as $sheyda_domain ) {
	// Also detect lookups when WordPress already cached a domain or found no file.
	add_filter(
		'gettext_' . $sheyda_domain,
		static function ( $translation ) use ( $sheyda_domain ) {
			if ( ! did_action( 'init' ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Early translation timing diagnostic before WordPress boot.
				throw new \RuntimeException( "Early gettext lookup: $sheyda_domain" );
			}
			return $translation;
		}
	);
}
add_action(
	'sheyda/panel/register',
	static function ( $panel ) {
		if ( in_array( $panel->get_name(), array( 'theme_brand', 'plugin_delivery', 'site_settings' ), true ) && ! did_action( 'init' ) ) {
			throw new \RuntimeException( 'Example or generated Panel registered before init.' );
		}
	}
);

// An embedding Client may invoke the public loader before init.
add_action(
	'plugins_loaded',
	static function () {
		Application::instance()->load_translations();
	}
);

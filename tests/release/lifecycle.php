<?php
/**
 * Exercise plugin management on a fresh, disposable WordPress installation.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Release;

use Sheyda\Panel\Panel\Panel;

if ( 'cli' !== PHP_SAPI || empty( $argv[4] ) ) {
	exit( 1 );
}
list( , $site, $stage, $archive, $older ) = $argv;
define( 'FS_METHOD', 'direct' );
define( 'WP_ADMIN', true );
if ( 'install' === $stage ) {
	define( 'WP_INSTALLING', true );
}
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/';
require $site . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 );
}
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
$entry = 'sheyda-panel/Init.php';
$check = static function ( $ok, $message ) {
	if ( ! $ok || is_wp_error( $ok ) ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI test diagnostic.
		throw new \RuntimeException( $message . ( is_wp_error( $ok ) ? ': ' . $ok->get_error_code() : '' ) );
	}
};
if ( 'install' === $stage ) {
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	add_filter( 'pre_wp_mail', '__return_true' );
	wp_install( 'Package test', 'testadmin', 'test@example.test', false, '', wp_generate_password() );
}
wp_set_current_user( 1 );
// Isolate the local ZIP operation from unrelated WordPress.org update polling.
foreach ( array( 'wp_version_check', 'wp_update_plugins', 'wp_update_themes' ) as $poll ) {
	remove_action( 'upgrader_process_complete', $poll );
}
$installer = new \Plugin_Upgrader( new \Automatic_Upgrader_Skin() );
$option    = 'sheyda_package_upgrade';
switch ( $stage ) {
	case 'install':
		$check( $installer->install( $archive ), 'Clean ZIP install' );
		$check( null === activate_plugin( $entry ), 'Initial activation' );
		break;
	case 'deactivate':
		$check( is_plugin_active( $entry ) && defined( 'SHEYDA_PANEL_FILE' ), 'Active on next request' );
		deactivate_plugins( $entry );
		break;
	case 'baseline':
		$check( ! is_plugin_active( $entry ) && ! defined( 'SHEYDA_PANEL_FILE' ), 'Inactive on next request' );
		$check( $installer->install( $older, array( 'overwrite_package' => true ) ), 'Install previous-version fixture' );
		$check( null === activate_plugin( $entry ), 'Fixture activation' );
		break;
	case 'upgrade':
		$check( defined( 'SHEYDA_PACKAGE_FIXTURE' ) && is_plugin_active( $entry ), 'Previous-version fixture active' );
		update_option(
			$option,
			array(
				'general'             => array( 'old' => 'preserved' ),
				'__sheyda_panel_meta' => array( 'schema_version' => 1 ),
			)
		);
		$check( $installer->install( $archive, array( 'overwrite_package' => true ) ), 'Replace active plugin from ZIP' );
		break;
	case 'verify':
		$check( is_plugin_active( $entry ) && defined( 'SHEYDA_PANEL_FILE' ) && ! defined( 'SHEYDA_PACKAGE_FIXTURE' ), 'New code activated on next request' );
		$panel = new Panel(
			array(
				'name'           => 'Package',
				'options_name'   => $option,
				'schema_version' => 2,
			)
		);
		$panel->add_migration(
			2,
			static function ( $settings ) {
				$settings['general']['title'] = $settings['general']['old'];
				unset( $settings['general']['old'] );
				return $settings;
			}
		);
		$panel->storage()->snapshot( 'en_US' );
		$stored = get_option( $option );
		$check( array( 'title' => 'preserved' ) === $stored['general'] && 2 === $stored['__sheyda_panel_meta']['schema_version'], 'Settings preserved and migrated after upgrade' );
		break;
	default:
		throw new \UnexpectedValueException( 'Unknown lifecycle stage.' );
}
echo 'Package ' . esc_html( $stage ) . " passed\n";

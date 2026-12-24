<?php
/**
 * Verify generated registration code against the real Component catalog and WordPress.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Extensibility;

use Sheyda\Panel\Components\Catalog;
use Sheyda\Panel\Core\Application;

if ( 'cli' !== PHP_SAPI || empty( $argv[2] ) ) {
	exit( 1 );
}
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/';
define( 'WP_ADMIN', true );
require $argv[1] . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 );
}
require $argv[2];
$client = Application::instance()->panel_manager()->get( 'docs_client' );
if ( ! $client || "Editor's reference" !== $client->get_args()['page_title'] || ! $client->get_section( 'main' ) ) {
	throw new \RuntimeException( 'Generated Panel or Section failed' );
}
$help     = $client->get_page( 'help' );
$settings = $client->get_page( 'settings' );
if ( '<p>&lt;Help&gt;</p>' !== $help->get_args()['render_callback']( $client, $help, array() ) || ! $settings->get_part( 'brand' ) ) {
	throw new \RuntimeException( 'Generated Page or Part failed' );
}
foreach ( Catalog::TYPES as $component_type => $class ) {
	$field = $settings->get_component_definition( 'example_' . $component_type );
	if ( ! $field || $component_type !== $field->get_type() ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI test diagnostic.
		throw new \RuntimeException( 'Invalid generated Component: ' . $component_type );
	}
}
if ( "Editor's \\file <input>" !== $settings->get_component_definition( 'example_input' )->get_args()['placeholder'] ) {
	throw new \RuntimeException( 'Generated PHP did not preserve the original string' );
}
echo "Generated PHP: Panel, Section, Automatic and Custom Pages, Part and 27 Component registrations passed\n";

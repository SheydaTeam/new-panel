<?php
/**
 * Frontend standalone rendering exercises asset isolation on an actual frontend request.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Components;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Components\Catalog;
if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
	exit( 1 );
}
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/';
require $argv[1] . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 );
}
$app    = Application::instance();
$engine = $app->component_engine();
$before = array( wp_styles()->queue, wp_scripts()->queue, has_action( 'wp_print_footer_scripts', array( '_WP_Editors', 'editor_js' ) ) );
foreach ( array_unique( Catalog::TYPES ) as $component_type => $class ) {
	$html = $engine->render( $component_type, array( 'id' => 'standalone' ) );
	if ( false === strpos( $html, 'data-sheyda-component' ) ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- CLI fixture diagnostic.
		throw new \RuntimeException( $component_type );
	}
}
$after = array( wp_styles()->queue, wp_scripts()->queue, has_action( 'wp_print_footer_scripts', array( '_WP_Editors', 'editor_js' ) ) );
if ( $before !== $after || $app->assets()->records() ) {
	throw new \RuntimeException( 'Unrequested frontend library' );
}
$enabled = array(
	'id'               => 'icon',
	'file_url'         => 'assets/css/components.min.css',
	'enqueue_frontend' => true,
);
$engine->render( 'icon_picker', $enabled );
$engine->render( 'icon_picker', $enabled );
$records = $app->assets()->records();
if ( 1 !== count( $records ) || true !== $app->assets()->enqueue() ) {
	throw new \RuntimeException( 'Icon opt-in' );
}
if ( array_merge( $before[0], array( array_key_first( $records ) ) ) !== wp_styles()->queue || wp_scripts()->queue !== $before[1] ) {
	throw new \RuntimeException( 'Opted-in Icon Picker must enqueue only its stylesheet' );
}
echo "Frontend: 24 standalone types, unchanged queues, deduplicated icon opt-in passed\n";

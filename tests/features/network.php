<?php
/**
 * Create and exercise a real WordPress subdirectory network in the disposable database.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Features;

use Sheyda\Panel\Panel\Panel;
if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
	exit( 1 ); }
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$install                = 'install' === $argv[2];
if ( $install ) {
	define( 'WP_INSTALLING_NETWORK', true );
}
require $argv[1] . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 ); }
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
wp_set_current_user( 1 );
add_filter( 'pre_wp_mail', '__return_true' );
if ( $install ) {
	foreach ( $wpdb->tables( 'ms_global' ) as $table => $prefixed ) {
		$wpdb->$table = $prefixed;
	}
	update_option( 'siteurl', 'http://example.test' );
	update_option( 'home', 'http://example.test' );
	install_network();
	$result = populate_network( 1, 'example.test', 'network@example.test', 'Feature verification', '/', false );
	if ( true !== $result ) {
		throw new \RuntimeException( $result->get_error_message() ); }
	exit;
}
$count = 0;
$check = static function ( $ok, $message ) use ( &$count ) {
	if ( ! $ok ) {
		throw new \RuntimeException( $message );
	} ++$count;
};
$check( is_multisite() && 1 === get_current_blog_id(), 'network boot' );
$id = wpmu_create_blog( 'example.test', '/second/', 'Second', 1 );
$check( ! is_wp_error( $id ) && $id > 1, 'second site' );
$p    = new Panel(
	array(
		'name'         => 'Isolated',
		'options_name' => 'sheyda_network_sample',
	)
);
$s    = $p->add_section(
	array(
		'id'    => 'main',
		'label' => 'Main',
	)
);
$page = $s->add_page(
	array(
		'id'    => 'colors',
		'type'  => 'automatic',
		'title' => 'Colors',
	)
);
$page->add_component(
	'color',
	array(
		'id'       => 'accent',
		'selector' => '.example',
		'css'      => array( 'color' => array( 'format' => 'color' ) ),
	)
);
$save = static function ( $value ) use ( $p ) {
	return $p->submission_processor()->submit(
		array(
			'colors' => array(
				'__page_present' => '1',
				'accent'         => $value,
			),
		)
	);
};
$check( $save( '#111' )['success'], 'primary save' );
$first   = $p->css()->current();
$export  = $p->transfer()->export();
$preview = $p->transfer()->preview( $export['json'], $export['filename'] );
switch_to_blog( $id );
$available = static function ( $languages ) {
	$languages[] = 'de_DE';
	return $languages;
};
add_filter( 'get_available_languages', $available );
$check( update_option( 'WPLANG', 'de_DE' ), 'initialize second site language' );
remove_filter( 'get_available_languages', $available );
$check(
	array(
		'default' => 'de_DE',
		'current' => 'de_DE',
	) === $p->storage()->languages(),
	'switched native site locale independent of main WordPress request'
);
$check( null === $p->css()->current() && ! $p->storage()->snapshot( 'de_DE' )['exists'], 'no cross-site cache/file/Option fallback' );
$check( $save( '#222' )['success'] && '#222' === get_option( 'sheyda_network_sample' )['colors']['accent'], 'independent settings' );
$second = $p->css()->current();
$check( $first['path'] !== $second['path'] && 0 === strpos( $second['path'], wp_upload_dir()['basedir'] ) && '.example{color:#222}' === file_get_contents( $second['path'] ), 'uses second site uploads' );
$check( 'http://example.test/second' === rtrim( json_decode( $p->transfer()->export()['json'], true )['metadata']['source_site'], '/' ), 'export carries current site' );
$check( is_wp_error( $p->transfer()->apply( $export['json'], $export['filename'], array(), $preview['receipt'] ) ), 'receipt cannot cross sites' );
$p->css()->cleanup();
$check( ! is_file( $second['path'] ) && is_file( $first['path'] ), 'cleanup confined to selected site' );
restore_current_blog();
$check( $p->css()->current() === $first && '#111' === get_option( 'sheyda_network_sample' )['colors']['accent'], 'restoring blog restores cache and settings' );
echo "Multisite: $count assertions passed on two WordPress sites\n";

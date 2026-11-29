<?php
/**
 * Optional real Polylang integration using a locally supplied official release archive.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Features;

use Sheyda\Panel\Panel\Panel;
if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
	exit( 1 ); }
$_SERVER['HTTP_HOST']   = 'example.test';
$_SERVER['REQUEST_URI'] = '/wp-admin/';
define( 'WP_ADMIN', true );
require $argv[1] . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 ); }
require_once ABSPATH . 'wp-admin/includes/admin.php';
if ( 'activate' === $argv[2] ) {
	$result = activate_plugin( 'polylang/polylang.php' );
	if ( is_wp_error( $result ) ) {
		throw new \RuntimeException( $result->get_error_message() ); }
	exit;
}
wp_set_current_user( 1 );
foreach ( array(
	'en' => 'en_US',
	'de' => 'de_DE',
) as $slug => $locale ) {
	$result = PLL()->model->add_language(
		array(
			'slug'       => $slug,
			'locale'     => $locale,
			'name'       => $slug,
			'flag'       => 'en' === $slug ? 'us' : 'de',
			'rtl'        => 0,
			'term_group' => 0,
		)
	);
	if ( is_wp_error( $result ) ) {
		throw new \RuntimeException( $result->get_error_message() ); }
}
PLL()->model->update_default_lang( 'en' );
PLL()->curlang = PLL()->model->get_language( 'de' );
$p             = new Panel(
	array(
		'name'         => 'PolylangNative',
		'options_name' => 'sheyda_pll_native',
	)
);
if ( array(
	'default' => 'en_US',
	'current' => 'de_DE',
) !== $p->storage()->languages() ||
	false === strpos( $p->storage()->ajax_url(), 'lang=de' ) ||
	'sheyda_pll_native_de_DE' !== $p->storage()->snapshot( 'de_DE' )['key'] ) {
	throw new \RuntimeException( 'Real Polylang locale, AJAX language or Option key mismatch.' );
}
deactivate_plugins( 'polylang/polylang.php' );
echo 'Polylang ' . POLYLANG_VERSION . ": 3 provider checks passed\n";

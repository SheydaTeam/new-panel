<?php
/**
 * Issue native test cookies to the private browser driver over stdout (never HTTP).
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Panel;

if ( 'cli' !== PHP_SAPI || count( $argv ) < 3 ) {
	exit( 1 ); }
// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- WordPress is not loaded yet before the host is set.
$_SERVER['HTTP_HOST'] = parse_url( $argv[2], PHP_URL_HOST );
require $argv[1] . '/wp-load.php';
if ( ! defined( 'SHEYDA_PANEL_TEST_SITE' ) ) {
	exit( 1 ); }
update_option( 'siteurl', $argv[2] );
update_option( 'home', $argv[2] );
/* COOKIEHASH is computed at bootstrap. Run a fresh process after the URL change. */
if ( ! isset( $argv[3] ) ) {
	exit; }
$user = 1;
if ( 'subscriber' === $argv[3] ) {
	$user = wp_insert_user(
		array(
			'user_login' => 'read_only',
			'user_pass'  => wp_generate_password(),
			'role'       => 'subscriber',
		)
	);
}
$expires = time() + HOUR_IN_SECONDS;
$token   = \WP_Session_Tokens::get_instance( $user )->create( $expires );
$cookies = array(
	AUTH_COOKIE      => wp_generate_auth_cookie( $user, $expires, 'auth', $token ),
	LOGGED_IN_COOKIE => wp_generate_auth_cookie( $user, $expires, 'logged_in', $token ),
);
$_COOKIE = $cookies;
wp_set_current_user( $user );
echo wp_json_encode(
	array(
		'cookies'      => $cookies,
		'notice_nonce' => wp_create_nonce( 'sheyda_dismiss_notices' ),
		'nonce'        => wp_create_nonce( 'sheyda-panel-Mixed-en_US' ),
	)
);

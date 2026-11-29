<?php
/**
 * WordPress defines these runtime paths inside wp_initial_constants().
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Components;

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', realpath( getenv( 'WORDPRESS_ROOT' ) ) . '/' );
}
if ( ! defined( 'WP_CONTENT_DIR' ) ) {
	define( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' );
}
if ( ! defined( 'WPINC' ) ) {
	define( 'WPINC', 'wp-includes' );
}
if ( ! defined( 'DB_NAME' ) ) {
	define( 'DB_NAME', 'static_analysis' );
}

if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}

<?php
/*
Plugin Name: Sheyda Panel
Version: 1.0.0.0
Plugin URI: https://www.wordpress.org/plguins/sheyda-panel
Description: Modern and fast settings panel creator
Author: Sheyda Team
Author URI: https://www.rtl-theme.com/author/sheydateam/products/
Text Domain: sheyda
Domain Path: /languages
Requires PHP: 7.4
Requires at least: 6.0
Tested up to: 7.1
*/
namespace Sheyda\Panel;

if( !defined( 'SHEYDA_DIR' ) ) {
	define( 'SHEYDA_DIR', trailingslashit( plugin_dir_path( __FILE__ ) ) );
}

if( !defined( 'SHEYDA_URI' ) ) {
	define( 'SHEYDA_URI', trailingslashit( plugin_dir_url( __FILE__ ) ) );
}

if( !defined( 'SHEYDA_VERSION' ) ) {
	define( 'SHEYDA_VERSION', '1.0.0.0' );
}

if( !defined( 'SHEYDA_DEV' ) ) {
	define( 'SHEYDA_DEV', true );
}

if( !defined( 'SHEYDA_IS_LOCAL' ) ) {
	define( 'SHEYDA_IS_LOCAL', !empty( $_SERVER['SERVER_NAME'] ) && $_SERVER['SERVER_NAME'] == 'localhost' );
}

if ( class_exists( '\\Sheyda\\Panel\\Init' ) ) {
	return;
}

class Init {
	public static function init() {
		self::i18n();

		include( SHEYDA_DIR . "Libs/vendor/autoload.php" );
		include( SHEYDA_DIR . "Includes.php" );
		Includes::main();
		Core\Application::instance()->init();
	}

	private static function i18n() {
		load_plugin_textdomain( 'sheyda', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
		load_textdomain( 'mj-whitebox',  SHEYDA_DIR . 'Libs/vendor/mjkhajeh/whitebox/languages/mj-whitebox-' . get_locale() . '.mo' );
	}

	public static function admin_enqueue( $hook ) {
		if( $hook == 'plugins.php' ) {
			wp_enqueue_style( 'sheyda-plugins', SHEYDA_URI . "assets/css/backend/plugins.min.css", [], SHEYDA_VERSION );
		}

		include( SHEYDA_DIR . "PublicScripts.php" );

		PublicScripts::sheyda();
	}

	public static function enqueue() {
		include( SHEYDA_DIR . "PublicScripts.php" );

		PublicScripts::sheyda();
		PublicScripts::icons();
	}
}
add_action( 'init', [Init::class, 'init'], 1 );
add_action( 'admin_enqueue_scripts', [Init::class, 'admin_enqueue'], 9 );
add_action( 'wp_enqueue_scripts', [Init::class, 'enqueue'], 9 );
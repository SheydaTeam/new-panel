<?php
/**
 * Legacy Client asset entry points.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Assets\Libraries;

/** Explicit requests from existing Clients. Panel widgets collect their own libraries. */
class PublicScripts {
	/** Enqueue the local overlay style and publish the existing AJAX URL object. */
	public static function sheyda() {
		wp_enqueue_style( 'sheyda', SHEYDA_URI . 'assets/css/sheyda.min.css', array(), SHEYDA_VERSION );
		if ( ! wp_script_is( 'sheyda', 'registered' ) ) {
			wp_register_script( 'sheyda', false, array( 'jquery' ), SHEYDA_VERSION, true );
			wp_add_inline_script( 'jquery-core', 'window.sheyda = ' . wp_json_encode( array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ) ) ), 'after' );
		}
		wp_enqueue_script( 'sheyda' );
	}

	/** Enqueue WordPress dashboard icons for legacy admin Clients. */
	public static function icons() {
		if ( is_admin() ) {
			wp_register_style( 'sheyda-icons', false, array( 'dashicons' ), SHEYDA_VERSION );
			wp_enqueue_style( 'sheyda-icons' );
		}
	}

	/** Request the same local Select2 distribution used by admin Select Components. */
	public static function select2() {
		if ( is_admin() ) {
			$assets = Application::instance()->assets();
			$assets->collect( Libraries::for_component( 'select', array() ) );
			if ( true === $assets->enqueue() ) {
				wp_register_style( 'sheyda-select2', false, array( 'sheyda-panel-select2-style' ), SHEYDA_VERSION );
				wp_register_script( 'sheyda-select2', false, array( 'sheyda-panel-select2' ), SHEYDA_VERSION, true );
				wp_enqueue_style( 'sheyda-select2' );
				wp_enqueue_script( 'sheyda-select2' );
			}
		}
	}
}

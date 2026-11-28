<?php
namespace Sheyda\Panel;

class PublicScripts {
	public static function sheyda() {
		static $enqueued = false;
		if( !$enqueued ) {
			wp_enqueue_style( 'sheyda', SHEYDA_URI . "assets/css/frontend/sheyda.min.css", [], SHEYDA_VERSION );
			Utils::enqueue_script( 'sheyda', SHEYDA_URI . "assets/js/sheyda.js" );
			wp_localize_script( 'sheyda', 'sheyda', [
				'ajaxUrl'	=> admin_url( 'admin-ajax.php' ),
			] );
			$enqueued = true;
		}
	}

	public static function icons() {
		wp_enqueue_style( 'sheyda-icons', SHEYDA_URI . "assets/css/icons.min.css", [], SHEYDA_VERSION );
	}

	public static function select2() {
		wp_enqueue_style( 'sheyda-select2', SHEYDA_URI . "assets/libs/select2/select2.min.css", [], SHEYDA_VERSION );
		wp_enqueue_script( 'sheyda-select2', SHEYDA_URI . "assets/libs/select2/select2.min.js", ['jquery'], SHEYDA_VERSION, true );
	}
}
<?php
namespace SheydaPanel;

if( class_exists( "SheydaPanel\Includes" ) ) return;

class Includes {
	public static function main() {
		include( SHEYDA_DIR . "Utils.php" );
		include( SHEYDA_DIR . "Utils/Users.php" );

		include( SHEYDA_DIR . "AJAX.php" );


	}
}
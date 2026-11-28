<?php
namespace Sheyda\Panel;

if( class_exists( "Sheyda\Panel\Includes" ) ) return;

class Includes {
	public static function main() {
		include( SHEYDA_DIR . "Utils.php" );
		include( SHEYDA_DIR . "Utils/Users.php" );

		include( SHEYDA_DIR . "AJAX.php" );


	}
}
<?php
namespace Sheyda\Panel\Core;

class Utils {

	public static function is_path_id( $id ) {
		return is_string( $id ) && '' !== $id && preg_match( '/^[A-Za-z0-9_-]+$/', $id );
	}

	public static function normalize_array( $value ) {
		return is_array( $value ) ? $value : array();
	}

	public static function escape_html( $value ) {
		if ( function_exists( 'esc_html' ) ) {
			return esc_html( $value );
		}
		return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
	}
}

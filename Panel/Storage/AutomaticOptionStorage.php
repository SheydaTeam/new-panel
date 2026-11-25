<?php
namespace Sheyda\Panel\Panel\Storage;

class AutomaticOptionStorage {

	private $option_name;

	public function __construct( $option_name ) {
		$this->option_name = (string) $option_name;
	}

	public function language_option_name( $language ) {
		if ( '' === $language || 'default' === $language ) {
			return $this->option_name;
		}
		$key = str_replace( '-', '_', $language );
		$key = preg_replace( '/[^A-Za-z0-9_]+/', '_', $key );
		return $this->option_name . '_' . $key;
	}

	public function read( $language = '' ) {
		$name = $this->language_option_name( $language );
		$value = function_exists( 'get_option' ) ? get_option( $name, null ) : null;
		return is_array( $value ) ? $value : array();
	}

	public function write( array $values, $language = '' ) {
		if ( '' === $this->option_name ) {
			return false;
		}
		$name = $this->language_option_name( $language );
		return function_exists( 'update_option' )
			? update_option( $name, $values, false )
			: false;
	}

	public function get_option_name() {
		return $this->option_name;
	}
}

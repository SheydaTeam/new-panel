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
		if ( is_array( $value ) ) {
			return $value;
		}
		if ( '' !== $language && 'default' !== $language ) {
			$default_name = $this->language_option_name( '' );
			$default_value = function_exists( 'get_option' ) ? get_option( $default_name, null ) : null;
			if ( is_array( $default_value ) ) {
				return $default_value;
			}
		}
		return array();
	}

	public function read_initialized( $language = '' ) {
		$name = $this->language_option_name( $language );
		$value = function_exists( 'get_option' ) ? get_option( $name, null ) : null;
		return is_array( $value ) ? $value : null;
	}

	public function initialize_language( $language, array $base_values ) {
		if ( '' === $language || 'default' === $language ) {
			return false;
		}
		$initialized = $this->read_initialized( $language );
		if ( null !== $initialized ) {
			return true;
		}
		$next = $base_values;
		if ( ! isset( $next['__sheyda_panel_meta'] ) || ! is_array( $next['__sheyda_panel_meta'] ) ) {
			$next['__sheyda_panel_meta'] = array();
		}
		$next['__sheyda_panel_meta']['language'] = $language;
		$next['__sheyda_panel_meta']['language_initialized'] = true;
		return $this->write( $next, $language );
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

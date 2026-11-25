<?php
namespace Sheyda\Panel\Extensions;

use Sheyda\Panel\Core\Exceptions\InvalidArgumentException;

class ExtensionRegistry {

	private $extensions = array();

	public function register( $name, $callback ) {
		if ( ! is_string( $name ) || '' === $name || ! is_callable( $callback ) ) {
			throw new InvalidArgumentException( 'Extension name and callable are required.' );
		}
		$this->extensions[ $name ] = $callback;
		return true;
	}

	public function get( $name ) {
		return isset( $this->extensions[ $name ] ) ? $this->extensions[ $name ] : null;
	}

	public function invoke( $name, array $args = array() ) {
		if ( ! isset( $this->extensions[ $name ] ) ) {
			return null;
		}
		return call_user_func_array( $this->extensions[ $name ], $args );
	}

	public function all() {
		return $this->extensions;
	}
}

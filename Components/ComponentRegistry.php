<?php
namespace Sheyda\Panel\Components;

use Sheyda\Panel\Core\Exceptions\DuplicateRegistrationException;
use Sheyda\Panel\Core\Exceptions\InvalidArgumentException;

class ComponentRegistry {

	private $types = array();

	public function register( $type, $class ) {
		if ( ! is_string( $type ) || '' === $type ) {
			throw new InvalidArgumentException( 'Component type must be a non-empty string.' );
		}
		if ( isset( $this->types[ $type ] ) ) {
			throw new DuplicateRegistrationException( 'Component type is already registered: ' . $type );
		}
		$this->assert_component_class( $class );
		$this->types[ $type ] = $class;
		return true;
	}

	public function unregister( $type ) {
		if ( ! isset( $this->types[ $type ] ) ) {
			return false;
		}
		unset( $this->types[ $type ] );
		return true;
	}

	public function replace( $type, $class ) {
		if ( ! isset( $this->types[ $type ] ) ) {
			throw new InvalidArgumentException( 'Cannot replace an unregistered Component type: ' . $type );
		}
		$this->assert_component_class( $class );
		$this->types[ $type ] = $class;
		return true;
	}

	public function extend( $type, $class ) {
		return $this->replace( $type, $class );
	}

	public function modify( $type, $callback ) {
		if ( ! isset( $this->types[ $type ] ) || ! is_callable( $callback ) ) {
			throw new InvalidArgumentException( 'Cannot modify an invalid Component registration.' );
		}
		return $callback( $this->types[ $type ] );
	}

	public function has( $type ) {
		return isset( $this->types[ $type ] );
	}

	public function resolve( $type ) {
		return isset( $this->types[ $type ] ) ? $this->types[ $type ] : null;
	}

	public function get_registered_types() {
		return array_keys( $this->types );
	}

	private function assert_component_class( $class ) {
		if ( ! is_string( $class ) || ! class_exists( $class ) ) {
			throw new InvalidArgumentException( 'Invalid Component class: ' . (string) $class );
		}
		if ( ! is_subclass_of( $class, ComponentInterface::class ) ) {
			throw new InvalidArgumentException( 'Component class must implement ComponentInterface.' );
		}
	}
}

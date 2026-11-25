<?php
namespace Sheyda\Panel\Panel;

use Sheyda\Panel\Components\ComponentRegistry;

class ComponentManager {

	private $global_registry;
	private $local_registry;

	public function __construct( ComponentRegistry $global_registry ) {
		$this->global_registry = $global_registry;
		$this->local_registry = new ComponentRegistry();
	}

	public function register( $type, $class ) {
		return $this->local_registry->register( $type, $class );
	}

	public function unregister( $type ) {
		return $this->local_registry->unregister( $type );
	}

	public function extend( $type, $class ) {
		if ( $this->local_registry->has( $type ) || $this->global_registry->has( $type ) ) {
			if ( $this->local_registry->has( $type ) ) {
				return $this->local_registry->replace( $type, $class );
			}
			return $this->local_registry->register( $type, $class );
		}
		return $this->local_registry->register( $type, $class );
	}

	public function replace( $type, $class ) {
		return $this->extend( $type, $class );
	}

	public function has( $type ) {
		return $this->local_registry->has( $type ) || $this->global_registry->has( $type );
	}

	public function resolve( $type ) {
		if ( $this->local_registry->has( $type ) ) {
			return $this->local_registry->resolve( $type );
		}
		return $this->global_registry->resolve( $type );
	}
}

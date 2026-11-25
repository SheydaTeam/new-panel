<?php
namespace Sheyda\Panel\Components;

use Sheyda\Panel\Core\Exceptions\InvalidArgumentException;
use Sheyda\Panel\Core\Utils;

class ComponentEngine {

	private $registry;

	public function __construct( $registry ) {
		$this->registry = $registry;
	}

	public function registry() {
		return $this->registry;
	}

	public function render( $type, $args = array(), $context = array() ) {
		if ( ! is_string( $type ) || '' === $type ) {
			throw new InvalidArgumentException( 'Component type must be a non-empty string.' );
		}
		$class = $this->registry->resolve( $type );
		if ( null === $class ) {
			throw new InvalidArgumentException( 'Unknown Component type: ' . $type );
		}
		$instance = new $class();
		$normalized = Schema::normalize( $instance, $args );
		$value = ValueResolver::resolve( $normalized, $context );
		return $instance->render( $normalized, $value, $context );
	}
}

<?php
/**
 * Sheyda Panel Registry.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Core;

use Sheyda\Panel\Components\ComponentInterface;
use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Utils\Identity;

/** A catalog of concrete Component classes. Lookups never construct a Component. */
final class Registry {
	/** @var array<string,string> Type to concrete class. */
	private $types = array();

	/** @var bool Whether this is the framework base catalog. */
	private $sealed = false;

	private function __construct() {}

	/**
	 * Build and seal a framework base catalog. Invalid entries throw RegistrationException.
	 *
	 * @param array $types Type names mapped to concrete Component class names.
	 * @return self Read-only base Registry.
	 */
	public static function base( array $types ): self {
		$registry = new self();
		foreach ( $types as $type => $class ) {
			$registry->register( (string) $type, $class );
		}
		$registry->sealed = true;
		return $registry;
	}

	/** Return an independent mutable scope inheriting this catalog's current entries. */
	public function for_panel(): self {
		return $this->scope();
	}

	/** Snapshot the effective registrations for an independent Component consumer. */
	public function scope(): self {
		$scope        = new self();
		$scope->types = $this->types;
		return $scope;
	}

	/** Return a copy of the effective type-to-class map without constructing Components. */
	public function all(): array {
		return $this->types;
	}

	/** Check whether this scope has the given type. Invalid identifiers return false. */
	public function has( $type ): bool {
		return null !== $this->resolve( $type );
	}

	/** Return the effective class name, or null for an absent or invalid type. */
	public function resolve( $type ): ?string {
		return Identity::is_valid( $type ) ? ( $this->types[ $type ] ?? null ) : null;
	}

	/**
	 * Add a new type. An inherited type counts as present.
	 *
	 * @param string $type  Stable type identifier.
	 * @param string $class Concrete ComponentInterface class.
	 * @throws RegistrationException For invalid inputs, a duplicate, or a sealed catalog.
	 */
	public function register( $type, $class ): void { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.classFound -- Published Registry parameter name.
		$this->check_mutation( $type );
		if ( $this->has( $type ) ) {
			throw new RegistrationException( 'Component type already registered: ' . $type );
		}
		$this->set_class( $type, $class );
	}

	/** Replace a visible type with any concrete Component class in this scope. */
	public function override( $type, $class ): void { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.classFound -- Published Registry parameter name.
		$this->require_registered( $type );
		$this->set_class( $type, $class );
	}

	/** Replace a visible type with a concrete subclass of its current effective class. */
	public function extend( $type, $class ): void { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.classFound -- Published Registry parameter name.
		$this->require_registered( $type );
		if ( ! is_string( $class ) || ! is_subclass_of( $class, $this->types[ $type ] ) ) {
			throw new RegistrationException( 'An extension must subclass the registered Component: ' . $type );
		}
		$this->set_class( $type, $class );
	}

	/** Remove a type from this scope, including inherited types or overrides. */
	public function unregister( $type ): void {
		$this->require_registered( $type );
		unset( $this->types[ $type ] );
	}

	private function check_mutation( $type ): void {
		if ( $this->sealed ) {
			throw new RegistrationException( 'Use a local registry to change Component registrations.' );
		}
		if ( ! Identity::is_valid( $type ) ) {
			throw new RegistrationException( 'Invalid Component type identifier.' );
		}
	}

	private function require_registered( $type ): void {
		$this->check_mutation( $type );
		if ( ! $this->has( $type ) ) {
			throw new RegistrationException( 'Unknown Component type: ' . $type );
		}
	}

	private function set_class( string $type, $component_class ): void {
		if ( ! is_string( $component_class ) || ! is_subclass_of( $component_class, ComponentInterface::class ) || ! ( new \ReflectionClass( $component_class ) )->isInstantiable() ) {
			throw new RegistrationException( 'Expected a concrete ComponentInterface class for type: ' . $type );
		}
		$this->types[ $type ] = $component_class;
	}
}

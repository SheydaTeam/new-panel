<?php
/**
 * Sheyda Panel Definitions.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Component;

use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Utils\Identity;

/** Inspect the complete Page before allowing any colliding identity into a render tree. */
final class Definitions {
	private $counts     = array();
	private $errors     = array();
	private $registered = array();
	private $engine;
	private $locale;

	public function __construct( ComponentEngine $engine, string $locale ) {
		$this->engine = $engine;
		$this->locale = $locale;
	}

	/** Register a Component instance in this definition scope. Nested IDs share the scope. */
	public function register( string $type, array $args ): Definition {
		$definition = $this->engine->define( $type, $args, $this->locale );
		$id         = $definition->get_args()['id'];
		if ( isset( $this->registered[ $id ] ) ) {
			throw new RegistrationException( 'Duplicate Component ID: ' . $id );
		}
		return $this->store( $definition );
	}

	public function get( string $id ): ?Definition {
		return $this->registered[ $id ] ?? null;
	}

	public function all(): array {
		return array_values( $this->registered );
	}

	public function replace( string $id, string $type, array $args ): Definition {
		if ( ! isset( $this->registered[ $id ] ) || ( isset( $args['id'] ) && $id !== $args['id'] ) ) {
			throw new RegistrationException( 'Cannot replace Component identity: ' . $id );
		}
		return $this->store( $this->engine->define( $type, $args + array( 'id' => $id ), $this->locale ) );
	}

	public function modify( string $id, array $changes ): Definition {
		$definition = $this->get( $id );
		if ( null === $definition ) {
			throw new RegistrationException( 'Unknown Component ID: ' . $id );
		}
		return $this->replace( $id, $definition->get_type(), $changes + $definition->base_args() );
	}

	public function remove( string $id ): void {
		if ( ! isset( $this->registered[ $id ] ) ) {
			throw new RegistrationException( 'Unknown Component ID: ' . $id );
		}
		unset( $this->registered[ $id ] );
	}

	private function store( Definition $definition ): Definition {
		$next                                  = $this->registered;
		$next[ $definition->get_args()['id'] ] = $definition;
		list( , $errors )                      = $this->prepare( $next );
		if ( $errors ) {
			throw new RegistrationException( implode( ' ', $errors ) );
		}
		$this->registered = $next;
		return $definition;
	}

	public function prepare( array $definitions ): array {
		$this->counts = array();
		$this->errors = array();
		$this->walk( $definitions, '', true );
		$valid = $this->walk( $definitions, '', false );
		return array( $valid, array_values( array_unique( $this->errors ) ) );
	}

	private function walk( array $fields, string $prefix, bool $count, bool $buttons = false ): array {
		$result = array();
		$names  = array();
		foreach ( $fields as $index => $field ) {
			if ( $field instanceof Definition ) {
				$field = $field->record();
			}
			if ( ! is_array( $field ) || ! is_array( $field['args'] ?? array() ) ) {
				$this->errors[] = $prefix . '#' . $index . ': invalid Component definition.';
				continue;
			}
			$id   = $field['id'] ?? null;
			$path = $prefix . ( is_string( $id ) && '' !== $id ? $id : '#' . $index );
			if ( ! Identity::is_valid( $id ) ) {
				/* translators: %s: logical Component path. */
				$this->errors[] = sprintf( __( 'Missing or invalid Component ID at %s.', 'sheyda-panel' ), $path );
				continue;
			}
			if ( $count ) {
				$this->counts[ $id ] = ( $this->counts[ $id ] ?? 0 ) + 1;
			} elseif ( $this->counts[ $id ] > 1 ) {
				/* translators: %s: logical Component path. */
				$this->errors[] = sprintf( __( 'Duplicate Component ID at %s.', 'sheyda-panel' ), $path );
				continue;
			}
			$type = $buttons ? 'button' : ( $field['type'] ?? null );
			if ( ! is_string( $type ) ) {
				/* translators: %s: logical Component path. */
				$this->errors[] = sprintf( __( 'Missing Component type at %s.', 'sheyda-panel' ), $path );
				continue;
			}
			if ( ! $count ) {
				try {
					$args = $field;
					unset( $args['part_id'] );
					if ( ! $buttons ) {
						$args = Definition::arguments( $args );
					}
					$this->engine->normalize( $type, $args, $this->locale );
				} catch ( RegistrationException $error ) {
					$this->errors[] = $path . ': ' . $error->getMessage();
					continue;
				}
				$name = ComponentEngine::name_parts( $field );
				foreach ( $names as $other ) {
					$length = min( count( $name ), count( $other ) );
					if ( array_slice( $name, 0, $length ) === array_slice( $other, 0, $length ) ) {
						/* translators: %s: logical Component path. */
						$this->errors[] = sprintf( __( 'Conflicting relative field name at %s.', 'sheyda-panel' ), $path );
						continue 2;
					}
				}
				$names[] = $name;
			}
			if ( 'repeater' === $type && is_array( $field['fields'] ?? null ) ) {
				$field['fields'] = $this->walk( $field['fields'], $path . '.*.', $count );
			}
			if ( 'tab' === $type && is_array( $field['tabs'] ?? null ) ) {
				foreach ( $field['tabs'] as $tab_id => $tab ) {
					if ( ! is_array( $tab ) || ! is_array( $tab['fields'] ?? array() ) ) {
						$this->errors[] = $path . ': invalid Tab fields.';
						unset( $field['tabs'][ $tab_id ] );
					} else {
						$field['tabs'][ $tab_id ]['fields'] = $this->walk( $tab['fields'] ?? array(), $path . '.', $count );
					}
				}
			}
			if ( in_array( $type, array( 'notice', 'info_bar' ), true ) && is_array( $field['buttons'] ?? null ) ) {
				$field['buttons'] = $this->walk( $field['buttons'], $path . '.', $count, true );
			}
			$result[] = $field;
		}
		return $result;
	}
}

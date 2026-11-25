<?php
namespace Sheyda\Panel\Form;

use Sheyda\Panel\Components\ComponentEngine;
use Sheyda\Panel\Components\ComponentRegistry;
use Sheyda\Panel\Components\Schema;
use Sheyda\Panel\Components\ValueValidation;

class Form {

	private $registry;
	private $engine;
	private $components = array();

	public function __construct( ComponentRegistry $registry = null ) {
		$this->registry = null !== $registry ? $registry : new ComponentRegistry();
		$this->engine = new ComponentEngine( $this->registry );
	}

	public function registry() {
		return $this->registry;
	}

	public function engine() {
		return $this->engine;
	}

	public function add_component( $type, array $args ) {
		if ( ! isset( $args['id'] ) ) {
			throw new \Sheyda\Panel\Core\Exceptions\InvalidArgumentException( 'Form Component id is required.' );
		}
		$this->components[ $args['id'] ] = array(
			'type' => $type,
			'args' => $args,
		);
		return $args['id'];
	}

	public function get_components() {
		return $this->components;
	}

	public function render( array $values = array(), array $context = array() ) {
		$html = '';
		foreach ( $this->components as $component_id => $definition ) {
			$args = $definition['args'];
			$class = $this->registry->resolve( $definition['type'] );
			if ( null === $class ) {
				continue;
			}
			$args['id'] = $component_id;
			$instance = new $class();
			$normalized = Schema::normalize( $instance, $args );
			$context['mode'] = 'standalone';
			$context['component_path'] = array( $component_id );
			$context['saved_exists'] = array_key_exists( $component_id, $values );
			$context['saved'] = $context['saved_exists'] ? $values[ $component_id ] : null;
			$html .= $this->engine->render( $definition['type'], $normalized, $context );
		}
		return $html;
	}

	public function process( array $submitted, array $previous = array(), array $context = array() ) {
		$accepted = $previous;
		$errors = array();
		foreach ( $this->components as $component_id => $definition ) {
			if ( ! array_key_exists( $component_id, $submitted ) ) {
				continue;
			}
			$class = $this->registry->resolve( $definition['type'] );
			if ( null === $class ) {
				$errors[] = array( 'component_id' => $component_id, 'reason' => 'unknown_component' );
				continue;
			}
			$instance = new $class();
			$args = array_merge( $instance->get_defaults(), $definition['args'] );
			$item_context = $context;
			$item_context['component_id'] = $component_id;
			$item_context['component_path'] = array( $component_id );
			$sanitized = ValueValidation::sanitize( $instance, $submitted[ $component_id ], $args, $item_context );
			if ( is_wp_error( $sanitized ) ) {
				$errors[] = array( 'component_id' => $component_id, 'reason' => 'sanitization_failed', 'error' => $sanitized );
				continue;
			}
			$validated = ValueValidation::validate( $instance, $sanitized, $args, $item_context );
			if ( true !== $validated ) {
				$errors[] = array( 'component_id' => $component_id, 'reason' => 'validation_failed', 'error' => $validated );
				continue;
			}
			$accepted[ $component_id ] = $sanitized;
		}
		return empty( $errors )
			? array( 'success' => true, 'values' => $accepted, 'errors' => array() )
			: array( 'success' => false, 'values' => $accepted, 'errors' => $errors );
	}
}

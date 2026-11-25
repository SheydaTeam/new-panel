<?php
namespace Sheyda\Panel\Panel;

use Sheyda\Panel\Core\Utils;
use Sheyda\Panel\Core\Exceptions\InvalidArgumentException;

class Page {

	private $panel;
	private $section;
	private $args;
	private $parts = array();
	private $components = array();

	public function __construct( Panel $panel, Section $section, array $args ) {
		$this->panel = $panel;
		$this->section = $section;
		$this->args = $args;
	}

	public function get_id() {
		return $this->args['id'];
	}

	public function get_title() {
		return isset( $this->args['title'] ) ? $this->args['title'] : $this->get_id();
	}

	public function get_type() {
		return $this->args['type'];
	}

	public function get_args() {
		return $this->args;
	}

	public function add_part( array $args ) {
		foreach ( array( 'id', 'icon', 'title', 'subtitle', 'toggle' ) as $required ) {
			if ( ! array_key_exists( $required, $args ) ) {
				throw new InvalidArgumentException( 'Missing Page Part argument: ' . $required );
			}
		}
		if ( ! Utils::is_path_id( $args['id'] ) ) {
			throw new InvalidArgumentException( 'Page Part id must match ^[A-Za-z0-9_-]+$.' );
		}
		if ( isset( $this->parts[ $args['id'] ] ) ) {
			throw new InvalidArgumentException( 'Duplicate Page Part id: ' . $args['id'] );
		}
		$part = new PagePart( $this->panel, $this, $args );
		$this->parts[ $args['id'] ] = $part;
		return $part;
	}

	public function add_component( $type, array $args ) {
		return $this->register_component( $type, $args, null );
	}

	public function register_component( $type, array $args, PagePart $part = null ) {
		if ( ! isset( $args['id'] ) || ! Utils::is_path_id( $args['id'] ) ) {
			throw new InvalidArgumentException( 'Component id must match ^[A-Za-z0-9_-]+$.' );
		}
		foreach ( $this->components as $component ) {
			if ( $component->get_id() === $args['id'] ) {
				throw new InvalidArgumentException( 'Duplicate Component id in Page: ' . $args['id'] );
			}
		}
		$class = $this->panel->components()->resolve( $type );
		if ( null === $class ) {
			throw new InvalidArgumentException( 'Unknown Component type: ' . $type );
		}
		$args['type'] = $type;
		$definition = new ComponentDefinition( $args, $part );
		$this->components[ $args['id'] ] = $definition;
		return $definition;
	}

	public function get_part( $part_id ) {
		return isset( $this->parts[ $part_id ] ) ? $this->parts[ $part_id ] : null;
	}

	public function get_parts() {
		return $this->parts;
	}

	public function get_component_definition( $component_id ) {
		return isset( $this->components[ $component_id ] ) ? $this->components[ $component_id ] : null;
	}

	public function get_component_definitions() {
		return $this->components;
	}
}

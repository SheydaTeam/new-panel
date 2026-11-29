<?php
/** @package SheydaPanel */

namespace Sheyda\Panel\Panel;

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Core\Registry;
use Sheyda\Panel\Panel\Component\ComponentEngine;
use Sheyda\Panel\Utils\Identity;

/** A Client's named Panel configuration and its independent Component scope. */
final class Panel {
	/** @var array Programmer-supplied configuration with Core defaults. */
	private $args;

	/** @var Registry */
	private $components;
	private $engine;

	/**
	 * Construct a Panel without registering hooks or reading settings.
	 *
	 * @param array $args Panel configuration (TDD §5.2). Registration requires a stable name.
	 * @throws RegistrationException For incompatible configuration. The manager diagnoses invalid names at registration.
	 */
	public function __construct( array $args ) {
		if ( array_key_exists( 'mode', $args ) || array_key_exists( 'page_query_arg', $args ) ) {
			throw new RegistrationException( 'Page types and navigation cannot be configured through a Panel mode or page_query_arg.' );
		}
		$name       = isset( $args['name'] ) && is_string( $args['name'] ) ? $args['name'] : '';
		$this->args = $args + array(
			'page_title'      => $name,
			'menu_title'      => $name,
			'menu_slug'       => sanitize_key( $name ),
			'menu_capability' => 'manage_options',
			'menu_parent'     => '',
		);
		foreach ( array( 'page_title', 'menu_title', 'menu_slug', 'menu_capability' ) as $key ) {
			if ( array_key_exists( $key, $args ) && ( ! is_string( $args[ $key ] ) || '' === trim( $args[ $key ] ) ) ) {
				throw new RegistrationException( 'Expected a nonempty string for Panel argument: ' . $key );
			}
		}
		if ( sanitize_key( $this->args['menu_slug'] ) !== $this->args['menu_slug'] ) {
			throw new RegistrationException( 'Invalid WordPress menu slug.' );
		}
		$this->components = Application::instance()->components()->for_panel();
		$this->engine = new ComponentEngine( $this->components, Application::instance()->assets(), $this );
	}

	/**
	 * Return the original case-sensitive Panel identity.
	 *
	 * @throws RegistrationException If the configuration has no valid Panel name.
	 */
	public function get_name(): string {
		if ( ! Identity::is_valid( $this->args['name'] ?? null ) ) {
			throw new RegistrationException( __( 'Give this Panel a name containing only ASCII letters, digits, underscores or hyphens.', 'sheyda' ) );
		}
		return $this->args['name'];
	}

	/** Return a copy of the Panel configuration (TDD §5.2). */
	public function get_args(): array {
		return $this->args;
	}

	/** Return this Panel's mutable registry, including inherited base Components. */
	public function components(): Registry {
		return $this->components;
	}
	public function component_engine(): ComponentEngine {
		return $this->engine;
	}

	public function render_component( $type, array $args = array(), array $context = array() ): string {
		return $this->engine->render( $type, $args, $context );
	}
}

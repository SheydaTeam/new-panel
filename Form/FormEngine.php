<?php
/**
 * Sheyda Panel Form Engine.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Form;

use Sheyda\Panel\Core\Exceptions\RegistrationException;
use Sheyda\Panel\Core\Registry;
use Sheyda\Panel\Panel\Assets\AssetManager;
use Sheyda\Panel\Panel\Component\ComponentEngine;
use Sheyda\Panel\Panel\Component\Definitions;
use Sheyda\Panel\Panel\Component\Submission;
use Sheyda\Panel\Utils\Identity;

/** A Client-owned set of fields. HTTP dispatch, authorization and persistence belong to its caller. */
final class FormEngine {
	/**
	 * Stores the Instance id value.
	 *
	 * @var mixed
	 */
	private $instance_id;
	/**
	 * Stores the Registry value.
	 *
	 * @var mixed
	 */
	private $registry;
	/**
	 * Stores the Engine value.
	 *
	 * @var mixed
	 */
	private $engine;
	/**
	 * Stores the Fields value.
	 *
	 * @var mixed
	 */
	private $fields;

	/**
	 * Construct the instance.
	 *
	 * @param string       $instance_id Instance id.
	 * @param Registry     $base Base.
	 * @param AssetManager $assets Assets.
	 * @throws RegistrationException When the operation fails.
	 */
	public function __construct( string $instance_id, Registry $base, AssetManager $assets ) {
		if ( ! Identity::is_valid( $instance_id ) ) {
			throw new RegistrationException( 'Expected a path-safe standalone Form instance ID.' );
		}
		$this->instance_id = $instance_id;
		$this->registry    = $base->scope();
		$this->engine      = new ComponentEngine( $this->registry, $assets );
		$this->fields      = $this->engine->definitions();
	}

	/**
	 * Handle Components.
	 */
	public function components(): Registry {
		return $this->registry;
	}

	/**
	 * Handle Fields.
	 */
	public function fields(): Definitions {
		return $this->fields;
	}

	/**
	 * Handle Context.
	 */
	private function context(): array {
		$locale = get_locale();
		return array(
			'instance_id' => $this->instance_id,
			'mode'        => 'standalone',
			'panel_name'  => '',
			'locale'      => $locale,
			'language'    => $locale,
			'site_id'     => get_current_blog_id(),
		);
	}

	/**
	 * Render inner controls from caller-supplied logical values and registered defaults.
	 *
	 * @param array $values Values.
	 */
	public function render( array $values = array() ): string {
		return $this->engine->render_many( $this->fields->all(), array( 'values' => $values ) + $this->context() );
	}

	/**
	 * Process an unslashed array of this Form's named fields with the shared Component contracts.
	 *
	 * @param array $submitted Submitted.
	 * @param array $previous Previous.
	 * @return array|\WP_Error Logical values, or structured errors. No persistent side effects.
	 */
	public function process( array $submitted, array $previous = array() ) {
		return ( new Submission( $this->engine ) )->process( $this->fields->all(), $submitted, $previous, $this->context() );
	}
}

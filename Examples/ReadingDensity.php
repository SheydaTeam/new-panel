<?php
/**
 * A custom Component for a theme's reading density setting.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Examples;

use Sheyda\Panel\Components\Select\SelectComponent;

/** Use the Panel Select with a fixed set of single-value densities. */
final class ReadingDensity extends SelectComponent {
	protected const SCHEMA = array(
		'select2'         => 'boolean',
		'select2_options' => 'array',
		'multiple'        => array( false ),
	);

	/**
	 * Return the type used when registering the Component on a Panel.
	 */
	public function get_type(): string {
		return 'reading_density';
	}

	/**
	 * Return the canonical type of the stored value.
	 *
	 * @param array $args Normalized Component arguments.
	 * @return string
	 */
	public function get_value_type( array $args = array() ): string {
		return 'string';
	}

	/**
	 * Return translated captions keyed by their stable storage values.
	 */
	private function densities(): array {
		return array(
			'compact'     => __( 'Compact', 'sheyda-panel' ),
			'comfortable' => __( 'Comfortable', 'sheyda-panel' ),
			'spacious'    => __( 'Spacious', 'sheyda-panel' ),
		);
	}

	/**
	 * Normalize the fixed densities using the Panel's choice format.
	 *
	 * @param array $args Normalized Component arguments.
	 */
	public function choices( array $args ): array {
		return parent::choices( array( 'options' => $this->densities() ) );
	}

	/**
	 * Normalize a submitted string before checking its membership.
	 *
	 * @param mixed $value Unslashed submitted value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Current field context.
	 * @return string|\WP_Error
	 */
	public function sanitize( $value, array $args, array $context = array() ) {
		if ( ! is_string( $value ) ) {
			return new \WP_Error( 'invalid_density_type', __( 'Choose a single reading density.', 'sheyda-panel' ) );
		}
		return strtolower( trim( $value ) );
	}

	/**
	 * Accept only a key offered by the control.
	 *
	 * @param mixed $value Sanitized value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Current field context.
	 * @return bool|\WP_Error
	 */
	public function validate( $value, array $args, array $context = array() ) {
		if ( ! is_string( $value ) || ! isset( $this->densities()[ $value ] ) ) {
			return new \WP_Error( 'invalid_density', __( 'Choose one of the listed reading densities.', 'sheyda-panel' ) );
		}
		return true;
	}
}

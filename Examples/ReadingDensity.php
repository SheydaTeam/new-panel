<?php
/**
 * A custom Component for a theme's reading density setting.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Examples;

use Sheyda\Panel\Components\AbstractComponent;
use Sheyda\Panel\Components\Html;

/** Render a native select and store its selected density as a string. */
final class ReadingDensity extends AbstractComponent {
	/** Return the type used when registering the Component on a Panel. */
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

	/** Return translated captions keyed by their stable storage values. */
	private function choices(): array {
		return array(
			'compact'     => __( 'Compact', 'sheyda-panel' ),
			'comfortable' => __( 'Comfortable', 'sheyda-panel' ),
			'spacious'    => __( 'Spacious', 'sheyda-panel' ),
		);
	}

	/**
	 * Render the control inside the framework's labeled field wrapper.
	 *
	 * @param array $args    Normalized Component arguments.
	 * @param mixed $value   Resolved field value.
	 * @param array $context Current field identity, form name and Condition state.
	 * @return string
	 */
	public function render( array $args, $value, array $context = array() ): string {
		$html = '<select' . Html::control( $args, $context ) . '>';
		foreach ( $this->choices() as $key => $caption ) {
			$html .= '<option value="' . esc_attr( $key ) . '"' . selected( $value === $key, true, false ) . '>' . esc_html( $caption ) . '</option>';
		}
		return $html . '</select>';
	}

	/**
	 * Normalize a submitted string before checking its membership.
	 *
	 * @param mixed $value   Unslashed submitted value.
	 * @param array $args    Normalized Component arguments.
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
	 * @param mixed $value   Sanitized value.
	 * @param array $args    Normalized Component arguments.
	 * @param array $context Current field context.
	 * @return bool|\WP_Error
	 */
	public function validate( $value, array $args, array $context = array() ) {
		if ( ! is_string( $value ) || ! isset( $this->choices()[ $value ] ) ) {
			return new \WP_Error( 'invalid_density', __( 'Choose one of the listed reading densities.', 'sheyda-panel' ) );
		}
		return true;
	}
}

<?php
/**
 * Sheyda Panel Input Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Input;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Button\ButtonComponent;
use Sheyda\Panel\Components\Html;

/** Render and validate text, password, numeric and other supported input types. */
class InputComponent extends BuiltinComponent {
	protected const TYPE     = 'input';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'input_type'   => array( 'text', 'tel', 'email', 'url', 'search', 'password', 'number', 'numeric', 'price', 'date', 'time', 'datetime-local', 'month', 'week', 'color', 'range', 'hidden' ),
		'unit_label'   => 'string',
		'show_icon'    => 'string',
		'hide_icon'    => 'string',
		'min'          => 'number',
		'max'          => 'number',
		'step'         => 'number',
		'arrows'       => 'boolean',
		'icon'         => 'string',
		'state'        => 'string',
		'placeholder'  => 'string',
		'max_length'   => 'integer',
		'autocomplete' => 'string',
	);
	protected const DEFAULTS = array(
		'input_type' => 'text',
		'arrows'     => true,
	);

	/**
	 * Return the canonical PHP value type produced/accepted by this Component.
	 *
	 * @param array $args Normalized Component arguments; may affect the type (e.g. multiple).
	 * @return string One of: string, integer, number, boolean, array, object, null, none.
	 */
	public function get_value_type( array $args = array() ): string {
		return in_array( $args['input_type'] ?? 'text', array( 'number', 'numeric', 'price' ), true ) ? 'number' : 'string';
	}

	/**
	 * Sanitize a raw submitted value. Return the sanitized value or WP_Error.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return mixed|\WP_Error
	 */
	public function sanitize( $value, array $args, array $context = array() ) {
		if ( 'password' === ( $args['input_type'] ?? '' ) ) {
			return is_string( $value ) ? $value : $this->invalid();
		}
		return parent::sanitize( $value, $args, $context );
	}

	/**
	 * Validate a sanitized value. Return true when valid, otherwise WP_Error.
	 *
	 * @param mixed $value Sanitized value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return bool|\WP_Error
	 */
	public function validate( $value, array $args, array $context = array() ) {
		$valid = parent::validate( $value, $args, $context );
		if ( true !== $valid || '' === $value ) {
			return $valid;
		}
		$type = $args['input_type'] ?? '';
		if ( ( 'email' === $type && ! is_email( $value ) ) || ( 'url' === $type && ! wp_http_validate_url( $value ) ) ||
			( isset( $args['min'] ) && $value < $args['min'] ) || ( isset( $args['max'] ) && $value > $args['max'] ) ||
			( isset( $args['max_length'] ) && preg_match_all( '/./us', (string) $value ) > $args['max_length'] ) ) {
			return $this->invalid();
		}
		return true;
	}

	/**
	 * Render the Component using the resolved common value.
	 *
	 * @param array $args Normalized Component arguments.
	 * @param mixed $value Resolved Component value.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return string HTML markup.
	 */
	public function render( array $args, $value, array $context = array() ): string {
		$type   = $args['input_type'];
		$attrs  = array(
			'data-sheyda-arrows' => ! $args['arrows'] ? 'off' : null,
			'class'              => 'shp_input ' . implode( ' ', (array) ( $args['classes'] ?? array() ) ),
			'type'               => in_array( $type, array( 'price', 'numeric' ), true ) ? 'number' : $type,
			'value'              => $value,
			'maxlength'          => $args['max_length'] ?? null,
		);
		$attrs += array_intersect_key( $args, array_flip( array( 'min', 'max', 'step', 'autocomplete', 'placeholder' ) ) );
		$html   = '<div class="shp_input-container"><label class="shp_input-wrap">';
		if ( isset( $args['icon'] ) ) {
			$html .= '<i aria-hidden="true" class="shp_input-icon ' . esc_attr( $args['icon'] ) . '"></i>';
		}
		$html .= '<input' . Html::control( $args, $context, $attrs ) . '></label>';
		if ( 'password' === $type ) {
			$html .= ButtonComponent::control(
				__( 'Show or hide password', 'sheyda-panel' ),
				array( 'data-sheyda-action' => 'password' ),
				array( 'start' => $args['show_icon'] ?? '' )
			);
		}
		return $html . esc_html( $args['unit_label'] ?? '' ) . '</div>';
	}
}

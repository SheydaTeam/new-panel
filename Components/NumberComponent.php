<?php
/**
 * Sheyda Panel Number Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components;

use Sheyda\Panel\Components\Button\ButtonComponent;

/** Share numeric range, step and value handling between Spinner and Slider. */
abstract class NumberComponent extends BuiltinComponent {
	/**
	 * Return the canonical PHP value type produced/accepted by this Component.
	 *
	 * @param array $args Normalized Component arguments; may affect the type (e.g. multiple).
	 * @return string One of: string, integer, number, boolean, array, object, null, none.
	 */
	public function get_value_type( array $args = array() ): string {
		if ( ! empty( $args['range'] ) ) {
			return 'array';
		}
		$step = $args['step'] ?? 1;
		return 'spinner' === static::TYPE && floor( $step ) === (float) $step ? 'integer' : 'number';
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
		if ( empty( $args['range'] ) ) {
			return parent::sanitize( $value, $args, $context );
		}
		if ( ! is_array( $value ) || array_keys( $value ) !== array( 0, 1 ) || ! is_numeric( $value[0] ) || ! is_numeric( $value[1] ) ) {
			return $this->invalid();
		}
		return array_map( 'floatval', $value );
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
		if ( true !== parent::validate( $value, $args ) || ( ! empty( $args['range'] ) && ( array_keys( $value ) !== array( 0, 1 ) || $value[0] > $value[1] ) ) ) {
			return $this->invalid();
		}
		foreach ( (array) $value as $n ) {
			if ( ! ( is_int( $n ) || is_float( $n ) ) || ! is_finite( $n ) || $n < ( $args['min'] ?? -INF ) || $n > ( $args['max'] ?? INF ) ) {
				return $this->invalid();
			}
			$step = $args['step'] ?? 1;
			if ( $step <= 0 || abs( ( $n - ( $args['min'] ?? 0 ) ) / $step - round( ( $n - ( $args['min'] ?? 0 ) ) / $step ) ) > 0.000001 ) {
				return $this->invalid();
			}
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
		$html  = '<div class="shp_' . static::TYPE . '-wrap">';
		$range = ! empty( $args['range'] );
		foreach ( $range ? ( is_array( $value ) && count( $value ) === 2 ? $value : array( $args['min'] ?? 0, $args['max'] ?? 100 ) ) : array( $value ) as $i => $v ) {
			$html .= '<input' . Html::control(
				$args,
				$context,
				array(
					'type'   => 'number',
					'id'     => $context['dom_id'] . ( $i ? '-end' : '' ),
					'name'   => $context['html_name'] . ( $range ? '[]' : '' ),
					'value'  => $v,
					'class'  => 'shp_' . static::TYPE . '-value shp_' . static::TYPE,
					'hidden' => isset( $args['show_input'] ) && ! $args['show_input'],
				) + array_intersect_key( $args, array_flip( array( 'min', 'max', 'step' ) ) ) + array_intersect_key( $args['input_options'] ?? array(), array_flip( array( 'placeholder', 'autocomplete', 'inputmode', 'title' ) ) ) + Html::custom( $args['input_options']['custom_attrs'] ?? array() )
			) . '>';
		}
		if ( 'slider' === static::TYPE ) {
			$html .= '<div class="shp_slider"></div>';
		} elseif ( $args['buttons'] ) {
			$html .= ButtonComponent::action( 'plus', '+', 'shp_spinner-btn' ) . ButtonComponent::action( 'minus', '−', 'shp_spinner-btn' );
		}
		return $html . '</div>';
	}
}

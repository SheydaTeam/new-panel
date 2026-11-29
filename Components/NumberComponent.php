<?php
namespace Sheyda\Panel\Components;

abstract class NumberComponent extends BuiltinComponent {
	public function get_value_type( array $args = array() ): string {
		if ( ! empty( $args['range'] ) ) {
			return 'array';
		}
		$step = $args['step'] ?? 1;
		return 'spinner' === static::TYPE && floor( $step ) === (float) $step ? 'integer' : 'number';
	}
	public function sanitize( $value, array $args, array $context = array() ) {
		if ( empty( $args['range'] ) ) {
			return parent::sanitize( $value, $args, $context );
		}
		if ( ! is_array( $value ) || array_keys( $value ) !== array( 0, 1 ) || ! is_numeric( $value[0] ) || ! is_numeric( $value[1] ) ) {
			return $this->invalid();
		}
		return array_map( 'floatval', $value );
	}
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
			$html .= Html::button( 'plus', '+', 'shp_spinner-btn' ) . Html::button( 'minus', '−', 'shp_spinner-btn' );
		}
		return $html . '</div>';
	}
}

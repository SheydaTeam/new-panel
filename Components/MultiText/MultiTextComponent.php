<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components\MultiText;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

class MultiTextComponent extends BuiltinComponent {
	protected const TYPE     = 'multi_text';
	protected const VALUE    = 'array';
	protected const SCHEMA   = array(
		'min'                => 'integer',
		'max'                => 'integer',
		'add_button_text'    => 'string',
		'remove_button_text' => 'string',
		'items'              => 'array',
	);
	protected const DEFAULTS = array( 'min' => 0 );

	public function sanitize( $value, array $args, array $context = array() ) {
		if ( ! is_array( $value ) || count( array_filter( $value, 'is_string' ) ) !== count( $value ) ) {
			return $this->invalid();
		}
		return array_values( array_map( 'sanitize_text_field', $value ) );
	}
	public function validate( $value, array $args, array $context = array() ) {
		return is_array( $value ) && count( array_filter( $value, 'is_string' ) ) === count( $value ) && count( $value ) >= ( $args['min'] ?? 0 ) && count( $value ) <= ( $args['max'] ?? PHP_INT_MAX ) ? true : $this->invalid();
	}
	public function render( array $args, $value, array $context = array() ): string {
		$html  = '<div class="shp_multitext-wrap">';
		$input = static function ( $v, $index ) use ( $args, $context ) {
			$type = $args['items'][ $index ]['type'] ?? 'text';
			return '<div class="shp_multitext-item"><div class="shp_multitext-item-input-wrap"><div class="shp_input-container"><label class="shp_input-wrap"><input' . Html::control(
				$args,
				$context,
				array(
					'class' => 'shp_input',
					'type'  => in_array( $type, array( 'text', 'tel', 'email', 'url', 'number', 'password' ), true ) ? $type : 'text',
					'id'    => 0 === $index ? $context['dom_id'] : null,
					'name'  => $context['html_name'] . '[]',
					'value' => $v,
				)
			) . '></label></div></div>' . Html::button( 'multi-remove', $args['remove_button_text'] ?? __( 'Remove', 'sheyda' ), 'shp_multitext-item-remove-text' ) . '</div>';
		};
		foreach ( (array) $value as $i => $v ) {
			$html .= $input( $v, $i );
		}
		return $html . '<template>' . $input( '', -1 ) . '</template>' . Html::button( 'multi-add', $args['add_button_text'] ?? __( 'Add', 'sheyda' ) ) . '</div>';
	}
}

<?php
/**
 * Sheyda Panel Multi Text Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\MultiText;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Button\ButtonComponent;
use Sheyda\Panel\Components\Html;

/** Edit an ordered list of strings with per-position input types. */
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

	/**
	 * Sanitize a raw submitted value. Return the sanitized value or WP_Error.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return mixed|\WP_Error
	 */
	public function sanitize( $value, array $args, array $context = array() ) {
		if ( ! is_array( $value ) || count( array_filter( $value, 'is_string' ) ) !== count( $value ) ) {
			return $this->invalid();
		}
		return array_values( array_map( 'sanitize_text_field', $value ) );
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
		return is_array( $value ) && count( array_filter( $value, 'is_string' ) ) === count( $value ) && count( $value ) >= ( $args['min'] ?? 0 ) && count( $value ) <= ( $args['max'] ?? PHP_INT_MAX ) ? true : $this->invalid();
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
		$types = array_map(
			static function ( $item ) {
				$type = $item['type'] ?? 'text';
				return in_array( $type, array( 'text', 'tel', 'email', 'url', 'number', 'password' ), true ) ? $type : 'text';
			},
			$args['items'] ?? array()
		);
		$html  = '<div class="shp_multitext-wrap" data-item-types="' . esc_attr( wp_json_encode( $types ) ) . '">';
		$input = static function ( $v, $index ) use ( $args, $context, $types ) {
			return '<div class="shp_multitext-item"><div class="shp_multitext-item-input-wrap"><div class="shp_input-container"><label class="shp_input-wrap"><input' . Html::control(
				$args,
				$context,
				array(
					'class' => 'shp_input',
					'type'  => $types[ $index ] ?? 'text',
					'id'    => 0 === $index ? $context['dom_id'] : null,
					'name'  => $context['html_name'] . '[]',
					'value' => $v,
				)
			) . '></label></div></div>' . ButtonComponent::action( 'multi-remove', $args['remove_button_text'] ?? __( 'Remove', 'sheyda-panel' ), 'shp_multitext-item-remove-text' ) . '</div>';
		};
		foreach ( (array) $value as $i => $v ) {
			$html .= $input( $v, $i );
		}
		return $html . '<template>' . $input( '', -1 ) . '</template>' . ButtonComponent::action( 'multi-add', $args['add_button_text'] ?? __( 'Add', 'sheyda-panel' ) ) . '</div>';
	}
}

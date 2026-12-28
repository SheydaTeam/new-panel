<?php
/**
 * Sheyda Panel Repeater Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Repeater;

use Sheyda\Panel\Components\Button\ButtonComponent;
use Sheyda\Panel\Components\BuiltinComponent;

/** Render UUID-keyed rows and inert templates for nested Components. */
class RepeaterComponent extends BuiltinComponent {
	protected const TYPE     = 'repeater';
	protected const VALUE    = 'array';
	protected const SCHEMA   = array(
		'min'                => 'integer',
		'max'                => 'integer',
		'fields'             => 'array',
		'title_field'        => 'string',
		'add_button_text'    => 'string',
		'remove_button_text' => 'string',
		'init_empty'         => 'boolean',
	);
	protected const DEFAULTS = array(
		'min'        => 0,
		'fields'     => array(),
		'init_empty' => false,
	);

	/**
	 * Validate a sanitized value. Return true when valid, otherwise WP_Error.
	 *
	 * @param mixed $value Sanitized value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return bool|\WP_Error
	 */
	public function validate( $value, array $args, array $context = array() ) {
		return is_array( $value ) && count( $value ) >= ( $args['min'] ?? 0 ) && count( $value ) <= ( $args['max'] ?? PHP_INT_MAX ) && count( array_filter( $value, 'is_array' ) ) === count( $value ) ? true : $this->invalid();
	}

	/**
	 * Handle Row html.
	 *
	 * @param array $args Args.
	 * @param array $ctx Ctx.
	 * @param mixed $key Key.
	 * @param array $row Row.
	 * @param bool  $prototype Prototype.
	 */
	private function row_html( array $args, array $ctx, $key, array $row, bool $prototype ): string {
		$path                   = $ctx['component_path'];
		$row_ctx                = \Sheyda\Panel\Condition\Path::row( array_intersect_key( $ctx, array_flip( array( 'repeater', 'parent_repeaters' ) ) ), $path, $key );
		$row_ctx['parent_path'] = array_merge( $path, array( $key ) );
		$row_ctx['name_path']   = array_merge( $ctx['name_path'], array( $key ) );
		$row_ctx['order_path']  = array_merge( $ctx['order_path'], array( 'rows', $key ) );
		$row_ctx['prototype']   = $prototype || ! empty( $ctx['prototype'] );
		$label                  = preg_replace_callback(
			'/\{\{\{\s*([A-Za-z0-9_-]+)\s*\}\}\}/',
			static function ( $m ) use ( $row ) {
				return isset( $row[ $m[1] ] ) && is_scalar( $row[ $m[1] ] ) ? (string) $row[ $m[1] ] : '';
			},
			$args['title_field'] ?? ''
		);
		$html                   = '<div data-swapy-slot="' . esc_attr( $ctx['dom_id'] . '-' . $key ) . '"><div class="shp_repeater-item open" data-swapy-item="' . esc_attr( $ctx['dom_id'] . '-' . $key ) . '" data-row="' . esc_attr( $key ) . '"><div class="shp_repeater-item-head"><span data-swapy-handle class="shp_repeater-item-head-move-icon">↕</span>';
		$html                  .= ButtonComponent::control(
			'' !== $label ? $label : __( 'Row', 'sheyda-panel' ),
			array(
				'data-sheyda-action' => 'row-toggle',
				'data-fallback'      => __( 'Row', 'sheyda-panel' ),
				'class'              => 'shp_button borderless shp_repeater-item-head-title-text',
			),
			array( 'text_class' => '' )
		);
		$html                  .= '</div><div class="shp_repeater-item-body">';
		foreach ( $args['fields'] as $field ) {
			$type  = $field['type'];
			$field = \Sheyda\Panel\Panel\Component\Definition::arguments( $field );
			if ( array_key_exists( $field['id'], $row ) ) {
				$field['value'] = $row[ $field['id'] ];
			}
			$html .= $ctx['render_child']( $type, $field, $row_ctx );
		}
		$html .= ButtonComponent::action( 'row-up', __( 'Move up', 'sheyda-panel' ) );
		$html .= ButtonComponent::action( 'row-down', __( 'Move down', 'sheyda-panel' ) );
		$html .= ButtonComponent::action( 'row-copy', __( 'Duplicate', 'sheyda-panel' ) );
		$html .= ButtonComponent::action( 'row-remove', $args['remove_button_text'] ?? __( 'Remove', 'sheyda-panel' ), 'shp_button secondary shp_repeater-item-remove' );
		return $html . '</div></div></div>';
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
		$token = '@' . wp_unique_id( 'sheyda-row-' ) . '@';
		$html  = '<div class="shp_repeater-wrap" data-token="' . esc_attr( $token ) . '"><div data-sheyda-rows>';
		foreach ( (array) $value as $key => $row ) {
			$html .= $this->row_html( $args, $context, $key, $row, false );
		}
		$order = $context['order_name'];
		$html .= '</div><template>' . $this->row_html( $args, $context, $token, array(), true ) . '</template><input type="hidden" data-sheyda-order name="' . esc_attr( $order ) . '" value="' . esc_attr( wp_json_encode( array_map( 'strval', array_keys( (array) $value ) ) ) ) . '">';
		$html .= ButtonComponent::action( 'row-add', $args['add_button_text'] ?? __( 'Add row', 'sheyda-panel' ), 'shp_button primary shp_repeater-add' );
		return $html . '</div>';
	}
}

<?php
/**
 * Sheyda Panel Tab Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Tab;

use Sheyda\Panel\Components\Button\ButtonComponent;
use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

/** Render all tab panels and maintain each tab’s child field definitions. */
class TabComponent extends BuiltinComponent {
	protected const TYPE     = 'tab';
	protected const VALUE    = 'array';
	protected const SCHEMA   = array(
		'tabs'        => 'array',
		'default_tab' => 'any',
		'orientation' => array( 'horizontal', 'vertical' ),
	);
	protected const DEFAULTS = array(
		'tabs'        => array(),
		'orientation' => 'horizontal',
	);

	/**
	 * Return the canonical PHP value type produced/accepted by this Component.
	 *
	 * @param array $args Normalized Component arguments; may affect the type (e.g. multiple).
	 * @return string One of: string, integer, number, boolean, array, object, null, none.
	 */
	public function get_value_type( array $args = array() ): string {
		if ( isset( $args['_child_value_type'] ) ) {
			return $args['_child_value_type']; }
		foreach ( $args['tabs'] ?? array() as $tab ) {
			foreach ( $tab['fields'] ?? array() as $field ) {
				$class = \Sheyda\Panel\Components\Catalog::TYPES[ $field['type'] ] ?? null;
				if ( null === $class || 'none' !== ( new $class() )->get_value_type( $field ) ) {
					return 'array';
				}
			}
		}
		return 'none';
	}
	/**
	 * Render the Component using the resolved common value.
	 *
	 * @param array $args Normalized Component arguments.
	 * @param mixed $value Resolved Component value.
	 * @param array $ctx Runtime Panel/Page/path/parent/row context.
	 * @return string HTML markup.
	 */
	public function render( array $args, $value, array $ctx = array() ): string {
		$head    = '';
		$body    = '';
		$default = (array) ( $args['default_tab'] ?? array_key_first( $args['tabs'] ) );
		foreach ( $args['tabs'] as $id => $tab ) {
			$selected = in_array( $id, $default, true );
			$guard    = array( 'disabled' => ! empty( $tab['disabled'] ) );
			foreach ( array(
				'condition'          => 'conditions',
				'disabled_condition' => 'disabled_conditions',
			) as $from => $to ) {
				if ( isset( $tab[ $from ] ) ) {
					$guard[ $to ] = $tab[ $from ];
				}
			}
			$panel_id = $ctx['dom_id'] . '-tab-' . bin2hex( (string) $id );
			$position = 'end' === ( $tab['icon_align'] ?? '' ) ? 'end' : 'start';
			$head    .= ButtonComponent::control(
				$tab['label'] ?? $id,
				array(
					'role'               => 'tab',
					'class'              => 'shp_tab-head-item',
					'data-sheyda-action' => 'tab',
					'id'                 => $panel_id . '-label',
					'tabindex'           => $selected ? '0' : '-1',
					'aria-selected'      => $selected ? 'true' : 'false',
					'aria-controls'      => $panel_id,
					'data-tab-guard'     => wp_json_encode( $guard ),
					'disabled'           => $guard['disabled'],
				),
				array( $position => $tab['icon'] ?? '', 'text_class' => '' )
			);
			$body    .= '<div role="tabpanel"' . Html::attrs(
				array(
					'id'              => $panel_id,
					'aria-labelledby' => $panel_id . '-label',
					'hidden'          => ! $selected,
				)
			) . '>';
			foreach ( $tab['fields'] ?? array() as $field ) {
				$type  = $field['type'];
				$field = \Sheyda\Panel\Panel\Component\Definition::arguments( $field );
				if ( array_key_exists( $field['id'], (array) $value ) ) {
					$field['value'] = $value[ $field['id'] ];
				}
				$body .= $ctx['render_child']( $type, $field, array( 'tab_guard' => $guard ) );
			}
			$body .= '</div>';
		}
		return '<div class="shp_tab-container"><div class="shp_tab-head" role="tablist" aria-orientation="' . esc_attr( $args['orientation'] ) . '">' . $head . '</div><div class="shp_tab-body">' . $body . '</div></div>';
	}
}

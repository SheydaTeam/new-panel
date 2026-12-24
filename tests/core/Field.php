<?php
/**
 * Minimal editable string field used by the registry and Component contract tests.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Tests\Core;

use Sheyda\Panel\Components\AbstractComponent;

/** Leaves optional field behavior to the shared base class. */
final class Field extends AbstractComponent {
	/**
	 * Return the unique registered type name, e.g. "input", "select", "repeater".
	 *
	 * @return string
	 */
	public function get_type(): string {
		return 'field';
	}
	/**
	 * Return the canonical PHP value type produced/accepted by this Component.
	 *
	 * @param array $args Normalized Component arguments; may affect the type (e.g. multiple).
	 * @return string One of: string, integer, number, boolean, array, object, null, none.
	 */
	public function get_value_type( array $args = array() ): string {
		return 'string';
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
		return esc_html( $value );
	}
}

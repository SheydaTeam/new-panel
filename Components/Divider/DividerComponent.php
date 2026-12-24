<?php
/**
 * Separate groups of fields without producing a stored value.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Divider;

use Sheyda\Panel\Components\AbstractComponent;

/** A semantic separator. The shared field wrapper owns its identity and visibility. */
class DividerComponent extends AbstractComponent {
	/**
	 * Return the unique registered type name, e.g. "input", "select", "repeater".
	 *
	 * @return string
	 */
	public function get_type(): string {
		return 'divider';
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
		return '<hr class="sheyda-panel-divider">';
	}
}

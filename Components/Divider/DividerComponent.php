<?php
/** @package SheydaPanel */

namespace Sheyda\Panel\Components\Divider;

use Sheyda\Panel\Components\AbstractComponent;

/** A semantic separator. The shared field wrapper owns its identity and visibility. */
class DividerComponent extends AbstractComponent {
	/** @inheritDoc */
	public function get_type(): string {
		return 'divider';
	}

	/** @inheritDoc */
	public function render( array $args, $value, array $context = array() ): string {
		return '<hr class="sheyda-panel-divider">';
	}
}

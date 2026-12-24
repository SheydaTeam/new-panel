<?php
/**
 * A Panel-local specialization of the shipped Input.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Examples;

use Sheyda\Panel\Components\Input\InputComponent;

/** Extend the base Input presentation for the example Panel. */
final class BrandInput extends InputComponent {
	/**
	 * Return default values for the Component's arguments, not the field's saved value.
	 *
	 * @return array
	 */
	public function get_defaults(): array {
		return array( 'classes' => 'theme-brand-input' ) + parent::get_defaults();
	}
}

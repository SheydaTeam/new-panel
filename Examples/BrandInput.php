<?php
/** A Panel-local specialization of the shipped Input. */
namespace Sheyda\Panel\Examples;

use Sheyda\Panel\Components\Input\InputComponent;

final class BrandInput extends InputComponent {
	public function get_defaults(): array {
		return array( 'classes' => 'theme-brand-input' ) + parent::get_defaults();
	}
}

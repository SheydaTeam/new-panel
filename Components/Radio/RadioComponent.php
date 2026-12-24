<?php
/**
 * Sheyda Panel Radio Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Radio;

use Sheyda\Panel\Components\ChoiceComponent;
use Sheyda\Panel\Components\Html;

/** Accept one member of the registered option set. */
class RadioComponent extends ChoiceComponent {
	protected const TYPE     = 'radio';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'options'     => 'array',
		'orientation' => array( 'vertical', 'horizontal' ),
		'columns'     => 'integer',
	);
	protected const DEFAULTS = array();
}

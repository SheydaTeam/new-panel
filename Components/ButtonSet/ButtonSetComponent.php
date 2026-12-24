<?php
/**
 * Sheyda Panel Button Set Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\ButtonSet;

use Sheyda\Panel\Components\ChoiceComponent;
use Sheyda\Panel\Components\Html;

/** Render a group of single or multiple option buttons. */
class ButtonSetComponent extends ChoiceComponent {
	protected const TYPE     = 'button_set';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'options'  => 'array',
		'multiple' => 'boolean',
	);
	protected const DEFAULTS = array( 'multiple' => false );
}

<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components\Radio;

use Sheyda\Panel\Components\ChoiceComponent;
use Sheyda\Panel\Components\Html;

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

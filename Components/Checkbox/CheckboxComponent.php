<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components\Checkbox;

use Sheyda\Panel\Components\ChoiceComponent;
use Sheyda\Panel\Components\Html;

class CheckboxComponent extends ChoiceComponent {
	protected const TYPE     = 'checkbox';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'options'     => 'array',
		'orientation' => array( 'vertical', 'horizontal' ),
		'columns'     => 'integer',
		'multiple'    => 'boolean',
	);
	protected const DEFAULTS = array( 'multiple' => true );
}

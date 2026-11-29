<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components\Select;

use Sheyda\Panel\Components\ChoiceComponent;


class SelectComponent extends ChoiceComponent {
	protected const TYPE     = 'select';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'options'         => 'array',
		'select2'         => 'boolean',
		'select2_options' => 'array',
		'multiple'        => 'boolean',
		'ajax'            => 'array',
		'data'            => 'string',
		'data_args'       => 'array',
	);
	protected const DEFAULTS = array(
		'select2'  => true,
		'lazy'     => true,
		'multiple' => false,
	);
}

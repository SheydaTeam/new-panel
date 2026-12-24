<?php
/**
 * Sheyda Panel Spinner Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Spinner;

use Sheyda\Panel\Components\NumberComponent;
use Sheyda\Panel\Components\Html;

/** Provide numeric input and step controls within the configured bounds. */
class SpinnerComponent extends NumberComponent {
	protected const TYPE     = 'spinner';
	protected const VALUE    = 'integer';
	protected const SCHEMA   = array(
		'min'           => 'number',
		'max'           => 'number',
		'step'          => 'number',
		'buttons'       => 'boolean',
		'input_options' => 'array',
		'unit_type'     => 'string',
	);
	protected const DEFAULTS = array(
		'step'      => 1,
		'buttons'   => true,
		'unit_type' => 'px',
	);
}

<?php
/**
 * Sheyda Panel Slider Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Slider;

use Sheyda\Panel\Components\NumberComponent;
use Sheyda\Panel\Components\Html;

/** Expose numeric bounds and steps for a single or range slider. */
class SliderComponent extends NumberComponent {
	protected const TYPE     = 'slider';
	protected const VALUE    = 'number';
	protected const SCHEMA   = array(
		'range'      => 'boolean',
		'show_input' => 'boolean',
		'min'        => 'number',
		'max'        => 'number',
		'step'       => 'number',
		'resolution' => 'number',
	);
	protected const DEFAULTS = array(
		'range'      => false,
		'show_input' => true,
		'step'       => 1,
		'resolution' => 1,
	);
}

<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components\DateTimePicker;

use Sheyda\Panel\Components\DateComponent;
use Sheyda\Panel\Components\Html;

class DateTimePickerComponent extends DateComponent {
	protected const TYPE     = 'datetime_picker';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'format'      => 'string',
		'min_date'    => 'any',
		'max_date'    => 'any',
		'time_picker' => 'boolean',
		'settings'    => 'array',
		'placeholder' => 'string',
	);
	protected const DEFAULTS = array(
		'format'      => 'YYYY-MM-DD',
		'time_picker' => false,
		'lazy'        => true,
	);
}

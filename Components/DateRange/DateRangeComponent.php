<?php
/**
 * Sheyda Panel Date Range Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\DateRange;

use Sheyda\Panel\Components\DateComponent;
use Sheyda\Panel\Components\Html;

/** Keep the start and end dates in separate named inputs. */
class DateRangeComponent extends DateComponent {
	protected const TYPE     = 'date_range';
	protected const VALUE    = 'array';
	protected const SCHEMA   = array(
		'format'            => 'string',
		'min_date'          => 'any',
		'max_date'          => 'any',
		'time_picker'       => 'boolean',
		'settings'          => 'array',
		'start_placeholder' => 'string',
		'end_placeholder'   => 'string',
		'range_separator'   => 'string',
	);
	protected const DEFAULTS = array(
		'format'      => 'YYYY-MM-DD',
		'time_picker' => false,
		'lazy'        => true,
	);
}

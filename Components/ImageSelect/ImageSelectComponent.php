<?php
/**
 * Sheyda Panel Image Select Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\ImageSelect;

use Sheyda\Panel\Components\ChoiceComponent;
use Sheyda\Panel\Components\Html;

/** Present selectable options using images and accessible labels. */
class ImageSelectComponent extends ChoiceComponent {
	protected const TYPE     = 'image_select';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array( 'items' => 'array' );
	protected const DEFAULTS = array();
}

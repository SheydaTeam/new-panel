<?php
/**
 * Sheyda Panel Color Picker Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\ColorPicker;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

/** Edit a color using the local Coloris control. */
class ColorPickerComponent extends BuiltinComponent {
	protected const TYPE     = 'color';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'theme'         => array( 'polaroid', 'pill' ),
		'theme_mode'    => array( 'light', 'dark' ),
		'format'        => array( 'rgb', 'hex', 'hsl', 'mixed' ),
		'format_toggle' => 'boolean',
		'alpha'         => 'boolean',
		'swatches'      => 'array',
	);
	protected const DEFAULTS = array(
		'theme'      => 'pill',
		'theme_mode' => 'light',
		'format'     => 'hex',
		'lazy'       => true,
	);

	/**
	 * Validate a sanitized value. Return true when valid, otherwise WP_Error.
	 *
	 * @param mixed $value Sanitized value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return bool|\WP_Error
	 */
	public function validate( $value, array $args, array $context = array() ) {
		return is_string( $value ) && ( '' === $value || preg_match( '/\A(?:#(?:[a-f0-9]{3,4}|[a-f0-9]{6}|[a-f0-9]{8})|(?:rgb|hsl)a?\([0-9.% ,\/+-]+\))\z/i', $value ) ) ? true : $this->invalid();
	}
	/**
	 * Render the Component using the resolved common value.
	 *
	 * @param array $args Normalized Component arguments.
	 * @param mixed $value Resolved Component value.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return string HTML markup.
	 */
	public function render( array $args, $value, array $context = array() ): string {
		return '<input' . Html::control(
			$args,
			$context,
			array(
				'class' => 'shp_cpic',
				'type'  => 'text',
				'value' => $value,
			)
		) . '>';
	}
}

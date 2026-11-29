<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components\ColorPicker;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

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

	public function validate( $value, array $args, array $context = array() ) {
		return is_string( $value ) && ( '' === $value || preg_match( '/\A(?:#(?:[a-f0-9]{3,4}|[a-f0-9]{6}|[a-f0-9]{8})|(?:rgb|hsl)a?\([0-9.% ,\/+-]+\))\z/i', $value ) ) ? true : $this->invalid();
	}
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

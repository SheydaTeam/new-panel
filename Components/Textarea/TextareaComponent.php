<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components\Textarea;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

class TextareaComponent extends BuiltinComponent {
	protected const TYPE     = 'textarea';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'rows'        => 'integer',
		'placeholder' => 'string',
	);
	protected const DEFAULTS = array( 'rows' => 4 );

	public function sanitize( $value, array $args, array $context = array() ) {
		return is_string( $value ) ? sanitize_textarea_field( $value ) : $this->invalid();
	}
	public function render( array $args, $value, array $context = array() ): string {
		return '<textarea' . Html::control(
			$args,
			$context,
			array(
				'class'       => 'shp_textarea',
				'rows'        => max( 1, $args['rows'] ),
				'placeholder' => $args['placeholder'] ?? null,
			)
		) . '>' . esc_textarea( (string) $value ) . '</textarea>';
	}
}

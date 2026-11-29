<?php
/**
 * Sheyda Panel Textarea Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\Textarea;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

/** Render a multiline text control with explicit length and row settings. */
class TextareaComponent extends BuiltinComponent {
	protected const TYPE     = 'textarea';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'rows'        => 'integer',
		'placeholder' => 'string',
	);
	protected const DEFAULTS = array( 'rows' => 4 );

	/**
	 * Sanitize a raw submitted value. Return the sanitized value or WP_Error.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return mixed|\WP_Error
	 */
	public function sanitize( $value, array $args, array $context = array() ) {
		return is_string( $value ) ? sanitize_textarea_field( $value ) : $this->invalid();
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

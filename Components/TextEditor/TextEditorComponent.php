<?php
/**
 * Sheyda Panel Text Editor Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\TextEditor;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

/** Render the WordPress editor or an inert placeholder for a new Repeater row. */
class TextEditorComponent extends BuiltinComponent {
	protected const TYPE     = 'text_editor';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array( 'editor_settings' => 'array' );
	protected const DEFAULTS = array( 'lazy' => true );

	/**
	 * Sanitize a raw submitted value. Return the sanitized value or WP_Error.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return mixed|\WP_Error
	 */
	public function sanitize( $value, array $args, array $context = array() ) {
		return is_string( $value ) ? wp_kses_post( $value ) : $this->invalid();
	}
	/**
	 * Validate a sanitized value. Return true when valid, otherwise WP_Error.
	 *
	 * @param mixed $value Sanitized value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return bool|\WP_Error
	 */
	public function validate( $value, array $args, array $context = array() ) {
		return is_string( $value ) && wp_kses_post( $value ) === $value ? true : $this->invalid();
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
		$settings = $args['editor_settings'] ?? array();
		unset( $settings['textarea_id'], $settings['editor_id'] );
		foreach ( array(
			'tinymce'   => array( 'selector', 'target', 'elements' ),
			'quicktags' => array( 'id' ),
		) as $key => $protected ) {
			if ( is_array( $settings[ $key ] ?? null ) ) {
				$settings[ $key ] = array_diff_key( $settings[ $key ], array_flip( $protected ) );
			}
		}
		$settings['textarea_name'] = $context['html_name'];
		if ( ! is_admin() || 'standalone' === ( $context['mode'] ?? '' ) ) {
			// Core wp_editor() installs global footer callbacks even if no script is explicitly requested.
			return '<textarea' . Html::control( $args, $context, array( 'rows' => $settings['textarea_rows'] ?? 10 ) ) . '>' . esc_textarea( (string) $value ) . '</textarea>';
		}
		if ( ! empty( $context['prototype'] ) ) {
			return '<div' . Html::attrs(
				array(
					'data-sheyda-editor' => $context['dom_id'],
					'data-name'          => $context['html_name'],
					'data-settings'      => wp_json_encode( $settings ),
					'data-initial'       => (string) $value,
				)
			) . '></div>';
		}
		ob_start();
		wp_editor( (string) $value, $context['dom_id'], $settings );
		return ob_get_clean();
	}
}

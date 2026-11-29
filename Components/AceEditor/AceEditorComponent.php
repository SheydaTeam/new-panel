<?php
/**
 * Sheyda Panel Ace Editor Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\AceEditor;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

/** Render a local Ace editor with its underlying named text control. */
class AceEditorComponent extends BuiltinComponent {
	protected const TYPE     = 'ace_editor';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'language' => 'string',
		'theme'    => 'string',
		'settings' => 'array',
	);
	protected const DEFAULTS = array(
		'language' => 'text',
		'theme'    => 'textmate',
		'lazy'     => true,
	);

	/**
	 * Sanitize a raw submitted value. Return the sanitized value or WP_Error.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return mixed|\WP_Error
	 */
	public function sanitize( $value, array $args, array $context = array() ) {
		if ( ! is_string( $value ) || false !== strpos( $value, "\0" ) ) {
			return $this->invalid();
		}
		return 'html' === ( $args['language'] ?? '' ) && ! current_user_can( 'unfiltered_html' ) ? wp_kses_post( $value ) : wp_check_invalid_utf8( $value );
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
		if ( ! is_string( $value ) || $this->sanitize( $value, $args, $context ) !== $value ) {
			return $this->invalid();
		}
		if ( 'json' === ( $args['language'] ?? '' ) && '' !== $value ) {
			json_decode( $value );
			if ( JSON_ERROR_NONE !== json_last_error() ) {
				return $this->invalid( 'invalid_json' );
			}
		}
		return true;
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
		return '<div class="shp_ace_editor" style="min-height:12em"></div><textarea' . Html::control( $args, $context ) . '>' . esc_textarea( (string) $value ) . '</textarea>';
	}
}

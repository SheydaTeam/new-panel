<?php
/** @package SheydaPanel */
namespace Sheyda\Panel\Components\TextEditor;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Html;

class TextEditorComponent extends BuiltinComponent {
	protected const TYPE     = 'text_editor';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array( 'editor_settings' => 'array' );
	protected const DEFAULTS = array( 'lazy' => true );

	public function sanitize( $value, array $args, array $context = array() ) {
		return is_string( $value ) ? wp_kses_post( $value ) : $this->invalid();
	}
	public function validate( $value, array $args, array $context = array() ) {
		return is_string( $value ) && wp_kses_post( $value ) === $value ? true : $this->invalid();
	}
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

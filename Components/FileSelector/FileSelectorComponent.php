<?php
/**
 * Sheyda Panel File Selector Component.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components\FileSelector;

use Sheyda\Panel\Components\BuiltinComponent;
use Sheyda\Panel\Components\Button\ButtonComponent;
use Sheyda\Panel\Components\Html;

/** Select permitted WordPress attachments and retain their IDs. */
class FileSelectorComponent extends BuiltinComponent {
	protected const TYPE     = 'file_selector';
	protected const VALUE    = 'string';
	protected const SCHEMA   = array(
		'dropzone'         => 'boolean',
		'dropzone_options' => 'array',
		'multiple'         => 'boolean',
		'max_size'         => 'integer',
		'max_file_upload'  => 'integer',
		'library'          => 'any',
		'preview'          => 'boolean',
	);
	protected const DEFAULTS = array(
		'multiple' => false,
		'preview'  => true,
		'lazy'     => true,
	);

	/**
	 * Return the canonical PHP value type produced/accepted by this Component.
	 *
	 * @param array $args Normalized Component arguments; may affect the type (e.g. multiple).
	 * @return string One of: string, integer, number, boolean, array, object, null, none.
	 */
	public function get_value_type( array $args = array() ): string {
		return ! empty( $args['multiple'] ) ? 'array' : 'integer';
	}

	/**
	 * Sanitize a raw submitted value. Return the sanitized value or WP_Error.
	 *
	 * @param mixed $value Raw submitted value.
	 * @param array $args Normalized Component arguments.
	 * @param array $context Runtime Panel/Page/path/parent/row context.
	 * @return mixed|\WP_Error
	 */
	public function sanitize( $value, array $args, array $context = array() ) {
		$multiple = ! empty( $args['multiple'] );
		if ( null === $value || is_array( $value ) !== $multiple ) {
			return $this->invalid();
		}
		$ids = array();
		foreach ( (array) $value as $id ) {
			if ( ! is_int( $id ) && ! ( is_string( $id ) && ctype_digit( $id ) ) ) {
				return $this->invalid();
			}
			$ids[] = (int) $id;
		}
		return $multiple ? $ids : $ids[0];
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
		if ( $this->sanitize( $value, $args ) !== $value || count( (array) $value ) > ( $args['max_file_upload'] ?? PHP_INT_MAX ) ) {
			return $this->invalid();
		}
		foreach ( (array) $value as $id ) {
			$post = get_post( $id );
			if ( $id <= 0 || ! $post || 'attachment' !== $post->post_type || ! current_user_can( 'read_post', $id ) || ! current_user_can( 'upload_files' ) ) {
				return $this->invalid( 'invalid_attachment' );
			}
			$types = (array) ( $args['library'] ?? array() );
			$file  = get_attached_file( $id );
			if ( ! $file || ! is_file( $file ) || filesize( $file ) > min( $args['max_size'] ?? PHP_INT_MAX, wp_max_upload_size() ) ||
				( $types && ! in_array( $post->post_mime_type, $types, true ) && ! in_array( strtok( $post->post_mime_type, '/' ), $types, true ) ) ) {
				return $this->invalid( 'invalid_attachment' );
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
		$html = '';
		foreach ( (array) $value as $id ) {
			$html .= '<input' . Html::control(
				$args,
				$context,
				array(
					'id'    => null,
					'type'  => 'hidden',
					'name'  => $context['html_name'] . ( $args['multiple'] ? '[]' : '' ),
					'value' => (int) $id,
				)
			) . '>';
			if ( $args['preview'] && $id && current_user_can( 'read_post', $id ) ) {
				$file  = get_attached_file( $id );
				$html .= wp_get_attachment_image( $id, 'thumbnail', true ) . esc_html( basename( (string) $file ) . ( $file && is_file( $file ) ? ' ' . size_format( filesize( $file ) ) : '' ) );
			}
		}
		return '<div data-sheyda-media>' . $html . '</div>' . ButtonComponent::action( 'media', __( 'Select files', 'sheyda-panel' ) );
	}
}

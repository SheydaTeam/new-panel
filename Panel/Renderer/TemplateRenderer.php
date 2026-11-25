<?php
namespace Sheyda\Panel\Panel\Renderer;

use Sheyda\Panel\Core\Exceptions\InvalidArgumentException;

class TemplateRenderer {

	public function render( $template, array $context = array() ) {
		if ( ! is_string( $template ) || '' === $template ) {
			throw new InvalidArgumentException( 'Template path must be a non-empty string.' );
		}
		$path = realpath( $template );
		if ( false === $path || ! is_readable( $path ) ) {
			throw new InvalidArgumentException( 'Template could not be read: ' . $template );
		}
		extract( $context, EXTR_SKIP );
		ob_start();
		include $path;
		return ob_get_clean();
	}

	public function render_string( $template, array $context = array() ) {
		extract( $context, EXTR_SKIP );
		ob_start();
		eval( '?>' . $template );
		return ob_get_clean();
	}
}

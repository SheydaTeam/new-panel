<?php
/**
 * Sheyda Panel Renderer.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Renderer;

use Sheyda\Panel\Core\Exceptions\RenderingException;

/** Render trusted PHP templates with prepared data and capture their HTML. */
final class Renderer {
	/**
	 * Stores the Root value.
	 *
	 * @var string Canonical directory, including its trailing separator.
	 */
	private $root;

	/**
	 * Bind a renderer to a trusted framework or Client template directory.
	 *
	 * @param string $root Absolute or local directory selected by the Programmer.
	 * @throws RenderingException If the directory is unavailable.
	 */
	public function __construct( string $root ) {
		$resolved = realpath( $root );
		if ( false === $resolved || ! is_dir( $resolved ) ) {
			throw new RenderingException( 'Template directory is unavailable.' );
		}
		$this->root = rtrim( $resolved, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
	}

	/**
	 * Return HTML without emitting it. Templates receive $data and escape at output.
	 *
	 * @param string $template Relative PHP filename under the configured root.
	 * @param array  $data Prepared named values. No variable extraction.
	 * @return string Captured markup.
	 * @throws RenderingException On a missing/invalid file or an unbalanced buffer.
	 */
	public function render( string $template, array $data = array() ): string {
		if ( ! preg_match( '~\A(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.php\z~', $template ) ) {
			throw new RenderingException( 'Invalid template name.' );
		}
		$file = realpath( $this->root . $template );
		if ( false === $file || 0 !== strpos( $file, $this->root ) || ! is_file( $file ) || ! is_readable( $file ) ) {
			throw new RenderingException( 'Template is unavailable.' );
		}

		$level = ob_get_level();
		ob_start();
		try {
			self::include_template( $file, $data );
			if ( ob_get_level() !== $level + 1 ) {
				throw new RenderingException( 'Template left an unbalanced output buffer.' );
			}
			return ob_get_clean();
		} finally {
			while ( ob_get_level() > $level ) {
				ob_end_clean();
			}
		}
	}

	/**
	 * Limit the template scope to the filename and prepared data.
	 *
	 * @param string $file File.
	 * @param array  $data Data.
	 */
	private static function include_template( string $file, array $data ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $data is extracted into the included template scope.
		include $file;
	}
}

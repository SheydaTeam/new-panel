<?php
/**
 * Sheyda Panel Asset Storage.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Panel\Assets;

use Sheyda\Panel\Panel\Panel;
use Sheyda\Panel\Utils\Identity;

/** Stable public files and a site-local index. Mutations run under the Panel's writer lock. */
final class AssetStorage {
	/**
	 * Stores the Panel value.
	 *
	 * @var mixed
	 */
	private $panel;
	/**
	 * Construct the instance.
	 *
	 * @param Panel $panel Panel.
	 */
	public function __construct( Panel $panel ) {
		$this->panel = $panel;
	}
	/**
	 * Handle Index key.
	 */
	private function index_key(): string {
		return 'sheyda_panel_css_' . hash( 'sha256', $this->panel->get_name() );
	}
	/**
	 * Handle Root.
	 */
	private function root(): string {
		return 'sheyda-panel/site-' . get_current_blog_id() . '/panel-' . $this->panel->get_name();
	}
	/**
	 * Handle Relative.
	 *
	 * @param string $language Language.
	 * @throws \RuntimeException When the operation fails.
	 */
	private function relative( string $language ): string {
		$a    = $this->panel->get_args();
		$dir  = $a['css_path'] ?? '';
		$base = $a['css_filename'] ?? 'panel-' . $this->panel->get_name();
		if ( ! Identity::is_valid( $base ) || ! Identity::is_valid( $language ) || ! is_string( $dir ) ||
			( '' !== $dir && ! preg_match( '~\A[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*\z~', $dir ) ) ) {
			throw new \RuntimeException( 'Invalid Panel CSS path or filename.' );
		}
		$suffix = $language === $this->panel->storage()->languages()['default'] ? '' : '-' . $language;
		return $this->root() . '/' . ( '' === $dir ? '' : $dir . '/' ) . $base . $suffix . '.min.css';
	}
	/**
	 * Never follow a symlink below the configured uploads base, including on cleanup.
	 *
	 * @param string $relative Relative.
	 * @throws \RuntimeException When the operation fails.
	 */
	private function location( string $relative ): array {
		if ( 0 !== strpos( $relative, $this->root() . '/' ) || ! preg_match( '~\A(?:[A-Za-z0-9_-]+/)+[A-Za-z0-9_-]+\.min\.css\z~', $relative ) ) {
			throw new \RuntimeException( 'Invalid generated asset path.' );
		}
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['error'] ) || ! isset( $uploads['basedir'], $uploads['baseurl'] ) ) {
			throw new \RuntimeException( 'Uploads directory unavailable.' );
		}
		$path = untrailingslashit( $uploads['basedir'] );
		foreach ( explode( '/', $relative ) as $segment ) {
			$path .= '/' . $segment;
			if ( is_link( $path ) ) {
				throw new \RuntimeException( 'Invalid generated asset directory.' );
			}
		}
		return array(
			'path' => $path,
			'url'  => trailingslashit( $uploads['baseurl'] ) . $relative,
		);
	}
	/**
	 * Handle Current.
	 *
	 * @param string $locale Locale.
	 */
	public function current( string $locale ): ?array {
		$index = get_option( $this->index_key(), array() );
		foreach ( array_unique( array( $locale, $this->panel->storage()->languages()['default'] ) ) as $language ) {
			if ( isset( $index[ $language ] ) ) {
				$file = $this->location( $index[ $language ]['file'] );
				if ( is_file( $file['path'] ) ) {
					return $file + array( 'hash' => $index[ $language ]['hash'] );
				}
			}
		}
		return null;
	}
	/**
	 * Handle Remove.
	 *
	 * @param string $relative Relative.
	 * @throws \RuntimeException When the operation fails.
	 */
	private function remove( string $relative ): void {
		$file = $this->location( $relative );
		if ( is_file( $file['path'] ) ) {
			wp_delete_file( $file['path'] );
			if ( file_exists( $file['path'] ) ) {
				throw new \RuntimeException( 'Could not remove obsolete stylesheet.' );
			}
		}
	}
	/**
	 * Handle Temp file.
	 *
	 * @param string $dir Dir.
	 * @throws \RuntimeException When the operation fails.
	 */
	private function temp_file( string $dir ): string {
		$tmp = tempnam( $dir, '.sheyda-' );
		if ( false === $tmp ) {
			throw new \RuntimeException( 'Cannot create temporary stylesheet.' );
		}
		if ( realpath( dirname( $tmp ) ) !== realpath( $dir ) ) {
			wp_delete_file( $tmp );
			throw new \RuntimeException( 'Cannot publish outside CSS directory.' );
		}
		return $tmp;
	}

	/**
	 * Handle Store.
	 *
	 * @param string $css Css.
	 * @param string $language Language.
	 * @throws \RuntimeException When the operation fails.
	 */
	public function store( string $css, string $language ): void {
		$key = $this->index_key();
		// Drop any request-local copy read before acquiring the site writer lock.
		wp_cache_delete( $key, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		$index = get_option( $key, array() );
		$old   = $index[ $language ]['file'] ?? null;
		if ( '' === $css && null === $old ) {
			return;
		}
		$relative  = $this->relative( $language );
		$file      = $this->location( $relative );
		$path      = $file['path'];
		$tmp       = null;
		$backup    = null;
		$published = false;
		try {
			if ( '' === $css ) {
				unset( $index[ $language ] );
			} else {
				$hash = hash( 'sha256', $css );
				if ( ! is_file( $path ) || hash_file( 'sha256', $path ) !== $hash ) {
					$dir = dirname( $path );
					if ( ! wp_mkdir_p( $dir ) ) {
						throw new \RuntimeException( 'Cannot create stylesheet directory.' );
					}
					$tmp = $this->temp_file( $dir );
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Atomic publication requires writing the temporary uploads file directly.
					$written = file_put_contents( $tmp, $css );
					// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Match upload directory permissions on the temporary uploads file.
					if ( strlen( $css ) !== $written || ! chmod( $tmp, fileperms( $dir ) & 0666 ) ) {
						throw new \RuntimeException( 'Cannot write stylesheet.' );
					}
					if ( is_file( $path ) ) {
						$backup = $this->temp_file( $dir );
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Preserve the previous uploads file's permissions on the backup copy.
						if ( ! copy( $path, $backup ) || ! chmod( $backup, fileperms( $path ) & 0777 ) ) {
							throw new \RuntimeException( 'Cannot retain previous stylesheet.' );
						}
					}
					// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic rename is required to publish a completed stylesheet in uploads.
					if ( ! rename( $tmp, $path ) ) {
						throw new \RuntimeException( 'Cannot publish stylesheet.' );
					}
					$published = true;
				}
				$index[ $language ] = array(
					'file' => $relative,
					'hash' => $hash,
				);
			}
			if ( $index ) {
				$ok = update_option( $key, $index, false ) || get_option( $key ) === $index;
			} else {
				$ok = delete_option( $key ) || false === get_option( $key );
			}
			if ( ! $ok ) {
				if ( $published ) {
					if ( $backup ) {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Restore the previous published stylesheet atomically.
						rename( $backup, $path );
					} else {
						wp_delete_file( $path );
					}
				}
				throw new \RuntimeException( 'Cannot update stylesheet index.' );
			}
			if ( $old && ! in_array( $old, array_column( $index, 'file' ), true ) ) {
				$this->remove( $old );
			}
		} finally {
			foreach ( array_filter( array( $tmp, $backup ) ) as $temporary ) {
				if ( is_file( $temporary ) ) {
					wp_delete_file( $temporary );
				}
			}
		}
	}
	/**
	 * Handle Cleanup.
	 */
	public function cleanup(): void {
		$key = $this->index_key();
		foreach ( get_option( $key, array() ) as $entry ) {
			$this->remove( $entry['file'] );
		}
		delete_option( $key );
	}
}
